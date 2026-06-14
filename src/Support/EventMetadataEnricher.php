<?php

declare(strict_types=1);

namespace Cleyverson\Engage\Support;

class EventMetadataEnricher
{
    /**
     * @param array<string, mixed> $properties
     * @return array<string, mixed>
     */
    public function enrich(array $properties): array
    {
        return array_merge($properties, $this->metadata());
    }

    /**
     * @return array<string, mixed>
     */
    public function metadata(): array
    {
        return array_filter([
            'project' => config('engage.project'),
            'environment' => config('engage.environment'),
        ], static fn (mixed $value): bool => $value !== null && $value !== '');
    }
}
