<?php

namespace App\EntityListener;

use Doctrine\ORM\Event\LifecycleEventArgs;
use App\Entity\ExportRequest;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

class ExportRequestListener
{

    private $dispatcher;
    private $tokenStorage;
    private $container;

    public function __construct(EventDispatcherInterface $dispatcher, TokenStorageInterface $tokenStorage, ContainerInterface $container)
    {
        $this->dispatcher = $dispatcher;
        $this->tokenStorage = $tokenStorage;
        $this->container = $container;
    }
    

    /**
     * This will be called on newly created entities.
     */
    public function prePersist(ExportRequest $entity, LifecycleEventArgs $args)
    {
        $user = $this->tokenStorage->getToken()->getUser();
        if ($entity instanceof ExportRequest) {
            $entityManager = $args->getEntityManager();
            $entity->setUser($user);
            $entity->setStatus('pending');
            //$entityManager->persist($entity);
            //$entityManager->flush();
        }
    }

    public function postPersist(ExportRequest $exportRequest, LifecycleEventArgs $event)
    {
    
    }

}
