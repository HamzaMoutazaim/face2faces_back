<?php

namespace App\Controller;

use App\Entity\Action;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Bridge\Doctrine\RegistryInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;
use App\Services\AppHelper;

final class FetchRecipientAction
{
    private $appHelper;
    private $doctrine;
    private $user;
    private $container;
    private $entityManager;


    public function __construct( AppHelper $appHelper, RegistryInterface $doctrine, TokenStorageInterface $tokenStorage, ContainerInterface $container, EntityManagerInterface $entityManager)
    {
        $this->appHelper = $appHelper;
        $this->doctrine = $doctrine;
        $this->user = $tokenStorage->getToken()->getUser();
        $this->container = $container;
        $this->entityManager = $entityManager;
    }


    public function __invoke(Request $request)
    {
        $em              = $this->doctrine->getManager();

        $result      = $em->getRepository('App:User')->findAll();
        return new Response($result, Response::HTTP_OK);
        /*
        $query = $em->createQuery(
            'SELECT m
            FROM App\Entity\Message m
            WHERE m.type != :type'
        )->setParameter('type', 'QUESTION');
        $result = $query->getResult();
        return new Response(json_encode($result), Response::HTTP_OK);
        */
    }
}
