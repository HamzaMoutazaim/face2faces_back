<?php

namespace App\Controller;

use ApiPlatform\Core\Bridge\Symfony\Validator\Exception\ValidationException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Bridge\Doctrine\RegistryInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;
use App\Services\AppHelper;
use App\Services\AppPush;

final class GetActionNotificationsAction
{
    private $appHelper;
    private $doctrine;
    private $user;
    private $container;
    private $entityManager;


    public function __construct( AppHelper $appHelper, RegistryInterface $doctrine, TokenStorageInterface $tokenStorage, ContainerInterface $container, EntityManagerInterface $entityManager)
    {
        $this->appHelper = $appHelper;
        $this->doctrine = $doctrine;
        $this->user = $tokenStorage->getToken()->getUser();
        $this->container = $container;
        $this->entityManager = $entityManager;
    }

    public function __invoke(Request $request)
    {
        $idAction = $request->get('idaction', null);
        if (null == $idAction) {
            throw new NotFoundHttpException('idaction not found');
        }

        $em        = $this->doctrine->getManager();
        $project   = $em->getRepository('App:Action')->find($idAction);
        if (!is_object($project)) {
            throw new NotFoundHttpException('The project not found');
        }


        $boardNotif = $em->getRepository('App:Task')->getNotification($idAction);
        return new Response(json_encode($boardNotif), Response::HTTP_OK, array('content-type' => 'application/json'));
    }
}
