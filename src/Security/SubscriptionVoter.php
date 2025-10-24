<?php

namespace App\Security;

use App\Entity\Subscription;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;
use Symfony\Component\Security\Core\Security;
use Doctrine\ORM\EntityManagerInterface;

class SubscriptionVoter extends Voter
{
    // these strings are just invented: you can use anything

    private $security;
    private $em;
    const ACL_METHODS = [
        'GET_ONE' => 'GET_ONE',
        'UPDATE' => 'UPDATE',
        'DELETE' => 'DELETE',
        'CREATE' => 'CREATE',
    ];

    public function __construct(Security $security, EntityManagerInterface $em)
    {
        $this->security = $security;
        $this->em = $em;
    }

    protected function supports($attribute, $subject)
    {
        // if the attribute isn't one we support, return false
        if (!in_array($attribute, self::ACL_METHODS)) {
            return false;
        }

        // only vote on Configuration objects inside this voter
        if (!$subject instanceof Subscription) {
            return false;
        }

        return true;
    }

    protected function voteOnAttribute($attribute, $subscription, TokenInterface $token)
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
                return $this->canView($subscription, $user);
            case self::ACL_METHODS['CREATE']:
                return $this->canCreate($subscription, $user);
            case self::ACL_METHODS['UPDATE']:
                return $this->canEdit($subscription, $user);
            case self::ACL_METHODS['DELETE']:
                return $this->canDelete($subscription, $user);
        }

        throw new \LogicException('This code should not be reached!');
    }

    private function canView(Subscription $subscription, User $user)
    {
        return true;
    }

    private function canCreate(Subscription $subscription, User $user)
    {
        return false;
    }

    private function canEdit(Subscription $subscription, User $user)
    {

        return false;
    }

    private function canDelete(Subscription $subscription, User $user)
    {

        return false;
    }
}
