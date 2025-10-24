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
use App\Event\MessageTransferedEvent;
use App\Entity\Message;
use Symfony\Component\Finder\Exception\AccessDeniedException;
use Doctrine\ORM\EntityManagerInterface;

final class MarkAsReadProjectAction
{
    private $em;
    private $user;
    private $container;
    private $authorizationChecker;
    private $appHelper;
    private $dispatcher;

    public function __construct(EntityManagerInterface $em, TokenStorageInterface $tokenStorage, ContainerInterface $container, AuthorizationCheckerInterface $authorizationChecker, AppHelper $appHelper, EventDispatcherInterface $dispatcher)
    {
        $this->em = $em;
        $this->user = $tokenStorage->getToken()->getUser();
        $this->container = $container;
        $this->authorizationChecker = $authorizationChecker;
        $this->appHelper = $appHelper;
        $this->dispatcher = $dispatcher;

    }

    public function __invoke(Request $request, $idproject)
    {
        $em = $this->doctrine->getManager();
        die("req ".$request->get("idproject")."   project  ".$idproject);
        //$idproject = $this->appHelper->checkEntityId($request->get('project'), "Project", false);
        $this->em->getRepository('App:UserProject')->markReadProjectUser($this->user->getId(), $idproject);
        return "updated successfully";
    }
}
