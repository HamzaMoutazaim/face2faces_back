<?php

namespace App\EventSubscriber;

use ApiPlatform\Core\EventListener\EventPriorities;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\GetResponseForControllerResultEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\HttpKernel\Event\GetResponseEvent;

final class TaskSubscriber implements EventSubscriberInterface
{
    private $tokenStorage;
    private $authorizationChecker;
    private $em;

    public function __construct(EntityManagerInterface $em, TokenStorageInterface $tokenStorage, AuthorizationCheckerInterface $authorizationChecker)
    {
        $this->tokenStorage = $tokenStorage;
        $this->authorizationChecker = $authorizationChecker;
        $this->em = $em;
    }

    public static function getSubscribedEvents()
    {
        return [
            KernelEvents::VIEW => [
                ['onPostTask', EventPriorities::PRE_WRITE],
                ['onPutTask', EventPriorities::PRE_WRITE],
            ],
        ];
    }


    public function onPostTask(GetResponseForControllerResultEvent $event)
    {
        $task = $event->getControllerResult();
        $request = $event->getRequest();
        if ('api_tasks_post_collection' !== $request->attributes->get('_route')) {
            return;
        }

        if (
            ($this->authorizationChecker->isGranted('ROLE_ADMIN') && null == $task->getUser()) ||
            !$this->authorizationChecker->isGranted('ROLE_ADMIN')
        ) {
            $user = $this->tokenStorage->getToken()->getUser();
            $task->setCreator($user);
            $task->setProject($task->getAction()->getProject());
        }
    }

    public function onPutTask(GetResponseForControllerResultEvent $event)
    {
        $task = $event->getControllerResult();
        $request = $event->getRequest();
        if ('api_tasks_put_item' !== $request->attributes->get('_route')) {
            return;
        }

        $task->setDateModified(new \DateTime('now'));
    }
}
