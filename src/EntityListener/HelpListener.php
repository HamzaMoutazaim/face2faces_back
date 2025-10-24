<?php

namespace App\EntityListener;

use Doctrine\ORM\Event\LifecycleEventArgs;
use App\Entity\Help;
use App\Event\HelpEvent;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class HelpListener
{
    private $dispatcher;
    private $tokenStorage;

    public function __construct(EventDispatcherInterface $dispatcher, TokenStorageInterface $tokenStorage)
    {
        $this->dispatcher = $dispatcher;
        $this->tokenStorage = $tokenStorage;
    }

    /**
     * This will be called on newly created entities.
     */
    public function prePersist(Help $entity, LifecycleEventArgs $args)
    {
        if ($entity instanceof Help) {
            $entityManager = $args->getEntityManager();
            $user = $this->tokenStorage->getToken()->getUser();
            $entity->setUser($user);
            $entity->setCompany($user->getCompany());
        }
    }

    public function postPersist(Help $help, LifecycleEventArgs $event)
    {
        $this->dispatcher->dispatch(HelpEvent::NAME, new HelpEvent($help));
    }

}
