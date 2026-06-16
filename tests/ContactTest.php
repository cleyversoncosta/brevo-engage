<?php

declare(strict_types=1);

namespace Cleyverson\Engage\Tests;

use Cleyverson\Engage\Contracts\ContactProvider;
use Cleyverson\Engage\Facades\Engage;
use Cleyverson\Engage\Jobs\SyncContactJob;
use Illuminate\Support\Facades\Bus;
use Mockery;

class ContactTest extends TestCase
{
    public function test_identify_queues_contact_sync_with_custom_attributes(): void
    {
        Bus::fake();

        $user = new FakeUser();

        Engage::identify($user, [
            'plan' => 'premium',
            'country' => 'ES',
            'language' => 'es',
        ]);

        Bus::assertDispatched(SyncContactJob::class, fn (SyncContactJob $job): bool => $job->action === 'identify'
            && $job->user === $user
            && $job->attributes['plan'] === 'premium');
    }

    public function test_contact_job_calls_provider_contract_only(): void
    {
        $user = new FakeUser();
        $provider = Mockery::mock(ContactProvider::class);
        $provider->shouldReceive('identify')
            ->once()
            ->with($user, ['plan' => 'premium']);

        (new SyncContactJob('identify', $user, ['plan' => 'premium']))->handle($provider);
    }

    public function test_add_and_remove_list_operations_are_queued(): void
    {
        Bus::fake();

        $user = new FakeUser();

        Engage::addToList('premium-users', $user);
        Engage::removeFromList('premium-users', $user);

        Bus::assertDispatched(SyncContactJob::class, fn (SyncContactJob $job): bool => $job->action === 'add_to_list'
            && $job->list === 'premium-users');
        Bus::assertDispatched(SyncContactJob::class, fn (SyncContactJob $job): bool => $job->action === 'remove_from_list'
            && $job->list === 'premium-users');
    }

    public function test_tag_and_segment_operations_are_queued(): void
    {
        Bus::fake();

        $user = new FakeUser();

        Engage::addTag('premium', $user);
        Engage::removeTag('premium', $user);
        Engage::addToSegment('WalletUP', $user);
        Engage::removeFromSegment('WalletUP', $user);

        Bus::assertDispatched(SyncContactJob::class, fn (SyncContactJob $job): bool => $job->action === 'add_tag'
            && $job->list === 'premium');
        Bus::assertDispatched(SyncContactJob::class, fn (SyncContactJob $job): bool => $job->action === 'remove_tag'
            && $job->list === 'premium');
        Bus::assertDispatched(SyncContactJob::class, fn (SyncContactJob $job): bool => $job->action === 'add_to_segment'
            && $job->list === 'WalletUP');
        Bus::assertDispatched(SyncContactJob::class, fn (SyncContactJob $job): bool => $job->action === 'remove_from_segment'
            && $job->list === 'WalletUP');
    }
}
