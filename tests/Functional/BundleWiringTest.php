<?php

declare(strict_types=1);

namespace KonradMichalik\OutboundBundle\Tests\Functional;

use KonradMichalik\Outbound\Testing\OutboundTestTrait;
use KonradMichalik\OutboundBundle\Tests\Functional\App\Api\ContactsApi;
use KonradMichalik\OutboundBundle\Tests\Functional\App\Kernel;
use PHPUnit\Framework\Attributes\{DataProvider, Test};
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Cache\Adapter\TagAwareAdapterInterface;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Filesystem\Filesystem;

use function glob;
use function uniqid;

final class BundleWiringTest extends KernelTestCase
{
    use OutboundTestTrait;

    protected static function createKernel(array $options = []): Kernel
    {
        return new Kernel('test', true, $options['outbound'] ?? [], $options['cacheId'] ?? '');
    }

    protected function setUp(): void
    {
        $_SERVER['OUTBOUND_TEST_CRM_TOKEN'] = 'secret-token';
    }

    protected function tearDown(): void
    {
        unset($_SERVER['OUTBOUND_TEST_CRM_TOKEN']);
        parent::tearDown();
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function commands(): iterable
    {
        foreach (['debug', 'lint', 'call', 'health', 'cache:flush', 'make:dto', 'generate'] as $name) {
            yield $name => ['outbound:'.$name];
        }
    }

    #[Test]
    #[DataProvider('commands')]
    public function registersTheCoreCommands(string $name): void
    {
        $application = new Application(self::bootKernel());

        self::assertSame($name, $application->find($name)->getName());
    }

    #[Test]
    public function theWarmerGeneratesProxiesBeforeAnyRequest(): void
    {
        $kernel = self::bootKernel(['cacheId' => uniqid('warm', true)]);
        $directory = $kernel->getBuildDir().'/outbound';

        self::assertNotSame([], glob($directory.'/OutboundProxy_ContactsApi_*.php'));
        (new Filesystem())->remove($kernel->getCacheDir());
    }

    #[Test]
    public function anUnusedEnvPlaceholderNeverBreaksOtherSettings(): void
    {
        self::bootKernel(['outbound' => ['settings' => [
            'crm.baseUri' => 'https://crm.example.com',
            'crm.token' => 'env:OUTBOUND_TEST_CRM_TOKEN',
            'billing.token' => '%env(OUTBOUND_TEST_NEVER_SET)%',
        ]]]);
        $this->mockEndpoint(ContactsApi::class, 'find')->respondWithJson(['id' => 1, 'name' => 'Ada']);

        self::assertSame('Ada', self::getContainer()->get(ContactsApi::class)->find(1)->name);
    }

    #[Test]
    public function theDefaultPoolsAreTagAwareAndPrepended(): void
    {
        self::bootKernel();

        self::assertInstanceOf(TagAwareAdapterInterface::class, self::getContainer()->get('cache.outbound'));
        self::assertTrue(self::getContainer()->has('cache.outbound_state'));
    }

    #[Test]
    public function anUnknownRuntimeSettingFailsTheContainerBuild(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        self::bootKernel(['outbound' => ['runtime' => ['webTimeuot' => 1]], 'cacheId' => uniqid('invalid', true)]);
    }
}
