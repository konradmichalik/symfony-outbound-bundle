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

namespace KonradMichalik\OutboundBundle;

use KonradMichalik\Outbound\DependencyInjection\{OutboundCompilerPass, OutboundServices};
use KonradMichalik\Outbound\Runtime\Settings;
use KonradMichalik\Outbound\Support\Clock;
use KonradMichalik\Outbound\Transport\SymfonyTransport;
use KonradMichalik\OutboundBundle\Cache\{LockFactoryCacheLock, PoolResponseCache, PoolStateStore};
use KonradMichalik\OutboundBundle\Context\{RequestStackContext, SettingValue};
use KonradMichalik\OutboundBundle\Transport\TransportFactory;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\Compiler\ServiceLocatorTagPass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;
use Symfony\Component\RateLimiter\Storage\CacheStorage;

use function array_diff;
use function array_keys;
use function hash;
use function implode;
use function is_array;
use function is_string;

/**
 * OutboundBundle.
 *
 * Wires php-outbound to Symfony: API interfaces become autowirable services, cache, state,
 * locks and settings come from the application's components.
 *
 * @api
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 */
final class OutboundBundle extends AbstractBundle
{
    private const RUNTIME_KEYS = ['webTimeout', 'cliTimeout', 'webBudget', 'webRetryAfterCap', 'cliRetryAfterCap', 'maxResponseBytes'];

    protected string $extensionAlias = 'outbound';

    public function build(ContainerBuilder $container): void
    {
        parent::build($container);
        $container->addCompilerPass(new OutboundCompilerPass());
    }

    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->children()
                ->arrayNode('settings')
                    ->info('Values for Setting() and Secret(), env placeholders allowed. Each one is resolved when it is read.')
                    ->normalizeKeys(false)
                    ->useAttributeAsKey('key')
                    ->variablePrototype()->end()
                ->end()
                ->arrayNode('runtime')
                    ->info('Timeouts, request budget and response size limit of php-outbound: '.implode(', ', self::RUNTIME_KEYS))
                    ->normalizeKeys(false)
                    ->useAttributeAsKey('key')
                    ->scalarPrototype()->end()
                    ->validate()
                        ->ifTrue(static fn (array $values): bool => [] !== array_diff(array_keys($values), self::RUNTIME_KEYS))
                        ->thenInvalid('Unknown runtime setting. Allowed: '.implode(', ', self::RUNTIME_KEYS))
                    ->end()
                ->end()
                ->scalarNode('http_client')->info('Service id of the HTTP client the transport uses.')->defaultValue('http_client')->end()
                ->scalarNode('proxy')->info('Trusted proxy, applied to the client.')->defaultNull()->end()
                ->scalarNode('no_proxy')->defaultNull()->end()
                ->arrayNode('discover')
                    ->info('Directories with API interfaces outside the resource scan.')
                    ->scalarPrototype()->end()
                ->end()
                ->arrayNode('cache')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->scalarNode('pool')->info('Tag aware pool for cached responses.')->defaultValue('cache.outbound')->end()
                        ->scalarNode('state_pool')->info('Pool for breaker, rate limit and token state. Share it between servers.')->defaultValue('cache.outbound_state')->end()
                    ->end()
                ->end()
                ->scalarNode('lock_factory')->defaultValue('lock.factory')->end()
                ->scalarNode('scope_resolver')->info('Service id of a ScopeResolver for multi-tenant applications.')->defaultNull()->end()
            ->end();
    }

    public function prependExtension(ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $container->extension('framework', [
            'cache' => [
                'pools' => [
                    'cache.outbound' => ['adapter' => 'cache.app', 'tags' => true],
                    'cache.outbound_state' => ['adapter' => 'cache.app'],
                ],
            ],
        ]);
    }

    /**
     * @param array<string, mixed> $config
     */
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $container->import('../config/services.php');

        if (is_string($config['scope_resolver'])) {
            $builder->getDefinition(RequestStackContext::class)->setArgument('$resolver', new Reference($config['scope_resolver']));
        }

        $pool = new Reference((string) $config['cache']['pool']);
        $state = new Reference((string) $config['cache']['state_pool']);

        $builder->register(PoolResponseCache::class, PoolResponseCache::class)->setArguments([$pool]);
        $builder->register(PoolStateStore::class, PoolStateStore::class)->setArguments([$state]);
        $builder->register('outbound.rate_limiter_storage', CacheStorage::class)->setArguments([$state]);
        $builder->register(LockFactoryCacheLock::class, LockFactoryCacheLock::class)
            ->setArguments([new Reference((string) $config['lock_factory']), new Reference(Clock::class), new Reference(Settings::class)]);
        $builder->register(SymfonyTransport::class, SymfonyTransport::class)
            ->setFactory([TransportFactory::class, 'create'])
            ->setArguments([new Reference((string) $config['http_client']), $config['proxy'], $config['no_proxy']]);
        $builder->register(Settings::class, Settings::class)
            ->setFactory([Settings::class, 'fromArray'])
            ->setArguments([$config['runtime']]);

        $values = [];
        foreach (is_array($config['settings']) ? $config['settings'] : [] as $key => $value) {
            $id = 'outbound.setting.'.hash('xxh128', (string) $key);
            $builder->register($id, SettingValue::class)->setArguments([$value]);
            $values[(string) $key] = new Reference($id);
        }
        $builder->setAlias('outbound.settings', (string) ServiceLocatorTagPass::register($builder, $values));

        $directories = is_array($config['discover']) ? $config['discover'] : [];
        foreach ($directories as $directory) {
            if (is_string($directory)) {
                OutboundServices::discover($builder, $builder->getParameterBag()->resolveValue($directory));
            }
        }
    }
}
