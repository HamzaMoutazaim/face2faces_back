<?php

namespace App\Security;

use App\Entity\Configuration;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;
use Symfony\Component\Security\Core\Security;

class ConfigurationVoter extends Voter
{
    // these strings are just invented: you can use anything

    private $security;
    const ACL_METHODS = [
        'GET_ONE' => 'GET_ONE',
        'UPDATE' => 'UPDATE',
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
        if (!$subject instanceof Configuration) {
            return false;
        }

        return true;
    }

    protected function voteOnAttribute($attribute, $configuration, TokenInterface $token)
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
                return $this->isOwnByCurrentUser($configuration, $user);
            case self::ACL_METHODS['UPDATE']:
                return $this->isOwnByCurrentUser($configuration, $user);
        }

        throw new \LogicException('This code should not be reached!');
    }

    private function isOwnByCurrentUser(Configuration $configuration, User $user)
    {
        if ($configuration->getUser() == $user) {
            return true;
        }

        return false;
    }
}
