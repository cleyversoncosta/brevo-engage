<?php

declare(strict_types=1);

namespace Cleyverson\Engage\Contracts;

/**
 * Provider-agnostic engagement operations exposed by adapters.
 */
interface EngagementProvider
{
    /**
     * @param array<string, mixed> $attributes
     */
    public function identify($user, array $attributes = []): void;

    /**
     * @param array<string, mixed> $properties
     */
    public function track(string $event, $user, array $properties = []): void;

    public function addTag(string $tag, $user): void;

    public function removeTag(string $tag, $user): void;

    public function addToSegment(string $segment, $user): void;

    public function removeFromSegment(string $segment, $user): void;
}
