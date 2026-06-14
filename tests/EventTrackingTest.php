<?php

declare(strict_types=1);

namespace Cleyverson\Engage\Tests;

use Cleyverson\Engage\Contracts\EventProvider;
use Cleyverson\Engage\Facades\Engage;
use Cleyverson\Engage\Jobs\SyncContactJob;
use Cleyverson\Engage\Jobs\TrackEventJob;
use Cleyverson\Engage\Models\EngagementEvent;
use Cleyverson\Engage\Providers\Brevo\BrevoContactGateway;
use Cleyverson\Engage\Providers\Brevo\BrevoEventProvider;
use Cleyverson\Engage\Support\UserResolver;
use Exception;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Psr7\Response;
use Illuminate\Support\Facades\Bus;
use Mockery;

class EventTrackingTest extends TestCase
{
    public function test_track_persists_event_before_queueing_delivery(): void
    {
        Bus::fake();

        $event = Engage::track('course_completed', new FakeUser(), [
            'course_id' => 123,
            'course_name' => 'Laravel Fundamentals',
        ]);

        self::assertInstanceOf(EngagementEvent::class, $event);
        $this->assertDatabaseHas('engagement_events', [
            'id' => $event->id,
            'user_id' => '8f5d5a96-6c7f-4b5f-9b6b-5f873f050bb5',
            'event' => 'course_completed',
            'provider' => 'brevo',
            'status' => EngagementEvent::STATUS_PENDING,
        ]);
        Bus::assertDispatched(SyncContactJob::class, fn (SyncContactJob $job): bool => $job->action === 'identify');
        Bus::assertDispatched(TrackEventJob::class, fn (TrackEventJob $job): bool => $job->eventId === $event->id);
    }

    public function test_track_supports_anonymous_events(): void
    {
        Bus::fake();

        $event = Engage::track('login');

        self::assertNull($event->user_id);
        $this->assertDatabaseHas('engagement_events', [
            'id' => $event->id,
            'event' => 'login',
        ]);
        Bus::assertNotDispatched(SyncContactJob::class);
    }

    public function test_track_adds_project_metadata_without_custom_properties(): void
    {
        Bus::fake();
        config()->set('engage.project', 'walletup');
        config()->set('engage.environment', 'production');

        $event = Engage::track('login');

        self::assertSame('walletup', $event->properties['project']);
        self::assertSame('production', $event->properties['environment']);
    }

    public function test_track_merges_project_metadata_with_custom_properties(): void
    {
        Bus::fake();
        config()->set('engage.project', 'walletup');
        config()->set('engage.environment', 'production');

        $event = Engage::track('expense_created', new FakeUser(), [
            'amount' => 25.99,
        ]);

        self::assertSame(25.99, $event->properties['amount']);
        self::assertSame('walletup', $event->properties['project']);
        self::assertSame('production', $event->properties['environment']);
    }

    public function test_automatic_metadata_overrides_manual_project_properties(): void
    {
        Bus::fake();
        config()->set('engage.project', 'walletup');
        config()->set('engage.environment', 'production');

        $event = Engage::track('login', new FakeUser(), [
            'project' => 'manual-value',
            'environment' => 'local',
        ]);

        self::assertSame('walletup', $event->properties['project']);
        self::assertSame('production', $event->properties['environment']);
    }

    public function test_multiple_projects_use_their_configured_metadata(): void
    {
        Bus::fake();

        config()->set('engage.project', 'walletup');
        config()->set('engage.environment', 'production');
        $walletEvent = Engage::track('login');

        config()->set('engage.project', 'coursehive');
        config()->set('engage.environment', 'staging');
        $courseHiveEvent = Engage::track('login');

        self::assertSame('walletup', $walletEvent->properties['project']);
        self::assertSame('production', $walletEvent->properties['environment']);
        self::assertSame('coursehive', $courseHiveEvent->properties['project']);
        self::assertSame('staging', $courseHiveEvent->properties['environment']);
    }

    public function test_track_event_job_marks_event_processed(): void
    {
        $event = EngagementEvent::query()->create([
            'event' => 'login',
            'provider' => 'brevo',
            'status' => EngagementEvent::STATUS_PENDING,
        ]);

        $provider = Mockery::mock(EventProvider::class);
        $provider->shouldReceive('track')
            ->once()
            ->with(Mockery::type(EngagementEvent::class))
            ->andReturn('evt_123');

        (new TrackEventJob((int) $event->id))->handle($provider);

        $event->refresh();

        self::assertSame(EngagementEvent::STATUS_PROCESSED, $event->status);
        self::assertSame('evt_123', $event->provider_event_id);
        self::assertNotNull($event->processed_at);
    }

