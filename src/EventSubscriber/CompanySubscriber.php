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

final class CompanySubscriber implements EventSubscriberInterface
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
                ['onPostCompany', EventPriorities::PRE_WRITE],
                ['onPutCompany', EventPriorities::PRE_WRITE],
            ],
        ];
    }


    public function onPostCompany(GetResponseForControllerResultEvent $event)
    {
        $company = $event->getControllerResult();
        $request = $event->getRequest();
        if ('api_companies_post_collection' !== $request->attributes->get('_route')) {
            return;
        }

        /*
        if (
            ($this->authorizationChecker->isGranted('ROLE_ADMIN') && null == $company->getUser()) ||
            !$this->authorizationChecker->isGranted('ROLE_ADMIN')
        ) {
            $user = $this->tokenStorage->getToken()->getUser();
            $company->setUser($user);
            $this->companyService->addUserCompanyIfNeeded($company, $user, true);
        }*/
    }

    public function onPutCompany(GetResponseForControllerResultEvent $event)
    {
        $company = $event->getControllerResult();
        $request = $event->getRequest();
        if ('api_companies_put_item' !== $request->attributes->get('_route')) {
            return;
        }

        $company->setDateModified(new \DateTime('now'));
    }
}
