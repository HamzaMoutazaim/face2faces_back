<?php

namespace App\Security;

use App\Entity\UserProject;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;
use Symfony\Component\Security\Core\Security;

class UserProjectVoter extends Voter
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
        if (!$subject instanceof UserProject) {
            return false;
        }

        return true;
    }

    protected function voteOnAttribute($attribute, $userProject, TokenInterface $token)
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
                return $this->canView($userProject, $user);
            case self::ACL_METHODS['UPDATE']:
                return $this->canEdit($userProject, $user);
            case self::ACL_METHODS['CREATE']:
                return $this->canCreate($userProject, $user);
            case self::ACL_METHODS['DELETE']:
                return $this->canDelete($userProject, $user);
        }

        throw new \LogicException('This code should not be reached!');
    }

    private function canView(UserProject $userProject, User $user)
    {
        $listUsers = $userProject->getProject()->getUserProjectByUser($user);

        foreach ($listUsers as $value) {
            if ($value->getUser() == $user && UserProject::STATUS_ACCEPTED == $value->getStatus()) {
                return true;
            }
        }

        return false;
    }

    private function canEdit(UserProject $userProject, User $user)
    {
        if ($userProject->getStatusWasChanged() && !$userProject->getAclWasChanged()) {
            if ($userProject->getUser() == $user) {
                return true;
            }
        } elseif (!$userProject->getStatusWasChanged()) {
            $listUsers = $userProject->getProject()->getUserProjectByUser($user);
            foreach ($listUsers as $value) {
                if (
                        $value->getUser() == $user &&
                        UserProject::STATUS_ACCEPTED == $value->getStatus() &&
                        ($value->getIsAdmin() || $value->getIsCreator())
                ) {
                    return true;
                }
            }
        }

        return false;
    }

    private function canCreate(UserProject $userProject, User $user)
    {
        $listUsers = $userProject->getProject()->getUserProjectByUser($user);

        foreach ($listUsers as $value) {
            if (
                ($value->getUser() == $user) && (UserProject::STATUS_ACCEPTED == $value->getStatus()) &&
                ($value->getIsAdmin() || $value->getIsCreator())
            ) {
                return true;
            }
        }

        return false;
    }

    private function canDelete(UserProject $userProject, User $user)
    {
        $listUsers = $userProject->getProject()->getUserProjectByUser($user);
        foreach ($listUsers as $value) {
            if (
                ($value->getUser() == $user) && (UserProject::STATUS_ACCEPTED == $value->getStatus()) &&
                ($value->getIsAdmin() || $value->getIsCreator())
            ) {
                return true;
            }
        }

        return false;
    }
}
