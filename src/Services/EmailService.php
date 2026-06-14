<?php

declare(strict_types=1);

namespace Cleyverson\Engage\Services;

use Cleyverson\Engage\Jobs\SendTemplateEmailJob;
use Illuminate\Contracts\Bus\Dispatcher;
use InvalidArgumentException;

class EmailService
{
    public function __construct(private readonly Dispatcher $bus)
    {
    }

    /**
     * @param array<string, mixed> $params
     */
    public function sendTemplate(string $template, object $user, array $params = []): void
    {
        $providerTemplate = config("engage.templates.{$template}");

        if ($providerTemplate === null) {
            throw new InvalidArgumentException("Engage template [{$template}] is not mapped in config/engage.php.");
        }

        config('engage.queue', true)
            ? $this->bus->dispatch(new SendTemplateEmailJob($providerTemplate, $user, $params))
            : $this->bus->dispatchSync(new SendTemplateEmailJob($providerTemplate, $user, $params));
    }
}
