<?php

declare(strict_types=1);

namespace Cleyverson\Engage\Contracts;

/**
 * Sends contact mutations to a marketing automation provider.
 */
interface ContactProvider extends EngagementProvider
{
    /**
     * Create or update a provider contact for the given application user.
     *
     * @param array<string, mixed> $attributes
     */
    public function identify($user, array $attributes = []): void;

    /**
     * Synchronize the provider contact using only mapped user fields.
     */
    public function syncUser($user): void;

    /**
     * Delete or unsubscribe a provider contact for the given application user.
     */
    public function deleteUser($user): void;

    /**
     * Add the provider contact to a logical list.
     */
    public function addToList(string $list, $user): void;

    /**
     * Remove the provider contact from a logical list.
     */
    public function removeFromList(string $list, $user): void;
}
