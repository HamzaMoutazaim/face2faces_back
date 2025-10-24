<?php

namespace App\EventSubscriber;

use ApiPlatform\Core\EventListener\EventPriorities;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\GetResponseForControllerResultEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

final class CopySubscriber implements EventSubscriberInterface
{
    private $tokenStorage;

    public function __construct(TokenStorageInterface $tokenStorage)
    {
        $this->tokenStorage = $tokenStorage;
    }

    public static function getSubscribedEvents()
    {
        return [
            KernelEvents::VIEW => [
                ['onPostCopy', EventPriorities::PRE_WRITE],
                ['onPutCopy', EventPriorities::PRE_WRITE],
            ],
        ];
    }

    public function onPostCopy(GetResponseForControllerResultEvent $event)
    {
        $copy = $event->getControllerResult();
        $request = $event->getRequest();
        if ('api_copys_post_collection' !== $request->attributes->get('_route')) {
            return;
        }
        $user = $this->tokenStorage->getToken()->getUser();
        $copy->setCompany($user->getCompany());
    }

    public function onPutCopy(GetResponseForControllerResultEvent $event)
    {
        $copy = $event->getControllerResult();
        $request = $event->getRequest();
        if ('api_copys_put_item' !== $request->attributes->get('_route')) {
            return;
        }

        $copy->setUpdatedAt(new \DateTime('now'));
    }
}
