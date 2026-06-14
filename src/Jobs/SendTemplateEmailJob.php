<?php

declare(strict_types=1);

namespace Cleyverson\Engage\Jobs;

use Cleyverson\Engage\Contracts\EmailProvider;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendTemplateEmailJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    /**
     * @param array<string, mixed> $params
     */
    public function __construct(
        public readonly int|string $template,
        public readonly object $user,
        public readonly array $params = [],
    ) {
    }

    public function handle(EmailProvider $provider): void
    {
        $provider->sendTemplate($this->template, $this->user, $this->params);
    }
}
