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

namespace KonradMichalik\OutboundBundle\Transport;

use KonradMichalik\Outbound\Transport\{ProxyAddressClient, SymfonyTransport};
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * TransportFactory.
 *
 * The private network block sits in SymfonyTransport itself, so it applies to any client.
 * A configured proxy is applied to the client and trusted by that block, like
 * SymfonyTransport::create() does for its own client.
 *
 * @internal
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 */
final class TransportFactory
{
    public static function create(HttpClientInterface $client, ?string $proxy, ?string $noProxy): SymfonyTransport
    {
        $options = SymfonyTransport::clientOptions($proxy, $noProxy);
        if ([] !== $options) {
            $client = $client->withOptions($options);
        }
        if (null !== $proxy && '' !== $proxy) {
            $client = new ProxyAddressClient($client, $proxy);
        }

        return new SymfonyTransport($client);
    }
}
