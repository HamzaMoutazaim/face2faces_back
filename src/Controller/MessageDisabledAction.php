<?php

namespace App\Controller;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Bridge\Doctrine\RegistryInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use ApiPlatform\Core\Bridge\Symfony\Validator\Exception\ValidationException;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use App\Services\AppHelper;
use App\Event\MessageTransferedEvent;
use App\Entity\Message;
use Symfony\Component\Finder\Exception\AccessDeniedException;
use Doctrine\ORM\EntityManagerInterface;

final class MessageDisabledAction
{
    private $em;
    private $user;
    private $container;
    private $authorizationChecker;
    private $appHelper;
    private $dispatcher;

    public function __construct(EntityManagerInterface $em, TokenStorageInterface $tokenStorage, ContainerInterface $container, AuthorizationCheckerInterface $authorizationChecker, AppHelper $appHelper, EventDispatcherInterface $dispatcher)
    {
        $this->em = $em;
        $this->user = $tokenStorage->getToken()->getUser();
        $this->container = $container;
        $this->authorizationChecker = $authorizationChecker;
        $this->appHelper = $appHelper;
        $this->dispatcher = $dispatcher;

    }

    public function __invoke(Request $request)
    {
        $message   =  $this->appHelper->checkEntityId($request->get("id"), "Message");
        if ($message->getType() != Message::TYPE_QESTION) {
            throw new AccessDeniedException("Only question can be disabled");
        }

        if($message->getIsMessageAnswered() || $message->getIsMessageDisabled()){
            throw new AccessDeniedException("Message is already answered or disabled ");
        }

        $this->appHelper->isMemberOf($message, $this->user);


        $message->setIsMessageDisabled(true);
        $message->setIsMessageAnswered(true);
        $this->em->persist($message);
        $this->em->flush();
        $copies = $message->getCopy();
        $project = $message->getProject();
        $comments = $message->getComment();
        $perPage = 30;
        $page = 1;

        $projectsender = $this->em->getRepository('App:UserProject')->findOneBy(['user' => $message->getAuthor(), 'project' => $project]);
        $projectrecipient = $this->em->getRepository('App:UserProject')->findOneBy(['user' => $message->getRecipient(), 'project' => $project]);
        if($projectrecipient){
            $projectrecipient->setFace($projectrecipient->getFace()-1);
        }
        if($copies) {
            foreach ($copies as $key => $copy) {
                $usercopy = $copy->getUser();
                $projectcopy = $this->em->getRepository('App:UserProject')->findOneBy(['user' => $usercopy, 'project' => $project]);
                $projectcopy->setFace($projectcopy->getFace()-1);
            }   
        } 

        if($comments) {
            foreach ($comments as $key => $comment) {
                $commentcopies = $comment->getCopy();
                if($commentcopies) {
                    foreach ($commentcopies as $key => $commentcopy) {
                        if($commentcopy->getIsRead() == false){
                            $commentcopy->setIsRead(true);
                            $usercommentcopy = $commentcopy->getUser();
                            $projectcopy = $this->em->getRepository('App:UserProject')->findOneBy(['user' => $usercommentcopy, 'project' => $project]);
                            $projectcopy->setFace($projectcopy->getFace()-1);
                        }
                    }
                }
            }
        }
        $this->em->flush();

        return $message;
    }
}
