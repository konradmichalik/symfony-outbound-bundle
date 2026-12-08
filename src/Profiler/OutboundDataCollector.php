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

use ArrayObject;
use KonradMichalik\Outbound\Observer\{CallObserver, CallRecord};
use Symfony\Bundle\FrameworkBundle\DataCollector\AbstractDataCollector;
use Symfony\Component\HttpFoundation\{Request, Response};
use Symfony\Component\HttpKernel\DataCollector\LateDataCollectorInterface;
use Throwable;

use function array_filter;
use function array_map;
use function array_sum;
use function count;

/**
 * OutboundDataCollector.
 *
 * Lists the php-outbound calls of a request in the profiler. Collected late, so
 * deferred calls read while the response is sent are included.
 *
 * @phpstan-type Call array{endpoint: string, connection: string, method: string, url: string, status: int|null, duration: float, retries: int, cache: string|null, error: string|null}
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 */
final class OutboundDataCollector extends AbstractDataCollector implements CallObserver, LateDataCollectorInterface
{
    /**
     * An object, not an array: the profiler stores a clone at kernel.response, and calls
     * made afterwards must still reach that clone.
     *
     * @var ArrayObject<int, CallRecord>
     */
    private ArrayObject $records;

    public function __construct()
    {
        $this->records = new ArrayObject();
    }

    public function observe(CallRecord $record): void
    {
        $this->records->append($record);
    }

    public function collect(Request $request, Response $response, ?Throwable $exception = null): void {}

    public function lateCollect(): void
    {
        $this->data = ['calls' => array_map(static fn (CallRecord $record): array => [
            'endpoint' => $record->endpoint,
            'connection' => $record->connection,
            'method' => $record->method,
            'url' => $record->url,
            'status' => $record->status,
            'duration' => $record->duration * 1000,
            'retries' => $record->retries,
            'cache' => $record->cache?->value,
            'error' => $record->error,
        ], $this->records->getArrayCopy())];
    }

    public function reset(): void
    {
        parent::reset();
        $this->records = new ArrayObject();
    }

    public function getName(): string
    {
        return 'outbound';
    }

    public static function getTemplate(): string
    {
        return '@Outbound/Collector/outbound.html.twig';
    }

    /**
     * @return list<Call>
     */
    public function getCalls(): array
    {
        /** @var list<Call> $calls */
        $calls = $this->data['calls'] ?? [];

        return $calls;
    }

    public function getCallCount(): int
    {
        return count($this->getCalls());
    }

    public function getErrorCount(): int
    {
        return count(array_filter($this->getCalls(), static fn (array $call): bool => null !== $call['error'] || ($call['status'] ?? 0) >= 400));
    }

    /**
     * Milliseconds.
     */
    public function getDuration(): float
    {
        return array_sum(array_map(static fn (array $call): float => $call['duration'], $this->getCalls()));
    }
}
