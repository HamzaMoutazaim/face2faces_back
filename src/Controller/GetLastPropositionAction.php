<?php

namespace App\Controller;

use App\Entity\Message;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Bridge\Doctrine\RegistryInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;
use App\Services\AppHelper;

final class GetLastPropositionAction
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
        $result      = $em->getRepository('App:Message')->getLastProposition($request->get('id'));
        if (count($result) > 0 ){
            return $result[0];
        }
        return [];
        
    }
}
