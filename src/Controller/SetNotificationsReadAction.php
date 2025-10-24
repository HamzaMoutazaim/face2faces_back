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

final class SetNotificationsReadAction
{
    private $appHelper;
    private $em;
    private $user;
    private $container;
    private $entityManager;


    public function __construct( AppHelper $appHelper, RegistryInterface $doctrine, TokenStorageInterface $tokenStorage, ContainerInterface $container, EntityManagerInterface $entityManager)
    {
        $this->appHelper = $appHelper;
        $this->em = $doctrine->getManager();
        $this->user = $tokenStorage->getToken()->getUser();
        $this->container = $container;
        $this->entityManager = $entityManager;
    }

    public function __invoke(Request $request)
    {
        $action = $request->get('action', 'read');
        $result = [];
        if ($action == 'read') {
            $result["Notif"]   =  $this->em->getRepository('App:Action')->countBy(["resource"=>$this->user, 'isResponsableRead'=>false]);
        }else{
            $result["result"]   =   $this->em->getRepository('App:Action')->setActionReadResponsable($this->user, true);
        }
        return new Response(json_encode($result), Response::HTTP_OK, array('content-type' => 'application/json'));
    }
}
