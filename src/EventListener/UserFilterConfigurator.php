<?php

namespace App\EventListener;

use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Doctrine\Common\Persistence\ObjectManager;
use Doctrine\Common\Annotations\Reader;
use Symfony\Component\HttpKernel\Event\GetResponseEvent;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

final class UserFilterConfigurator
{
    private $em;
    private $tokenStorage;
    private $reader;
    private $authChecker;

    public function __construct(ObjectManager $em, TokenStorageInterface $tokenStorage, Reader $reader, AuthorizationCheckerInterface $authChecker)
    {
        $this->em = $em;
        $this->tokenStorage = $tokenStorage;
        $this->reader = $reader;
        $this->authChecker = $authChecker;
    }

    public function onKernelRequest(GetResponseEvent $event)
    {
        if (!$user = $this->getUser()) {
            return;
        }

        $request = $event->getRequest();

        $listRoute2 = [
            'api_user_projects_get_collection',
            'api_configurations_get_collection',
            'api_copies_get_collection',
            'api_configurations_get_item',
            'api_quickanswers_get_collection',
            'api_quickanswers_get_item',
        ];
        if (in_array($request->attributes->get('_route'), $listRoute2)) {
            if (true !== $this->authChecker->isGranted('ROLE_ADMIN')) {
                $filter = $this->em->getFilters()->enable('user_filter');
                $filter->setParameter('id', $user->getId());
                $filter->setAnnotationReader($this->reader);
            }
        }
    }

    private function getUser(): ?UserInterface
    {
        if (!$token = $this->tokenStorage->getToken()) {
            return null;
        }

        $user = $token->getUser();

        return $user instanceof UserInterface ? $user : null;
    }
}
