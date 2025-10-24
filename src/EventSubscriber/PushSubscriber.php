<?php

namespace App\EventSubscriber;

use App\Entity\Message;
use App\Event\ActionCreatedEvent;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\FilterResponseEvent;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Translation\TranslatorInterface;
use App\Event\UserActivatedEvent;
use App\Event\UserForgotPasswordEvent;
use App\Event\UserPasswordChangeEvent;
use App\Event\UserSignupEvent;
use App\Event\UserInvitedProjectEvent;
use App\Event\UserInvitedEmailEvent;
use App\Event\UserReminderMessageEvent;
use App\Event\MessageReceivedEvent;
use App\Event\MessageInstantEvent;
use App\Event\MessageAnsweredEvent;
use App\Event\MessageCommentedEvent;
use App\Event\ExportRequestEvent;
use App\Services\AppPush;
use App\Services\ConfigurationService;
use App\Services\ProjectService;
use App\Entity\Configuration;
use App\Entity\UserProject;

class PushSubscriber implements EventSubscriberInterface
{

    protected $push;
    protected $logger;
    protected $container;
    protected $translator;
    protected $confservice;
    protected $projservice;
    protected $em;

    public function __construct(AppPush $push, LoggerInterface $logger, ContainerInterface $container, TranslatorInterface $translator, ConfigurationService $confservice, ProjectService $projservice, EntityManagerInterface $em)
    {
        $this->push = $push;
        $this->logger = $logger;
        $this->container = $container;
        $this->translator = $translator;
        $this->confservice = $confservice;
        $this->projservice = $projservice;
        $this->em = $em;
    }

    public static function getSubscribedEvents()
    {
        return [
            KernelEvents::RESPONSE => [
                ['onKernelResponsePre', 10],
                ['onKernelResponsePost', -10],
            ],
            UserInvitedProjectEvent::NAME => 'onUserInvitedProject',
            UserReminderMessageEvent::NAME => 'onUserReminderMessage',
            MessageReceivedEvent::NAME => 'onMessageReceived',
            MessageInstantEvent::NAME => 'onMessageInstantReceived',
            MessageAnsweredEvent::NAME => 'onMessageAnswered',
            MessageCommentedEvent::NAME => 'onMessageCommented',
            ActionCreatedEvent::NAME => 'onActionCreated',
            ExportRequestEvent::NAME => 'onExportRequest',
        ];
    }

    public function onKernelResponsePre(FilterResponseEvent $event)
    {
        // ...
    }

    public function onKernelResponsePost(FilterResponseEvent $event)
    {
        // ...
    }

    /**
     * Existing user is invited.
     *
     * @param \App\Event\ExportRequestEvent $event
     */
    public function onExportRequest(ExportRequestEvent $event)
    {
        $user = $event->getUser();

        $isSilent = false;

        $sound = $this->em->getRepository('App:Configuration')->findOneBy(['user' => $user, 'propertyID' => Configuration::NOTIF_PROJECT_ALERT]);
        
        $this->push->send([
            'type' => 'user-invited-project',
            'deviceToken' => $user->getPushToken(),
            'platform' => $user->getPlatform(),
            'projectName' => null,
            'projectId' => null,
            'messageId' => null,
            'actionId' => null,
            'boardId' => null,
            'number' => null,
            'silent' => $isSilent,
            'title' => $user->getFullName(),
            'subtitle' => null,
            'sound' => $sound ? $sound->getvalue() : null,
            'body' => $this->translator->trans('push.exportrequest.body', [], 'push'),
            'sender' => '',
            'subject' => ''
        ]);
        $this->logger->info(sprintf(
            'onExportRequest error')
        );
    }

    /**
     * Existing user is invited.
     *
     * @param \App\Event\UserInvitedProjectEvent $event
     */
    public function onUserInvitedProject(UserInvitedProjectEvent $event)
    {
        $userproject = $event->getUserproject();
        if($userproject->getUser() == $userproject->getUserhote()) return true;

        $isSilent = false;
        if (!$this->confservice->isTypeNotifEnabled($userproject->getUser(), Configuration::NOTIF_PROJECT_INVITED)) {
            $isSilent = true;
        }

        $sound = $this->em->getRepository('App:Configuration')->findOneBy(['user' => $userproject->getUser(), 'propertyID' => Configuration::NOTIF_PROJECT_ALERT]);
        $userLang =$userproject->getUser()->getLangapp();
        if($userLang) {
            $this->translator->setLocale($userLang);
        }
        $userLang =$userproject->getUser()->getLangapp();
        if($userLang) {
            $this->translator->setLocale($userLang);
        }
        $this->push->send([
            'type' => 'user-invited-project',
            'deviceToken' => $userproject->getUser()->getPushToken(),
            'platform' => $userproject->getUser()->getPlatform(),
            'projectName' => $userproject->getProject()->getLibelle(),
            'projectId' => $userproject->getProject()->getId(),
            'messageId' => null,
            'actionId' => null,
            'boardId' => null,
            'number' => null,
            'silent' => $isSilent,
            'title' => $userproject->getUserhote()->getFullName(),
            'subtitle' => "Dossier ".strtoupper($userproject->getProject()->getLibelle()),
            'sound' => $sound ? $sound->getvalue() : null,
            'body' => $this->translator->trans('push.userinvitedproject.body', ['%{project}'=>$userproject->getProject()->getLibelle()], 'push'),
            'sender' => '',
            'subject' => ''
        ]);
        $this->logger->info(sprintf(
            'onUserInvitedProject error')
        );
    }


