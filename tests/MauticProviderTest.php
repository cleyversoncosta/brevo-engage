<?php

declare(strict_types=1);

namespace Cleyverson\Engage\Tests;

use Cleyverson\Engage\Contracts\ContactProvider;
use Cleyverson\Engage\Contracts\EngagementProvider;
use Cleyverson\Engage\Contracts\EventProvider;
use Cleyverson\Engage\Models\EngagementEvent;
use Cleyverson\Engage\Providers\Mautic\MauticClient;
use Cleyverson\Engage\Providers\Mautic\MauticProvider;
use Cleyverson\Engage\Support\UserResolver;
use Mockery;

class MauticProviderTest extends TestCase
{
    public function test_identify_creates_or_updates_contact_with_mapped_fields_and_attributes(): void
    {
        $client = Mockery::mock(MauticClient::class);
        $client->shouldReceive('ensureContact')
            ->once()
            ->with('jane@example.com', Mockery::on(
                fn (array $payload): bool => ($payload['firstname'] ?? null) === 'Jane'
                    && ($payload['lastname'] ?? null) === 'Doe'
                    && ($payload['email'] ?? null) === 'jane@example.com'
                    && ($payload['phone'] ?? null) === '+15555550123'
                    && ($payload['project'] ?? null) === 'WalletUP'
                    && ($payload['language'] ?? null) === 'en'
            ))
            ->andReturn(42);

        $provider = new MauticProvider($client, new UserResolver());

        $provider->identify(new FakeUser(), [
            'project' => 'WalletUP',
            'language' => 'en',
        ]);
    }

    public function test_add_tag_ensures_contact_and_assigns_tag(): void
    {
        $client = Mockery::mock(MauticClient::class);
        $client->shouldReceive('ensureContact')->once()->with('jane@example.com')->andReturn(42);
        $client->shouldReceive('addTagToContact')->once()->with(42, 'premium');

        (new MauticProvider($client, new UserResolver()))->addTag('premium', new FakeUser());
    }

    public function test_remove_tag_ensures_contact_and_removes_tag(): void
    {
        $client = Mockery::mock(MauticClient::class);
        $client->shouldReceive('ensureContact')->once()->with('jane@example.com')->andReturn(42);
        $client->shouldReceive('removeTagFromContact')->once()->with(42, 'premium');

        (new MauticProvider($client, new UserResolver()))->removeTag('premium', new FakeUser());
    }

    public function test_add_to_segment_ensures_contact_and_assigns_segment(): void
    {
        $client = Mockery::mock(MauticClient::class);
        $client->shouldReceive('ensureContact')->once()->with('jane@example.com')->andReturn(42);
        $client->shouldReceive('addContactToSegment')->once()->with(42, 'WalletUP');

        (new MauticProvider($client, new UserResolver()))->addToSegment('WalletUP', new FakeUser());
    }

    public function test_remove_from_segment_ensures_contact_and_removes_segment(): void
    {
        $client = Mockery::mock(MauticClient::class);
        $client->shouldReceive('ensureContact')->once()->with('jane@example.com')->andReturn(42);
        $client->shouldReceive('removeContactFromSegment')->once()->with(42, 'WalletUP');

        (new MauticProvider($client, new UserResolver()))->removeFromSegment('WalletUP', new FakeUser());
    }

    public function test_mautic_records_persisted_events_without_native_delivery(): void
    {
        $event = EngagementEvent::query()->create([
            'event' => 'login',
            'provider' => 'mautic',
            'status' => EngagementEvent::STATUS_PENDING,
        ]);

        $provider = new MauticProvider(Mockery::mock(MauticClient::class), new UserResolver());

        self::assertNull($provider->record($event));
    }

    public function test_provider_resolution_uses_mautic_when_configured(): void
    {
        config()->set('engage.provider', 'mautic');

        self::assertInstanceOf(MauticProvider::class, app(ContactProvider::class));
        self::assertInstanceOf(MauticProvider::class, app(EventProvider::class));
        self::assertInstanceOf(MauticProvider::class, app(EngagementProvider::class));
    }
}
