<?php

namespace App\Controller;

use App\Entity\Configuration;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Bridge\Doctrine\RegistryInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;
use App\Services\AppHelper;

final class TotalNotifAction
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
        $page = $request->query->getInt('page', 1);
        $em              = $this->doctrine->getManager();
        $perPage = $request->query->getInt('perPage', 30);
        $result     = [];
        //$messages = $message->getMessagesForUser($userId, $page, $perPage);
        $result["hydra:member"]["sent"]      = count($em->getRepository('App:Message')->getAllMessagesSent($page, $perPage, $this->user->getId()));
        $result["hydra:member"]["receive"]       = count($em->getRepository('App:Message')->getAllMessagesReceive($page, $perPage, $this->user->getId()));
        $result["hydra:member"]["copy"]       = count($em->getRepository('App:Message')->getAllMessagesCopy($page, $perPage, $this->user->getId()));
        $result["hydra:member"]["comment"]      = count($em->getRepository('App:Message')->getAllMessagesComment($page, $perPage, $this->user->getId()));
        $result["hydra:member"]["instant"]      = $em->getRepository('App:UserProject')->getTotalMessagesInstant($this->user->getId());
        $result["hydra:member"]["invitations"]      = $em->getRepository('App:UserProject')->getAllInvitations($this->user->getId());
        $result["hydra:member"]["all"] = $result["hydra:member"]["sent"] + $result["hydra:member"]["receive"] + $result["hydra:member"]["copy"] + $result["hydra:member"]["comment"] + $result["hydra:member"]["instant"] + $result["hydra:member"]["invitations"];
        
        //$stats["hydra:member"]["totalUser"]        = $this->em->getRepository("App:User")->countBy([]);
        return new Response(json_encode($result), Response::HTTP_OK, array('content-type' => 'application/json'));
        //return $result;
    }
}
