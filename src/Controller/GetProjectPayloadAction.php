<?php

namespace App\Controller;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Bridge\Doctrine\RegistryInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;
use App\Services\AppHelper;
use App\Services\ProjectService;
use App\Services\AppPush;

final class GetProjectPayloadAction
{
    private $appHelper;
    private $user;
    private $em;
    private $projectService;

    public function __construct( AppHelper $appHelper, EntityManagerInterface $entityManager, TokenStorageInterface $tokenStorage,ProjectService $projectService)
    {
        $this->appHelper      = $appHelper;
        $this->em             = $entityManager;
        $this->user           = $tokenStorage->getToken()->getUser();
        $this->projectService = $projectService;
    }


    public function __invoke(Request $request)
    {
        $project =  $this->appHelper->checkEntityId($request->get("id"), "Project");
        $payload =  $this->projectService->getPayloadProject($project);

        return new Response(json_encode($payload), Response::HTTP_OK, array('content-type' => 'application/json'));
    }
}
