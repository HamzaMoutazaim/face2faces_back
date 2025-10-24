<?php

namespace App\EventSubscriber;

use ApiPlatform\Core\EventListener\EventPriorities;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\GetResponseForControllerResultEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

final class FilegenericinstantSubscriber implements EventSubscriberInterface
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
                ['onPostFilegenericinstant', EventPriorities::PRE_WRITE],
                ['onPutFilegenericinstant', EventPriorities::PRE_WRITE],
            ],
        ];
    }

    public function onPostFilegenericinstant(GetResponseForControllerResultEvent $event)
    {
        $filegeneric = $event->getControllerResult();
        $request = $event->getRequest();
        if ('api_filegenericinstants_post_collection' !== $request->attributes->get('_route')) {
            return;
        }

        $user = $this->tokenStorage->getToken()->getUser();
        $filegeneric->setCompany($user->getCompany());
        $filegeneric->setUser($user);
    }

    public function onPutFilegenericinstant(GetResponseForControllerResultEvent $event)
    {
        $filegeneric = $event->getControllerResult();
        $request = $event->getRequest();
        if ('api_filegenericinstants_put_item' !== $request->attributes->get('_route')) {
            return;
        }

        $filegeneric->setUpdatedAt(new \DateTime('now'));
    }
}
