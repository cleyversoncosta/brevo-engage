<?php

declare(strict_types=1);

namespace Cleyverson\Engage\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string|null $user_id
 * @property string $event
 * @property array<string, mixed>|null $properties
 * @property string $provider
 * @property string|null $provider_event_id
 * @property string $status
 */
class EngagementEvent extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_PROCESSED = 'processed';

    public const STATUS_FAILED = 'failed';

    protected $fillable = [
        'user_id',
        'event',
        'properties',
        'provider',
        'provider_event_id',
        'status',
        'processed_at',
    ];

    protected $casts = [
        'properties' => 'array',
        'processed_at' => 'datetime',
    ];
}