    public function test_track_event_job_enriches_existing_event_properties_before_provider_delivery(): void
    {
        config()->set('engage.project', 'walletup');
        config()->set('engage.environment', 'production');

        $event = EngagementEvent::query()->create([
            'event' => 'legacy_login',
            'properties' => ['source' => 'legacy'],
            'provider' => 'brevo',
            'status' => EngagementEvent::STATUS_PENDING,
        ]);

        $provider = Mockery::mock(EventProvider::class);
        $provider->shouldReceive('track')
            ->once()
            ->with(Mockery::on(
                fn (EngagementEvent $tracked): bool => ($tracked->properties['source'] ?? null) === 'legacy'
                    && ($tracked->properties['project'] ?? null) === 'walletup'
                    && ($tracked->properties['environment'] ?? null) === 'production'
            ))
            ->andReturn('evt_123');

        (new TrackEventJob((int) $event->id))->handle($provider);

        $event->refresh();

        self::assertSame('walletup', $event->properties['project']);
        self::assertSame('production', $event->properties['environment']);
    }

    public function test_brevo_event_provider_posts_to_events_api_when_sdk_method_is_missing(): void
    {
        config()->set('brevo.api_key', 'test-api-key');
        config()->set('engage.project', 'walletup');
        config()->set('engage.environment', 'production');
        app()->instance('brevo', new \stdClass());

        $event = EngagementEvent::query()->create([
            'user_id' => '8f5d5a96-6c7f-4b5f-9b6b-5f873f050bb5',
            'event' => 'course_completed',
            'properties' => [
                'course_id' => 123,
                'email' => 'jane@example.com',
            ],
            'provider' => 'brevo',
            'status' => EngagementEvent::STATUS_PENDING,
        ]);

        $http = Mockery::mock(ClientInterface::class);
        $http->shouldReceive('request')
            ->once()
            ->with('POST', 'https://api.brevo.com/v3/events', Mockery::on(
                fn (array $options): bool => ($options['headers']['api-key'] ?? null) === 'test-api-key'
                    && ($options['json']['event_name'] ?? null) === 'course_completed'
                    && ($options['json']['identifiers']['email_id'] ?? null) === 'jane@example.com'
                    && ! isset($options['json']['identifiers']['ext_id'])
                    && ($options['json']['event_properties']['course_id'] ?? null) === 123
                    && array_key_exists('project', $options['json']['event_properties'])
                    && array_key_exists('environment', $options['json']['event_properties'])
                    && ! isset($options['json']['event_properties']['email'])
            ))
            ->andReturn(new Response(204));

        $contactsApi = new FakeBrevoContactsApi(['jane@example.com']);
        app()->instance('brevo', new FakeBrevoClient($contactsApi));

        $provider = new BrevoEventProvider(new BrevoContactGateway(new UserResolver()), $http);

        self::assertNull($provider->track($event));
        self::assertSame(0, $contactsApi->createCount);
    }

    public function test_brevo_event_provider_creates_missing_contact_by_email_before_tracking(): void
    {
        config()->set('brevo.api_key', 'test-api-key');

        $event = EngagementEvent::query()->create([
            'user_id' => '8f5d5a96-6c7f-4b5f-9b6b-5f873f050bb5',
            'event' => 'login',
            'properties' => ['email' => 'jane@example.com'],
            'provider' => 'brevo',
            'status' => EngagementEvent::STATUS_PENDING,
        ]);

        $contactsApi = new FakeBrevoContactsApi();
        app()->instance('brevo', new FakeBrevoClient($contactsApi));

        $http = Mockery::mock(ClientInterface::class);
        $http->shouldReceive('request')
            ->once()
            ->with('POST', 'https://api.brevo.com/v3/events', Mockery::on(
                fn (array $options): bool => ($options['json']['identifiers']['email_id'] ?? null) === 'jane@example.com'
                    && ! isset($options['json']['identifiers']['ext_id'])
            ))
            ->andReturn(new Response(204));

        $provider = new BrevoEventProvider(new BrevoContactGateway(new UserResolver()), $http);

        $provider->track($event);

        self::assertSame(1, $contactsApi->createCount);
        self::assertTrue($contactsApi->hasContact('jane@example.com'));
    }

