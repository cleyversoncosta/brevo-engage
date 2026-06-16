<?php

declare(strict_types=1);

namespace Cleyverson\Engage\Providers\Brevo;

use Cleyverson\Engage\Contracts\EventProvider;
use Cleyverson\Engage\Models\EngagementEvent;
use Cleyverson\Engage\Support\EventMetadataEnricher;
use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use RuntimeException;
use Throwable;

class BrevoEventProvider extends AbstractBrevoProvider implements EventProvider
{
    private const EVENTS_ENDPOINT = 'https://api.brevo.com/v3/events';

    public function __construct(
        private readonly BrevoContactGateway $contacts,
        private readonly ?ClientInterface $http = null,
        private readonly ?EventMetadataEnricher $metadata = null,
    ) {
    }

    public function record(EngagementEvent $event): ?string
    {
        $email = $this->contacts->emailForEvent($event);

        if ($email === null) {
            throw new RuntimeException('Unable to track the event because Brevo requires the contact email identifier.');
        }

        $this->contacts->ensureContact($email);
        $payload = $this->payload($event, $email);

        $client = $this->brevo();

        foreach (['trackEvent', 'createEvent', 'event'] as $method) {
            try {
                $response = $this->call($client, $method, [$payload]);

                return $this->providerId($response);
            } catch (RuntimeException) {
                continue;
            }
        }

        return $this->postEvent($payload);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(EngagementEvent $event, string $email): array
    {
        $properties = $event->properties ?? [];

        return array_filter([
            'event_name' => $event->event,
            'identifiers' => ['email_id' => $email],
            'event_date' => optional($event->created_at)->toIso8601String(),
            'event_properties' => $this->eventProperties($properties),
        ], static fn (mixed $value): bool => $value !== null && $value !== []);
    }

    /**
     * @param array<string, mixed> $properties
     * @return array<string, mixed>
     */
    private function eventProperties(array $properties): array
    {
        unset($properties['identifiers'], $properties['email_id'], $properties['email'], $properties['ext_id']);

        return $this->metadata()->enrich($properties);
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function postEvent(array $payload): ?string
    {
        $apiKey = config('brevo.api_key');

        if (! is_string($apiKey) || $apiKey === '') {
            throw new RuntimeException('Unable to track the event because the Brevo API key is missing.');
        }

        try {
            $response = ($this->http ?? new Client())->request('POST', self::EVENTS_ENDPOINT, [
                'headers' => [
                    'accept' => 'application/json',
                    'api-key' => $apiKey,
                ],
                'json' => $payload,
            ]);
        } catch (Throwable $exception) {
            throw new RuntimeException('Unable to track the event with the Brevo events API.', previous: $exception);
        }

        $body = (string) $response->getBody();

        return $body === '' ? null : $this->providerId(json_decode($body, true));
    }

    private function providerId(mixed $response): ?string
    {
        if (is_array($response)) {
            return isset($response['id']) ? (string) $response['id'] : null;
        }

        if (is_object($response) && isset($response->id)) {
            return (string) $response->id;
        }

        return null;
    }

    private function metadata(): EventMetadataEnricher
    {
        return $this->metadata ?? app(EventMetadataEnricher::class);
    }
}
