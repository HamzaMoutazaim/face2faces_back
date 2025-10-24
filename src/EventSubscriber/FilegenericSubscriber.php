<?php

namespace App\EventSubscriber;

use ApiPlatform\Core\EventListener\EventPriorities;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\GetResponseForControllerResultEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

final class FilegenericSubscriber implements EventSubscriberInterface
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
                ['onPostFilegeneric', EventPriorities::PRE_WRITE],
                ['onPutFilegeneric', EventPriorities::PRE_WRITE],
            ],
        ];
    }

    public function onPostFilegeneric(GetResponseForControllerResultEvent $event)
    {
        $filegeneric = $event->getControllerResult();
        $request = $event->getRequest();
        if ('api_filegenerics_post_collection' !== $request->attributes->get('_route')) {
            return;
        }

        $user = $this->tokenStorage->getToken()->getUser();
        $filegeneric->setCompany($user->getCompany());
        $filegeneric->setUser($user);
    }

    public function onPutFilegeneric(GetResponseForControllerResultEvent $event)
    {
        $filegeneric = $event->getControllerResult();
        $request = $event->getRequest();
        if ('api_filegenerics_put_item' !== $request->attributes->get('_route')) {
            return;
        }

        $filegeneric->setUpdatedAt(new \DateTime('now'));
    }
}
