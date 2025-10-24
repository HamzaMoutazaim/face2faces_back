<?php

namespace App\EventSubscriber;

use ApiPlatform\Core\EventListener\EventPriorities;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\GetResponseForControllerResultEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\HttpKernel\Event\GetResponseEvent;
use App\Services\CompanyService;

final class UserCompanySubscriber implements EventSubscriberInterface
{
    private $tokenStorage;
    private $authorizationChecker;
    private $companyService;

    public function __construct(TokenStorageInterface $tokenStorage, AuthorizationCheckerInterface $authorizationChecker, CompanyService $companyService)
    {
        $this->tokenStorage = $tokenStorage;
        $this->authorizationChecker = $authorizationChecker;
        $this->companyService = $companyService;
    }

    public static function getSubscribedEvents()
    {
        return [
            KernelEvents::VIEW => [
                ['onPostUserCompany', EventPriorities::PRE_WRITE],
                ['onPutUserCompany', EventPriorities::PRE_WRITE],
            ],
        ];
    }


    public function onPostUserCompany(GetResponseForControllerResultEvent $event)
    {
        $userCompany = $event->getControllerResult();
        $request = $event->getRequest();
        if ('api_user_companies_post_collection' !== $request->attributes->get('_route')) {
            return;
        }
        $user = $this->tokenStorage->getToken()->getUser();
        $userCompany->setUserHote($user);
    }

    public function onPutUserCompany(GetResponseForControllerResultEvent $event)
    {
        $company = $event->getControllerResult();
        $request = $event->getRequest();
        if ('api_user_companies_put_item' !== $request->attributes->get('_route')) {
            return;
        }

        $company->setDateModified(new \DateTime('now'));
    }
}
