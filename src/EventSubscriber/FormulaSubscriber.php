<?php

namespace App\EventSubscriber;

use ApiPlatform\Core\EventListener\EventPriorities;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\GetResponseForControllerResultEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

final class FormulaSubscriber implements EventSubscriberInterface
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
                ['onPostFormula', EventPriorities::PRE_WRITE],
                ['onPutFormula', EventPriorities::PRE_WRITE],
            ],
        ];
    }

    public function onPostFormula(GetResponseForControllerResultEvent $event)
    {
        $Formula = $event->getControllerResult();
        $request = $event->getRequest();
        if ('api_formulas_post_collection' !== $request->attributes->get('_route')) {
            return;
        }
    }

    public function onPutFormula(GetResponseForControllerResultEvent $event)
    {
        $formula = $event->getControllerResult();
        $request = $event->getRequest();
        if ('api_formulas_put_item' !== $request->attributes->get('_route')) {
            return;
        }

        $formula->setDateModified(new \DateTime('now'));
    }
}
