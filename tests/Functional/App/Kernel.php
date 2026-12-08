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

use KonradMichalik\OutboundBundle\OutboundBundle;
use KonradMichalik\OutboundBundle\Tests\Functional\App\Api\ContactsApi;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Bundle\MonologBundle\MonologBundle;
use Symfony\Bundle\TwigBundle\TwigBundle;
use Symfony\Bundle\WebProfilerBundle\WebProfilerBundle;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Kernel as BaseKernel;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

use function dirname;
use function sys_get_temp_dir;

final class Kernel extends BaseKernel
{
    use MicroKernelTrait;

    /**
     * @param array<string, mixed> $outbound
     */
    public function __construct(string $environment = 'test', bool $debug = true, private readonly array $outbound = [], private readonly string $cacheId = '', private readonly bool $profiler = false)
    {
        parent::__construct($environment, $debug);
    }

    public function registerBundles(): iterable
    {
        yield new FrameworkBundle();
        yield new MonologBundle();
        yield new OutboundBundle();
        if ($this->profiler) {
            yield new TwigBundle();
            yield new WebProfilerBundle();
        }
    }

    public function contact(ContactsApi $contacts, int $id): Response
    {
        return new Response($contacts->find($id)->name);
    }

    // One directory per checkout, so test runs in parallel worktrees do not clear each other's containers.
    public static function testDirectory(): string
    {
        return sys_get_temp_dir().'/outbound-bundle-tests-'.md5(dirname(__DIR__, 3));
    }

    public function getCacheDir(): string
    {
        return self::testDirectory().'/'.md5(serialize($this->outbound).$this->cacheId.($this->profiler ? 'profiler' : '')).'/cache';
    }

    public function getBuildDir(): string
    {
        return $this->getCacheDir().'/build';
    }

    public function getLogDir(): string
    {
        return self::testDirectory().'/log';
    }

    public function getProjectDir(): string
    {
        return __DIR__;
    }

    protected function configureContainer(ContainerConfigurator $container): void
    {
        $container->extension('framework', ['secret' => 'test', 'test' => true]);
        if ($this->profiler) {
            $container->extension('framework', ['profiler' => ['enabled' => true, 'collect' => false]]);
            $container->extension('twig', []);
            $container->extension('web_profiler', ['toolbar' => false]);
        }
        $container->extension('outbound', $this->outbound + ['settings' => ['crm.baseUri' => 'https://crm.example.com', 'crm.token' => 'env:OUTBOUND_TEST_CRM_TOKEN']]);
        if (isset($this->outbound['scope_resolver'])) {
            $container->services()->set($this->outbound['scope_resolver']);
        }
        if (!isset($this->outbound['discover'])) {
            $container->services()->defaults()->autowire()->autoconfigure()->load('KonradMichalik\\OutboundBundle\\Tests\\Functional\\App\\Api\\', __DIR__.'/Api/');
        }
    }

    protected function configureRoutes(RoutingConfigurator $routes): void
    {
        $routes->add('contact', '/contacts/{id}')->controller('kernel::contact');
        if ($this->profiler) {
            $routes->import('@WebProfilerBundle/Resources/config/routing/profiler.php')->prefix('/_profiler');
        }
    }
}