    public function onActionCreated(ActionCreatedEvent $event){
        $action = $event->getAction();

        $isSilent = false;
        if (!$this->projservice->isUserAcceptedProject($action->getResource(), $action->getProject()) || $action->getResource() == $action->getManager()){
            return true;
            $isSilent = true;
        }

        $sound = $this->em->getRepository('App:Configuration')->findOneBy(['user' => $action->getResource(), 'propertyID' => Configuration::NOTIF_PROJECT_ALERT]);
        $this->push->send([
            'type' => 'user-action-created',
            'deviceToken' => $action->getResource()->getPushToken(),
            'platform' => $action->getResource()->getPlatform(),
            'projectName' => $action->getProject()->getLibelle(),
            'projectId' => $action->getProject()->getId(),
            'messageId' => null,
            'actionId' => $action->getId(),
            'boardId' => $action->getBoard()->getId(),
            'number' => null,
            'silent' => $isSilent,
            'title' => $action->getManager()->getFullName(),
            'subtitle' => "Dossier ".strtoupper($action->getProject()->getLibelle()),
            'sound' => $sound ? $sound->getvalue() : null,
            'body' => $this->translator->trans('push.actionreceive.body', [], 'push'),
            'sender' => '',
            'subject' => ''
        ]);

        $this->logger->info(sprintf('New action #%s signed up with email %s', $action->getId(), $action->getResource()->getEmail()));
    }


    /**
     * New user is invited.
     *
     * @param \App\Event\UserReminderMessageEvent $event
     */
    public function onUserReminderMessage(UserReminderMessageEvent $event)
    {
        $recall = $event->getRecall();

        if($recall->getMessage()->getIsActionMessage()){
            $sound = $this->em->getRepository('App:Configuration')->findOneBy(['user' => $recall->getMessage()->getRecipient(), 'propertyID' => Configuration::NOTIF_PROJECT_ALERT]);
            $userLang =$recall->getMessage()->getRecipient()->getLangapp();
            if($userLang) {
                $this->translator->setLocale($userLang);
            }
            $this->push->send([
                'type' => 'user-reminder-action',
                'deviceToken' => $recall->getMessage()->getRecipient()->getPushToken(),
                'platform' => $recall->getMessage()->getRecipient()->getPlatform(),
                'messageId' => $recall->getMessage()->getId(),
                'actionId' => $recall->getMessage()->getId(),
                'number' => $recall->getMessage()->getSmartNumber(),
                'isAction' => true,
                'silent' => false,
                'actionId' => null,
                'boardId' => null,
                'projectId' => $recall->getMessage()->getProject()->getId(),
                'projectName' => $recall->getMessage()->getProject()->getLibelle(),
                'title' => $recall->getUser()->getFullName(),
                'subtitle' => "Dossier ".strtoupper($recall->getMessage()->getProject()->getLibelle()),
                'sound' => $sound ? $sound->getvalue() : null,
                'body' => $this->translator->trans('push.userreminderaction.body', [], 'push'),
                'sender' => '',
                'subject' => ''
            ]);
        }else {
            $sound = $this->em->getRepository('App:Configuration')->findOneBy(['user' => $recall->getMessage()->getRecipient(), 'propertyID' => Configuration::NOTIF_PROJECT_ALERT]);
            $userLang =$recall->getMessage()->getRecipient()->getLangapp();
            if($userLang) {
                $this->translator->setLocale($userLang);
            }
            $this->push->send([
                'type' => 'user-reminder-message',
                'deviceToken' => $recall->getMessage()->getRecipient()->getPushToken(),
                'platform' => $recall->getMessage()->getRecipient()->getPlatform(),
                'messageId' => $recall->getMessage()->getId(),
                'actionId' => $recall->getMessage()->getAction() ? $recall->getMessage()->getAction()->getId() : null,
                'boardId' => $recall->getMessage()->getAction() ? $recall->getMessage()->getAction()->getBoard()->getId() : null,
                'number' => $recall->getMessage()->getSmartNumber(),
                'isAction' => false,
                'silent' => false,
                'projectId' => $recall->getMessage()->getProject()->getId(),
                'projectName' => $recall->getMessage()->getProject()->getLibelle(),
                'title' => $recall->getUser()->getFullName(),
                'subtitle' => "Dossier ".strtoupper($recall->getMessage()->getProject()->getLibelle()),
                'sound' => $sound ? $sound->getvalue() : null,
                'body' => $this->translator->trans('push.userremindermessage.body', [], 'push'),
                'sender' => '',
                'subject' => ''
            ]);
        }

        $this->logger->info(sprintf(
            'onUserReminderMessage error')
        );
    }

