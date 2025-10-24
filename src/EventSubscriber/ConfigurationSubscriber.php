<?php

namespace App\EventSubscriber;

use ApiPlatform\Core\EventListener\EventPriorities;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\GetResponseForControllerResultEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\HttpKernel\Event\GetResponseEvent;
use App\Services\ConfigurationService;

final class ConfigurationSubscriber implements EventSubscriberInterface
{
    private $tokenStorage;
    private $authorizationChecker;
    private $configurationService;

    public function __construct(TokenStorageInterface $tokenStorage, AuthorizationCheckerInterface $authorizationChecker, ConfigurationService $configurationService)
    {
        $this->tokenStorage = $tokenStorage;
        $this->authorizationChecker = $authorizationChecker;
        $this->configurationService = $configurationService;
    }

    public static function getSubscribedEvents()
    {
        return [
            KernelEvents::VIEW => [
                ['onPostConfiguration', EventPriorities::PRE_WRITE],
                ['onPutConfiguration', EventPriorities::PRE_WRITE],
            ],
            KernelEvents::REQUEST => [['onKernelRequest', 20]],
        ];
    }


    public function onKernelRequest(GetResponseEvent $event)
    {
        $request = $event->getRequest();
        if($this->tokenStorage->getToken()){

            $user = $this->tokenStorage->getToken()->getUser();
            if($user != 'anon.'){
                $lang = $this->configurationService->getUserLang($user);
                $lang && $request->setLocale($lang);
            }
        }

    }


    public function onPostConfiguration(GetResponseForControllerResultEvent $event)
    {
        $configuration = $event->getControllerResult();
        $request = $event->getRequest();
        if ('api_configurations_post_collection' !== $request->attributes->get('_route')) {
            return;
        }

        if (
            ($this->authorizationChecker->isGranted('ROLE_ADMIN') && null == $configuration->getUser()) ||
            !$this->authorizationChecker->isGranted('ROLE_ADMIN')
        ) {
            $user = $this->tokenStorage->getToken()->getUser();
            $configuration->setUser($user);
            $configuration->setCompany($user->getCompany());
        }
    }

    public function onPutConfiguration(GetResponseForControllerResultEvent $event)
    {
        $configuration = $event->getControllerResult();
        $request = $event->getRequest();
        if ('api_configurations_put_item' !== $request->attributes->get('_route')) {
            return;
        }

        $configuration->setDateModified(new \DateTime('now'));
    }
}
