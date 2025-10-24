<?php

namespace App\EventSubscriber;

use ApiPlatform\Core\EventListener\EventPriorities;
use App\Entity\Action;
use App\Entity\Message;
use App\Entity\MessageInstant;
use App\Event\MessageAnsweredEvent;
use App\Event\MessageCommentedEvent;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Finder\Exception\AccessDeniedException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\GetResponseForControllerResultEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use App\Services\ProjectService;
use App\Services\FilegenericService;
use App\Exception\ProjectFilterEmptyException;
use App\Exception\CommentNotActivatedException;
use App\Exception\questionAlreadyAnsweredException;
use Doctrine\ORM\EntityManagerInterface;

final class MessageSubscriber implements EventSubscriberInterface
{
    private $em;
    private $tokenStorage;
    private $projectService;
    private $filegeneric;
    private $authorizationChecker;
    private $dispatcher;

    public function __construct(EntityManagerInterface $em, TokenStorageInterface $tokenStorage, FilegenericService $filegeneric, ProjectService $projectService, AuthorizationCheckerInterface $authorizationChecker, EventDispatcherInterface $dispatcher)
    {
        $this->em = $em;
        $this->tokenStorage = $tokenStorage;
        $this->projectService = $projectService;
        $this->filegeneric = $filegeneric;
        $this->authorizationChecker = $authorizationChecker;
        $this->dispatcher = $dispatcher;
    }

    public static function getSubscribedEvents()
    {
        return [
            KernelEvents::VIEW => [
                ['onPostMessage',     EventPriorities::PRE_VALIDATE],
                ['afterPostMessage',  EventPriorities::POST_WRITE],
                ['onReadMessages',    EventPriorities::PRE_WRITE],
                ['onPutMessage',      EventPriorities::PRE_WRITE],
                ['afterPutMessage',   EventPriorities::POST_WRITE],
                ['onPostComment',     EventPriorities::PRE_WRITE],
            ],
        ];
    }

