<?php

declare(strict_types=1);

namespace Cleyverson\Engage\Services;

use Cleyverson\Engage\Jobs\SyncContactJob;
use Illuminate\Contracts\Bus\Dispatcher;

class ContactService
{
    public function __construct(private readonly Dispatcher $bus)
    {
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public function identify(object $user, array $attributes = []): void
    {

        if (! config('engage.sync_contacts', true)) {
            return;
        }

        $this->dispatch(new SyncContactJob('identify', $user, $attributes));
    }

    public function syncUser(object $user): void
    {
        if (! config('engage.sync_contacts', true)) {
            return;
        }

        $this->dispatch(new SyncContactJob('sync', $user));
    }

    public function deleteUser(object $user): void
    {
        $this->dispatch(new SyncContactJob('delete', $user));
    }

    public function addToList(string $list, object $user): void
    {
        $this->dispatch(new SyncContactJob('add_to_list', $user, list: $list));
    }

    public function removeFromList(string $list, object $user): void
    {
        $this->dispatch(new SyncContactJob('remove_from_list', $user, list: $list));
    }

    public function addTag(string $tag, object $user): void
    {
        $this->dispatch(new SyncContactJob('add_tag', $user, list: $tag));
    }

    public function removeTag(string $tag, object $user): void
    {
        $this->dispatch(new SyncContactJob('remove_tag', $user, list: $tag));
    }

    public function addToSegment(string $segment, object $user): void
    {
        $this->dispatch(new SyncContactJob('add_to_segment', $user, list: $segment));
    }

    public function removeFromSegment(string $segment, object $user): void
    {
        $this->dispatch(new SyncContactJob('remove_from_segment', $user, list: $segment));
    }

    private function dispatch(object $job): void
    {
        config('engage.queue', true)
            ? $this->bus->dispatch($job)
            : $this->bus->dispatchSync($job);
    }
}
