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

use KonradMichalik\Outbound\Attribute as Outbound;
use KonradMichalik\Outbound\Value\{Secret, Setting};

#[Outbound\Connection(baseUri: new Setting('crm.baseUri'), allowedHosts: ['crm.example.com'])]
#[Outbound\Auth\Bearer(token: new Secret('crm.token'))]
interface CrmApi {}
