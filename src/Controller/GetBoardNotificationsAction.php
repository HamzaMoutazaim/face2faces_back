<?php

namespace App\Controller;

use ApiPlatform\Core\Bridge\Symfony\Validator\Exception\ValidationException;
use App\Entity\Action;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Bridge\Doctrine\RegistryInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;
use App\Services\AppHelper;
use App\Services\AppPush;

final class GetBoardNotificationsAction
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
        $idProject = $request->get('idproject', null);
        if (null == $idProject) {
            throw new NotFoundHttpException('idproject not found');
        }

        $em        = $this->doctrine->getManager();
        $project   = $em->getRepository('App:Project')->find($idProject);
        if (!is_object($project)) {
            throw new NotFoundHttpException('The project not found');
        }


        $boardNotif     = $em->getRepository('App:Action')->getNotification($idProject);
        $doneStatus     = $em->getRepository('App:Action')->getNotificationByStatus($idProject, Action::STATUS_DONE);
        $waitingStatus  = $em->getRepository('App:Action')->getNotificationByStatus($idProject, Action::STATUS_WAITING);
        $refusedStatus  = $em->getRepository('App:Action')->getNotificationByStatus($idProject, Action::STATUS_REFUSED);

        $done = [];
        foreach ($doneStatus as $stats) {
            $done[$stats['idboard']] = $stats['total'];
        }

        $waiting = [];
        foreach ($waitingStatus as $stats) {
            $waiting[$stats['idboard']] = $stats['total'];
        }

        $refused = [];
        foreach ($refusedStatus as $stats) {
            $refused[$stats['idboard']] = $stats['total'];
        }

        $result = [];
        foreach ($boardNotif as $stats) {
            $row            = [];
            $row['idboard'] = $stats['idboard'];
            $row['done']    = isset($done[$stats['idboard']])    ? $done[$stats['idboard']]     : 0;
            $row['waiting'] = isset($waiting[$stats['idboard']]) ? $waiting[$stats['idboard']]  : 0;
            $row['refused'] = isset($refused[$stats['idboard']]) ? $refused[$stats['idboard']]  : 0;
            $row['total']   = $stats['total'];
            $result[] = $row;
        }

        return new Response(json_encode($result), Response::HTTP_OK, array('content-type' => 'application/json'));
    }
}
