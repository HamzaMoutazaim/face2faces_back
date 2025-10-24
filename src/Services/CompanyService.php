<?php

namespace App\Services;

use App\Entity\UserCompany;
use Doctrine\ORM\EntityManagerInterface;
use App\Entity\Configuration;

class CompanyService
{
    private $em;

    public function __construct(EntityManagerInterface $entityManager)
    {
        $this->em = $entityManager;
    }

    public function addUserCompanyIfNeeded($company, $user, $isAdmin, $flush=false){
        $userCompany = $this->em->getRepository('App:UserCompany')->findOneBy(
            ['company'=> $company, 'user'=>$user]
        );

        if(!is_object($userCompany)){
            $userCompany = New UserCompany();
            $userCompany->setCompany($company);
            $userCompany->setUser($user);
            $userCompany->setIsAdmin($isAdmin);
            $userCompany->setIsProject($isAdmin);
            $this->em->persist($userCompany);

            if($flush) $this->em->flush();
        }
    }


    public function saveFile($company, $file)
    {
        if (isset($file)) {
            $company->setImageFile($file);
            $this->em->persist($company);
            $this->em->flush();

            return $company;
        }
        return false;
    }


}
