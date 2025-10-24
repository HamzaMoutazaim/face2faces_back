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

final class SendNotifAction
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
        //$messages = $message->getMessagesForUser($userId, $page, $perPage);
        $result      = $em->getRepository('App:Message')->getMessagesSent($project, $page, $perPage, $this->user->getId());
        return $result;
    }
}
