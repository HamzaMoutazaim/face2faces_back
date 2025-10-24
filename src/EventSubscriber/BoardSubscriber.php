<?php

namespace App\EventSubscriber;

use ApiPlatform\Core\EventListener\EventPriorities;
use App\Entity\Board;
use App\Entity\CopyBoard;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\GetResponseForControllerResultEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\HttpKernel\Event\GetResponseEvent;

final class BoardSubscriber implements EventSubscriberInterface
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
                ['onPostBoard', EventPriorities::PRE_WRITE],
                ['onPutBoard', EventPriorities::PRE_WRITE],
            ],
        ];
    }


    public function onPostBoard(GetResponseForControllerResultEvent $event)
    {
        $board = $event->getControllerResult();
        $request = $event->getRequest();
        if ('api_boards_post_collection' !== $request->attributes->get('_route')) {
            return;
        }

        $user = $this->tokenStorage->getToken()->getUser();
        if (
            ($this->authorizationChecker->isGranted('ROLE_ADMIN') && null == $board->getUser()) ||
            !$this->authorizationChecker->isGranted('ROLE_ADMIN')
        ) {
            $board->setCreator($user);

            $number = $this->em->getRepository('App:Board')->getNextCompteur($board->getProject()->getId());
            $board->setLine($number);
        }

        if($board->getType() == Board::TYPE_MEETING){
            $listUsers = $board->getProject()->getUserProject();
            foreach ($listUsers as $userProject) {
                if($userProject->getUser() && $userProject->getUser() != $user){
                    $copy = new CopyBoard();
                    $copy->setUser($userProject->getUser());
                    $board->addCopyBoard($copy);
                }
            }
        }

    }

    public function onPutBoard(GetResponseForControllerResultEvent $event)
    {
        $board = $event->getControllerResult();
        $request = $event->getRequest();
        if ('api_boards_put_item' !== $request->attributes->get('_route')) {
            return;
        }

        $board->setDateModified(new \DateTime('now'));
    }
}
