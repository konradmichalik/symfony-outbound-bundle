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

namespace KonradMichalik\OutboundBundle\Tests\Unit\Context;

use KonradMichalik\Outbound\Exception\MissingContext;
use KonradMichalik\OutboundBundle\Context\{KernelExecutionContext, RequestStackContext, ScopeResolver, SettingValue};
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\Component\HttpFoundation\{Request, RequestStack};

final class RequestStackContextTest extends TestCase
{
    #[Test]
    public function readsConfiguredSettingsAndFailsForUnknownOnes(): void
    {
        $context = $this->context(new RequestStack());

        self::assertSame('https://crm.example.com', $context->setting('crm.baseUri'));
        $this->expectException(MissingContext::class);
        $context->setting('crm.unknown');
    }

    #[Test]
    public function hasNoScopeAndNoLanguageInTheConsole(): void
    {
        $context = $this->context(new RequestStack());

        self::assertNull($context->scope());
        self::assertNull($context->language());
    }

    #[Test]
    public function languageIsTheMainRequestLocaleAsBcp47(): void
    {
        $requests = new RequestStack();
        $requests->push(Request::create('/', 'GET'));
        $requests->getMainRequest()?->setLocale('de_DE');

        self::assertSame('de-DE', $this->context($requests)->language());
    }

    #[Test]
    public function aResolverGivesEveryRequestItsScopeAndSettings(): void
    {
        $resolver = new class implements ScopeResolver {
            public function resolveScope(Request $request): ?string
            {
                return $request->headers->get('X-Tenant');
            }

            public function setting(string $scope, string $key): mixed
            {
                return $scope.':'.$key;
            }
        };
        $requests = new RequestStack();
        $requests->push(Request::create('/', 'GET', server: ['HTTP_X_TENANT' => 'acme']));
        $context = $this->context($requests, $resolver);

        self::assertSame('acme', $context->scope());
        self::assertSame('acme:crm.baseUri', $context->setting('crm.baseUri'));
    }

    #[Test]
    public function aResolvedScopeIsAskedOncePerRequestButANullScopeIsAskedAgain(): void
    {
        $resolver = new class implements ScopeResolver {
            public int $calls = 0;
            public ?string $scope = null;

            public function resolveScope(Request $request): ?string
            {
                ++$this->calls;

                return $this->scope;
            }

            public function setting(string $scope, string $key): mixed
            {
                return $scope;
            }
        };
        $requests = new RequestStack();
        $requests->push(Request::create('/'));
        $context = $this->context($requests, $resolver);

        self::assertNull($context->scope());
        $resolver->scope = 'acme';
        self::assertSame('acme', $context->scope());
        self::assertSame('acme', $context->scope());
        self::assertSame(2, $resolver->calls);

        $requests->pop();
        $requests->push(Request::create('/next'));
        $resolver->scope = 'other';
        self::assertSame('other', $context->scope());
        self::assertSame(3, $resolver->calls);
    }

    #[Test]
    public function runInScopeSelectsAScopeOutsideARequestAndRestoresIt(): void
    {
        $resolver = new class implements ScopeResolver {
            public function resolveScope(Request $request): ?string
            {
                return null;
            }

            public function setting(string $scope, string $key): mixed
            {
                return $scope;
            }
        };
        $context = $this->context(new RequestStack(), $resolver);

        $inside = $context->runInScope('acme', static fn (): ?string => $context->scope());

        self::assertSame('acme', $inside);
        self::assertNull($context->scope());
    }

    #[Test]
    public function resetDropsAScopeLeftBehindByAnAbortedWorker(): void
    {
        $context = $this->context(new RequestStack(), $this->resolver());
        $context->runInScope('acme', static function () use ($context): void {
            $context->reset();
        });

        self::assertNull($context->scope());
    }

    #[Test]
    public function aScopeWithoutAResolverFailsInsteadOfUsingTheGlobalSettings(): void
    {
        $context = $this->context(new RequestStack());

        $this->expectException(MissingContext::class);
        $context->runInScope('acme', static fn (): null => null);
    }

    #[Test]
    public function anExecutionIsWebOnlyWithAMainRequest(): void
    {
        $requests = new RequestStack();
        $execution = new KernelExecutionContext($requests, true);

        self::assertFalse($execution->isWeb());
        self::assertTrue($execution->isDevelopment());

        $requests->push(Request::create('/'));
        self::assertTrue($execution->isWeb());
    }

    private function resolver(): ScopeResolver
    {
        return new class implements ScopeResolver {
            public function resolveScope(Request $request): ?string
            {
                return null;
            }

            public function setting(string $scope, string $key): mixed
            {
                return $scope;
            }
        };
    }

    private function context(RequestStack $requests, ?ScopeResolver $resolver = null): RequestStackContext
    {
        $settings = new ServiceLocator(['crm.baseUri' => static fn (): SettingValue => new SettingValue('https://crm.example.com')]);

        return new RequestStackContext($requests, $settings, $resolver);
    }
}
