<?php

declare(strict_types=1);

namespace Cleyverson\Engage\Providers\Mautic;

use Cleyverson\Engage\Contracts\ContactProvider;
use Cleyverson\Engage\Contracts\EventProvider;
use Cleyverson\Engage\Models\EngagementEvent;
use Cleyverson\Engage\Support\UserResolver;
use RuntimeException;

class MauticProvider implements ContactProvider, EventProvider
{
    public function __construct(
        private readonly MauticClient $client,
        private readonly UserResolver $users,
    ) {
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public function identify($user, array $attributes = []): void
    {
        $email = $this->emailFor($user);

        $this->client->ensureContact($email, $this->contactPayload($user, $attributes));
    }

    public function syncUser($user): void
    {
        $this->identify($user);
    }

    public function deleteUser($user): void
    {
        $contactId = $this->client->ensureContact($this->emailFor($user));

        $this->client->deleteContact($contactId);
    }

    public function addToList(string $list, $user): void
    {
        $this->addToSegment($list, $user);
    }

    public function removeFromList(string $list, $user): void
    {
        $this->removeFromSegment($list, $user);
    }

    /**
     * Mautic does not expose a native custom event API equivalent to Brevo.
     *
     * @param array<string, mixed> $properties
     */
    public function track(string $event, $user, array $properties = []): void
    {
    }

    public function record(EngagementEvent $event): ?string
    {
        return null;
    }

    public function addTag(string $tag, $user): void
    {
        $contactId = $this->client->ensureContact($this->emailFor($user));

        $this->client->addTagToContact($contactId, $tag);
    }

    public function removeTag(string $tag, $user): void
    {
        $contactId = $this->client->ensureContact($this->emailFor($user));

        $this->client->removeTagFromContact($contactId, $tag);
    }

    public function addToSegment(string $segment, $user): void
    {
        $contactId = $this->client->ensureContact($this->emailFor($user));

        $this->client->addContactToSegment($contactId, $segment);
    }

    public function removeFromSegment(string $segment, $user): void
    {
        $contactId = $this->client->ensureContact($this->emailFor($user));

        $this->client->removeContactFromSegment($contactId, $segment);
    }

    /**
     * @param array<string, mixed> $attributes
     * @return array<string, mixed>
     */
    private function contactPayload($user, array $attributes): array
    {
        $resolved = $this->users->attributes($user);

        $payload = [
            'firstname' => $resolved['first_name'] ?? null,
            'lastname' => $resolved['last_name'] ?? null,
            'email' => $resolved['email'] ?? null,
            'phone' => $resolved['phone'] ?? null,
        ];

        return array_filter(array_merge($payload, $attributes), static fn (mixed $value): bool => $value !== null);
    }

    private function emailFor($user): string
    {
        if (! is_object($user)) {
            throw new RuntimeException('Engage contacts require a user object.');
        }

        $email = $this->users->email($user);

        if ($email === null) {
            throw new RuntimeException('Engage contacts require a user email address.');
        }

        return $email;
    }
}
