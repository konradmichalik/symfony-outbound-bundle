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

namespace KonradMichalik\OutboundBundle\Profiler;

use KonradMichalik\Outbound\Observer\CallObserver;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * ProfilerPass.
 *
 * Records calls only where the profiler can show them. Whether it is enabled is
 * known after all extensions are loaded, so this cannot happen in loadExtension().
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 */
final class ProfilerPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        if (!$container->hasDefinition('profiler')) {
            $container->removeDefinition(OutboundDataCollector::class);

            return;
        }
        $container->setAlias(CallObserver::class, OutboundDataCollector::class);
    }
}
