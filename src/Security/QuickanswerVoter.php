<?php

namespace App\Security;

use App\Entity\Quickanswer;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;
use Symfony\Component\Security\Core\Security;

class QuickanswerVoter extends Voter
{
    // these strings are just invented: you can use anything

    private $security;
    const ACL_METHODS = [
        'GET_ONE' => 'GET_ONE',
        'UPDATE' => 'UPDATE',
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

        // only vote on Configuration objects inside this voter
        if (!$subject instanceof Quickanswer) {
            return false;
        }

        return true;
    }

    protected function voteOnAttribute($attribute, $quickanswer, TokenInterface $token)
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
                return $this->isOwnByCurrentUser($quickanswer, $user);
            case self::ACL_METHODS['UPDATE']:
                return $this->isOwnByCurrentUser($quickanswer, $user);
            case self::ACL_METHODS['DELETE']:
                return $this->isOwnByCurrentUser($quickanswer, $user);
        }

        throw new \LogicException('This code should not be reached!');
    }

    private function isOwnByCurrentUser(Quickanswer $quickanswer, User $user)
    {
        if ($quickanswer->getUser() == $user) {
            return true;
        }

        return false;
    }
}
