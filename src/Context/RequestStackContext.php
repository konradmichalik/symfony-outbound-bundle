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

use KonradMichalik\Outbound\Context\{CallContext, ScopeRunner};
use KonradMichalik\Outbound\Exception\MissingContext;
use Psr\Container\ContainerInterface;
use Symfony\Component\HttpFoundation\{Request, RequestStack};
use Symfony\Contracts\Service\ResetInterface;

use function assert;
use function sprintf;
use function str_replace;

/**
 * RequestStackContext.
 *
 * The call context of the current request. Outside a request a scope is selected
 * explicitly with runInScope(), e.g. in a command or a Messenger handler.
 *
 * @api
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 */
final class RequestStackContext implements CallContext, ScopeRunner, ResetInterface
{
    private ?string $scoped = null;
    private ?Request $resolvedFor = null;
    private ?string $resolvedScope = null;

    public function __construct(
        private readonly RequestStack $requests,
        private readonly ContainerInterface $settings,
        private readonly ?ScopeResolver $resolver = null,
    ) {}

    public function runInScope(string $scope, callable $callback): mixed
    {
        if (!$this->resolver instanceof ScopeResolver) {
            throw new MissingContext(sprintf('Scope "%s" needs a ScopeResolver, set outbound.scope_resolver.', $scope), 1794700302);
        }

        $previous = $this->scoped;
        $this->scoped = $scope;
        try {
            return $callback();
        } finally {
            $this->scoped = $previous;
        }
    }

    public function scope(): ?string
    {
        if (null !== $this->scoped) {
            return $this->scoped;
        }
        $request = $this->requests->getMainRequest();
        if (!$request instanceof Request || !$this->resolver instanceof ScopeResolver) {
            return null;
        }
        if ($request === $this->resolvedFor) {
            return $this->resolvedScope;
        }

        // Settings are read several times per call, and resolvers often query a database.
        // A null scope is not kept: a listener may identify the tenant later in the request.
        $scope = $this->resolver->resolveScope($request);
        if (null !== $scope) {
            $this->resolvedFor = $request;
            $this->resolvedScope = $scope;
        }

        return $scope;
    }

    public function setting(string $key): mixed
    {
        $scope = $this->scope();
        if (null !== $scope && $this->resolver instanceof ScopeResolver) {
            return $this->resolver->setting($scope, $key);
        }
        if (!$this->settings->has($key)) {
            throw new MissingContext(sprintf('Setting "%s" is not configured under outbound.settings.', $key), 1794700301);
        }

        $value = $this->settings->get($key);
        assert($value instanceof SettingValue);

        return $value->value;
    }

    public function language(): ?string
    {
        $request = $this->requests->getMainRequest();

        return $request instanceof Request ? str_replace('_', '-', $request->getLocale()) : null;
    }

    public function reset(): void
    {
        $this->scoped = null;
        $this->resolvedFor = null;
        $this->resolvedScope = null;
    }
}