    public function onPostMessage(GetResponseForControllerResultEvent $event)
    {
        $message = $event->getControllerResult();
        $request = $event->getRequest();
        //die($request->attributes->get('_route'));
        // echo "Value : ".$request->attributes->get('_route');
        if ('api_messages_post_collection' !== $request->attributes->get('_route') &&
            'api_messages_postanswers_collection' !== $request->attributes->get('_route') &&
            'api_messages_postcomments_collection' !== $request->attributes->get('_route') &&
            'api_messages_postquestions_collection' !== $request->attributes->get('_route')) {
            return;
        }

        $user = $this->tokenStorage->getToken()->getUser();
        $message->setCompany($user->getCompany());

        if ('api_messages_postquestions_collection' == $request->attributes->get('_route') && !$message->getAction()  && !$message->getIsActionMessage()) {
            $message->setIsRecipientRead(false);
        }


        if ('api_messages_postanswers_collection' == $request->attributes->get('_route')) {
            $message->getQuestion()->setIsMessageAnswered(true);
            $message->getQuestion()->setIsRecipientRead(true);
            $message->setIsPrivate($message->getQuestion()->getIsPrivate());
            $message->setRecipient($message->getQuestion()->getAuthor());
            $message->getQuestion()->setMotionAt(new \DateTime('now'));
        }

        if ('api_messages_postcomments_collection' == $request->attributes->get('_route')) {
            $message->setIsPrivate($message->getParentItem()->getIsPrivate());
            $message->getParentItem()->setMotionAt(new \DateTime('now'));
        }

        if($message->getAction() && $message->getType() == Message::TYPE_QESTION){
            $number     = $this->em->getRepository('App:Message')->getNextCompteurAction($message->getAction()->getId());
            $messages   = $this->em->getRepository('App:Message')->findBy(['type'=>'ANSWER', 'action'=>$message->getAction()->getId(), 'isRecipientRead'=>false]);
            foreach ($messages as $msg) {
                $msg->setIsRecipientRead(true);
                $this->em->persist($msg);
            }
        }else if($message->getAction() && $message->getType() == Message::TYPE_ANSWER) {
            $number     = $message->getQuestion()->getNumberAction();
            $status     = $message->getActionStatus();
            if(in_array($status, [Action::STATUS_DONE, Action::STATUS_REFUSED])){
                $theAction = $message->getAction();
                $theAction->setStatus($status);
                $this->em->persist($theAction);
            }
        }else if($message->getAction() && $message->getType() == Message::TYPE_COMMENT) {
            $actionID   = $message->getAction()->getId();
            $projectID  = $message->getProject()->getId();
            $questionID = $message->getParentItem()->getId();
            $number     = $this->em->getRepository('App:Message')->getNextCompteurCommentAction($projectID, $questionID, $actionID);
        }else {
            $number     = $this->em->getRepository('App:Message')->getNextCompteur($message->getProject()->getId());
        }

        switch ($message->getType()) {
            case Message::TYPE_QESTION:
                $smartNumber = $this->em->getRepository('App:Message')->getNextCompteurQuestion($message->getProject()->getId(), $message->getIsActionMessage(), $message->getIsMettingMessage());
                $message->setSmartNumber($smartNumber);
                break;

            case Message::TYPE_COMMENT:
                $smartNumber = $this->em->getRepository('App:Message')->getNextCompteurComment($message->getProject()->getId(), $message->getParentItem()->getId(), $message->getIsActionMessage(), $message->getIsMettingMessage());
                $message->setSmartNumber($smartNumber);
                break;

            case Message::TYPE_ANSWER:
                $message->setSmartNumber($message->getQuestion()->getSmartNumber());
                break;
        }


        if($message->getIsActionMessage() && $message->getType() == Message::TYPE_QESTION){
            $message->setActionStatus(Message::STATUS_WAITING);
        }elseif($message->getIsActionMessage() && $message->getIsProposal() && $message->getType() == Message::TYPE_ANSWER){
            $message->setNumberProposal(1);
            $message->setActionStatus(Message::STATUS_WAITING);
            $message->getQuestion()->setActionStatus(Message::STATUS_TOVALIDATE);
            $message->getQuestion()->setDateModified(new \DateTime('now'));
            $message->getQuestion()->setLastProposal(1);
            $message->setDeadline($message->getQuestion()->getDeadline());
        }elseif($message->getIsActionMessage() && $message->getIsProposal() &&  $message->getType() == Message::TYPE_COMMENT){
            $numberProposal = $this->em->getRepository('App:Message')->getNextCompteurProposal($message->getProject()->getId(), $message->getParentItem()->getId());
            $message->setNumberProposal($numberProposal);
            $message->setActionStatus(Message::STATUS_WAITING);
            $message->getParentItem()->setActionStatus(Message::STATUS_TOVALIDATE);
            $message->getParentItem()->setLastProposal($numberProposal);
            $message->setDeadline($message->getParentItem()->getDeadline());
            $message->setRecipient($message->getParentItem()->getAuthor());
            $message->getParentItem()->setDateModified(new \DateTime('now'));
        }elseif($message->getIsActionMessage() && !$message->getIsProposal() &&  $message->getType() == Message::TYPE_COMMENT){
            $numberComment = $this->em->getRepository('App:Message')->getNextCompteurCommentTask($message->getProject()->getId(), $message->getParentItem()->getId(), $message->getCommentProposition());
            $message->setCommentNumber($numberComment);
        }



        if (
            !$message->getIsActionMessage() ||
            null == $message->getAuthor() && $message->getIsActionMessage()
        ){
            $user = $this->tokenStorage->getToken()->getUser();
            $message->setAuthor($user);
        }

        if($message->getAction()){
            $message->setNumberAction($number);
        }else{
            $message->setNumber($number);
        }

        if($message->getTags() && count($message->getTags()) > 0){
            $idTag          = $message->getTags()[0]->getTagId();
            if($idTag){
                $idTag      = str_replace("/api/tags/", "", $idTag);
                $projectTag = $this->em->getRepository("App:Tag")->find($idTag);
                if($projectTag && $projectTag->getProject() != $message->getProject()){
                    throw new AccessDeniedException("Tag and message must be on same project");
                }
            }
        }

        if($message->getIsActionMessage() && $message->getType() == Message::TYPE_COMMENT && $message->getIsProposal()){
            if(!$message->getParentItem()->getIsMessageAnswered()){
                throw new AccessDeniedException("First proposition must be the answer of the question");
            }

            $question = $message->getParentItem();
            $answer   = $question->getAnswer();
            if($question->getActionStatus() == Message::STATUS_DONE){
                throw new AccessDeniedException("The action is already validated");
            }

            if($answer->getActionStatus() == Message::STATUS_WAITING){
                throw new AccessDeniedException("Last proposition is still pending");
            }

            $commentPending = $this->em->getRepository("App:Message")->findOneBy([ "parentItem" => $question, "isProposal" => TRUE, "actionStatus" => Message::STATUS_WAITING ]);
            if(is_object($commentPending)){
                throw new AccessDeniedException("Last proposition is still pending");
            }
        }

    }



