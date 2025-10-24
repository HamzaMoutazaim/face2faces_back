<?php

namespace App\EventSubscriber;

use ApiPlatform\Core\EventListener\EventPriorities;
use App\Entity\Action;
use App\Entity\Message;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\GetResponseForControllerResultEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\HttpKernel\Event\GetResponseEvent;

final class ActionSubscriber implements EventSubscriberInterface
{
    private $tokenStorage;
    private $authorizationChecker;
    private $em;

    public function __construct(EntityManagerInterface $em, TokenStorageInterface $tokenStorage, AuthorizationCheckerInterface $authorizationChecker)
    {
        $this->tokenStorage = $tokenStorage;
        $this->authorizationChecker = $authorizationChecker;
        $this->em = $em;
    }

    public static function getSubscribedEvents()
    {
        return [
            KernelEvents::VIEW => [
                ['onPostAction', EventPriorities::PRE_WRITE],
                ['onPutAction', EventPriorities::PRE_WRITE],
                ['onDeleteAction', EventPriorities::PRE_WRITE],
            ],
        ];
    }

    public function onPostAction(GetResponseForControllerResultEvent $event)
    {
        $action = $event->getControllerResult();
        $request = $event->getRequest();
        if ('api_actions_post_collection' !== $request->attributes->get('_route')) {
            return;
        }

        if (
            ($this->authorizationChecker->isGranted('ROLE_ADMIN') && null == $action->getUser()) ||
            !$this->authorizationChecker->isGranted('ROLE_ADMIN')
        ) {
            $user = $this->tokenStorage->getToken()->getUser();
            $action->setCreator($user);

            $action->setProject($action->getBoard()->getProject());
            $idProject = $action->getBoard()->getProject()->getId();
            $number = $this->em->getRepository('App:Action')->getNextCompteur($idProject);
            $action->setLine($number);
        }
    }

    public function onPutAction(GetResponseForControllerResultEvent $event)
    {
        $action = $event->getControllerResult();
        $request = $event->getRequest();
        if ('api_actions_put_item' !== $request->attributes->get('_route')) {
            return;
        }

        $action->setDateModified(new \DateTime('now'));


        $messages = $this->em->getRepository('App:Message')->findBy(
            [
                'project'           =>  $action->getProject()->getId(),
                'action'            =>  $action->getId(),
                'type'              =>  Message::TYPE_QESTION,
                'isMessageAnswered' => false
            ]
        );

        foreach ($messages as $message) {
            if($message->getRecipient() != $action->getManager()){
                $message->setRecipient($action->getManager());
                $this->em->persist($message);
            }
        }

        /*
        if($action->getStatus() == Action::STATUS_DONE){
            $messages = $this->em->getRepository('App:Message')->findBy(['action' => $action->getId(), 'type' => 'QUESTION'], ['dateCreated' => 'DESC']);
            if(count($messages) > 0){
                $message = $messages[0]->setActionStatus();
                $message->setActionStatus();
            }
        }*/
    }

    public function onDeleteAction(GetResponseForControllerResultEvent $event)
    {
        $action  = $event->getControllerResult();
        $request = $event->getRequest();
        if ('api_actions_delete_item' !== $request->attributes->get('_route')) {
            return;
        }


        $messages = $action->getMessages();
        foreach ($messages as $message) {
            $tags = $message->getTags();
            foreach ($tags as $tag) {
                $message->removeTag($tag);
            }
            $this->em->persist($message);
        }
        $this->em->flush();

    }
}
