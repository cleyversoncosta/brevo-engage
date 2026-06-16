<?php

declare(strict_types=1);

namespace Cleyverson\Engage\Jobs;

use Cleyverson\Engage\Contracts\EventProvider;
use Cleyverson\Engage\Models\EngagementEvent;
use Cleyverson\Engage\Support\EventMetadataEnricher;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class TrackEventJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(public readonly int $eventId)
    {
    }

    public function handle(EventProvider $provider): void
    {
        /** @var EngagementEvent $event */
        $event = EngagementEvent::query()->findOrFail($this->eventId);
        $metadata = app(EventMetadataEnricher::class);
        $properties = $metadata->enrich($event->properties ?? []);

        if ($properties !== ($event->properties ?? [])) {
            $event->forceFill(['properties' => $properties])->save();
        }

        try {
            $providerEventId = $provider->record($event);

            $event->forceFill([
                'provider_event_id' => $providerEventId,
                'status' => EngagementEvent::STATUS_PROCESSED,
                'processed_at' => now(),
            ])->save();
        } catch (Throwable $exception) {
            $event->forceFill([
                'status' => EngagementEvent::STATUS_FAILED,
                'processed_at' => now(),
            ])->save();

            throw $exception;
        }
    }
}