    /**
     * Message commented.
     *
     * @param \App\Event\MessageAnsweredEvent $event
     */
    public function onMessageCommented(MessageCommentedEvent $event)
    {
        $message = $event->getMessage();
        $copies = $message->getCopy();

        if($message->getIsActionMessage()) {
            if ($message->getIsProposal()){
                if ($message->getAuthor() == $message->getParentItem()->getRecipient()) {
                    if ($message->getIsProposal()) {

                        if ($message->getActionStatus() == 'WAITING') {
                            $subject   = 'email.useransweredaction.title';
                            $template  = 'user-answered-action-comment';
                            $recipient = $message->getParentItem()->getAuthor();
                        } elseif ($message->getActionStatus() == 'DONE') {
                            $subject   = 'email.useransweredaction.titledone';
                            $template  = 'user-answered-action-done-comment';
                            $recipient = $message->getAuthor();
                        } elseif ($message->getActionStatus() == 'REFUSED') {
                            $subject   = 'email.useransweredaction.titlerefuse';
                            $template  = 'user-answered-action-refuse-comment';
                            $recipient = $message->getAuthor();
                        }

                        if (!$this->projservice->isUserAcceptedProject($recipient, $message->getProject())){
                            return true;
                        }

                        $isSilent = false;
                        if (!$this->confservice->isTypeNotifEnabled($recipient, Configuration::NOTIF_COPY_ENABLE)){
                            $isSilent = true;
                        }

                        $sound = $this->em->getRepository('App:Configuration')->findOneBy(['user' => $recipient, 'propertyID' => Configuration::NOTIF_PROJECT_ALERT]);
                        $userLang =$recipient->getLangapp();
                        if($userLang) {
                            $this->translator->setLocale($userLang);
                        }
                        $this->push->send([
                            'type' => $template,
                            'projectId' => $message->getProject()->getId(),
                            'projectName' => $message->getProject()->getLibelle(),
                            'messageId' => $message->getId(),
                            'actionId' => $message->getAction() ? $message->getAction()->getId() : null,
                            'boardId' => $message->getAction() ? $message->getAction()->getBoard()->getId() : null,
                            'number' => $message->getNumber(),
                            'silent' => $isSilent,
                            'deviceToken' => $recipient->getPushToken(),
                            'platform' => $recipient->getPlatform(),
                            'title' => $message->getProject()->getLibelle(),
                            'subtitle' => "Dossier ".strtoupper($message->getProject()->getLibelle())." - STRUCTURÉ",
                            'sound' => $sound ? $sound->getvalue() : null,
                            'body' => $this->translator->trans($subject, [], 'email'),
                            'sender' => $message->getAuthor()->getFullName(),
                            'subject' => $message->getTags()[0]->getLibelle()
                        ]);
                    }
                }
            }
        }


        foreach ($copies as $copy) {

            $isSilent = false;
            if (!$this->confservice->isTypeNotifEnabled($copy->getUser(), Configuration::NOTIF_COPY_ENABLE)){
                $isSilent = true;
            }
            $sound = $this->em->getRepository('App:Configuration')->findOneBy(['user' => $copy->getUser(), 'propertyID' => Configuration::NOTIF_PROJECT_ALERT]);

            if($message->getIsMettingMessage()) {
                $title     = 'email.usercommentedmeeting.title';
                $userLang =$copy->getUser()->getLangapp();
                if($userLang) {
                    $this->translator->setLocale($userLang);
                }
                $this->push->send([
                    'type'          => 'user-commented-message-meeting',
                    'projectId'     => $message->getProject()->getId(),
                    'projectName'   => $message->getProject()->getLibelle(),
                    'messageId'     => $message->getId(),
                    'actionId'      => $message->getAction() ? $message->getAction()->getId() : null,
                    'boardId'       => $message->getAction() ? $message->getAction()->getBoard()->getId() : null,
                    'number'        => $message->getNumber(),
                    'silent'        => $isSilent,
                    'deviceToken'   => $copy->getUser()->getPushToken(),
                    'platform'      => $copy->getUser()->getPlatform(),
                    'title'         => $message->getProject()->getLibelle(),
                    'subtitle' => "Dossier ".strtoupper($message->getProject()->getLibelle())." - STRUCTURÉ",
                    'sound'         => $sound ? $sound->getvalue() : null,
                    'body'          => $this->translator->trans($title, [ '%{username}' => $message->getAuthor()->getGivenName() ], 'email'),
                    'sender' => $message->getAuthor()->getFullName(),
                    'subject' => $message->getTags()[0]->getLibelle()
                ]);
            }else if($message->getIsActionMessage()){

                if( $message->getIsProposal() &&
                    $copy->getUser() != $message->getParentItem()->getRecipient() &&
                    $copy->getUser() != $message->getParentItem()->getAuthor()
                ){

                    if ($message->getActionStatus() == 'WAITING') {
                        $subject     = 'email.useransweredactioncopy.title';
                        $template    = 'user-answered-action-copy';
                        $userSubject = $message->getAuthor()->getGivenName();
                    } elseif ($message->getActionStatus() == 'DONE') {
                        $subject     = 'email.useransweredactioncopy.titledone';
                        $template    = 'user-answered-action-done-copy';
                        $userSubject = $message->getAuthor()->getGivenName();
                    } elseif ($message->getActionStatus() == 'REFUSED') {
                        $subject     = 'email.useransweredactioncopy.titlerefuse';
                        $template    = 'user-answered-action-refuse-copy';
                        $userSubject = $message->getAuthor()->getGivenName();
                    }
                    $userLang =$copy->getUser()->getLangapp();
                    if($userLang) {
                        $this->translator->setLocale($userLang);
                    }
                    $this->push->send([
                        'type'          => $template,
                        'projectId'     => $message->getProject()->getId(),
                        'projectName'   => $message->getProject()->getLibelle(),
                        'messageId'     => $message->getId(),
                        'actionId'      => $message->getAction() ? $message->getAction()->getId() : null,
                        'boardId'       => $message->getAction() ? $message->getAction()->getBoard()->getId() : null,
                        'number'        => $message->getNumber(),
                        'silent'        => $isSilent,
                        'deviceToken'   => $copy->getUser()->getPushToken(),
                        'platform'      => $copy->getUser()->getPlatform(),
                        'title'         => $message->getProject()->getLibelle(),
                        'subtitle'      => "Dossier ".strtoupper($message->getProject()->getLibelle()),
                        'sound'         => $sound ? $sound->getvalue() : null,
                        'body'          => $this->translator->trans($subject, [ '%{username}' => $userSubject ], 'email'),
                        'sender' => $message->getAuthor()->getFullName(),
                        'subject' => $message->getTags()[0]->getLibelle()
                    ]);


                }else if(!$message->getIsProposal()){
                    $title = 'email.usercommentedmessage.titlecopy';
                    if ($message->getParentItem()->getAuthor() == $copy->getUser()) {
                        $title = 'email.usercommentedmessage.titlesender';
                    } elseif ($message->getParentItem()->getRecipient() == $copy->getUser()) {
                        $title = 'email.usercommentedmessage.titlerecipient';
                    }
                    $userLang =$copy->getUser()->getLangapp();
                    if($userLang) {
                        $this->translator->setLocale($userLang);
                    }
                    $this->push->send([
                        'type'          => "user-commented-message-action",
                        'projectId'     => $message->getProject()->getId(),
                        'projectName'   => $message->getProject()->getLibelle(),
                        'messageId'     => $message->getId(),
                        'actionId'      => $message->getAction() ? $message->getAction()->getId() : null,
                        'boardId'       => $message->getAction() ? $message->getAction()->getBoard()->getId() : null,
                        'number'        => $message->getNumber(),
                        'silent'        => $isSilent,
                        'deviceToken'   => $copy->getUser()->getPushToken(),
                        'platform'      => $copy->getUser()->getPlatform(),
                        'title'         => $message->getProject()->getLibelle(),
                        'subtitle'      => "Dossier ".strtoupper($message->getProject()->getLibelle())." - STRUCTURÉ",
                        'sound'         => $sound ? $sound->getvalue() : null,
                        'body'          => $this->translator->trans($title, [], 'email'),
                        'sender' => $message->getAuthor()->getFullName(),
                        'subject' => $message->getTags()[0]->getLibelle()
                    ]);
                }

            }else{
                $title = 'push.usercommentedmessage.bodycopy';
                if ($message->getParentItem()->getAuthor() == $copy->getUser()) {
                    $title = 'push.usercommentedmessage.bodysender';
                } elseif ($message->getParentItem()->getRecipient() == $copy->getUser()) {
                    $title = 'push.usercommentedmessage.bodyrecipient';
                }

                if (!$this->projservice->isUserAcceptedProject($copy->getUser(), $message->getProject())){
                    return true;
                }

                if($message->getAction()){
                    $title = 'Vous avez reçu un commentaire sur une tache';
                }
                $userLang =$copy->getUser()->getLangapp();
                if($userLang) {
                    $this->translator->setLocale($userLang);
                }
                $this->push->send([
                    'type' => 'user-commented-message',
                    'projectId' => $message->getProject()->getId(),
                    'projectName' => $message->getProject()->getLibelle(),
                    'messageId' => $message->getId(),
                    'actionId' => $message->getAction() ? $message->getAction()->getId() : null,
                    'boardId' => $message->getAction() ? $message->getAction()->getBoard()->getId() : null,
                    'number' => $message->getNumber(),
                    'silent' => $isSilent,
                    'deviceToken' => $copy->getUser()->getPushToken(),
                    'platform' => $copy->getUser()->getPlatform(),
                    'title' => $message->getAuthor()->getFullName(),
                    'subtitle' => "Dossier ".strtoupper($message->getProject()->getLibelle())." - STRUCTURÉ",
                    'sound' => $sound ? $sound->getvalue() : null,
                    'body' => $this->translator->trans($title, ['%{project}' => $message->getProject()->getLibelle(), '%{subject}' => $message->getTags()[0]->getLibelle()], 'push'),
                    'sender' => $message->getAuthor()->getFullName(),
                    'subject' => $message->getTags()[0]->getLibelle()
                ]);
            }
        }
    }

