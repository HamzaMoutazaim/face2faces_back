<?php

namespace App\EntityListener;

use App\Entity\UserCompany;
use App\Event\EmailAddedCompanyEvent;
use App\Event\UserAddedCompanyEvent;
use Doctrine\ORM\Event\LifecycleEventArgs;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class UserCompanyListener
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
    public function prePersist(UserCompany $entity, LifecycleEventArgs $args)
    {
        if ($entity instanceof UserCompany) {
            if($entity->getUserhote() == null){
                $user = $this->tokenStorage->getToken()->getUser();
                $entity->setUserhote($user);
            }
        }
    }

    public function postPersist(UserCompany $userCompany, LifecycleEventArgs $event)
    {
        if (null == $userCompany->getEmail()) :
            $this->dispatcher->dispatch(UserAddedCompanyEvent::NAME, new UserAddedCompanyEvent($userCompany));
        else:
            $this->dispatcher->dispatch(EmailAddedCompanyEvent::NAME, new EmailAddedCompanyEvent($userCompany));
        endif;
    }

}
