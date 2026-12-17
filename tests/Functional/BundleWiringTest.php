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

namespace KonradMichalik\OutboundBundle\Tests\Functional;

use KonradMichalik\Outbound\Resilience\CircuitBreaker;
use KonradMichalik\Outbound\Runtime\RequestBudget;
use KonradMichalik\Outbound\Testing\OutboundTestTrait;
use KonradMichalik\OutboundBundle\Tests\Functional\App\Api\ContactsApi;
use KonradMichalik\OutboundBundle\Tests\Functional\App\{Kernel, TenantResolver};
use Monolog\Logger;
use PHPUnit\Framework\Attributes\{DataProvider, Test};
use ReflectionProperty;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Cache\Adapter\TagAwareAdapterInterface;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\Request;

use function glob;
use function uniqid;

final class BundleWiringTest extends KernelTestCase
{
    use OutboundTestTrait;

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
        foreach (['debug', 'lint', 'call', 'health', 'cache:flush', 'make:dto', 'spec:generate', 'spec:check'] as $name) {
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
    public function theWarmerBuildsNoRuntimeSoUnsetEnvVariablesOfTheTransportDoNotBreakTheBuild(): void
    {
        $kernel = self::bootKernel([
            'cacheId' => uniqid('warm', true),
            'outbound' => ['proxy' => '%env(OUTBOUND_TEST_NEVER_SET)%'],
        ]);

        self::assertNotSame([], glob($kernel->getBuildDir().'/outbound/OutboundProxy_ContactsApi_*.php'));
        (new Filesystem())->remove($kernel->getCacheDir());
    }

    #[Test]
    public function aConfiguredScopeResolverGivesTheRequestItsScopeAndSettings(): void
    {
        self::bootKernel(['outbound' => ['scope_resolver' => TenantResolver::class]]);
        self::getContainer()->get('request_stack')->push(Request::create('/', 'GET', server: ['HTTP_X_TENANT' => 'acme']));
        $this->mockEndpoint(ContactsApi::class, 'find')->respondWithJson(['id' => 1, 'name' => 'Ada']);

        self::getContainer()->get(ContactsApi::class)->find(1);

        $call = $this->outboundTransport()->calls(ContactsApi::class, 'find')[0];
        self::assertSame('https://crm.example.com/acme/contacts/1', $call->request->url);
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
    public function aRuntimeValueThatIsNoNumberFailsTheContainerBuild(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        self::bootKernel(['outbound' => ['runtime' => ['webTimeout' => '3s']], 'cacheId' => uniqid('invalid', true)]);
    }

    #[Test]
    public function theRequestBudgetStartsOverAfterAWorkerReset(): void
    {
        self::bootKernel();
        self::getContainer()->get('request_stack')->push(Request::create('/'));
        $budget = self::getContainer()->get(RequestBudget::class);
        $startedAt = new ReflectionProperty(RequestBudget::class, 'startedAt');
        $budget->remaining();
        self::assertNotNull($startedAt->getValue($budget));

        self::getContainer()->get('services_resetter')->reset();

        self::assertNull($startedAt->getValue($budget));
    }

    #[Test]
    public function coreServicesLogToTheOutboundChannel(): void
    {
        self::bootKernel();
        $logger = (new ReflectionProperty(CircuitBreaker::class, 'logger'))->getValue(self::getContainer()->get(CircuitBreaker::class));

        self::assertInstanceOf(Logger::class, $logger);
        self::assertSame('outbound', $logger->getName());
    }

    #[Test]
    public function anUnknownRuntimeSettingFailsTheContainerBuild(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        self::bootKernel(['outbound' => ['runtime' => ['webTimeuot' => 1]], 'cacheId' => uniqid('invalid', true)]);
    }

    protected static function createKernel(array $options = []): Kernel
    {
        return new Kernel('test', true, $options['outbound'] ?? [], $options['cacheId'] ?? '');
    }
}
