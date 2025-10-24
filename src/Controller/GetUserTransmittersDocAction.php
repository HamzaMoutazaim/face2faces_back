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

final class GetUserTransmittersDocAction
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
        $isThematic = $request->get('isThematic', null);
        $isGeneral = $request->get('isGeneral', null);
        $idsubject = null;
        if($request->get('subject')) {
            $idsubject = $request->get('subject');
            //die("ok ".$request->get('subject'));
        } else $idsubject = null;
        //$idsubject = $this->appHelper->checkEntityId($request->get('subject'), "Tag", false);
        $result      = $em->getRepository('App:User')->GetUserTransmittersDoc($this->user->getId(), $idproject, $idsubject, $isThematic, $isGeneral);
        return $result;
        
    }
}
