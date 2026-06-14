<?php

declare(strict_types=1);

namespace Cleyverson\Engage\Contracts;

/**
 * Sends contact mutations to a marketing automation provider.
 */
interface ContactProvider
{
    /**
     * Create or update a provider contact for the given application user.
     *
     * @param array<string, mixed> $attributes
     */
    public function identify(object $user, array $attributes = []): void;

    /**
     * Synchronize the provider contact using only mapped user fields.
     */
    public function syncUser(object $user): void;

    /**
     * Delete or unsubscribe a provider contact for the given application user.
     */
    public function deleteUser(object $user): void;

    /**
     * Add the provider contact to a logical list.
     */
    public function addToList(string $list, object $user): void;

    /**
     * Remove the provider contact from a logical list.
     */
    public function removeFromList(string $list, object $user): void;
}
