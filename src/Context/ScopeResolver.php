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

use KonradMichalik\Outbound\Exception\MissingContext;
use Symfony\Component\HttpFoundation\Request;

/**
 * ScopeResolver.
 *
 * Multi-tenant applications implement this to give every request its own scope and
 * settings. The scope keeps circuit breaker, rate limit and token state apart when a
 * connection points to a different API per scope. Without a resolver the scope is null
 * and settings come from `outbound.settings`.
 *
 * @api
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 */
interface ScopeResolver
{
    public function resolveScope(Request $request): ?string;

    /**
     * @throws MissingContext when the scope has no such setting
     */
    public function setting(string $scope, string $key): mixed;
}
