<?php

namespace App\EventListener;

use App\Entity\User;
use Lexik\Bundle\JWTAuthenticationBundle\Event\JWTCreatedEvent;
use Symfony\Component\HttpFoundation\RequestStack;

class JWTCreatedListener
{
    /**
     * @var
     */
    private $requestStack;

    /**
     * JWTCreatedListener constructor.
     *
     * @param $requestStack
     */
    public function __construct(RequestStack $requestStack)
    {
        $this->requestStack = $requestStack;
    }

    public function onJWTCreated(JWTCreatedEvent $event)
    {
        $request = $this->requestStack->getCurrentRequest();
        $payload = $event->getData();
        $user = $event->getUser();
        if (!$user instanceof User) {
            return;
        }

        $payload['lastname'] = $user->getFamilyName();
        $payload['firstname'] = $user->getGivenName();
        // $payload['id']        = $user->getId();
        $event->setData($payload);
    }
}
