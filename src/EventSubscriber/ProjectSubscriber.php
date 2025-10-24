<?php

namespace App\EventSubscriber;

use ApiPlatform\Core\EventListener\EventPriorities;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\GetResponseForControllerResultEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use App\Services\ProjectService;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class ProjectSubscriber implements EventSubscriberInterface
{
    private $tokenStorage;
    private $projectService;
    private $authorizationChecker;

    public function __construct(TokenStorageInterface $tokenStorage, ProjectService $projectService, AuthorizationCheckerInterface $authorizationChecker)
    {
        $this->tokenStorage = $tokenStorage;
        $this->projectService = $projectService;
        $this->authorizationChecker = $authorizationChecker;
    }

    public static function getSubscribedEvents()
    {
        return [
            KernelEvents::VIEW => [
                ['onPostProject',               EventPriorities::PRE_WRITE],
                ['afterPostAddAdminProject',   EventPriorities::POST_WRITE],
                ['onPutProject',                EventPriorities::PRE_WRITE],
            ],
        ];
    }

    public function onPostProject(GetResponseForControllerResultEvent $event)
    {
        $project = $event->getControllerResult();
        $request = $event->getRequest();
        if ('api_projects_post_collection' !== $request->attributes->get('_route')) {
            return;
        }
        $user = $this->tokenStorage->getToken()->getUser();
        $project->setCompany($user->getCompany());

        $project->setLastmsgextrait($project->getDescription());

        if (
            ($this->authorizationChecker->isGranted('ROLE_ADMIN') && null == $project->getCreator()) ||
            !$this->authorizationChecker->isGranted('ROLE_ADMIN')
        ) {
            $user = $this->tokenStorage->getToken()->getUser();
            $project->setCreator($user);
        }
        $userproject = $project->getUserProject();
        /*
        foreach( $userproject as $key=>$up) {
            $userproject[$key]->setCompany($user->getCompany());
        }
        $project->setUserProject($userproject);
        */
        $bad_users = $this->projectService->isUserAffectedCompany($userproject, $user);
        /*
        if(count($bad_users) > 0){
            throw new NotFoundHttpException('Les utilisateurs suivants existent déjà dans une autre société : '.implode(',', $bad_users));
        }
        */
        //$userproject->setCompany($user->getCompany());
    }

    public function afterPostAddAdminProject(GetResponseForControllerResultEvent $event)
    {
        $project = $event->getControllerResult();
        $request = $event->getRequest();
        if ('api_projects_post_collection' !== $request->attributes->get('_route')) {
            return;
        }

        $this->projectService->addCreatorProject($project->getCreator(), $project);
        if(!$project->getIsPrivate()) $this->projectService->addGeneralTagProject($project->getCreator(), $project);
    }

    public function onPutProject(GetResponseForControllerResultEvent $event)
    {
        $userProject = $event->getControllerResult();
        $request = $event->getRequest();
        if ('api_projects_put_item' !== $request->attributes->get('_route')) {
            return;
        }

        $userProject->setDateModified(new \DateTime('now'));
    }
}
