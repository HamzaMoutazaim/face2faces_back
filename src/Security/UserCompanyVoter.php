<?php

namespace App\Security;

use App\Entity\UserCompany;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;
use Symfony\Component\Security\Core\Security;
use Doctrine\ORM\EntityManagerInterface;

class UserCompanyVoter extends Voter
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
        if (!$subject instanceof UserCompany) {
            return false;
        }

        return true;
    }

    protected function voteOnAttribute($attribute, $userCompany, TokenInterface $token)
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
                return $this->canView($userCompany, $user);
            case self::ACL_METHODS['CREATE']:
                return $this->canCreate($userCompany, $user);
            case self::ACL_METHODS['UPDATE']:
                return $this->canEdit($userCompany, $user);
            case self::ACL_METHODS['DELETE']:
                return $this->canDelete($userCompany, $user);
        }

        throw new \LogicException('This code should not be reached!');
    }

    private function canView(UserCompany $userCompany, User $user)
    {

        $userOwner = $this->em->getRepository('App:UserCompany')->findOneBy([
            'company'=> $userCompany->getCompany(),
            'user'=>$user
        ]);

        if(
            is_object($userOwner) && $userOwner->getIsAdmin() &&
            $userCompany->getCompany() == $userOwner->getCompany()
        ){
            return true;
        }
        return false;
    }

    private function canCreate(UserCompany $userCompany, User $user)
    {
        return $this->canEdit($userCompany, $user);
    }

    private function canEdit(UserCompany $userCompany, User $user)
    {

        $userOwner = $this->em->getRepository('App:UserCompany')->findOneBy([
            'company'=> $userCompany->getCompany(),
            'user'=>$user
        ]);

        if(
            $userCompany->getCompany()->getUser() == $user ||
            $userCompany->getUser() == $user ||
            (is_object($userOwner) && $userOwner->getIsAdmin())
        ){
            return true;
        }

        return false;
    }

    private function canDelete(UserCompany $userCompany, User $user)
    {

        return $this->canEdit($userCompany, $user);
    }
}
