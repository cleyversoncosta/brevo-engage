<?php

declare(strict_types=1);

namespace Cleyverson\Engage\Facades;

use Cleyverson\Engage\Models\EngagementEvent;
use Illuminate\Support\Facades\Facade;

/**
 * @method static void identify(object $user, array $attributes = [])
 * @method static void syncUser(object $user)
 * @method static void deleteUser(object $user)
 * @method static void addToList(string $list, object $user)
 * @method static void removeFromList(string $list, object $user)
 * @method static void addTag(string $tag, object $user)
 * @method static void removeTag(string $tag, object $user)
 * @method static void addToSegment(string $segment, object $user)
 * @method static void removeFromSegment(string $segment, object $user)
 * @method static EngagementEvent|null track(string $event, ?object $user = null, array $properties = [])
 * @method static void sendTemplate(string $template, object $user, array $params = [])
 *
 * @see \Cleyverson\Engage\EngageManager
 */
class Engage extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'engage';
    }
}
