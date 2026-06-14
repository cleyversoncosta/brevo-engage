<?php

declare(strict_types=1);

namespace Cleyverson\Engage\Tests;

use Carbon\CarbonImmutable;

class FakeUser
{
    public function __construct(
        public string $id = '8f5d5a96-6c7f-4b5f-9b6b-5f873f050bb5',
        public string $email = 'jane@example.com',
        public string $name = 'Jane Doe',
        public ?string $first_name = null,
        public ?string $last_name = null,
        public ?string $phone = '+15555550123',
        public CarbonImmutable $created_at = new CarbonImmutable('2026-01-01 10:00:00'),
    ) {
    }
}
