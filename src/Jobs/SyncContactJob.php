<?php

declare(strict_types=1);

namespace Cleyverson\Engage\Jobs;

use Cleyverson\Engage\Contracts\ContactProvider;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SyncContactJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    /**
     * @param array<string, mixed> $attributes
     */
    public function __construct(
        public readonly string $action,
        public readonly object $user,
        public readonly array $attributes = [],
        public readonly ?string $list = null,
    ) {
    }

    public function handle(ContactProvider $provider): void
    {
        match ($this->action) {
            'identify' => $provider->identify($this->user, $this->attributes),
            'sync' => $provider->syncUser($this->user),
            'delete' => $provider->deleteUser($this->user),
            'add_to_list' => $provider->addToList((string) $this->list, $this->user),
            'remove_from_list' => $provider->removeFromList((string) $this->list, $this->user),
            'add_tag' => $provider->addTag((string) $this->list, $this->user),
            'remove_tag' => $provider->removeTag((string) $this->list, $this->user),
            'add_to_segment' => $provider->addToSegment((string) $this->list, $this->user),
            'remove_from_segment' => $provider->removeFromSegment((string) $this->list, $this->user),
            default => throw new \InvalidArgumentException("Unsupported contact action [{$this->action}]."),
        };
    }
}
