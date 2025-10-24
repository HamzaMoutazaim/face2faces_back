<?php

namespace App\Controller;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Bridge\Doctrine\RegistryInterface;
use Doctrine\ORM\EntityManagerInterface;
use App\Services\AppHelper;

final class GetProjectsInsDocsAction
{
    private $appHelper;
    private $doctrine;
    private $user;
    private $container;
    private $entityManager;

    public function __construct(
        AppHelper $appHelper,
        RegistryInterface $doctrine,
        TokenStorageInterface $tokenStorage,
        ContainerInterface $container,
        EntityManagerInterface $entityManager
    ) {
        $this->appHelper = $appHelper;
        $this->doctrine = $doctrine;
        $this->user = $tokenStorage->getToken() ? $tokenStorage->getToken()->getUser() : null;
        $this->container = $container;
        $this->entityManager = $entityManager;
    }

    public function __invoke(Request $request)
    {
        $em = $this->doctrine->getManager();

        $offset = $request->query->get('offset', 0);
        $limit = $request->query->get('limit', 20);

        if (!$this->user) {
            return new Response(json_encode(['error' => 'Unauthorized']), Response::HTTP_UNAUTHORIZED, [
                'Content-Type' => 'application/json',
            ]);
        }

        // 🔍 Exemple d’appel à ton repository personnalisé
        // à toi d’adapter selon ta logique métier
        $projectsDocs = $em->getRepository('App:Project')->GetProjectsInstantWithFiles($this->user->getId());

        return $projectsDocs;
    }
}
