<?php

namespace App\Event;

use Symfony\Component\EventDispatcher\Event;
use App\Entity\Configuration;
use App\Entity\User;

/**
 * Class UserInvitedEmailEvent.
 */
class UserInvitedConfEvent extends Event
{
    const NAME = 'user.invited_conf';
    protected $configuration;
    protected $user;

    public function __construct(Configuration $configuration, User $user)
    {
        $this->configuration = $configuration;
        $this->user = $user;
    }

    public function getConfiguration()
    {
        return $this->configuration;
    }

    public function getUser()
    {
        return $this->user;
    }
}
