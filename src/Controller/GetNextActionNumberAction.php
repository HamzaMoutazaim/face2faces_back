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
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

final class GetNextActionNumberAction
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
        $em      = $this->doctrine->getManager();
        $action = $em->getRepository('App:Action')->find($request->get('id'));
        if (null == $action) {
            throw new NotFoundHttpException('The user does not exist');
        }

        $number = $this->em->getRepository('App:Message')->getNextCompteurAction($action->getId());
        return new JsonResponse(['number'=>$number], Response::HTTP_OK);
    }
}
