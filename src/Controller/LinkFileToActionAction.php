<?php

namespace App\Controller;

use App\Entity\Action;
use App\Entity\Project;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Bridge\Doctrine\RegistryInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use App\Services\ProjectService;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

final class LinkFileToActionAction
{
    private $doctrine;
    private $user;
    private $container;
    private $projectService;
    private $authorizationChecker;

    public function __construct(RegistryInterface $doctrine, TokenStorageInterface $tokenStorage, ContainerInterface $container, ProjectService $projectService, AuthorizationCheckerInterface $authorizationChecker)
    {
        $this->doctrine = $doctrine;
        $this->user = $tokenStorage->getToken()->getUser();
        $this->projectService = $projectService;
        $this->authorizationChecker = $authorizationChecker;
    }

    public function __invoke(Request $request): Action
    {
        $em = $this->doctrine->getManager();
        $project = $em->getRepository('App:Action')->find($request->get('id'));
        if (null == $project) {
            throw new NotFoundHttpException('The user does not exist');
        }
        if (!$this->authorizationChecker->isGranted('UPDATE', $project)) {
            throw new AccessDeniedException();
        }

        if (!$request->files->get('documentFile')) {
            throw new NotFoundHttpException('imageFile not found');
        }
        $project = $this->projectService->savePadFile($project, $request->files->get('documentFile'));

        return $project;
    }
}
