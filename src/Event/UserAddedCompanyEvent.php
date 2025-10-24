<?php

namespace App\Event;

use App\Entity\UserProject;
use App\Entity\User;
use Symfony\Component\EventDispatcher\Event;

/**
 * Class UserInvitedProjectEvent.
 */
class UserAddedCompanyEvent extends Event
{
    const NAME = 'user.added_company';
    protected $userProject;
    protected $user;

    public function __construct(UserProject $userProject, User $user)
    {
        $this->userProject = $userProject;
        $this->user = $user;
    }

    public function getUserProject()
    {
        return $this->userProject;
    }

    /**
     * Get the value of user
     */ 
    public function getUser()
    {
        return $this->user;
    }
}
