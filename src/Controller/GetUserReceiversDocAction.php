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

final class GetUserReceiversDocAction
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
        if($request->get('subject') != null) {
            $idsubject = $request->get('subject');
            //die("ok ".$request->get('subject'));
        } else $idsubject = null;
        $idmanager = null;
        if($request->get('manager') != null && $request->get('manager') != 'null') $idmanager = $this->appHelper->checkEntityId($request->get('manager'), "User", false);
        $result      = $em->getRepository('App:User')->GetUserReceiversDoc($this->user->getId(), $idproject, $idsubject, $idmanager, $isThematic, $isGeneral);
        return $result;
        
    }
}
