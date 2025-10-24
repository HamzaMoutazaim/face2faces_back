<?php

namespace App\EntityListener;

use Doctrine\ORM\Event\LifecycleEventArgs;
use App\Entity\Action;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use App\Event\ActionCreatedEvent;

class ActionListener
{
    private $dispatcher;

    public function __construct(EventDispatcherInterface $dispatcher)
    {
        $this->dispatcher = $dispatcher;
    }

    public function postPersist(Action $action, LifecycleEventArgs $event)
    {
        $this->dispatcher->dispatch(ActionCreatedEvent::NAME, new ActionCreatedEvent($action));
    }
}
