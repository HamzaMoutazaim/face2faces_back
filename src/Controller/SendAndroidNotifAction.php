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
use App\Services\AppPush;

final class SendAndroidNotifAction
{
    private $appHelper;
    private $doctrine;
    private $user;
    private $container;
    private $entityManager;
    private $push;


    public function __construct( AppPush $push, AppHelper $appHelper, RegistryInterface $doctrine, TokenStorageInterface $tokenStorage, ContainerInterface $container, EntityManagerInterface $entityManager)
    {
        $this->appHelper = $appHelper;
        $this->doctrine = $doctrine;
        $this->user = $tokenStorage->getToken()->getUser();
        $this->container = $container;
        $this->entityManager = $entityManager;
        $this->push = $push;
    }


    public function __invoke(Request $request)
    {
        $page = $request->query->getInt('page', 1);
        $project = $request->query->get('project');
        $em              = $this->doctrine->getManager();
        return $this->push->send([
            'type' => 'test',
            //'deviceToken' => 'd5jIlXy1RPqY4GOt3c2hlg:APA91bGLjXim3jrIuHQCBuiq5Vda3yORuC7SrR2D3rPhR7T9DNmxMKDa7g-pBNyQDsMwjnyaZk7eSAUd0lkuQzGGqhAGuLiYwszRnqQ6HO8_d8VhjJHcBTk',
            //'platform' => 'IOS',
            'deviceToken' => 'cdSCqDxfRC6E-7-u7uYwP3:APA91bEv9btWPLD0Ur9Dibxl2Mw66UoB7_9aXw6YhEo-fNQCwncUuVWk_9Am0SMvw49iMyzeWtTU7frm6P7fvSoDwkShXx1T8orhjhHFl-7LRLWcnxLfm9E',
            'platform' => 'ANDROID',
            'projectName' => 'Test IOS',
            'projectId' => 'ok',
            'messageId' => null,
            'actionId' => null,
            'boardId' => null,
            'number' => null,
            'silent' => 1,
            'title' => 'Firas test',
            'subtitle' => "SuperCanal : sss",
            'sound' => 1,
            'body' => 'test body 22',
            'sender' => '',
            'subject' => ''
        ]);
        return "sended";
    }
}