    /**
     * Message sent to recipient.
     *
     * @param \App\Event\MessageAnsweredEvent $event
     */
    public function onMessageAnswered(MessageAnsweredEvent $event)
    {
        $message = $event->getMessage();
        $copies = $message->getCopy();

        foreach ($copies as $copy) {
          if ($this->projservice->isUserAcceptedProject($copy->getUser(), $message->getProject())){
            $isSilent = false;
            if (!$this->confservice->isTypeNotifEnabled($copy->getUser(), Configuration::NOTIF_COPY_ENABLE)) {
                $isSilent = true;
            }
            $this->onMessageCopyAnswered($message, $copy, $isSilent);
          }
        }

         if (!$this->projservice->isUserAcceptedProject($message->getQuestion()->getAuthor(), $message->getProject())){
          return true;
         }

        $isSilent = false;
        if (!$this->confservice->isTypeNotifEnabled($message->getQuestion()->getAuthor(), Configuration::NOTIF_ACTOR_ANSWER)
        ) {
            $isSilent = true;
        }
        $sound = $this->em->getRepository('App:Configuration')->findOneBy(['user' => $message->getQuestion()->getAuthor(), 'propertyID' => Configuration::NOTIF_PROJECT_ALERT]);


        if($message->getIsActionMessage()){
            if($message->getActionStatus() == 'WAITING'){
                $subject   = 'email.useransweredaction.title';
                $template  = 'user-answered-action';
                $recipient = $message->getQuestion()->getAuthor();
            }elseif ($message->getActionStatus() == 'DONE'){
                $subject   = 'email.useransweredaction.titledone';
                $template  = 'user-answered-action-done';
                $recipient = $message->getAuthor();
            }elseif ($message->getActionStatus() == 'REFUSED'){
                $subject   = 'email.useransweredaction.titlerefuse';
                $template  = 'user-answered-action-refuse';
                $recipient = $message->getAuthor();
            }
            $userLang =$recipient->getLangapp();
            if($userLang) {
                $this->translator->setLocale($userLang);
            }
            $this->push->send([
                'type' => $template,
                'projectId' => $message->getProject()->getId(),
                'projectName' => $message->getProject()->getLibelle(),
                'messageId' => $message->getId(),
                'actionId' => $message->getAction() ? $message->getAction()->getId() : null,
                'boardId' => $message->getAction() ? $message->getAction()->getBoard()->getId() : null,
                'number' => $message->getNumber(),
                'silent' => $isSilent,
                'deviceToken' => $recipient->getPushToken(),
                'platform' => $recipient->getPlatform(),
                'title' => $message->getProject()->getLibelle(),
                'subtitle' => "Dossier ".strtoupper($message->getProject()->getLibelle()),
                'sound' => $sound ? $sound->getvalue() : null,
                'body' => $this->translator->trans($subject, [], 'email'),
                'sender' => $message->getAuthor()->getFullName(),
                'subject' => $message->getTags()[0]->getLibelle()
            ]);
        }else{
            $bodyText =  $this->translator->trans('push.userreceivedanswer.body', ['%{project}' => $message->getProject()->getLibelle(), '%{subject}' => $message->getTags()[0]->getLibelle()], 'push');
            if($message->getAction()){
                if($message->getAction()->getStatus() == 'DONE'){
                    $bodyText =  $this->translator->trans('push.userreceivedansweraction.body', [], 'push');
                }else{
                    $bodyText =  $this->translator->trans('push.userreceivedansweractionrefus.body', [], 'push');
                }
            }
            $userLang =$message->getQuestion()->getAuthor()->getLangapp();
            if($userLang) {
                $this->translator->setLocale($userLang);
            }
            $this->push->send([
                'type' => 'user-answered-message',
                'projectId' => $message->getProject()->getId(),
                'projectName' => $message->getProject()->getLibelle(),
                'messageId' => $message->getId(),
                'actionId' => $message->getAction() ? $message->getAction()->getId() : null,
                'boardId' => $message->getAction() ? $message->getAction()->getBoard()->getId() : null,
                'number' => $message->getNumber(),
                'silent' => $isSilent,
                'deviceToken' => $message->getQuestion()->getAuthor()->getPushToken(),
                'platform' => $message->getQuestion()->getAuthor()->getPlatform(),
                'title' => $message->getAuthor()->getFullName(),
                'subtitle' => "Dossier ".strtoupper($message->getProject()->getLibelle()),
                'sound' => $sound ? $sound->getvalue() : null,
                'body' => $bodyText,
                'sender' => $message->getAuthor()->getFullName(),
                'subject' => $message->getTags()[0]->getLibelle()
            ]);
        }
        $this->logger->info(sprintf(
            'onMessageReceived error')
        );
    }

