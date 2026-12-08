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

namespace KonradMichalik\OutboundBundle\Context;

use KonradMichalik\Outbound\Context\ExecutionContext;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * KernelExecutionContext.
 *
 * A main request means a web request whose response waits for every call. Without one
 * (console, Messenger, a worker between requests) waiting is acceptable. The PHP SAPI
 * would call a FrankenPHP or RoadRunner worker web at any time.
 *
 * @internal
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 */
final readonly class KernelExecutionContext implements ExecutionContext
{
    public function __construct(
        private RequestStack $requests,
        private bool $debug,
    ) {}

    public function isWeb(): bool
    {
        return $this->requests->getMainRequest() instanceof \Symfony\Component\HttpFoundation\Request;
    }

    public function isDevelopment(): bool
    {
        return $this->debug;
    }
}
