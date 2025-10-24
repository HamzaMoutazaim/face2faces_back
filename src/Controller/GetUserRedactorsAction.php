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

final class GetUserRedactorsAction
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
        $idproject = $this->appHelper->checkEntityId($request->get('project'), "Project", false);
        $idsubject = $this->appHelper->checkEntityId($request->get('subject'), "Tag", false);
        $idredactor = $this->appHelper->checkEntityId($request->get('redactor'), "User", false);
        if($idredactor === false){
            $idredactor = NULL;
        }
        $result      = $em->getRepository('App:User')->GetUserRedactors($this->user->getId(), $idproject, $idsubject, $idredactor);
        return $result;
        
    }
}
