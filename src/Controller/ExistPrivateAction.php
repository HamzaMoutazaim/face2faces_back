<?php

namespace App\Controller;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Bridge\Doctrine\RegistryInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Doctrine\ORM\EntityManagerInterface;
use ApiPlatform\Core\Bridge\Doctrine\Orm\Paginator;
use App\Services\AppHelper;

final class ExistPrivateAction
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
        $result = false;
        $result      = $em->getRepository('App:Project')->checkPrivateProject($request->get('email'), $this->user->getEmail());
        return $result;
    }
}
