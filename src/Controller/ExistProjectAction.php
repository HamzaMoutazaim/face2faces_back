<?php

namespace App\Controller;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Bridge\Doctrine\RegistryInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Doctrine\ORM\EntityManagerInterface;
use ApiPlatform\Core\Bridge\Doctrine\Orm\Paginator;
use App\Services\AppHelper;

final class ExistProjectAction
{
    private $doctrine;
    private $user;
    private $container;
    private $entityManager;

    public function __construct(AppHelper $appHelper, RegistryInterface $doctrine, TokenStorageInterface $tokenStorage, ContainerInterface $container, EntityManagerInterface $entityManager)
    {
        $this->doctrine = $doctrine;
        $this->user = $tokenStorage->getToken()->getUser();
        $this->container = $container;
        $this->entityManager = $entityManager;
        $this->appHelper = $appHelper;
    }

    public function __invoke(Request $request)
    {
        $em              = $this->doctrine->getManager();
        //$idcompany = $this->appHelper->checkEntityId($user->getCompany()->getId(), "Company", false);
        //$company   = $em->getRepository('App:Company')->find($idcompany);
        $company = $this->user->getCompany();
        $result = false;
        if($company){
            $result      = $em->getRepository('App:Project')->checkProjectExist($request->get('libelle'), $company);
        }
        return $result;
    }
}
