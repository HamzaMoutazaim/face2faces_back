<?php

namespace App\Controller;

use App\Entity\Action;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Bridge\Doctrine\RegistryInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;
use App\Services\AppHelper;

final class GetMeetingNotifAction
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
        $offNotif        = $request->get('offNotif', null);
        $em              = $this->doctrine->getManager();

        if($offNotif != null){
            $em->getRepository('App:CopyBoard')->offNotifByUser($this->user);
        }

        $boardNotif      = $em->getRepository('App:CopyBoard')->getNotifTotallByUser($this->user);
        $result['total'] = $boardNotif[0]['total'];
        return new Response(json_encode($result), Response::HTTP_OK, array('content-type' => 'application/json'));
    }
}
