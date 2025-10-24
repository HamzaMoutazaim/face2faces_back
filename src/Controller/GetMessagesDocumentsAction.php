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

final class GetMessagesDocumentsAction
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
        $idmanager = $this->appHelper->checkEntityId($request->get('author'), "User", false);
        $idrecipient = $this->appHelper->checkEntityId($request->get('recipient'), "User", false);
        $idcopy = $this->appHelper->checkEntityId($request->get('copy'), "User", false);
        $idsubject = null;
        $isAnswered = null;
        if($request->get('subject')) {
            $idsubject = $request->get('subject');
            //die("ok ".$request->get('subject'));
        }
        if($request->get('status')) {
            $isAnswered = $request->get('status');
            //die("ok ".$request->get('subject'));
        }
        $result      = $em->getRepository('App:Message')->GetDocumentTypesForMessages($this->user->getId(), $idproject, $idsubject, $idmanager, $idrecipient, $idcopy, $isAnswered);
        return $result;
        
    }
}
