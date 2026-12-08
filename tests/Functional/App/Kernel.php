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
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Bundle\MonologBundle\MonologBundle;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Kernel as BaseKernel;

use function dirname;
use function sys_get_temp_dir;

final class Kernel extends BaseKernel
{
    use MicroKernelTrait;

    /**
     * @param array<string, mixed> $outbound
     */
    public function __construct(string $environment = 'test', bool $debug = true, private readonly array $outbound = [], private readonly string $cacheId = '')
    {
        parent::__construct($environment, $debug);
    }

    public function registerBundles(): iterable
    {
        yield new FrameworkBundle();
        yield new MonologBundle();
        yield new OutboundBundle();
    }

    // One directory per checkout, so test runs in parallel worktrees do not clear each other's containers.
    public static function testDirectory(): string
    {
        return sys_get_temp_dir().'/outbound-bundle-tests-'.md5(dirname(__DIR__, 3));
    }

    public function getCacheDir(): string
    {
        return self::testDirectory().'/'.md5(serialize($this->outbound).$this->cacheId).'/cache';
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
        $container->extension('outbound', $this->outbound + ['settings' => ['crm.baseUri' => 'https://crm.example.com', 'crm.token' => 'env:OUTBOUND_TEST_CRM_TOKEN']]);
        if (isset($this->outbound['scope_resolver'])) {
            $container->services()->set($this->outbound['scope_resolver']);
        }
        if (!isset($this->outbound['discover'])) {
            $container->services()->defaults()->autowire()->autoconfigure()->load('KonradMichalik\\OutboundBundle\\Tests\\Functional\\App\\Api\\', __DIR__.'/Api/');
        }
    }
}
