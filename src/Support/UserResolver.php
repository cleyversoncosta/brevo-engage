<?php

declare(strict_types=1);

namespace Cleyverson\Engage\Support;

use DateTimeInterface;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Extracts common user fields without coupling the package to an application's User model.
 */
class UserResolver
{
    public function id(object $user): int|string|null
    {
        if ($user instanceof Authenticatable) {
            return $user->getAuthIdentifier();
        }

        return $this->value($user, 'id');
    }

    public function email(object $user): ?string
    {
        $email = $this->value($user, 'email');

        return is_string($email) && $email !== '' ? $email : null;
    }

    /**
     * @return array<string, mixed>
     */
    public function attributes(object $user, array $custom = []): array
    {
        $name = $this->stringValue($user, 'name');
        [$firstName, $lastName] = $this->splitName($name);

        $attributes = [
            'email' => $this->email($user),
            'first_name' => $this->stringValue($user, 'first_name') ?? $firstName,
            'last_name' => $this->stringValue($user, 'last_name') ?? $lastName,
            'name' => $name,
            'phone' => $this->stringValue($user, 'phone'),
            'created_at' => $this->dateValue($this->value($user, 'created_at')),
        ];

        return array_filter(array_merge($attributes, $custom), static fn (mixed $value): bool => $value !== null);
    }

    public function value(object $user, string $key): mixed
    {
        if (method_exists($user, 'getAttribute')) {
            return $user->getAttribute($key);
        }

        return $user->{$key} ?? null;
    }

    private function stringValue(object $user, string $key): ?string
    {
        $value = $this->value($user, $key);

        return is_string($value) && $value !== '' ? $value : null;
    }

    /**
     * @return array{0: string|null, 1: string|null}
     */
    private function splitName(?string $name): array
    {
        if ($name === null) {
            return [null, null];
        }

        $parts = preg_split('/\s+/', trim($name), 2) ?: [];

        return [$parts[0] ?? null, $parts[1] ?? null];
    }

    private function dateValue(mixed $value): ?string
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format(DateTimeInterface::ATOM);
        }

        return is_string($value) && $value !== '' ? $value : null;
    }
}
