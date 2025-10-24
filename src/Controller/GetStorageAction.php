<?php

namespace App\Controller;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Bridge\Doctrine\RegistryInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;
use App\Services\AppHelper;
use App\Services\AppPush;
use App\Entity\UserProject;

final class GetStorageAction
{
    private $appHelper;
    private $user;
    private $container;
    private $entityManager;
    private $em;

     public function __construct( AppHelper $appHelper, RegistryInterface $doctrine, TokenStorageInterface $tokenStorage, ContainerInterface $container, EntityManagerInterface $entityManager)
    {
        $this->appHelper     = $appHelper;
        $this->em            = $doctrine->getManager();
        $this->user          = $tokenStorage->getToken()->getUser();
        $this->container     = $container;
        $this->entityManager = $entityManager;
    }


    public function __invoke(Request $request)
    {
        $company = $this->user->getCompany();
        $stats     = [];
        $stats["hydra:member"]["totalsize"]        = $this->getStorageForPack($company->getSubscriptionPack());
        $stats["hydra:member"]["packname"]        = $company->getSubscriptionPack();
        $stats["hydra:member"]["usedsize"]        = $this->em->getRepository("App:Company")->getTotalSize($company->getId());
        $stats["hydra:member"]["filsize"]        = $this->em->getRepository("App:Company")->getFilSize($company->getId());
        $stats["hydra:member"]["blocsize"]        = $this->em->getRepository("App:Company")->getBlocSize($company->getId());

        return new Response(json_encode($stats), Response::HTTP_OK, array('content-type' => 'application/json'));
    }

    public function getStorageForPack($packType) {
        switch ($packType) {
            case 'starter':
                return 5 * 1024 * 1024 * 1024; // 5 Go
            case 'basic':
                return 10 * 1024 * 1024 * 1024; // 10 Go
            case 'medium':
                return 25 * 1024 * 1024 * 1024; // 20 Go
            case 'pro':
                return 50 * 1024 * 1024 * 1024; // 20 Go
            case 'gold':
                return 100 * 1024 * 1024 * 1024; // 20 Go
            default:
                return 0; // Aucun stockage
        }
    }
}
