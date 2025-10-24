<?php

namespace App\Security;

use App\Entity\Tag;
use App\Entity\Message;
use App\Entity\User;
use App\Entity\UserProject;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;
use Symfony\Component\Security\Core\Security;

class TagVoter extends Voter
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
        if (!$subject instanceof Tag) {
            return false;
        }

        return true;
    }

    protected function voteOnAttribute($attribute, $tag, TokenInterface $token)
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
                return $this->canView($tag, $user);
            case self::ACL_METHODS['UPDATE']:
                return $this->canEdit($tag, $user);
            case self::ACL_METHODS['CREATE']:
                return $this->canCreate($tag, $user);
            case self::ACL_METHODS['DELETE']:
                return $this->canDelete($tag, $user);
        }

        throw new \LogicException('This code should not be reached!');
    }

    private function canView(Tag $tag, User $user)
    {
        $listUsers = $tag->getProject()->getUserProjectByUser($user);

        foreach ($listUsers as $value) {
            if ($value->getUser() == $user && UserProject::STATUS_ACCEPTED == $value->getStatus()) {
                return true;
            }
        }

        return false;
    }

    private function canEdit(Tag $tag, User $user)
    {
        return $this->canDelete($tag, $user);
    }

    private function canCreate(Tag $tag, User $user)
    {
        $listUsers = $tag->getProject()->getUserProjectByUser($user);

        foreach ($listUsers as $value) {
            if (
                ($value->getUser() == $user) && (UserProject::STATUS_ACCEPTED == $value->getStatus())/* &&
                ($value->getIsAdmin() || $value->getIsCreator())*/
            ) {
                return true;
            }
        }

        return false;
    }

    private function canDelete(Tag $tag, User $user)
    {
        $listUsers = $tag->getProject()->getUserProjectByUser($user);
        foreach ($listUsers as $value) {
            if (
                ($value->getUser() == $user) && (UserProject::STATUS_ACCEPTED == $value->getStatus())/* &&
                ($value->getIsAdmin() || $value->getIsCreator())*/
            ) {
                return true;
            }
        }

        return false;
    }
}