    /**
     *
     * Message sent to recipient.
     *
     * @param \App\Event\UserReminderMessageEvent $event
     */
    public function onMessageReceived(MessageReceivedEvent $event)
    {

        $message = $event->getMessage();
        $copies = $message->getCopy();
        foreach ($copies as $copy) {
          if ($this->projservice->isUserAcceptedProject($copy->getUser(), $message->getProject())){
              $isSilent = false;
              if ( !$this->confservice->isTypeNotifEnabled($copy->getUser(), Configuration::NOTIF_COPY_ENABLE) ) {
                  $isSilent = true;
              }
            $this->onMessageCopy($message, $copy, $isSilent);
          }
        }

        if($message->getIsMettingMessage()) return;

        $isSilent = false;
        if (!$this->projservice->isUserAcceptedProject($message->getRecipient(), $message->getProject()) || $message->getRecipient() == $message->getAuthor()){
            return true;
            $isSilent = true;
        }


        if(!$this->confservice->isTypeNotifEnabled($message->getRecipient(), Configuration::NOTIF_ACTOR_QUESTION)) {
            $isSilent = true;
        }
        $sound = $this->em->getRepository('App:Configuration')->findOneBy(['user' => $message->getRecipient(), 'propertyID' => Configuration::NOTIF_PROJECT_ALERT]);

        if($message->getIsActionMessage()){
            $userLang =$message->getRecipient()->getLangapp();
            if($userLang) {
                $this->translator->setLocale($userLang);
            }
            $this->push->send([
                'type' => 'user-received-action',
                'projectId' => $message->getProject()->getId(),
                'projectName' => $message->getProject()->getLibelle(),
                'messageId' => $message->getId(),
                'actionId' => $message->getAction() ? $message->getAction()->getId() : null,
                'boardId' => $message->getAction() ? $message->getAction()->getBoard()->getId() : null,
                'number' => $message->getNumber(),
                'silent' => $isSilent,
                'deviceToken' => $message->getRecipient()->getPushToken(),
                'platform' => $message->getRecipient()->getPlatform(),
                'title' => $message->getProject()->getLibelle(),
                'subtitle' => "Dossier ".strtoupper($message->getProject()->getLibelle())." - STRUCTURÉ",
                'sound' => $sound ? $sound->getvalue() : null,
                'body' => $this->translator->trans('email.userreceivedaction.title', [], 'email'),
                'sender' => $message->getAuthor()->getFullName(),
                'subject' => $message->getTags()[0]->getLibelle()
            ]);
        }else{
            $bodyText =  $this->translator->trans('push.userreceivedmessage.body', ['%{project}' => $message->getProject()->getLibelle(), '%{subject}' => $message->getTags()[0]->getLibelle()], 'push');
            if($message->getAction()){
                $bodyText =  $this->translator->trans('push.userreceivedmessageaction.body', [], 'push');
            }
            $userLang =$message->getRecipient()->getLangapp();
            if($userLang) {
                $this->translator->setLocale($userLang);
            }
            $this->push->send([
                'type' => 'user-received-message',
                'projectId' => $message->getProject()->getId(),
                'projectName' => $message->getProject()->getLibelle(),
                'messageId' => $message->getId(),
                'actionId' => $message->getAction() ? $message->getAction()->getId() : null,
                'boardId' => $message->getAction() ? $message->getAction()->getBoard()->getId() : null,
                'number' => $message->getNumber(),
                'silent' => $isSilent,
                'deviceToken' => $message->getRecipient()->getPushToken(),
                'platform' => $message->getRecipient()->getPlatform(),
                'title' => $message->getAuthor()->getFullName(),
                'subtitle' => "Dossier ".strtoupper($message->getProject()->getLibelle())." - STRUCTURÉ",
                'sound' => $sound ? $sound->getvalue() : null,
                'body' => $bodyText,
                'sender' => $message->getAuthor()->getFullName(),
                'subject' => $message->getTags()[0]->getLibelle()
            ]);
        }


        $this->logger->info(sprintf(
            'onMessageReceived error')
        );
    }

