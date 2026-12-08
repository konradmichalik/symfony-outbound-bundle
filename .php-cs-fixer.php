<?php

declare(strict_types=1);

/*
 * This file is part of the "symfony-outbound-bundle" Composer package.
 *
 * (c) Konrad Michalik <hej@konradmichalik.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

use KonradMichalik\PhpCsFixerPreset\Config;
use KonradMichalik\PhpCsFixerPreset\Rules\Header;
use KonradMichalik\PhpCsFixerPreset\Rules\Set\RuleSet;
use Symfony\Component\Finder\Finder;

return Config::create()
    ->withRule(
        Header::fromComposer(),
    )
    // assertEquals is deliberate where objects are compared by value, assertSame would fail on a different instance.
    ->withRule(
        RuleSet::fromArray(['php_unit_strict' => false]),
    )
    ->withFinder(static fn (Finder $finder) => $finder->in(__DIR__))
;
