<?php

namespace App\EntityListener;

use Doctrine\ORM\Event\LifecycleEventArgs;
use App\Entity\Tag;
use App\Entity\UserFolder;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class UserFolderListener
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
    public function prePersist(UserFolder $entity, LifecycleEventArgs $args)
    {
        /*if ($entity instanceof UserProject) {
            if($entity->getUserhote() == null){
                $user = $this->tokenStorage->getToken()->getUser();
                $entity->setUserhote($user);
            }
        }*/
    }

    public function postPersist(UserFolder $userFolder, LifecycleEventArgs $event)
    {
        /*if (null == $userProject->getEmail()) :
            $this->dispatcher->dispatch(UserInvitedProjectEvent::NAME, new UserInvitedProjectEvent($userProject)); else:
            $this->dispatcher->dispatch(UserInvitedEmailEvent::NAME, new UserInvitedEmailEvent($userProject));
        endif;*/
    }

}