    /**
     *
     * Message sent to recipient.
     *
     * @param \App\Event\UserReminderMessageEvent $event
     */
    public function onMessageInstantReceived(MessageInstantEvent $event)
    {

        $message = $event->getMessage();
        $userprojects = $message->getProject()->getUserProject();
        
        foreach ($userprojects as $key => $userproject) {
            if($userproject->getUser()){/*
                if($userproject->getUser()->getId() == '8802b7dc-51ab-4f62-8b1d-ae5a8bacca7e') 
                die('var '.$userproject->getUser()->getId() != $message->getAuthor()->getId()) && (UserProject::STATUS_ACCEPTED == $userproject->getStatus());
                */
                //die('author '.$message->getAuthor()->getId());
                if(($userproject->getUser()->getId() != $message->getAuthor()->getId()) && (UserProject::STATUS_ACCEPTED == $userproject->getStatus())){
                    //die('title '.$userproject->getUser()->getId());
                    $sound = $this->em->getRepository('App:Configuration')->findOneBy(['user' => $userproject->getUser(), 'propertyID' => Configuration::NOTIF_PROJECT_ALERT]);
                    $userLang =$userproject->getUser()->getLangapp();
                    if($userLang) {
                        $this->translator->setLocale($userLang);
                    }
                    $this->push->send([
                        'type' => 'instant',
                        'projectId' => $message->getProject()->getId(),
                        'projectName' => $message->getProject()->getLibelle(),
                        'messageId' => $message->getId(),
                        'actionId' => null,
                        'boardId' => null,
                        'number' => null,
                        'silent' => false,
                        'deviceToken' => $userproject->getUser()->getPushToken(),
                        'platform' => $userproject->getUser()->getPlatform(),
                        'title' => $message->getAuthor()->getFullName(),
                        'subtitle' => "Dossier ".strtoupper($message->getProject()->getLibelle())." - INSTANTANÉ",
                        'sound' => $sound ? $sound->getvalue() : null,
                        'body' => $this->translator->trans('push.userinstantmessage.body', ['%{project}' => $message->getProject()->getLibelle() ], 'push'),
                        'sender' => $message->getAuthor()->getFullName(),
                        'subject' => ''
                    ]);
                }
            }
        }


        $this->logger->info(sprintf(
            'onMessageInstantReceived error')
        );
    }

