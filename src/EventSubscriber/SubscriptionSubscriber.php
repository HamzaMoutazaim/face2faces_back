<?php

namespace App\EventSubscriber;

use ApiPlatform\Core\EventListener\EventPriorities;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\GetResponseForControllerResultEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

final class SubscriptionSubscriber implements EventSubscriberInterface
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
                ['onPostSubscription', EventPriorities::PRE_WRITE],
                ['onPutSubscription', EventPriorities::PRE_WRITE],
            ],
        ];
    }

    public function onPostSubscription(GetResponseForControllerResultEvent $event)
    {
        $subscription = $event->getControllerResult();
        $request = $event->getRequest();
        if ('api_subscriptions_post_collection' !== $request->attributes->get('_route')) {
            return;
        }
        $user = $this->tokenStorage->getToken()->getUser();
        $subscription->setCompany($user->getCompany());
    }

    public function onPutSubscription(GetResponseForControllerResultEvent $event)
    {
        $subscription = $event->getControllerResult();
        $request = $event->getRequest();
        if ('api_subscriptions_put_item' !== $request->attributes->get('_route')) {
            return;
        }

        $subscription->setDateModified(new \DateTime('now'));
    }
}
