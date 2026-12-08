<?php

declare(strict_types=1);

/*
 * This file is part of the "symfony-outbound-bundle" Symfony bundle.
 *
 * (c) 2026 Konrad Michalik <hej@konradmichalik.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

use ComposerUnused\ComposerUnused\Configuration\Configuration;
use ComposerUnused\ComposerUnused\Configuration\NamedFilter;

return static function (Configuration $config): Configuration {
    return $config
        // The bundle is booted by the framework and needs it at runtime, no class is referenced directly.
        ->addNamedFilter(NamedFilter::fromString('symfony/framework-bundle'))
        // Only the interface is installed for the cache adapters, no class is referenced directly.
        ->addNamedFilter(NamedFilter::fromString('psr/simple-cache'));
};