    public function test_multiple_events_for_same_user_do_not_create_duplicate_brevo_contacts(): void
    {
        config()->set('brevo.api_key', 'test-api-key');

        $events = [
            EngagementEvent::query()->create([
                'user_id' => '8f5d5a96-6c7f-4b5f-9b6b-5f873f050bb5',
                'event' => 'login',
                'properties' => ['email' => 'jane@example.com'],
                'provider' => 'brevo',
                'status' => EngagementEvent::STATUS_PENDING,
            ]),
            EngagementEvent::query()->create([
                'user_id' => '8f5d5a96-6c7f-4b5f-9b6b-5f873f050bb5',
                'event' => 'course_completed',
                'properties' => ['email' => 'jane@example.com'],
                'provider' => 'brevo',
                'status' => EngagementEvent::STATUS_PENDING,
            ]),
        ];

        $contactsApi = new FakeBrevoContactsApi();
        app()->instance('brevo', new FakeBrevoClient($contactsApi));

        $http = Mockery::mock(ClientInterface::class);
        $http->shouldReceive('request')
            ->twice()
            ->andReturn(new Response(204));

        $provider = new BrevoEventProvider(new BrevoContactGateway(new UserResolver()), $http);

        foreach ($events as $event) {
            $provider->track($event);
        }

        self::assertSame(1, $contactsApi->createCount);
    }

    public function test_track_event_job_processes_queue_without_using_internal_user_id_as_brevo_identifier(): void
    {
        config()->set('brevo.api_key', 'test-api-key');

        $event = EngagementEvent::query()->create([
            'user_id' => '8f5d5a96-6c7f-4b5f-9b6b-5f873f050bb5',
            'event' => 'login',
            'properties' => ['email' => 'jane@example.com'],
            'provider' => 'brevo',
            'status' => EngagementEvent::STATUS_PENDING,
        ]);

        $contactsApi = new FakeBrevoContactsApi(['jane@example.com']);
        app()->instance('brevo', new FakeBrevoClient($contactsApi));

        $http = Mockery::mock(ClientInterface::class);
        $http->shouldReceive('request')
            ->once()
            ->with('POST', 'https://api.brevo.com/v3/events', Mockery::on(
                fn (array $options): bool => ($options['json']['identifiers']['email_id'] ?? null) === 'jane@example.com'
                    && ! isset($options['json']['identifiers']['ext_id'])
            ))
            ->andReturn(new Response(204));

        $provider = new BrevoEventProvider(new BrevoContactGateway(new UserResolver()), $http);

        (new TrackEventJob((int) $event->id))->handle($provider);

        $event->refresh();

        self::assertSame(EngagementEvent::STATUS_PROCESSED, $event->status);
        self::assertSame(0, $contactsApi->createCount);
    }

    public function test_track_persists_user_email_for_queued_brevo_event_delivery(): void
    {
        Bus::fake();

        $event = Engage::track('login', new FakeUser(
            id: '05fdecfa-0287-466a-b4d4-28a5c1ed2c57',
            email: 'cleyversoncosta@gmail.com',
        ));

        self::assertSame('05fdecfa-0287-466a-b4d4-28a5c1ed2c57', $event->user_id);
        self::assertSame('cleyversoncosta@gmail.com', $event->properties['email']);
    }
}

class FakeBrevoClient
{
    public function __construct(private readonly FakeBrevoContactsApi $contactsApi)
    {
    }

    public function contactsApi(): FakeBrevoContactsApi
    {
        return $this->contactsApi;
    }
}

class FakeBrevoContactsApi
{
    public int $createCount = 0;

    /**
     * @param array<int, string> $emails
     */
    public function __construct(private array $emails = [])
    {
    }

    public function getContactInfo(string $email): object
    {
        if (! $this->hasContact($email)) {
            throw new Exception('Contact not found.');
        }

        return (object) ['email' => $email];
    }

    public function updateContact(string $email, object $payload): void
    {
        if (! $this->hasContact($email)) {
            throw new Exception('Contact not found.');
        }
    }

    public function createContact(object $payload): void
    {
        $email = method_exists($payload, 'getEmail') ? $payload->getEmail() : null;

        if (is_string($email) && ! $this->hasContact($email)) {
            $this->emails[] = $email;
            $this->createCount++;
        }
    }

    public function hasContact(string $email): bool
    {
        return in_array($email, $this->emails, true);
    }
}
