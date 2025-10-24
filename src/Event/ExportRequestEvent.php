<?php

namespace App\Event;

use Symfony\Component\EventDispatcher\Event;
use App\Entity\User;

/**
 * Class ExportRequestEvent.
 */
class ExportRequestEvent extends Event
{
    const NAME = 'user.export_request';
    protected $user;

    public function __construct(User $user)
    {
        $this->user = $user;
    }

    public function getUser()
    {
        return $this->user;
    }
}
