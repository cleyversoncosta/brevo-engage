<?php

declare(strict_types=1);

namespace Cleyverson\Engage\Contracts;

use Cleyverson\Engage\Models\EngagementEvent;

/**
 * Sends persisted engagement events to a marketing automation provider.
 */
interface EventProvider
{
    /**
     * Track the persisted event and return a provider event identifier when available.
     */
    public function record(EngagementEvent $event): ?string;
}
