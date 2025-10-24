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

final class AllNotifAction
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
        $project = $request->query->get('project');
        $em              = $this->doctrine->getManager();
        $perPage = $request->query->getInt('perPage', 30);
        $result     = [];
        //$messages = $message->getMessagesForUser($userId, $page, $perPage);
        $result["hydra:member"]["sent"]      = count($em->getRepository('App:Message')->getMessagesRecUnread($project, $page, $perPage, $this->user->getId()));
        $result["hydra:member"]["receive"]       = count($em->getRepository('App:Message')->getMessagesReceive($project, $page, $perPage, $this->user->getId()));
        $result["hydra:member"]["copy"]       = count($em->getRepository('App:Message')->getMessagesCopy($project, $page, $perPage, $this->user->getId()));
        $result["hydra:member"]["comment"]      = count($em->getRepository('App:Message')->getMessagesComment($project, $page, $perPage, $this->user->getId()));
        $result["hydra:member"]["all"] = $result["hydra:member"]["sent"] + $result["hydra:member"]["receive"] + $result["hydra:member"]["copy"] + $result["hydra:member"]["comment"];
        
        //$stats["hydra:member"]["totalUser"]        = $this->em->getRepository("App:User")->countBy([]);
        return new Response(json_encode($result), Response::HTTP_OK, array('content-type' => 'application/json'));
        //return new Response(phpinfo(), Response::HTTP_OK, array('content-type' => 'application/json'));
        //return $result;
    }
}
