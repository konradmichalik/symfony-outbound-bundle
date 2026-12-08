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

namespace KonradMichalik\OutboundBundle\Tests\Unit\DependencyInjection;

use KonradMichalik\Outbound\Transport\SymfonyTransport;
use KonradMichalik\OutboundBundle\OutboundBundle;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\{ContainerBuilder, Reference};

final class ExtensionTest extends TestCase
{
    #[Test]
    public function theTransportUsesATracedClientOfItsOwnByDefault(): void
    {
        $builder = $this->load([]);

        self::assertEquals(new Reference('outbound.http_client'), $builder->getDefinition(SymfonyTransport::class)->getArgument(0));
        self::assertTrue($builder->getDefinition('outbound.http_client')->hasTag('http_client.client'));
    }

    #[Test]
    public function theTransportTrustsTheConfiguredProxy(): void
    {
        $definition = $this->load(['proxy' => 'http://10.0.0.5:3128', 'no_proxy' => 'localhost'])->getDefinition(SymfonyTransport::class);

        self::assertSame([SymfonyTransport::class, 'fromClient'], $definition->getFactory());
        self::assertSame(['http://10.0.0.5:3128', 'localhost'], [$definition->getArgument(1), $definition->getArgument(2)]);
    }

    #[Test]
    public function anAppClientIsUsedOnlyWhenConfigured(): void
    {
        $builder = $this->load(['http_client' => 'http_client']);

        self::assertEquals(new Reference('http_client'), $builder->getDefinition(SymfonyTransport::class)->getArgument(0));
        self::assertFalse($builder->hasDefinition('outbound.http_client'));
    }

    /**
     * @param array<string, mixed> $config
     */
    private function load(array $config): ContainerBuilder
    {
        $builder = new ContainerBuilder();
        $builder->setParameter('kernel.environment', 'prod');
        $builder->setParameter('kernel.build_dir', sys_get_temp_dir());
        (new OutboundBundle())->getContainerExtension()?->load([$config], $builder);

        return $builder;
    }
}
