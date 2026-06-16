<?php

declare(strict_types=1);

namespace Cleyverson\Engage;

use Cleyverson\Engage\Models\EngagementEvent;
use Cleyverson\Engage\Services\ContactService;
use Cleyverson\Engage\Services\EmailService;
use Cleyverson\Engage\Services\EventService;

class EngageManager
{
    public function __construct(
        private readonly ContactService $contacts,
        private readonly EventService $events,
        private readonly EmailService $emails,
    ) {
    }

    /**
     * Identify and synchronize a user with the configured provider.
     *
     * @param array<string, mixed> $attributes
     */
    public function identify(object $user, array $attributes = []): void
    {
        $this->contacts->identify($user, $attributes);
    }

    public function syncUser(object $user): void
    {
        $this->contacts->syncUser($user);
    }

    public function deleteUser(object $user): void
    {
        $this->contacts->deleteUser($user);
    }

    public function addToList(string $list, object $user): void
    {
        $this->contacts->addToList($list, $user);
    }

    public function removeFromList(string $list, object $user): void
    {
        $this->contacts->removeFromList($list, $user);
    }

    public function addTag(string $tag, object $user): void
    {
        $this->contacts->addTag($tag, $user);
    }

    public function removeTag(string $tag, object $user): void
    {
        $this->contacts->removeTag($tag, $user);
    }

    public function addToSegment(string $segment, object $user): void
    {
        $this->contacts->addToSegment($segment, $user);
    }

    public function removeFromSegment(string $segment, object $user): void
    {
        $this->contacts->removeFromSegment($segment, $user);
    }

    /**
     * @param array<string, mixed> $properties
     */
    public function track(string $event, ?object $user = null, array $properties = []): ?EngagementEvent
    {
        if ($user !== null) {
            $this->identify($user);
        }

        return $this->events->track($event, $user, $properties);
    }

    /**
     * @param array<string, mixed> $params
     */
    public function sendTemplate(string $template, object $user, array $params = []): void
    {
        $this->emails->sendTemplate($template, $user, $params);
    }
}
