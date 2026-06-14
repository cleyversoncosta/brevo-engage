<?php

declare(strict_types=1);

namespace Cleyverson\Engage\Contracts;

/**
 * Sends transactional template emails through a marketing automation provider.
 */
interface EmailProvider
{
    /**
     * Send a provider template email and return a provider message identifier when available.
     *
     * @param array<string, mixed> $params
     */
    public function sendTemplate(int|string $template, object $user, array $params = []): ?string;
}
