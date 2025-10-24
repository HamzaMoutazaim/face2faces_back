<?php

namespace App\Security;

use App\Entity\Copy;
use App\Entity\Message;
use App\Entity\User;
use App\Entity\UserProject;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;
use Symfony\Component\Security\Core\Security;

class CopyVoter extends Voter
{
    // these strings are just invented: you can use anything

    private $security;
    const ACL_METHODS = [
        'GET_ONE' => 'GET_ONE',
        'UPDATE' => 'UPDATE',
        'CREATE' => 'CREATE',
        'DELETE' => 'DELETE',
    ];

    public function __construct(Security $security)
    {
        $this->security = $security;
    }

    protected function supports($attribute, $subject)
    {
        // if the attribute isn't one we support, return false
        if (!in_array($attribute, self::ACL_METHODS)) {
            return false;
        }

        // only vote on Message objects inside this voter
        if (!$subject instanceof Copy) {
            return false;
        }

        return true;
    }

    protected function voteOnAttribute($attribute, $copy, TokenInterface $token)
    {
        if ($this->security->isGranted('ROLE_ADMIN')) {
            return true;
        }

        $user = $token->getUser();
        if (!$user instanceof User) {
            return false;
        }

        switch ($attribute) {
            case self::ACL_METHODS['GET_ONE']:
                return $this->canView($copy, $user);
            case self::ACL_METHODS['UPDATE']:
                return $this->canEdit($copy, $user);
            case self::ACL_METHODS['CREATE']:
                return $this->canCreate($copy, $user);
            case self::ACL_METHODS['DELETE']:
                return $this->canDelete($copy, $user);
        }

        throw new \LogicException('This code should not be reached!');
    }

    private function canView(Copy $copy, User $user)
    {
        $message = $copy->getMessage();
        $listUsers = $message->getProject()->getUserProjectByUser($user);
        foreach ($listUsers as $value) {
            if ($value->getUser() == $user && UserProject::STATUS_ACCEPTED == $value->getStatus()) {
                return true;
            }
        }

        return false;
    }

    private function canEdit(Copy $copy, User $user)
    {
        if ($copy->getUser() == $user) {
            return true;
        }

        return false;
    }

    private function canCreate(Copy $copy, User $user)
    {
        $message = $copy->getMessage();
        $listUsers = $message->getProject()->getUserProjectByUser($user);
        $isMember = $message->getProject()->getUserProjectByUser($copy->getUser());

        if (!count($isMember)) {
            return false;
        }

        foreach ($listUsers as $value) {
            if (
                ($value->getUser() == $user) && (UserProject::STATUS_ACCEPTED == $value->getStatus()) &&
                ($user === $message->getAuthor() || $value->getIsAdmin() || $value->getIsCreator())
            ) {
                return true;
            }
        }

        return false;
    }

    private function canDelete(Copy $copy, User $user)
    {
        $message = $copy->getMessage();
        $listUsers = $message->getProject()->getUserProjectByUser($user);
        foreach ($listUsers as $value) {
            if (
                ($value->getUser() == $user) && (UserProject::STATUS_ACCEPTED == $value->getStatus()) &&
                ($user === $message->getAuthor() || $value->getIsAdmin() || $value->getIsCreator())
            ) {
                return true;
            }
        }

        return false;
    }
}
