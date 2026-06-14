<?php

declare(strict_types=1);

namespace Cleyverson\Engage\Providers\Brevo;

use Brevo\Client\Model\CreateContact;
use Brevo\Client\Model\UpdateContact;
use Cleyverson\Engage\Models\EngagementEvent;
use Cleyverson\Engage\Support\UserResolver;
use RuntimeException;
use Throwable;

class BrevoContactGateway extends AbstractBrevoProvider
{
    public function __construct(private readonly UserResolver $users)
    {
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public function identify(object $user, array $attributes = []): void
    {
        $email = $this->emailForUser($user);
        $payload = $this->contactPayload($email, $this->users->attributes($user, $attributes));

        $this->ensureContact($email, $payload['attributes']);
    }

    public function emailForUser(object $user): string
    {
        $email = $this->users->email($user);

        if ($email === null) {
            throw new RuntimeException('Engage contacts require a user email address.');
        }

        return $email;
    }

    public function emailForEvent(EngagementEvent $event): ?string
    {
        $properties = $event->properties ?? [];
        $identifiers = $properties['identifiers'] ?? [];

        foreach ([
            $properties['email'] ?? null,
            $properties['email_id'] ?? null,
            is_array($identifiers) ? ($identifiers['email_id'] ?? null) : null,
        ] as $email) {
            if (is_string($email) && $email !== '') {
                return $email;
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public function ensureContact(string $email, array $attributes = []): void
    {
        $api = $this->contactsApi($this->brevo());
        $payload = $this->contactPayload($email, ['email' => $email] + $attributes);

        $exists = false;

        try {
            $this->call($api, 'getContactInfo', [$email]);
            $exists = true;
        } catch (Throwable) {
        }

        if ($exists) {
            if ($payload['attributes'] !== []) {
                $this->call($api, 'updateContact', [
                    $email,
                    new UpdateContact(['attributes' => $payload['attributes']]),
                ]);
            }

            return;
        }

        try {
            $this->call($api, 'updateContact', [
                $email,
                new UpdateContact(['attributes' => $payload['attributes']]),
            ]);

            return;
        } catch (Throwable) {
            $this->call($api, 'createContact', [new CreateContact($payload)]);
        }
    }

    /**
     * @param array<string, mixed> $attributes
     * @return array{email: string, attributes: array<string, mixed>, updateEnabled: bool}
     */
    private function contactPayload(string $email, array $attributes): array
    {
        unset($attributes['email']);

        return [
            'email' => $email,
            'attributes' => $this->brevoAttributes($attributes),
            'updateEnabled' => true,
        ];
    }

    /**
     * @param array<string, mixed> $attributes
     * @return array<string, mixed>
     */
    private function brevoAttributes(array $attributes): array
    {
        $mapped = [];

        foreach ($attributes as $key => $value) {
            $mapped[strtoupper($key)] = $value;
        }

        return $mapped;
    }
}
