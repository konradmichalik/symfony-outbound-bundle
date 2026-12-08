<?php

declare(strict_types=1);

/*
 * This file is part of the "outbound-bundle" Composer package.
 *
 * (c) 2026 Konrad Michalik <hej@konradmichalik.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace KonradMichalik\OutboundBundle\Context;

use KonradMichalik\Outbound\Context\{CallContext, ScopeRunner};
use KonradMichalik\Outbound\Exception\MissingContext;
use Psr\Container\ContainerInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\Service\ResetInterface;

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

    public function __construct(
        private readonly RequestStack $requests,
        private readonly ContainerInterface $settings,
        private readonly ?ScopeResolver $resolver = null,
    ) {}

    public function runInScope(string $scope, callable $callback): mixed
    {
        if (null === $this->resolver) {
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

        return null !== $request ? $this->resolver?->resolveScope($request) : null;
    }

    public function setting(string $key): mixed
    {
        $scope = $this->scope();
        if (null !== $scope && null !== $this->resolver) {
            return $this->resolver->setting($scope, $key);
        }
        if (!$this->settings->has($key)) {
            throw new MissingContext(sprintf('Setting "%s" is not configured under outbound.settings.', $key), 1794700301);
        }

        $value = $this->settings->get($key);
        \assert($value instanceof SettingValue);

        return $value->value;
    }

    public function language(): ?string
    {
        $request = $this->requests->getMainRequest();

        return null !== $request ? str_replace('_', '-', $request->getLocale()) : null;
    }

    public function reset(): void
    {
        $this->scoped = null;
    }
}
