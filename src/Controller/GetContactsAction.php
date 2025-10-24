<?php

namespace App\Controller;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Bridge\Doctrine\RegistryInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Doctrine\ORM\EntityManagerInterface;
use ApiPlatform\Core\Bridge\Doctrine\Orm\Paginator;

final class GetContactsAction
{
    private $doctrine;
    private $user;
    private $container;
    private $entityManager;

    public function __construct(RegistryInterface $doctrine, TokenStorageInterface $tokenStorage, ContainerInterface $container, EntityManagerInterface $entityManager)
    {
        $this->doctrine = $doctrine;
        $this->user = $tokenStorage->getToken()->getUser();
        $this->container = $container;
        $this->entityManager = $entityManager;
    }

    public function __invoke(Request $request): Paginator
    {
        $request->
        $itemPerPage = $this->container->getParameter('api_platform.collection.pagination.items_per_page');
        $page = (int) $request->query->get('page', 1);
        $firstResult = ($page - 1) * 100;
        $em = $this->doctrine->getManager();
        $users = $em->getRepository('App:User')->searchUserMine($this->user, $firstResult, $itemPerPage);
        return $users;
    }
}
