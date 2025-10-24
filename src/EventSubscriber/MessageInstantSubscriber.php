<?php

namespace App\EventSubscriber;

use ApiPlatform\Core\EventListener\EventPriorities;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\GetResponseForControllerResultEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Doctrine\ORM\EntityManagerInterface;
use App\Services\ProjectService;
use App\Services\FilegenericService;

final class MessageInstantSubscriber implements EventSubscriberInterface
{
    private $tokenStorage;
    private $authorizationChecker;
    private $projectService;
    private $filegeneric;
    private $em;

    public function __construct(TokenStorageInterface $tokenStorage, EntityManagerInterface $em, AuthorizationCheckerInterface $authorizationChecker, ProjectService $projectService, FilegenericService $filegeneric)
    {
        $this->tokenStorage = $tokenStorage;
        $this->em = $em;
        $this->authorizationChecker = $authorizationChecker;
        $this->projectService = $projectService;
        $this->filegeneric = $filegeneric;
    }

    public static function getSubscribedEvents()
    {
        return [
            KernelEvents::VIEW => [
                ['afterPostMessageInstant',  EventPriorities::POST_WRITE],
                ['onPostMessageInstant', EventPriorities::PRE_WRITE],
                ['onPutMessageInstant', EventPriorities::PRE_WRITE],
            ],
        ];
    }

    public function onPostMessageInstant(GetResponseForControllerResultEvent $event)
    {
        $messageinstant = $event->getControllerResult();
        $request = $event->getRequest();
        //var_dump("route 1 ".$request->attributes->get('_route'));
        if ('api_messageinstants_post_collection' !== $request->attributes->get('_route')) {
            return;
        }
        if (
            ($this->authorizationChecker->isGranted('ROLE_ADMIN') && null == $messageinstant->getUser()) ||
            !$this->authorizationChecker->isGranted('ROLE_ADMIN')
        ) {
            $user = $this->tokenStorage->getToken()->getUser();
            $messageinstant->setCompany($user->getCompany());
            $messageinstant->setAuthor($user);
        }
    }

    public function afterPostMessageInstant(GetResponseForControllerResultEvent $event)
    {
        $messageinstant = $event->getControllerResult();
        $request = $event->getRequest();
        //var_dump("route 2 ".$request->attributes->get('_route'));
        if ($request->attributes->get('_route') !== 'api_message_instants_post_collection') {
            return;
        }
        $this->projectService->updateMotionProjectInstant($messageinstant->getProject(), $messageinstant->getText());
        if($messageinstant->getIsTransfered()){
            if($messageinstant->getIddoc()){
                $file = $this->em->getRepository('App:Filegenericinstant')->find($messageinstant->getIddoc());
                if(isset($file)){
                    $messageinstant = $this->filegeneric->transferFileInstant($messageinstant, $file);
                }
                $this->em->persist($messageinstant);
                $this->em->flush();
            } else{
                $idmsg = $messageinstant->getTransfermsg();
                $files = $this->em->getRepository('App:MessageInstant')->findOneBy(['id' => $idmsg])->getFilegeneric();
                if(isset($files)){
                    $messageinstant = $this->filegeneric->transferFilesInstant($messageinstant, $files);
                }
                $this->em->persist($messageinstant);
                $this->em->flush();
            }
        }
    }

    public function onPutMessageInstant(GetResponseForControllerResultEvent $event)
    {
        
    }
}
