<?php

namespace App\Controller;

use App\Entity\Message;
use App\Entity\UserProject;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Bridge\Doctrine\RegistryInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;
use App\Services\AppHelper;

final class GetProjectsByPositionIdsAction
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
        $offset = $request->query->get('offset');
        $limit = $request->query->get('limit');
        $result     = [];
        $resultrepo      = $em->getRepository('App:Project')->GetProjectsByPositionAction($this->user->getId(), $offset, $limit);
        //$nbrprojects      = $em->getRepository('App:Project')->CountAllProjectsAction($this->user->getId());
        return $resultrepo;/*
        $result["hydra:member"]["totalItems"] = $resultrepo["totalItems"];
        $result["hydra:member"]["member"] = $resultrepo["member"];
        return new Response(json_encode($result), Response::HTTP_OK, array('content-type' => 'application/json'));*/
        
    }
}
