<?php

namespace App\Security;

use App\Entity\Project;
use App\Entity\User;
use App\Entity\UserProject;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;
use Symfony\Component\Security\Core\Security;
use Doctrine\ORM\EntityManagerInterface;

class ProjectVoter extends Voter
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
        if (!$subject instanceof Project) {
            return false;
        }

        return true;
    }

    protected function voteOnAttribute($attribute, $project, TokenInterface $token)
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
                return $this->canView($project, $user);
            case self::ACL_METHODS['CREATE']:
                return $this->canCreate($project, $user);
            case self::ACL_METHODS['UPDATE']:
                return $this->canEdit($project, $user);
            case self::ACL_METHODS['DELETE']:
                return $this->canDelete($project, $user);
        }

        throw new \LogicException('This code should not be reached!');
    }

    private function canView(Project $project, User $user)
    {
        return true;
    }

    private function canCreate(Project $project, User $user)
    {
        $userOwner = $this->em->getRepository('App:UserCompany')->findOneBy(['user'=>$user]);

        if(is_object($userOwner)){
            if($userOwner->getIsProject() === false){
                return false;
            }
        }

        return true;
    }

    private function canEdit(Project $project, User $user)
    {
        $listUsers = $this->em->getRepository('App:UserProject')->findBy(['user' => $user, 'project' => $project]);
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

    private function canDelete(Project $project, User $user)
    {
        $listUsers = $project->getUserProjectByUser($user);
        foreach ($listUsers as $value) {
            if (
                ($value->getUser() == $user) && (UserProject::STATUS_ACCEPTED == $value->getStatus()) &&
                ($value->getIsCreator() || $value->getIsAdmin())
            ) {
                return true;
            }
        }

        return false;
    }
}
