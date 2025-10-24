<?php

namespace App\EntityListener;

use Doctrine\ORM\Event\LifecycleEventArgs;
use App\Entity\Tag;
use App\Entity\UserTag;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Doctrine\ORM\EntityManagerInterface;

class UserTagListener
{
    private $em;
    private $dispatcher;
    private $tokenStorage;
    private $container;
    private $user;

    public function __construct(EventDispatcherInterface $dispatcher, EntityManagerInterface $em, TokenStorageInterface $tokenStorage, ContainerInterface $container)
    {
        $this->em  = $em;
        $this->dispatcher = $dispatcher;
        $this->tokenStorage = $tokenStorage;
        $this->container    = $container;
    }

    /**
     * This will be called on newly created entities.
     */
    public function prePersist(UserTag $entity, LifecycleEventArgs $args)
    {
        /*
        $user = $this->tokenStorage->getToken()->getUser();
        if ($entity instanceof UserTag) {
            if($entity->getUserhote() == null){
                $entity->setUserhote($user);
            }
        }*/
    }

    public function postPersist(UserTag $userTag, LifecycleEventArgs $event)
    {
    }

}
