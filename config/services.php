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

use CuyZ\Valinor\Cache\Cache;
use KonradMichalik\Outbound\Cache\{CacheInvalidator, CacheLock, CacheTagReporter, NullCacheTagReporter, ResponseCache, ResponseCacheInvalidator};
use KonradMichalik\Outbound\Command\{CacheFlushCommand, CallCommand, DebugCommand, GenerateCommand, HealthCommand, LintCommand, MakeDtoCommand};
use KonradMichalik\Outbound\Context\{CallContext, ExecutionContext, ScopeRunner};
use KonradMichalik\Outbound\Mapping\{ResponseMapper, ValinorMapper};
use KonradMichalik\Outbound\Metadata\Registry;
use KonradMichalik\Outbound\Observer\{CallObserver, NullCallObserver};
use KonradMichalik\Outbound\Outbound;
use KonradMichalik\Outbound\Proxy\{FileProxyStore, ProxyStore};
use KonradMichalik\Outbound\Resilience\{RateLimitGuard, StateStore};
use KonradMichalik\Outbound\Support\{Clock, SystemClock};
use KonradMichalik\Outbound\Testing\SwitchableTransport;
use KonradMichalik\Outbound\Transport\{SymfonyTransport, Transport};
use KonradMichalik\OutboundBundle\Cache\{LockFactoryCacheLock, PoolResponseCache, PoolStateStore};
use KonradMichalik\OutboundBundle\CacheWarmer\OutboundCacheWarmer;
use KonradMichalik\OutboundBundle\Context\{KernelExecutionContext, RequestStackContext};
use KonradMichalik\OutboundBundle\Mapping\ValinorCacheFactory;
use KonradMichalik\OutboundBundle\Profiler\OutboundDataCollector;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

use function Symfony\Component\DependencyInjection\Loader\Configurator\{param, service};

return static function (ContainerConfigurator $configurator): void {
    // Where php-outbound lives differs between installations, so it is taken from the autoloader.
    $directory = dirname((string) (new ReflectionClass(Outbound::class))->getFileName());

    $services = $configurator->services();
    $services->defaults()->autowire()->autoconfigure()->private();

    // php-outbound stays framework free, so the channel comes from the tag instead of #[WithMonologChannel].
    $services
        ->load('KonradMichalik\\Outbound\\', $directory.'/*')
        ->tag('monolog.logger', ['channel' => 'outbound'])
        ->exclude([
            $directory.'/Attribute/*',
            $directory.'/Codegen/*',
            $directory.'/Enum/*',
            $directory.'/Exception/*',
            $directory.'/Format/*',
            $directory.'/Metadata/{ConnectionMetadata,EndpointMetadata,ParameterMetadata,ReturnType,Naming,TypeResolver,MetadataFactory}.php',
            $directory.'/Value/*',
            $directory.'/Outbound.php',
            $directory.'/Testing/*',
            $directory.'/Http/{RequestSpec,QuerySerializer,HostGuard,LinkHeader}.php',
            $directory.'/Cache/{CacheEntry,CacheKey,CacheTags,CacheLockHandle,InMemoryCacheLock,InMemoryResponseCache}.php',
            $directory.'/Resilience/{InMemoryStateStore,RetryPolicy}.php',
            $directory.'/Runtime/{Execution,Flight,Result,Pending,EtagMemory}.php',
            $directory.'/Transport/{Call,TransportOptions}.php',
            $directory.'/Auth/Credentials.php',
            $directory.'/Context/{SapiExecutionContext,StaticCallContext}.php',
            $directory.'/Support/{DotPath,Redactor}.php',
            $directory.'/Mapping/Normalizer.php',
            $directory.'/Observer/{CallRecord,CacheOutcome}.php',
        ]);

    // The compiler pass fills the arguments while the container is compiled.
    $services->set(Registry::class)->args(['$connectionChunks' => [], '$endpointChunks' => [], '$interfaces' => []]);

    $services->set(RequestStackContext::class)
        ->args(['$settings' => service('outbound.settings')]);
    $services->alias(CallContext::class, RequestStackContext::class);
    $services->alias(ScopeRunner::class, RequestStackContext::class);
    $services->set(KernelExecutionContext::class)->args(['$debug' => param('kernel.debug')]);
    $services->alias(ExecutionContext::class, KernelExecutionContext::class);
    $services->alias(Clock::class, SystemClock::class);

    $services->set('outbound.valinor_cache', Cache::class)
        ->factory([ValinorCacheFactory::class, 'create'])
        ->args(['%kernel.cache_dir%/outbound/valinor', param('kernel.debug')]);
    $services->set(ValinorMapper::class)->args(['$cache' => service('outbound.valinor_cache')]);
    $services->alias(ResponseMapper::class, ValinorMapper::class);

    $services->alias(CacheTagReporter::class, NullCacheTagReporter::class);
    $services->alias(ResponseCache::class, PoolResponseCache::class);
    $services->alias(CacheInvalidator::class, ResponseCacheInvalidator::class);
    $services->alias(StateStore::class, PoolStateStore::class);
    $services->alias(CacheLock::class, LockFactoryCacheLock::class);
    $services->alias(Transport::class, SymfonyTransport::class);
    $services->set(RateLimitGuard::class)->args(['$storage' => service('outbound.rate_limiter_storage')]);

    $services->set(FileProxyStore::class)->args(['%kernel.build_dir%/outbound']);
    $services->alias(ProxyStore::class, FileProxyStore::class);

    $services->set(OutboundCacheWarmer::class)->tag('kernel.cache_warmer');

    // ProfilerPass swaps the collector in when the profiler is enabled and removes it otherwise.
    $services->alias(CallObserver::class, NullCallObserver::class);
    $services->set(OutboundDataCollector::class)
        ->autoconfigure(false)
        ->tag('data_collector', ['id' => 'outbound', 'template' => OutboundDataCollector::getTemplate()])
        // The profiler resets it only once it is used itself, which a worker may never do.
        ->tag('kernel.reset', ['method' => 'reset']);

    $commands = [
        [DebugCommand::class, 'outbound:debug', 'List connections and endpoints with their effective configuration'],
        [LintCommand::class, 'outbound:lint', 'Audit API declarations for likely mistakes'],
        [CallCommand::class, 'outbound:call', 'Call an endpoint, or show the request with --dry-run'],
        [HealthCommand::class, 'outbound:health', 'Run all #[HealthCheck] endpoints and report deprecations'],
        [CacheFlushCommand::class, 'outbound:cache:flush', 'Flush cached responses of a connection'],
        [MakeDtoCommand::class, 'outbound:make:dto', 'Generate DTO scaffolds from a sample response'],
        [GenerateCommand::class, 'outbound:generate', 'Generate interfaces and DTOs from an OpenAPI document'],
    ];
    foreach ($commands as [$class, $name, $description]) {
        $services->set($class)->tag('console.command', ['command' => $name, 'description' => $description]);
    }

    // OutboundTestTrait swaps the mock in statically, so decorating once covers every kernel of a test.
    if ('test' === $configurator->env()) {
        $services->set(SwitchableTransport::class)->decorate(Transport::class)->args([service('.inner')]);
    }
};
