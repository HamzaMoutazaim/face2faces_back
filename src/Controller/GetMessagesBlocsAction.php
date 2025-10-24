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

final class GetMessagesBlocsAction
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
        $status = $request->get('status', null);
        $isMessageDisabled = false;
        $isMessageAnswered = null;
        $typemessage = null;
        if($request->get('status')) {
            $status = $request->get('status');
            if($status != 'archived'){
                $isMessageDisabled = false;
                $isMessageAnswered = $status;
                $typemessage = 'QUESTION';
            } else {
                $isMessageDisabled = true;
                $typemessage = 'QUESTION';
            }
        } 
        $result      = $em->getRepository('App:Message')->GetBlocsTypesForMessages($this->user->getId(), $idproject, $isMessageAnswered, $isMessageDisabled, $typemessage);
        return $result;
        
    }
}