    public function afterPostMessage(GetResponseForControllerResultEvent $event)
    {
        $message = $event->getControllerResult();
        $request = $event->getRequest();
        if ('api_messages_post_collection' !== $request->attributes->get('_route') &&
            'api_messages_postanswers_collection' !== $request->attributes->get('_route') &&
            'api_messages_postcomments_collection' !== $request->attributes->get('_route') &&
            'api_messages_postquestions_collection' !== $request->attributes->get('_route')) {
            return;
        }

        $this->projectService->updateMotionProject($message->getProject(), $message->getText());
        if($message->getIsTransfered()){
            if($message->getIddoc()){
                $file = $this->em->getRepository('App:Filegenericinstant')->find($message->getIddoc());
                if(isset($file)){
                    $messageinstant = $this->filegeneric->transferFile($message, $file);
                }
            } else {
                $idmsg = $message->getTransfermsg();
                $files = $this->em->getRepository('App:MessageInstant')->findOneBy(['id' => $idmsg])->getFilegeneric();
                if(isset($files)){
                    $message = $this->filegeneric->transferFiles($message, $files);
                }
            }
        }
    }

    public function onReadMessages(GetResponseForControllerResultEvent $event)
    {
        $request = $event->getRequest();

        if ('api_messages_get_collection' !== $request->attributes->get('_route')) {
            return;
        }

        $project = $request->query->get('project');

        // if($project == "") throw new ProjectFilterEmptyException('The filter project is required');
    }

    public function onPutMessage(GetResponseForControllerResultEvent $event)
    {
        $message = $event->getControllerResult();
        $request = $event->getRequest();

        if ('api_messages_put_item' !== $request->attributes->get('_route')) {
            return;
        }

        //Check isAnswered before changing recipient of th equestion
        if (Message::TYPE_QESTION == $message->getType() &&
           null != $message->getAnswer() &&
           null != $message->getAnswer()->getId() &&
           $message->getAnswer()->getAuthor() != $message->getRecipient()) {
            throw new questionAlreadyAnsweredException(sprintf('This recipient already answered the question'));
        }

        //Update the question
        if (Message::TYPE_ANSWER == $message->getType() && true == $message->getIsRecipientRead()) {
            $message->getQuestion()->setIsReadAnswer(true);
        }

        if($message->getIsActionMessage() && $message->getType() == Message::TYPE_ANSWER && $message->getActionStatus() != Message::STATUS_WAITING){
            $message->getQuestion()->setActionStatus($message->getActionStatus());
            $message->getQuestion()->setIsRecipientRead(false);
            $message->setIsRecipientRead(true);
        }elseif($message->getIsActionMessage() && $message->getType() == Message::TYPE_COMMENT && $message->getActionStatus() != Message::STATUS_WAITING){
            $message->getParentItem()->setActionStatus($message->getActionStatus());
            $message->getParentItem()->setIsRecipientRead(false);
            $copies = $message->getCopyByUser($message->getParentItem()->getAuthor());
            if(count($copies) ==  1 && is_object($copies[0])){
                $copy = $copies[0];
                $copy->setIsRead(true);
                $this->em->persist($copy);
            }
        }


        $message->setDateModified(new \DateTime('now'));
    }

    public function afterPutMessage(GetResponseForControllerResultEvent $event)
    {
        $message = $event->getControllerResult();
        $request = $event->getRequest();
        if ('api_messages_put_item' !== $request->attributes->get('_route')) {
            return;
        }
        if($message->getType() == Message::TYPE_ANSWER){
            //$this->dispatcher->dispatch(MessageAnsweredEvent::NAME, new MessageAnsweredEvent($message));
        }else if($message->getType() == Message::TYPE_COMMENT){
            $this->dispatcher->dispatch(MessageCommentedEvent::NAME, new MessageCommentedEvent($message));
        }
    }


    public function onPostComment(GetResponseForControllerResultEvent $event)
    {
        $message = $event->getControllerResult();
        $request = $event->getRequest();

        if ('api_messages_postcomments_collection' !== $request->attributes->get('_route')) {
            return;
        }

        if (!$message->getParentItem()->getIsCommentActivated()) {
            throw new CommentNotActivatedException(sprintf('The comment is not activated on this message'));
        }

        $user = $this->tokenStorage->getToken()->getUser();
        $message->setAuthor($user);
    }
}
