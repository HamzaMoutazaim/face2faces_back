<?php

namespace App\Security;

use App\Entity\Formula;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;
use Symfony\Component\Security\Core\Security;
use Doctrine\ORM\EntityManagerInterface;

class FormulaVoter extends Voter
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
        if (!$subject instanceof Formula) {
            return false;
        }

        return true;
    }

    protected function voteOnAttribute($attribute, $formula, TokenInterface $token)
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
                return $this->canView($formula, $user);
            case self::ACL_METHODS['CREATE']:
                return $this->canCreate($formula, $user);
            case self::ACL_METHODS['UPDATE']:
                return $this->canEdit($formula, $user);
            case self::ACL_METHODS['DELETE']:
                return $this->canDelete($formula, $user);
        }

        throw new \LogicException('This code should not be reached!');
    }

    private function canView(Formula $formula, User $user)
    {
        return true;
    }

    private function canCreate(Formula $formula, User $user)
    {
        return false;
    }

    private function canEdit(Formula $formula, User $user)
    {

        return false;
    }

    private function canDelete(Formula $formula, User $user)
    {

        return false;
    }
}
