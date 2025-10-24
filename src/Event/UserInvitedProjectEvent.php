<?php

namespace App\Event;

use Symfony\Component\EventDispatcher\Event;
use App\Entity\UserProject;

/**
 * Class UserInvitedProjectEvent.
 */
class UserInvitedProjectEvent extends Event
{
    const NAME = 'user.invited_project';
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
