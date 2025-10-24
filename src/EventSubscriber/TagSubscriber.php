<?php

namespace App\EventSubscriber;

use ApiPlatform\Core\EventListener\EventPriorities;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\GetResponseForControllerResultEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

final class TagSubscriber implements EventSubscriberInterface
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
                ['onPostTag',   EventPriorities::PRE_WRITE],
                ['onPutTag',    EventPriorities::PRE_WRITE],
            ],
        ];
    }

    public function onPostTag(GetResponseForControllerResultEvent $event)
    {
        $tag = $event->getControllerResult();
        $request = $event->getRequest();
        if ('api_tags_post_collection' !== $request->attributes->get('_route')) {
            return;
        }
        $user = $this->tokenStorage->getToken()->getUser();
        $tag->setCompany($user->getCompany());
    }

    public function onPutTag(GetResponseForControllerResultEvent $event)
    {
        $tag = $event->getControllerResult();
        $request = $event->getRequest();
        if ('api_tags_put_item' !== $request->attributes->get('_route')) {
            return;
        }

        $tag->setUpdatedAt(new \DateTime('now'));
    }
}
