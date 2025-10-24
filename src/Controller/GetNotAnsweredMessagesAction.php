<?php

namespace App\Controller;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Bridge\Doctrine\RegistryInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use ApiPlatform\Core\Bridge\Symfony\Validator\Exception\ValidationException;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use App\Services\AppHelper;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;

final class GetNotAnsweredMessagesAction
{
    private $doctrine;
    private $user;
    private $container;
    private $authorizationChecker;
    private $appHelper;
    private  $dispatcher;

    public function __construct(RegistryInterface $doctrine, TokenStorageInterface $tokenStorage, ContainerInterface $container, AuthorizationCheckerInterface $authorizationChecker, AppHelper $appHelper, EventDispatcherInterface $dispatcher)
    {
        $this->doctrine = $doctrine;
        $this->user = $tokenStorage->getToken()->getUser();
        $this->container = $container;
        $this->authorizationChecker = $authorizationChecker;
        $this->appHelper = $appHelper;
        $this->dispatcher = $dispatcher;

    }

    public function __invoke(Request $request)
    {
        $page = $request->query->getInt('page', 1);
        $project = $request->query->get('project');
        $em              = $this->doctrine->getManager();
        $perPage = $request->query->getInt('perPage', 30);
        $result      =  $em->getRepository('App:Message')->getNotAnsweredMessages($project, $page, $perPage, $this->user->getId());
        return $result;
    }
}
