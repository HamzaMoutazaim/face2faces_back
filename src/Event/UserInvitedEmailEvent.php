<?php

namespace App\Event;

use Symfony\Component\EventDispatcher\Event;
use App\Entity\UserProject;

/**
 * Class UserInvitedEmailEvent.
 */
class UserInvitedEmailEvent extends Event
{
    const NAME = 'user.invited_email';
    protected $userproject;

    public function __construct(UserProject $userproject)
    {
        $this->userproject = $userproject;
    }

    public function getUserproject()
    {
        return $this->userproject;
    }
}
