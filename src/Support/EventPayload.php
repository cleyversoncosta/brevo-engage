<?php

declare(strict_types=1);

namespace Cleyverson\Engage\Support;

/**
 * Neutral event payload passed from the package to provider adapters.
 */
final readonly class EventPayload
{
    /**
     * @param array<string, mixed> $properties
     * @param array<string, mixed> $user
     */
    public function __construct(
        public string $event,
        public ?string $userId,
        public array $properties = [],
        public array $user = [],
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'event' => $this->event,
            'user_id' => $this->userId,
            'properties' => $this->properties,
            'user' => $this->user,
        ];
    }
}
