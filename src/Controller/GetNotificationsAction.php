<?php

namespace App\Controller;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Bridge\Doctrine\RegistryInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;
use App\Services\AppHelper;
use App\Services\AppPush;

final class GetNotificationsAction
{
    private $appHelper;
    private $doctrine;
    private $user;
    private $container;
    private $entityManager;
    // private $push;

    // public function __construct( AppPush $push, AppHelper $appHelper, RegistryInterface $doctrine, TokenStorageInterface $tokenStorage, ContainerInterface $container, EntityManagerInterface $entityManager)
    // {
    //     $this->appHelper = $appHelper;
    //     $this->doctrine = $doctrine;
    //     $this->user = $tokenStorage->getToken()->getUser();
    //     $this->container = $container;
    //     $this->entityManager = $entityManager;
    //     $this->push = $push;
    // }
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
         // $this->w->send([
         //      'type' => 'user-invited-project',
         //      'projectId' => "/api/projects/136962f3-9c28-4103-961a-899f7862122a",
         //      'projectName' => "Test proj",
         //      'messageId' => "12",
         //      'number' => "1",
         //      'silent' => false,
         //      'deviceToken' => "f965c2da8aa6dbf9dca95fc0ee89ba66e508223e97cfe520f60eb38915030ab9",
         //      'platform' => "ios",
         //      'title' => "Moktar",
         //      'body' => "Vous a invité dans un projet",
         //    ]);
         // die("ok");
        $em = $this->doctrine->getManager();
        $actor = $em->getRepository('App:Message')->getNotifByUser($this->user);
        $copy = $em->getRepository('App:Copy')->getNotifByUser($this->user);

        $actor = $this->appHelper->changeKeyArray($actor, "id", "/api/projects/");
        $copy  = $this->appHelper->changeKeyArray($copy, "id", "/api/projects/");
        $merge = $this->appHelper->sumArrays($actor, $copy);

        return new Response(json_encode(array_values($merge)), Response::HTTP_OK, array('content-type' => 'application/json'));
    }
}
