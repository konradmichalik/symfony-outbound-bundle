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

namespace KonradMichalik\OutboundBundle;

use KonradMichalik\Outbound\DependencyInjection\{OutboundCompilerPass, OutboundServices};
use KonradMichalik\Outbound\Runtime\Settings;
use KonradMichalik\Outbound\Support\Clock;
use KonradMichalik\Outbound\Transport\SymfonyTransport;
use KonradMichalik\OutboundBundle\Cache\{LockFactoryCacheLock, PoolResponseCache, PoolStateStore};
use KonradMichalik\OutboundBundle\Context\{RequestStackContext, SettingValue};
use KonradMichalik\OutboundBundle\Profiler\ProfilerPass;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\Compiler\ServiceLocatorTagPass;
use Symfony\Component\DependencyInjection\{ContainerBuilder, Reference};
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;
use Symfony\Component\RateLimiter\Storage\CacheStorage;
use Symfony\Contracts\HttpClient\HttpClientInterface;

use function hash;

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
    protected string $extensionAlias = 'outbound';

    public function build(ContainerBuilder $container): void
    {
        parent::build($container);
        $container->addCompilerPass(new OutboundCompilerPass());
        $container->addCompilerPass(new ProfilerPass());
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
                    ->addDefaultsIfNotSet()
                    ->info('Timeouts in seconds, request budget and response size limit of php-outbound. Unset keys keep the php-outbound default.')
                    ->children()
                        ->floatNode('webTimeout')->min(0.001)->end()
                        ->floatNode('cliTimeout')->min(0.001)->end()
                        ->floatNode('webBudget')->min(0.001)->end()
                        ->floatNode('webRetryAfterCap')->min(0.001)->end()
                        ->floatNode('cliRetryAfterCap')->min(0.001)->end()
                        ->integerNode('maxResponseBytes')->min(1)->end()
                    ->end()
                ->end()
                ->scalarNode('http_client')
                    ->info('Service id of the HTTP client. Default: a client of its own, so default options and the logger of the app client never reach third party APIs.')
                    ->defaultNull()
                ->end()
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
     * @param array{
     *     settings: array<string, mixed>,
     *     runtime: array<string, float|int>,
     *     http_client: ?string,
     *     proxy: ?string,
     *     no_proxy: ?string,
     *     discover: list<string>,
     *     cache: array{pool: string, state_pool: string},
     *     lock_factory: string,
     *     scope_resolver: ?string,
     * } $config
     */
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $container->import('../config/services.php');

        if (null !== $config['scope_resolver']) {
            $builder->getDefinition(RequestStackContext::class)->setArgument('$resolver', new Reference($config['scope_resolver']));
        }

        $client = $config['http_client'];
        if (null === $client) {
            $client = 'outbound.http_client';
            // The tag lets the profiler trace the client like the framework's own ones.
            $builder->register($client, HttpClientInterface::class)
                ->setFactory([HttpClient::class, 'create'])
                ->addTag('http_client.client');
        }

        $pool = new Reference($config['cache']['pool']);
        $state = new Reference($config['cache']['state_pool']);

        $builder->register(PoolResponseCache::class, PoolResponseCache::class)->setArguments([$pool]);
        $builder->register(PoolStateStore::class, PoolStateStore::class)->setArguments([$state]);
        $builder->register('outbound.rate_limiter_storage', CacheStorage::class)->setArguments([$state]);
        $builder->register(LockFactoryCacheLock::class, LockFactoryCacheLock::class)
            ->setArguments([new Reference($config['lock_factory']), new Reference(Clock::class), new Reference(Settings::class)]);
        $builder->register(SymfonyTransport::class, SymfonyTransport::class)
            ->setFactory([SymfonyTransport::class, 'fromClient'])
            ->setArguments([new Reference($client), $config['proxy'], $config['no_proxy']]);
        $builder->register(Settings::class, Settings::class)
            ->setFactory([Settings::class, 'fromArray'])
            ->setArguments([$config['runtime']]);

        $values = [];
        foreach ($config['settings'] as $key => $value) {
            $id = 'outbound.setting.'.hash('xxh128', $key);
            $builder->register($id, SettingValue::class)->setArguments([$value]);
            $values[$key] = new Reference($id);
        }
        $builder->setAlias('outbound.settings', (string) ServiceLocatorTagPass::register($builder, $values));

        foreach ($config['discover'] as $directory) {
            OutboundServices::discover($builder, $builder->getParameterBag()->resolveValue($directory));
        }
    }
}
