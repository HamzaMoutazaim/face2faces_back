<?php

namespace App\EventSubscriber;

use ApiPlatform\Core\EventListener\EventPriorities;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\GetResponseForControllerResultEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use App\Event\UserReminderMessageEvent;

final class RecallSubscriber implements EventSubscriberInterface
{
    private $tokenStorage;
    private $authorizationChecker;

    public function __construct(TokenStorageInterface $tokenStorage, EventDispatcherInterface $dispatcher, AuthorizationCheckerInterface $authorizationChecker)
    {
        $this->tokenStorage = $tokenStorage;
        $this->dispatcher = $dispatcher;
        $this->authorizationChecker = $authorizationChecker;
    }

    public static function getSubscribedEvents()
    {
        return [
            KernelEvents::VIEW => [
                ['onPostRecall', EventPriorities::PRE_VALIDATE],
                ['afterPostRecall', EventPriorities::POST_WRITE],
            ],
        ];
    }

    public function onPostRecall(GetResponseForControllerResultEvent $event)
    {
        $recall = $event->getControllerResult();
        $request = $event->getRequest();
        if ('api_recalls_post_collection' !== $request->attributes->get('_route')) {
            return;
        }
        $user = $this->tokenStorage->getToken()->getUser();
        $recall->setCompany($user->getCompany());

        if (
            ($this->authorizationChecker->isGranted('ROLE_ADMIN') && null == $recall->getUser()) ||
            !$this->authorizationChecker->isGranted('ROLE_ADMIN')
        ) {
            $user = $this->tokenStorage->getToken()->getUser();
            $recall->setUser($user);
        }

        $recall->setDaycall(new \DateTime('now'));
    }

    public function afterPostRecall(GetResponseForControllerResultEvent $event)
    {
        $recall = $event->getControllerResult();
        $request = $event->getRequest();
        if ('api_recalls_post_collection' !== $request->attributes->get('_route')) {
            return;
        }

        $this->dispatcher->dispatch(UserReminderMessageEvent::NAME, new UserReminderMessageEvent($recall));
    }
}
