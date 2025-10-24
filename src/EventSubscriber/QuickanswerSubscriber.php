<?php

namespace App\EventSubscriber;

use ApiPlatform\Core\EventListener\EventPriorities;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\GetResponseForControllerResultEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

final class QuickanswerSubscriber implements EventSubscriberInterface
{
    private $tokenStorage;
    private $authorizationChecker;

    public function __construct(TokenStorageInterface $tokenStorage, AuthorizationCheckerInterface $authorizationChecker)
    {
        $this->tokenStorage = $tokenStorage;
        $this->authorizationChecker = $authorizationChecker;
    }

    public static function getSubscribedEvents()
    {
        return [
            KernelEvents::VIEW => [
                ['onPostQuickanswer', EventPriorities::PRE_WRITE],
                ['onPutQuickanswer', EventPriorities::PRE_WRITE],
            ],
        ];
    }

    public function onPostQuickanswer(GetResponseForControllerResultEvent $event)
    {
        $quickanswer = $event->getControllerResult();
        $request = $event->getRequest();
        if ('api_quickanswers_post_collection' !== $request->attributes->get('_route')) {
            return;
        }

        if (
            ($this->authorizationChecker->isGranted('ROLE_ADMIN') && null == $quickanswer->getUser()) ||
            !$this->authorizationChecker->isGranted('ROLE_ADMIN')
        ) {
            $user = $this->tokenStorage->getToken()->getUser();
            $quickanswer->setUser($user);
        }
    }

    public function onPutQuickanswer(GetResponseForControllerResultEvent $event)
    {
        $quickanswer = $event->getControllerResult();
        $request = $event->getRequest();
        if ('api_quickanswers_put_item' !== $request->attributes->get('_route')) {
            return;
        }

        $quickanswer->setUpdatedAt(new \DateTime('now'));
    }
}
