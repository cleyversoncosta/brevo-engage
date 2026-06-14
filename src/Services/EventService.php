<?php

declare(strict_types=1);

namespace Cleyverson\Engage\Services;

use Cleyverson\Engage\Jobs\TrackEventJob;
use Cleyverson\Engage\Models\EngagementEvent;
use Cleyverson\Engage\Support\EventMetadataEnricher;
use Cleyverson\Engage\Support\UserResolver;
use Illuminate\Contracts\Bus\Dispatcher;

class EventService
{
    public function __construct(
        private readonly Dispatcher $bus,
        private readonly UserResolver $users,
        private readonly EventMetadataEnricher $metadata,
    ) {
    }

    /**
     * Persist an engagement event and queue provider delivery.
     *
     * @param array<string, mixed> $properties
     */
    public function track(string $event, ?object $user = null, array $properties = []): ?EngagementEvent
    {
        if (! config('engage.track_events', true)) {
            return null;
        }

        if ($user !== null && ($email = $this->users->email($user)) !== null) {
            $properties['email'] = $email;
        }

        $properties = $this->metadata->enrich($properties);

        $engagementEvent = EngagementEvent::query()->create([
            'user_id' => $user ? $this->users->id($user) : null,
            'event' => $event,
            'properties' => $properties,
            'provider' => (string) config('engage.provider', 'brevo'),
            'status' => EngagementEvent::STATUS_PENDING,
        ]);

        $this->bus->dispatch(new TrackEventJob((int) $engagementEvent->id));

        return $engagementEvent;
    }
}
