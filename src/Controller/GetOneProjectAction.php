<?php

namespace App\Controller;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Bridge\Doctrine\RegistryInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Doctrine\ORM\EntityManagerInterface;
use ApiPlatform\Core\Bridge\Doctrine\Orm\Paginator;

final class GetOneProjectAction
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

    public function __invoke(Request $request)
    {
        $id = $request->get('id');
        $project = $this->entityManager->getRepository('App:Project')->find($id);

        if (!$project) {
            throw $this->createNotFoundException('Project not found');
        }

        return $project;
        //return $this->json($project, 200, [], ['groups' => ['oneProjectRead']]);
    }
}
