<?php

namespace App\Event;

use App\Entity\UserCompany;
use Symfony\Component\EventDispatcher\Event;
use App\Entity\UserProject;

/**
 * Class UserInvitedEmailEvent.
 */
class EmailAddedCompanyEvent extends Event
{
    const NAME = 'company.added_email';
    protected $userCompany;

    public function __construct(UserCompany $userCompany)
    {
        $this->userCompany = $userCompany;
    }

    public function getUserCompany()
    {
        return $this->userCompany;
    }
}