    /**
     * Message sent to copy.
     */
    public function onMessageCopy($message, $copy, $silent)
    {
        $sound = $this->em->getRepository('App:Configuration')->findOneBy(['user' => $copy->getUser(), 'propertyID' => Configuration::NOTIF_PROJECT_ALERT]);

        if($message->getIsMettingMessage()){
            $userLang =$copy->getUser()->getLangapp();
            if($userLang) {
                $this->translator->setLocale($userLang);
            }
            $this->push->send([
                'type' => 'user-copy-message-action',
                'projectId' => $message->getProject()->getId(),
                'projectName' => $message->getProject()->getLibelle(),
                'messageId' => $message->getId(),
                'actionId' => $message->getAction() ? $message->getAction()->getId() : null,
                'boardId' => $message->getAction() ? $message->getAction()->getBoard()->getId() : null,
                'number' => $message->getNumber(),
                'silent' => $silent,
                'deviceToken' => $copy->getUser()->getPushToken(),
                'platform' => $copy->getUser()->getPlatform(),
                'title' => $message->getProject()->getLibelle(),
                'subtitle' => "Dossier ".strtoupper($message->getProject()->getLibelle())." - STRUCTURÉ",
                'sound' => $sound ? $sound->getvalue() : null,
                'body' => $this->translator->trans('email.usercopymessagemetting.title', ['%{username}' => $message->getRecipient()], 'email'),
                'sender' => $message->getAuthor()->getFullName(),
                'subject' => $message->getTags()[0]->getLibelle()
            ]);

        }else if($message->getIsActionMessage()){
            $userLang =$copy->getUser()->getLangapp();
            if($userLang) {
                $this->translator->setLocale($userLang);
            }
            $this->push->send([
                'type' => 'user-copy-message-action',
                'projectId' => $message->getProject()->getId(),
                'projectName' => $message->getProject()->getLibelle(),
                'messageId' => $message->getId(),
                'actionId' => $message->getAction() ? $message->getAction()->getId() : null,
                'boardId' => $message->getAction() ? $message->getAction()->getBoard()->getId() : null,
                'number' => $message->getNumber(),
                'silent' => $silent,
                'deviceToken' => $copy->getUser()->getPushToken(),
                'platform' => $copy->getUser()->getPlatform(),
                'title' => $this->translator->trans('email.userreceivedaction.titlecopy', ['%{username}' => $message->getRecipient()], 'email'),
                'subtitle' => "Dossier ".strtoupper($message->getProject()->getLibelle()),
                'sound' => $sound ? $sound->getvalue() : null,
                'body' => $this->translator->trans('push.usercopymessage.body', [], 'push'),
                'sender' => $message->getAuthor()->getFullName(),
                'subject' => $message->getTags()[0]->getLibelle()
            ]);
        }else{
            $userLang =$copy->getUser()->getLangapp();
            if($userLang) {
                $this->translator->setLocale($userLang);
            }
            $this->push->send([
                'type' => 'user-copy-message',
                'projectId' => $message->getProject()->getId(),
                'projectName' => $message->getProject()->getLibelle(),
                'messageId' => $message->getId(),
                'actionId' => $message->getAction() ? $message->getAction()->getId() : null,
                'boardId' => $message->getAction() ? $message->getAction()->getBoard()->getId() : null,
                'number' => $message->getNumber(),
                'silent' => $silent,
                'deviceToken' => $copy->getUser()->getPushToken(),
                'platform' => $copy->getUser()->getPlatform(),
                'title' => $message->getAuthor()->getFullName(),
                'subtitle' => "Dossier ".strtoupper($message->getProject()->getLibelle())." - STRUCTURÉ",
                'sound' => $sound ? $sound->getvalue() : null,
                'body' => $this->translator->trans('push.usercopymessage.body', ['%{project}' => $message->getProject()->getLibelle(), '%{subject}' => $message->getTags()[0]->getLibelle()], 'push'),
                'sender' => $message->getAuthor()->getFullName(),
                'subject' => $message->getTags()[0]->getLibelle()
            ]);
        }


        $this->logger->info(sprintf(
            'onMessageCopy error')
        );
    }

