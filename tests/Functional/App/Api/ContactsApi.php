<?php

declare(strict_types=1);

namespace KonradMichalik\OutboundBundle\Tests\Functional\App\Api;

use KonradMichalik\Outbound\Attribute as Outbound;

#[Outbound\Resource('/contacts')]
interface ContactsApi extends CrmApi
{
    #[Outbound\Get('/{id}')]
    public function find(int $id): ContactDto;
}
