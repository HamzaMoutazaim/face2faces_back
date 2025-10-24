<?php

namespace App\Security;

use App\Entity\Company;
use App\Entity\User;
use App\Entity\UserCompany;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;
use Symfony\Component\Security\Core\Security;
use Doctrine\ORM\EntityManagerInterface;

class CompanyVoter extends Voter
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
        if (!$subject instanceof Company) {
            return false;
        }

        return true;
    }

    protected function voteOnAttribute($attribute, $company, TokenInterface $token)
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
                return $this->canView($company, $user);
            case self::ACL_METHODS['CREATE']:
                return $this->canCreate($company, $user);
            case self::ACL_METHODS['UPDATE']:
                return $this->canEdit($company, $user);
            case self::ACL_METHODS['DELETE']:
                return $this->canDelete($company, $user);
        }

        throw new \LogicException('This code should not be reached!');
    }

    private function canView(Company $company, User $user)
    {
        return true;
    }

    private function canCreate(Company $company, User $user)
    {
        return true;
    }

    private function canEdit(Company $company, User $user)
    {
        /*
        $userCompany = $this->em->getRepository('App:UserCompany')->findOneBy([
            'company'=> $company,
            'user'=>$user
        ]);
        if($company->getUser() == $user || (is_object($userCompany) && $userCompany->getIsAdmin())){
            return true;
        }
        return false;*/
        return true;
    }

    private function canDelete(Company $company, User $user)
    {
        return $this->canEdit($company, $user);
    }
}
