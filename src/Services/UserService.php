<?php

namespace App\Services;

use Doctrine\ORM\EntityManagerInterface;

class UserService
{
    public function __construct(EntityManagerInterface $entityManager)
    {
        $this->em = $entityManager;
    }

    public function saveFile($user, $file)
    {
        if (isset($file)) {
            $user->setImageFile($file);
            $this->em->persist($user);
            $this->em->flush();

            return $user;
        }

        return false;
    }

    public function fetchPosUser($givenName, $familyName, $email)
    {
        $position = $this->em->getRepository('App:User')->getCountSameFullname($givenName, $familyName, $email);
        $rtn = [];
        $fullname = $givenName.' '.$familyName;
        $rtn['position'] = ($position + 1);
        $rtn['fullNamePos'] = $position ? $fullname.' '.($position + 1) : $fullname;

        return $rtn;
    }

    public function setCompanyUser($user)
    {
        $userProject = $this->em->getRepository('App:UserProject')->findOneBy(['email'=>$user->getEmail()]);
        if(is_object($userProject))
        {
            $user->setCompany($userProject->getCompany());
        } else {
            $userConfiguration = $this->em->getRepository('App:Configuration')->findOneBy(['value'=>$user->getEmail()]);
            if(is_object($userConfiguration)){
                $user->setCompany($userConfiguration->getCompany());
            }
        }
        return $user;
    }
}
