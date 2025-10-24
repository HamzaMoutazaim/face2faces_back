<?php

namespace App\Event;

use Symfony\Component\EventDispatcher\Event;
use App\Entity\Project;
use App\Entity\User;

/**
 * Class MessageReceivedEvent.
 */
class ProjectCSVEvent extends Event
{
    const NAME = 'project.project_csv';
    protected $user;
    protected $project;
    protected $plainPassword;

    public function __construct(Project $project, User $user, $plainPassword)
    {
        $this->project = $project;
        $this->user = $user;
        $this->plainPassword = $plainPassword;
    }

    /**
     * Get the value of user
     */ 
    public function getUser()
    {
        return $this->user;
    }

    /**
     * Get the value of project
     */ 
    public function getProject()
    {
        return $this->project;
    }

    /**
     * Get the value of plainPassword
     */ 
    public function getPlainPassword()
    {
        return $this->plainPassword;
    }
}
