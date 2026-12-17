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

namespace KonradMichalik\OutboundBundle\Tests\Functional\App\Api;

use KonradMichalik\Outbound\Attribute\{Connection, Get, RateLimit};

#[Connection(baseUri: 'https://limited.example.com', allowedHosts: ['limited.example.com'])]
#[RateLimit(limit: 1, per: '1 hour')]
interface LimitedApi
{
    #[Get('/ping')]
    public function ping(): string;
}
