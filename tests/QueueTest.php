<?php

declare(strict_types=1);

namespace Cleyverson\Engage\Tests;

use Cleyverson\Engage\Facades\Engage;
use Cleyverson\Engage\Jobs\SendTemplateEmailJob;
use Cleyverson\Engage\Jobs\SyncContactJob;
use Cleyverson\Engage\Jobs\TrackEventJob;
use Illuminate\Support\Facades\Bus;

class QueueTest extends TestCase
{
    public function test_provider_communication_is_queued(): void
    {
        Bus::fake();
        config()->set('engage.templates.welcome', 12);

        $user = new FakeUser();

        Engage::identify($user);
        Engage::track('subscription_started', $user);
        Engage::sendTemplate('welcome', $user);

        Bus::assertDispatched(SyncContactJob::class);
        Bus::assertDispatched(TrackEventJob::class);
        Bus::assertDispatched(SendTemplateEmailJob::class);
    }
}
