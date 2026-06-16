<?php

declare(strict_types=1);

namespace Cleyverson\Engage;

use Cleyverson\Engage\Contracts\ContactProvider;
use Cleyverson\Engage\Contracts\EmailProvider;
use Cleyverson\Engage\Contracts\EngagementProvider;
use Cleyverson\Engage\Contracts\EventProvider;
use Cleyverson\Engage\Providers\Brevo\BrevoContactProvider;
use Cleyverson\Engage\Providers\Brevo\BrevoEmailProvider;
use Cleyverson\Engage\Providers\Brevo\BrevoEventProvider;
use Cleyverson\Engage\Providers\Mautic\MauticProvider;
use Cleyverson\Engage\Services\ContactService;
use Cleyverson\Engage\Services\EmailService;
use Cleyverson\Engage\Services\EventService;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;

class EngageServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/config/engage.php', 'engage');

        $this->app->singleton(ContactProvider::class, fn () => match ($this->provider()) {
            'brevo' => $this->app->make(BrevoContactProvider::class),
            'mautic' => $this->app->make(MauticProvider::class),
            default => throw new InvalidArgumentException("Unsupported Engage provider [{$this->provider()}]."),
        });

        $this->app->singleton(EventProvider::class, fn () => match ($this->provider()) {
            'brevo' => $this->app->make(BrevoEventProvider::class),
            'mautic' => $this->app->make(MauticProvider::class),
            default => throw new InvalidArgumentException("Unsupported Engage provider [{$this->provider()}]."),
        });

        $this->app->singleton(EngagementProvider::class, fn () => match ($this->provider()) {
            'brevo' => $this->app->make(BrevoContactProvider::class),
            'mautic' => $this->app->make(MauticProvider::class),
            default => throw new InvalidArgumentException("Unsupported Engage provider [{$this->provider()}]."),
        });

        $this->app->singleton(EmailProvider::class, fn () => match ($this->provider()) {
            'brevo' => $this->app->make(BrevoEmailProvider::class),
            default => throw new InvalidArgumentException("Unsupported Engage provider [{$this->provider()}]."),
        });

        $this->app->singleton('engage', fn ($app) => new EngageManager(
            $app->make(ContactService::class),
            $app->make(EventService::class),
            $app->make(EmailService::class),
        ));
    }

    public function boot(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->publishes([
            __DIR__ . '/config/engage.php' => config_path('engage.php'),
        ], 'engage-config');

        $this->publishes([
            __DIR__ . '/../database/migrations/2026_06_14_000000_create_engagement_events_table.php' => database_path('migrations/2026_06_14_000000_create_engagement_events_table.php'),
        ], 'engage-migrations');
    }

    private function provider(): string
    {
        return strtolower((string) config('engage.provider', 'brevo'));
    }
}
