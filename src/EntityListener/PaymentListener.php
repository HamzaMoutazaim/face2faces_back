<?php

namespace App\EntityListener;

use Doctrine\ORM\Event\LifecycleEventArgs;
use App\Entity\Payment;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class PaymentListener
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
    public function prePersist(Payment $entity, LifecycleEventArgs $args)
    {
    }

    public function postPersist(Payment $payment, LifecycleEventArgs $event)
    {

    }

}
