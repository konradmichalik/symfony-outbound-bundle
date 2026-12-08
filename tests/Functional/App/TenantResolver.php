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

namespace KonradMichalik\OutboundBundle\Tests\Functional\App;

use KonradMichalik\OutboundBundle\Context\ScopeResolver;
use Symfony\Component\HttpFoundation\Request;

final class TenantResolver implements ScopeResolver
{
    public function resolveScope(Request $request): ?string
    {
        return $request->headers->get('X-Tenant');
    }

    public function setting(string $scope, string $key): mixed
    {
        return match ($key) {
            'crm.baseUri' => 'https://crm.example.com/'.$scope,
            default => 'env:OUTBOUND_TEST_CRM_TOKEN',
        };
    }
}
