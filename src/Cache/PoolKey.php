<?php

declare(strict_types=1);

/*
 * This file is part of the "symfony-outbound-bundle" Symfony bundle.
 *
 * (c) Konrad Michalik <hej@konradmichalik.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace KonradMichalik\OutboundBundle\Cache;

use function array_map;
use function hash;
use function preg_replace;

/**
 * PoolKey.
 *
 * PSR-6 reserves {}()/\@: in keys and tags.
 *
 * Keys are hashed and get a letter prefix: Symfony's tag aware pool casts keys that look like
 * numbers ("701e66...") and PHP 8.5 warns about it. Tags keep their name with the reserved
 * characters replaced by "_", so "contact:42" and "contact/42" share a tag. That only
 * over-invalidates.
 *
 * @internal
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 */
final class PoolKey
{
    public static function key(string $key): string
    {
        return 'o'.hash('xxh128', $key);
    }

    public static function tag(string $tag): string
    {
        return preg_replace('/[{}()\/\\\\@:]/', '_', $tag) ?? $tag;
    }

    /**
     * @param list<string> $tags
     *
     * @return list<string>
     */
    public static function tags(array $tags): array
    {
        return array_map(self::tag(...), $tags);
    }
}
