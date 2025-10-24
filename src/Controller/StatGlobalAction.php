<?php

namespace App\Controller;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Bridge\Doctrine\RegistryInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;
use App\Services\AppHelper;
use App\Services\AppPush;

final class StatGlobalAction
{
    private $appHelper;
    private $user;
    private $container;
    private $entityManager;
    private $em;

    public function __construct( AppHelper $appHelper, RegistryInterface $doctrine, TokenStorageInterface $tokenStorage, ContainerInterface $container, EntityManagerInterface $entityManager)
    {
        $this->appHelper     = $appHelper;
        $this->em            = $doctrine->getManager();
    }

    public function __invoke(Request $request)
    {

        $stats     = [];
        $stats["hydra:member"]["totalUser"]        = $this->em->getRepository("App:User")->countBy([]);
        return new Response(json_encode($stats), Response::HTTP_OK, array('content-type' => 'application/json'));
    }
}
