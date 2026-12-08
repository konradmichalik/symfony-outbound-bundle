<?php

declare(strict_types=1);

namespace KonradMichalik\OutboundBundle\Tests\Functional\App\Api;

final readonly class ContactDto
{
    public function __construct(
        public int $id,
        public string $name,
    ) {}
}