    /**
     * Message sent to copy.
     */
    public function onMessageCopyAnswered($message, $copy, $silent)
    {
        $sound = $this->em->getRepository('App:Configuration')->findOneBy(['user' => $copy->getUser(), 'propertyID' => Configuration::NOTIF_PROJECT_ALERT]);
        if($message->getIsActionMessage()) {

            if ($message->getActionStatus() == 'WAITING') {
                $subject   = 'email.useransweredactioncopy.title';
                $template  = 'user-answered-action-copy';
            } elseif ($message->getActionStatus() == 'DONE') {
                $subject   = 'email.useransweredactioncopy.titledone';
                $template  = 'user-answered-action-done-copy';
            } elseif ($message->getActionStatus() == 'REFUSED') {
                $subject   = 'email.useransweredactioncopy.titlerefuse';
                $template  = 'user-answered-action-refuse-copy';
            }
            $userLang =$copy->getUser()->getLangapp();
            if($userLang) {
                $this->translator->setLocale($userLang);
            }
            $this->push->send([
                'type' => $template,
                'projectId' => $message->getProject()->getId(),
                'projectName' => $message->getProject()->getLibelle(),
                'messageId' => $message->getId(),
                'actionId' => $message->getAction() ? $message->getAction()->getId() : null,
                'boardId' => $message->getAction() ? $message->getAction()->getBoard()->getId() : null,
                'number' => $message->getNumber(),
                'silent' => $silent,
                'deviceToken' => $copy->getUser()->getPushToken(),
                'platform' => $copy->getUser()->getPlatform(),
                'title' => $message->getProject()->getLibelle(),
                'subtitle' => "Dossier ".strtoupper($message->getProject()->getLibelle())." - STRUCTURÉ",
                'sound' => $sound ? $sound->getvalue() : null,
                'body' => $this->translator->trans($subject, ['%{username}' => $message->getAuthor()->getGivenName()], 'email'),
                'sender' => $message->getAuthor()->getFullName(),
                'subject' => $message->getTags()[0]->getLibelle()
            ]);
        }else{
            $userLang =$copy->getUser()->getLangapp();
            if($userLang) {
                $this->translator->setLocale($userLang);
            }
            $this->push->send([
                'type' => 'user-copy-answered-message',
                'projectId' => $message->getProject()->getId(),
                'projectName' => $message->getProject()->getLibelle(),
                'messageId' => $message->getId(),
                'actionId' => $message->getAction() ? $message->getAction()->getId() : null,
                'boardId' => $message->getAction() ? $message->getAction()->getBoard()->getId() : null,
                'number' => $message->getNumber(),
                'silent' => $silent,
                'deviceToken' => $copy->getUser()->getPushToken(),
                'platform' => $copy->getUser()->getPlatform(),
                'title' => $message->getAuthor()->getFullName(),
                'subtitle' => "Dossier ".strtoupper($message->getProject()->getLibelle())." - STRUCTURÉ",
                'sound' => $sound ? $sound->getvalue() : null,
                'body' => $this->translator->trans('push.usercopyansweredmessage.body', [], 'push'),
                'sender' => $message->getAuthor()->getFullName(),
                'subject' => $message->getTags()[0]->getLibelle()
            ]);
        }

        $this->logger->info(sprintf(
            'onMessageCopyAnswered error')
        );
    }
}
