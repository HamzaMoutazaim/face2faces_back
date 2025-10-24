<?php

namespace App\EventSubscriber;

use App\Event\ActionCreatedEvent;
use App\Event\EmailAddedCompanyEvent;
use App\Event\UserAddedCompanyEvent;
use App\Event\HelpEvent;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\FilterResponseEvent;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Translation\TranslatorInterface;
use App\Event\UserActivatedEvent;
use App\Event\CompanyCreatedEvent;
use App\Event\UserForgotPasswordEvent;
use App\Event\UserPasswordChangeEvent;
use App\Event\UserSignupEvent;
use App\Event\UserInvitedProjectEvent;
use App\Event\UserInvitedEmailEvent;
use App\Event\UserReminderMessageEvent;
use App\Event\MessageReceivedEvent;
use App\Event\MessageAnsweredEvent;
use App\Event\MessageCommentedEvent;
use App\Event\MessageTransferedEvent;
use App\Event\ProjectCSVEvent;
use App\Event\UserInvitedConfEvent;
use App\Services\AppMailer;
use App\Services\ConfigurationService;
use App\Services\ProjectService;
use App\Entity\Configuration;
use App\Entity\Message;

class MailSubscriber implements EventSubscriberInterface
{
    protected $mailer;
    protected $logger;
    protected $container;
    protected $translator;
    protected $confservice;
    protected $projservice;
    private $em;

    public function __construct(EntityManagerInterface $em, AppMailer $mailer, LoggerInterface $logger, ContainerInterface $container, TranslatorInterface $translator, ConfigurationService $confservice, ProjectService $projservice)
    {
        $this->mailer = $mailer;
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
            UserSignupEvent::NAME => 'onUserSignup',
            UserPasswordChangeEvent::NAME => 'onPasswordChange',
            UserForgotPasswordEvent::NAME => 'onForgotPassword',
            UserActivatedEvent::NAME => 'onUserActivation',
            UserInvitedProjectEvent::NAME => 'onUserInvitedProject',
            UserInvitedEmailEvent::NAME => 'onUserInvitedEmail',
            UserReminderMessageEvent::NAME => 'onUserReminderMessage',
            MessageReceivedEvent::NAME => 'onMessageReceived',
            MessageAnsweredEvent::NAME => 'onMessageAnswered',
            MessageCommentedEvent::NAME => 'onMessageCommented',
            MessageTransferedEvent::NAME => 'onMessageTransfered',
            ProjectCSVEvent::NAME => 'onProjectCSVCretaed',
            ActionCreatedEvent::NAME => 'onActionCreated',
            UserAddedCompanyEvent::NAME => 'onUserAddedCompany',
            EmailAddedCompanyEvent::NAME => 'onEmailAddedCompany',
            CompanyCreatedEvent::NAME => 'onCompanyCreated',
            UserInvitedConfEvent::NAME => 'UserInvitedConf',
            HelpEvent::NAME => 'onHelpReceived',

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


    public function onActionCreated(ActionCreatedEvent $event){
        $action = $event->getAction();
        $this->mailer->send([
            'type'       => 'emails/action-created',
            'action'     => $action,
            'recipients' => [$action->getResource()->getEmail()],
            'subject'    => $this->translator->trans('email.actionreceive.title', [], 'email'),
            'urlaction'  => $this->container->getParameter('app_client_url').
                            $this->container->getParameter('uri_action_notif'),
        ]);
        $this->logger->info(sprintf('New action #%s signed up with email %s', $action->getId(), $action->getResource()->getEmail()));
    }

    /**
     * Send an Email Notification to the User to activate their email
     * And Log this event to our logging services.
     * @param \App\Event\User\UserSignupEvent $event
     */
    public function onUserSignup(UserSignupEvent $event)
    {
        $user = $event->getUser();
        $this->mailer->send([
            'type' => 'emails/user-activation',
            'user' => $user,
            'recipients' => [$user->getEmail()],
            'subject' => $this->translator->trans('email.registration.title', [], 'email'),
            /*'urlconfirmation' => $this->container->getParameter('app_client_url').
                                 $this->container->getParameter('uri_confirmation_registration').
                                 $user->getConfirmationToken(),*/
            'urlconfirmation' => $this->container->getParameter('api_url')."/redirection.php?token=".$user->getConfirmationToken(),
            'code' => $user->getConfirmationToken(),
        ]);
        $this->logger->info(sprintf(
            'New User #%s signed up with email %s', $user->getId(), $user->getEmail())
        );
    }

    /**
     * Send an Email Notification to the User to activate their email
     * And Log this event to our logging services.
     *
     * @param \App\Event\User\UserSignupEvent $event
     */
    public function onPasswordChange(UserPasswordChangeEvent $event)
    {
        $user = $event->getUser();
        $userLang =$user->getLangapp();
        if($userLang) {
            $this->translator->setLocale($userLang);
        }
        $this->mailer->send([
            'type' => 'emails/user-password-changed',
            'user' => $user,
            'recipients' => [$user->getEmail()],
            'subject' => $this->translator->trans('email.passwordchanged.title', [], 'email'),
            'urlconfirmation' => $this->container->getParameter('app_client_url').
                                 $this->container->getParameter('uri_login'),
        ]);
        $this->logger->info(sprintf(
            'User %s changed their password', $user->__toString())
        );
    }

    /**
     * When a User has forgotten their password, send a link via email for them
     * to properly reset their password after clicking said link..
     *
     * @param \App\Event\User\UserForgotPasswordEvent $event
     */
    public function onForgotPassword(UserForgotPasswordEvent $event)
    {
        // die($this->translator->trans('email.resetpwd.title', [], 'email'));
        $user = $event->getUser();
        $userLang =$user->getLangapp();
        if($userLang) {
            $this->translator->setLocale($userLang);
        }
        $this->mailer->send([
            'type' => 'emails/user-forgot-password',
            'user' => $user,
            'recipients' => [$user->getEmail()],
            'subject' => $this->translator->trans('email.resetpwd.title', [], 'email'),
            'urlresetpwd' => $this->container->getParameter('app_client_url').
                             $this->container->getParameter('uri_reset_password').
                             $user->getPasswordResetToken(),
            'code' => $user->getPasswordResetToken(),
            /*'buttonurlmobile' => $this->container->getParameter('api_url').$this->container->getParameter('uri_mobile_app').
                                 $this->container->getParameter('uri_reset_password').
                                 $user->getPasswordResetToken(),*/
        ]);
        $this->logger->info(sprintf(
            'User %s requested a password change', $user->__toString())
        );
    }

    /**
     * User has activated, send an email with an update and confirmation.
     *
     * @param \App\Event\User\UserActivatedEvent $event
     */
    public function onUserActivation(UserActivatedEvent $event)
    {
        $user = $event->getUser();
        $userLang =$user->getLangapp();
        if($userLang) {
            $this->translator->setLocale($userLang);
        }
        $this->mailer->send([
            'type' => 'emails/user-activated',
            'user' => $user,
            'recipients' => [$user->getEmail()],
            'subject' => $this->translator->trans('email.useractivated.title', [], 'email'),
            'urlconfirmation' => $this->container->getParameter('api_url')."/redirection.php?login=1",
            /*'urlconfirmation' => $this->container->getParameter('app_client_url').
                                 $this->container->getParameter('uri_login'),*/
        ]);
        $this->logger->info(sprintf(
            'User %s has been activated.', $user->__toString())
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
        if (!$this->confservice->isTypeNotifEnabled($userproject->getUser(), Configuration::MAIL_PROJECT_INVITED) || $userproject->getUser() == $userproject->getUserhote()) {
            return true;
        }

        $date_heure = $userproject->getCreatedAt()->modify('+2 hours');
        $userLang =$userproject->getUser()->getLangapp();
        if($userLang) {
            $this->translator->setLocale($userLang);
        }
        $this->mailer->send([
            'type' => 'emails/user-invited-project',
            'typeproject' => "Classeur",
            'date' => $date_heure->format('d-m-Y'),
            'heure' => $date_heure->format('H:i'),
            'userproject' => $userproject,
            'recipients' => [$userproject->getUser()->getEmail()],
            'subject' => $this->translator->trans('email.userinvitedproject.title', [], 'email'),
            'urlapplication' => $this->container->getParameter('api_url')."/redirection.php?invitations=1",
            //'buttonurlmobile' => $this->container->getParameter('api_url').$this->container->getParameter('uri_mobile_app').'invitation',
        ]);
        $this->logger->info(sprintf(
            'onUserInvitedProject error')
        );
    }

    /**
     * New user is invited.
     *
     * @param \App\Event\UserInvitedEmailEvent $event
     */
    public function onUserInvitedEmail(UserInvitedEmailEvent $event)
    {
        $userproject = $event->getUserproject();
        /*$userLang =$userproject->getUser()->getLangapp();
        if($userLang) {
            $this->translator->setLocale($userLang);
        }*/
        /*
        $inittype = $userproject->getCompany()->getCategory();
        $typeproject = "groupe";
        if ($inittype === "Réseaux de Clients"){
            $typeproject = "client";
        } else if ($inittype === "Réseaux de Magasins"){
            $typeproject = "magasin";
        }*/
            $Classeur = "Classeur <b>".$userproject->getProject()->getLibelle()."</b>";
            if($userproject->getProject()->getIsPrivate()) {
                 $Classeur = "Classeur Privé";
            }
        $this->mailer->send([
            'type' => 'emails/user-invited-email',
            'typeproject' => $Classeur,
            'userproject' => $userproject,
            'recipients' => [$userproject->getEmail()],
            'subject' => $this->translator->trans('email.emailaddedcompany.title', [], 'email'),
            //'urlapplication' => $this->container->getParameter('app_client_url')."/#/register",
            //'urlapplication' => $this->container->getParameter('api_url')."/redirection.php?register=1",
            'urlapplication' => $this->container->getParameter('api_url')."/redirection.php?register=1&invitedemail=".$userproject->getEmail()."&libcomp=".$userproject->getCompany()->getName()."&idcomp=".$userproject->getCompany()->getId(),
        ]);
        $this->logger->info(sprintf(
            'onUserInvitedEmail error')
        );
    }

    /**
     * New user is invited.
     *
     * @param \App\Event\UserInvitedConfEvent $event
     */
    public function UserInvitedConf(UserInvitedConfEvent $event)
    {
        $configuration = $event->getConfiguration();
        $user = $event->getUser();
        $userLang =$user->getLangapp();
        if($userLang) {
            $this->translator->setLocale($userLang);
        }
        $this->mailer->send([
            'type' => 'emails/user-invited-email-conf',
            'configuration' => $configuration,
            'userhote' => $user,
            'recipients' => [$configuration->getValue()],
            'subject' => $this->translator->trans('email.userinvitedemailconf.title', [], 'email'),
            //'urlapplication' => $this->container->getParameter('app_client_url')."/#/register",
            //'urlapplication' => $this->container->getParameter('api_url')."/redirection.php?register=1",
            'urlapplication' => $this->container->getParameter('api_url')."/redirection.php?register=1&invitedemail=".$configuration->getValue()."&libcomp=".$user->getCompany()->getName()."&idcomp=".$user->getCompany()->getId(),
        ]);
        $this->logger->info(sprintf(
            'onUserInvitedConf error')
        );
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
            $query = ['type' => 'QUESTION', 'action' => $recall->getAction(), 'isMessageAnswered'=>false];
            $recallManager = $this->em->getRepository("App:Message")->findBy($query);
            if(count($recallManager)){
                $urimessage = str_replace(['{idproject}', '{number}', '{type}'],
                    [$recall->getMessage()->getProject()->getId(), $recall->getMessage()->getSmartNumber(), $recall->getMessage()->getType()],
                    $this->container->getParameter('uri_action'));
                    /*
                $inittype = $recall->getMessage()->getCompany()->getCategory();
                $typeproject = "Groupe";
                        if ($inittype === "Réseaux de Clients"){
                            $typeproject = "Client";
                        } else if ($inittype === "Réseaux de Magasins"){
                            $typeproject = "Magasin";
                        }
                        */
                $this->mailer->send([
                    'type' => 'emails/user-reminder-action',
                    'typeproject' => "Classeur",
                    'recall' => $recall,
                    'recipients' => [$recall->getMessage()->getRecipient()->getEmail()],
                    'recipient' => $recall->getMessage()->getRecipient(),
                    'deadline' => $recall->getMessage()->getDeadline()->format('Y-m-d'),
                    'subject' => $this->translator->trans('email.userreminderaction.title', [], 'email'),
                    'urlmessage' => $this->container->getParameter('app_client_url').$urimessage,
                    //'buttonurlmobile' => $this->container->getParameter('api_url').$this->container->getParameter('uri_mobile_app'),
                ]);
            }else{
                $urimessage = str_replace(['{idproject}', '{idaction}'],
                    [$recall->getAction()->getProject()->getId(), $recall->getAction()->getId()],
                    $this->container->getParameter('uri_action'));
                $this->mailer->send([
                    'type' => 'emails/user-reminder-action',
                    'recall' => $recall,
                    'recipients' => [$recall->getMessage()->getRecipient()->getEmail()],
                    'recipient' => $recall->getMessage()->getRecipient(),
                    'deadline' => $recall->getMessage()->getDeadline()->format('Y-m-d'),
                    'subject' => $this->translator->trans('email.userreminderaction.title', [], 'email'),
                    'urlmessage' => $this->container->getParameter('app_client_url').$urimessage,
                    //'buttonurlmobile' => $this->container->getParameter('api_url').$this->container->getParameter('uri_mobile_app'),
                ]);
            }
        }else{
            $numberMsg = $recall->getMessage()->getType() == Message::TYPE_COMMENT ? $recall->getMessage()->getNumber() : $recall->getMessage()->getSmartNumber();
            $urimessage = str_replace(['{idproject}', '{idmessage}', '{type}'],
                [$recall->getMessage()->getProject()->getId(), $numberMsg, $recall->getMessage()->getType()],
                $this->container->getParameter('uri_message'));
            $tag = $recall->getMessage()->getTags()[0]->getLibelle();
            $message = $recall->getMessage()->getText();
            $this->mailer->send([
                'type' => 'emails/user-reminder-message',
                'recall' => $recall,
                'message' => $message,
                'recipients' => [$recall->getMessage()->getRecipient()->getEmail()],
                'subject' => $this->translator->trans('email.userremindermessage.title', [], 'email'),
                'tag' => $tag,
                'urlmessage' => $this->container->getParameter('api_url').$urimessage,
                //'buttonurlmobile' => $this->container->getParameter('api_url').$this->container->getParameter('uri_mobile_app'),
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
        $message    = $event->getMessage();
        $copies     = $message->getCopy();

        if($message->getIsActionMessage()) {
            $tag = $message->getParentItem()->getTags()[0]->getLibelle();
            if ($message->getIsProposal()){
                if ($message->getAuthor() == $message->getParentItem()->getRecipient()) {
                    if ($message->getIsProposal()) {
                        $urimessage = str_replace(['{idproject}', '{number}', '{type}'],
                            [$message->getProject()->getId(), $message->getParentItem()->getSmartNumber(), $message->getType()],
                            $this->container->getParameter('uri_action'));
                        
                        $urimessagemobile = str_replace(['{idproject}', '{number}', '{type}'],
                            [$message->getProject()->getId(), $message->getParentItem()->getSmartNumber(), $message->getType()],
                            $this->container->getParameter('uri_mobile_params'));


                        if ($message->getActionStatus() == 'WAITING') {
                            $subject   = 'email.useransweredaction.title';
                            $template  = 'emails/user-answered-action-comment';
                            $recipient = $message->getParentItem()->getAuthor();
                        } elseif ($message->getActionStatus() == 'DONE') {
                            $subject   = 'email.useransweredaction.titledone';
                            $template  = 'emails/user-answered-action-done-comment';
                            $recipient = $message->getAuthor();
                        } elseif ($message->getActionStatus() == 'REFUSED') {
                            $subject   = 'email.useransweredaction.titlerefuse';
                            $template  = 'emails/user-answered-action-refuse-comment';
                            $recipient = $message->getAuthor();
                        }

                        if (!$this->projservice->isUserAcceptedProject($recipient, $message->getProject())){
                            return true;
                        }/*
                        $inittype = $message->getCompany()->getCategory();
                        $typeproject = "Espace";
                        if ($inittype === "Réseaux de Clients"){
                            $typeproject = "Client";
                        } else if ($inittype === "Réseaux de Magasins"){
                            $typeproject = "Magasin";
                        }*/
                        /*
                        $this->mailer->send([
                            'type' => $template,
                            'typeproject' => "Groupe",
                            'message' => $message,
                            'tag' => $tag,
                            'recipient' => $message->getAuthor(),
                            'recipients' => [$recipient->getEmail()],
                            'subject' => $this->translator->trans($subject, [], 'email'),
                            'urlmessage' => $this->container->getParameter('app_client_url') . $urimessage,
                            'buttonurlmobile' => $this->container->getParameter('api_url') . $this->container->getParameter('uri_mobile_action').$urimessagemobile,
                        ]);*/
                    }
                }
            }
        }

        foreach ($copies as $copy) {


            if ($this->projservice->isUserAcceptedProject($copy->getUser(), $message->getProject())
              && $this->confservice->isTypeNotifEnabled($copy->getUser(), Configuration::MAIL_COPY_ENABLE)) {

                if($message->getIsActionMessage()){

                    if( $message->getIsProposal() &&
                        $copy->getUser() != $message->getParentItem()->getRecipient() &&
                        $copy->getUser() != $message->getParentItem()->getAuthor()
                    ){

                        if ($message->getActionStatus() == 'WAITING') {
                            $subject   = 'email.useransweredactioncopy.title';
                            $template  = 'emails/user-answered-action-copy';
                            $userSubject = $message->getAuthor()->getGivenName();
                        } elseif ($message->getActionStatus() == 'DONE') {
                            $subject   = 'email.useransweredactioncopy.titledone';
                            $template  = 'emails/user-answered-action-done-copy';
                            $userSubject = $message->getAuthor()->getGivenName();
                        } elseif ($message->getActionStatus() == 'REFUSED') {
                            $subject   = 'email.useransweredactioncopy.titlerefuse';
                            $template  = 'emails/user-answered-action-refuse-copy';
                            $userSubject = $message->getAuthor()->getGivenName();
                        }

                        $title     = 'email.usercommentedaction.titlerecipient';
                        /*
                        $inittype = $message->getCompany()->getCategory();
                        $typeproject = "Groupe";
                        if ($inittype === "Réseaux de Clients"){
                            $typeproject = "Client";
                        } else if ($inittype === "Réseaux de Magasins"){
                            $typeproject = "Magasin";
                        }
                        $this->mailer->send([
                            'type'            => $template,
                            'typeproject' => "Groupe",
                            'message'         => $message,
                            'tag'             => $tag,
                            'recipient'       => $copy->getUser(),
                            'recipients'      => [ $copy->getUser()->getEmail() ],
                            'subject'         => $this->translator->trans($subject, [ '%{username}' => $userSubject ], 'email'),
                            'urlmessage'      => $this->container->getParameter('app_client_url') . $urimessage,
                            'buttonurlmobile' => $this->container->getParameter('api_url') . $this->container->getParameter('uri_mobile_action') .$urimessagemobile,
                        ]);*/

                    }else if(!$message->getIsProposal()){
                        $notif = Configuration::MAIL_COPY_COMMENT;
                        $title = 'email.usercommentedmessage.titlecopy';
                        if ($message->getParentItem()->getAuthor() == $copy->getUser()) {
                            $notif = Configuration::MAIL_ACTOR_COMMENT;
                            $title = 'email.usercommentedmessage.titlesender';
                        } elseif ($message->getParentItem()->getRecipient() == $copy->getUser()) {
                            $notif = Configuration::MAIL_ACTOR_COMMENT;
                            $title = 'email.usercommentedmessage.titlerecipient';
                        }

                        $urimessage = str_replace(['{idproject}', '{number}', '{type}'],
                            [$message->getProject()->getId(), $message->getNumber(), $message->getType()],
                            $this->container->getParameter('uri_action'));
                        $urimessagemobile = str_replace(['{idproject}', '{number}', '{type}'],
                            [$message->getProject()->getId(), $message->getNumber(), $message->getType()],
                            $this->container->getParameter('uri_mobile_params'));

                        $title     = 'email.usercommentedaction.titlerecipient';
                        $inittype = $message->getCompany()->getCategory();/*
                        $typeproject = "Groupe";
                        if ($inittype === "Réseaux de Clients"){
                            $typeproject = "Client";
                        } else if ($inittype === "Réseaux de Magasins"){
                            $typeproject = "Magasin";
                        }/*
                        /*$this->mailer->send([
                            'type'            => 'emails/user-commented-message-action',
                            'typeproject' => "Groupe",
                            'message'         => $message,
                            'tag'             => $tag,
                            'recipient'       => $copy->getUser(),
                            'recipients'      => [ $copy->getUser()->getEmail() ],
                            'subject'         => $this->translator->trans($title, [], 'email'),
                            'urlmessage'      => $this->container->getParameter('app_client_url') . $urimessage,
                            'buttonurlmobile' => $this->container->getParameter('api_url') . $this->container->getParameter('uri_mobile_com').$urimessagemobile,
                        ]);*/
                    }

                }else if($message->getIsMettingMessage()) {
                    $urimessage = str_replace(['{idproject}', '{number}', '{type}'],
                        [$message->getProject()->getId(), $message->getNumber(), Message::TYPE_COMMENT],
                        $this->container->getParameter('uri_meeting'));
                    $urimessagemobile = str_replace(['{idproject}', '{number}', '{type}'],
                        [$message->getProject()->getId(), $message->getNumber(), Message::TYPE_COMMENT],
                        $this->container->getParameter('uri_mobile_params'));
                    $title     = 'email.usercommentedmeeting.title';/*
                    $inittype = $message->getCompany()->getCategory();
                    $typeproject = "Groupe";
                    if ($inittype === "Réseaux de Clients"){
                        $typeproject = "Client";
                    } else if ($inittype === "Réseaux de Magasins"){
                        $typeproject = "Magasin";
                    }*/
                    /*$this->mailer->send([
                        'type'            => 'emails/user-commented-message-meeting',
                        'typeproject' => "Groupe",
                        'message'         => $message,
                        'recipient'       => $copy->getUser(),
                        'recipients'      => [$copy->getUser()->getEmail()],
                        'subject'         => $this->translator->trans($title, [ '%{username}' => $message->getAuthor()->getGivenName() ], 'email'),
                        'urlmessage'      => $this->container->getParameter('app_client_url') . $urimessage,
                        'buttonurlmobile' => $this->container->getParameter('api_url') . $this->container->getParameter('uri_mobile_meeting') .$urimessagemobile,
                    ]);*/
                }else{
                     $tag = $message->getParentItem()->getTags() ? $message->getParentItem()->getTags()[0]->getLibelle() : '';

                    $urimessage = str_replace(['{idproject}', '{idmessage}', '{type}'],
                        [$message->getProject()->getId(), $message->getNumber(), Message::TYPE_COMMENT],
                        $this->container->getParameter('uri_message'));
                    $urimessagemobile = str_replace(['{idproject}', '{number}', '{type}'],
                        [$message->getProject()->getId(), $message->getNumber(), Message::TYPE_COMMENT],
                        $this->container->getParameter('uri_mobile_params'));
                    $title     = 'email.usercommentedmessage.titlecopy';/*
                    $inittype = $message->getCompany()->getCategory();
                    $typeproject = "Groupe";
                        if ($inittype === "Réseaux de Clients"){
                            $typeproject = "Client";
                        } else if ($inittype === "Réseaux de Magasins"){
                            $typeproject = "Magasin";
                        }*/
                    $this->mailer->send([
                        'type'            => 'emails/user-commented-message',
                        'typeproject' => "Groupe",
                        'message'         => $message,
                        'tag'             => $tag,
                        'recipient'       => $copy->getUser(),
                        'recipients'      => [$copy->getUser()->getEmail()],
                        'subject'         => $this->translator->trans($title, [], 'email'),
                        //'urlmessage'      => $this->container->getParameter('app_client_url') . $urimessage,
                        //'buttonurlmobile' => $this->container->getParameter('api_url') . $this->container->getParameter('uri_mobile_com') .$urimessagemobile,
                        'urlapplication' => $this->container->getParameter('api_url')."/redirection.php?project=".$message->getProject()->getId()
                        ."&message=".$message->getSmartNumber()."&type=".$message->getType(),
                    ]);
                }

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
        $copies  = $message->getCopy();


        foreach ($copies as $copy) {
            if (
                $this->projservice->isUserAcceptedProject($copy->getUser(), $message->getProject()) &&
                $this->confservice->isTypeNotifEnabled($copy->getUser(), Configuration::MAIL_COPY_ENABLE)
            ) {
                $this->onMessageCopyAnswered($message, $copy);
            }
        }


        if (
           $this->projservice->isUserAcceptedProject($message->getQuestion()->getAuthor(), $message->getProject()) &&
           $this->confservice->isTypeNotifEnabled($message->getQuestion()->getAuthor(), Configuration::MAIL_ACTOR_ANSWER)
        ) {

            if($message->getIsActionMessage()){

                if($message->getActionStatus() == 'WAITING'){
                    $subject   = 'email.useransweredaction.title';
                    $template  = 'emails/user-answered-action';
                    $recipient = $message->getQuestion()->getAuthor()->getEmail();
                }elseif ($message->getActionStatus() == 'DONE'){
                    $subject   = 'email.useransweredaction.titledone';
                    $template  = 'emails/user-answered-action-done';
                    $recipient = $message->getAuthor()->getEmail();
                }elseif ($message->getActionStatus() == 'REFUSED'){
                    $subject   = 'email.useransweredaction.titlerefuse';
                    $template  = 'emails/user-answered-action-refuse';
                    $recipient = $message->getAuthor()->getEmail();
                }

                $urimessage = str_replace(['{idproject}', '{number}', '{type}'],
                    [$message->getProject()->getId(), $message->getSmartNumber(), $message->getType()],
                    $this->container->getParameter('uri_action'));
                $urimessagemobile = str_replace(['{idproject}', '{number}', '{type}'],
                    [$message->getProject()->getId(), $message->getSmartNumber(), $message->getType()],
                    $this->container->getParameter('uri_mobile_params'));
                $tag = $message->getQuestion()->getTags()[0]->getLibelle();/*
                $inittype = $message->getCompany()->getCategory();
                $typeproject = "Groupe";
                        if ($inittype === "Réseaux de Clients"){
                            $typeproject = "Client";
                        } else if ($inittype === "Réseaux de Magasins"){
                            $typeproject = "Magasin";
                        }*/
                /*$this->mailer->send([
                    'type'       => $template,
                    'typeproject' => "Groupe",
                    'tag'        => $tag,
                    'message'    => $message,
                    'recipients' => [$recipient],
                    'subject'    => $this->translator->trans($subject, [], 'email'),
                    'urlmessage' => $this->container->getParameter('app_client_url').$urimessage,
                    'buttonurlmobile' => $this->container->getParameter('api_url').$this->container->getParameter('uri_mobile_action').$urimessagemobile,
                ]);*/

            }else{
                $urimessage = str_replace(['{idproject}', '{idmessage}', '{type}'],
                    [$message->getProject()->getId(), $message->getSmartNumber(), Message::TYPE_ANSWER],
                    $this->container->getParameter('uri_message'));
                $urimessagemobile = str_replace(['{idproject}', '{number}', '{type}'],
                    [$message->getProject()->getId(), $message->getSmartNumber(), Message::TYPE_ANSWER],
                    $this->container->getParameter('uri_mobile_params'));
                $tag = $message->getQuestion()->getTags()[0]->getLibelle();/*
                $inittype = $message->getCompany()->getCategory();
                $typeproject = "Groupe";
                        if ($inittype === "Réseaux de Clients"){
                            $typeproject = "Client";
                        } else if ($inittype === "Réseaux de Magasins"){
                            $typeproject = "Magasin";
                        }*/
                $this->mailer->send([
                    'type' => 'emails/user-answered-message',
                    'typeproject' => "Groupe",
                    'message' => $message,
                    'tag'        => $tag,
                    'recipients' => [$message->getQuestion()->getAuthor()->getEmail()],
                    'subject' => $this->translator->trans('email.userreceivedmessage.title', [], 'email'),
                    //'urlmessage' => $this->container->getParameter('app_client_url').$urimessage,
                    //'buttonurlmobile' => $this->container->getParameter('api_url').$this->container->getParameter('uri_mobile_com').$urimessagemobile,
                  'urlapplication' => $this->container->getParameter('api_url')."/redirection.php?project=".$message->getProject()->getId()
                  ."&message=".$message->getSmartNumber()."&type=".$message->getType(),
                ]);
            }

        }

        $this->logger->info(sprintf(
            'onMessageReceived error')
        );
    }

    /**
     * Message sent to recipient.
     *
     * @param \App\Event\UserReminderMessageEvent $event
     */
    public function onMessageReceived(MessageReceivedEvent $event)
    {
        $message = $event->getMessage();
        $copies = $message->getCopy();
        foreach ($copies as $copy) {
            if (
                $this->projservice->isUserAcceptedProject($copy->getUser(), $message->getProject()) &&
                $this->confservice->isTypeNotifEnabled($copy->getUser(), Configuration::MAIL_COPY_ENABLE)
            ) {
                $this->onMessageCopy($message, $copy);
            }
        }


        if (
           $this->projservice->isUserAcceptedProject($message->getRecipient(), $message->getProject()) &&
           $this->confservice->isTypeNotifEnabled($message->getRecipient(), Configuration::MAIL_ACTOR_QUESTION) &&
           $message->getRecipient() != $message->getAuthor()
        ) {




            if($message->getIsMettingMessage()){
                $urimessage = str_replace(['{idproject}', '{number}', '{type}'],
                    [$message->getProject()->getId(), $message->getSmartNumber(), $message->getType()],
                    $this->container->getParameter('uri_meeting'));
                $urimessagemobile = str_replace(['{idproject}', '{number}', '{type}'],
                    [$message->getProject()->getId(), $message->getSmartNumber(), $message->getType()],
                    $this->container->getParameter('uri_mobile_params'));/*
                $inittype = $message->getCompany()->getCategory();
                $typeproject = "magasin";
                $typeproject = "Groupe";
                        if ($inittype === "Réseaux de Clients"){
                            $typeproject = "Client";
                        } else if ($inittype === "Réseaux de Magasins"){
                            $typeproject = "Magasin";
                        }*/
                        /*
                $this->mailer->send([
                    'type' => 'emails/user-received-meeting',
                    'typeproject' => "Groupe",
                    'message' => $message,
                    'recipients' => [$message->getRecipient()->getEmail()],
                    'subject' => $this->translator->trans('email.userreceivedmeeting.title', [], 'email'),
                    'urlmessage' => $this->container->getParameter('app_client_url').$urimessage,
                    'buttonurlmobile' => $this->container->getParameter('api_url').$this->container->getParameter('uri_mobile_meeting').$urimessagemobile,
                ]);*/
            }else if($message->getIsActionMessage()){
                $urimessage = str_replace(['{idproject}', '{number}', '{type}'],
                    [$message->getProject()->getId(), $message->getSmartNumber(), $message->getType()],
                    $this->container->getParameter('uri_action'));
                $urimessagemobile = str_replace(['{idproject}', '{number}', '{type}'],
                    [$message->getProject()->getId(), $message->getSmartNumber(), $message->getType()],
                    $this->container->getParameter('uri_mobile_params'));
                $tag = $message->getTags()[0]->getLibelle();/*
                $inittype = $message->getCompany()->getCategory();
                $typeproject = "Groupe";
                        if ($inittype === "Réseaux de Clients"){
                            $typeproject = "Client";
                        } else if ($inittype === "Réseaux de Magasins"){
                            $typeproject = "Magasin";
                        }*/
                
                /*$this->mailer->send([
                    'type' => 'emails/user-received-action',
                    'typeproject' => "Groupe",
                    'message' => $message,
                    'tag' => $tag,
                    'recipients' => [$message->getRecipient()->getEmail()],
                    'subject' => $this->translator->trans('email.userreceivedaction.title', [], 'email'),
                    'urlmessage' => $this->container->getParameter('app_client_url').$urimessage,
                    'buttonurlmobile' => $this->container->getParameter('api_url').$this->container->getParameter('uri_mobile_action').$urimessagemobile,
                ]);*/
            }else{
                $urimessage = str_replace(['{idproject}', '{idmessage}', '{type}'],
                    [$message->getProject()->getId(), $message->getSmartNumber(), Message::TYPE_QESTION],
                    $this->container->getParameter('uri_message'));
                $urimessagemobile = str_replace(['{idproject}', '{number}', '{type}'],
                    [$message->getProject()->getId(), $message->getSmartNumber(), Message::TYPE_QESTION],
                    $this->container->getParameter('uri_mobile_params'));
                $tag = $message->getTags()[0]->getLibelle();/*
                $inittype = $message->getCompany()->getCategory();
                $typeproject = "Groupe";
                        if ($inittype === "Réseaux de Clients"){
                            $typeproject = "Client";
                        } else if ($inittype === "Réseaux de Magasins"){
                            $typeproject = "Magasin";
                        }*/
                $this->mailer->send([
                  'type' => 'emails/user-received-message',
                  'typeproject' => "Classeur",
                  'message' => $message,
                  'tag' => $tag,
                  'recipients' => [$message->getRecipient()->getEmail()],
                  'subject' => $this->translator->trans('email.userreceivedmessage.title', [], 'email'),
                  'urlapplication' => $this->container->getParameter('api_url')."/redirection.php?project=".$message->getProject()->getId()
                  ."&message=".$message->getSmartNumber()."&type=".$message->getType(),
                  /*'urlmessage' => $this->container->getParameter('app_client_url').$urimessage,
                  'buttonurlmobile' => $this->container->getParameter('api_url').$this->container->getParameter('uri_mobile_com').$urimessagemobile,
                  */
                ]);
            }
        }

        $this->logger->info(sprintf(
            'onMessageReceived error')
        );
    }

    private function extractCleanText(string $html): string
    {
        // 1. Convertir les entités HTML comme &#160; => espace
        $decoded = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // 2. Enlever les balises HTML
        $stripped = strip_tags($decoded);

        // 3. Supprimer les espaces insécables, multiples, etc.
        $cleaned = preg_replace('/\s+/', ' ', trim($stripped));

        // 4. Optionnel : garder uniquement le premier mot, si tu veux juste "test"
        $words = explode(' ', $cleaned);
        return $words[0] ?? '';
    }

    private function cleanHtmlToText(string $html): string
    {
        // 1. Décoder les entités HTML (ex: &#160; devient un espace)
        $decoded = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // 2. Supprimer les balises HTML
        $stripped = strip_tags($decoded);

        // 3. Nettoyer les espaces multiples ou insécables
        $cleaned = preg_replace('/\s+/u', ' ', trim($stripped));

        return $cleaned;
    }


    /**
     * Message sent to recipient.
     *
     * @param \App\Event\MessageAnsweredEvent $event
     */
    public function onMessageTransfered(MessageTransferedEvent $event)
    {

        $message       = $event->getMessage();
        $user          = $event->getSender();
        $recipient     = $event->getRecipient();
        $copies        = $event->getCopies();
        $messageAuthor = $event->getMessageSender();
        // $recipients    =  array_merge($recipient, $copies);
        $recipient = is_array($recipient) ? $recipient : [$recipient]; // Si ce n'est pas un tableau, on le met dans un tableau
        $recipients = array_merge($recipient, $copies);
        $urimessage = str_replace(['{idproject}', '{idmessage}', '{type}'],
                [$message->getProject()->getId(), $message->getSmartNumber(), $message->getType()],
                $this->container->getParameter('uri_message'));

        //$tags = $message->getTags();
        $tag = $message->getTags()[0]->getLibelle();
        /*$tag = "Message transferé";
        foreach ($tags as $tag) {
          $tag = $tag->getLibelle();
        }*/
        $object = $this->translator->trans('email.messagetransfert.subtitle', ['%{subject}' => $tag], 'email');

        $fileList = $message->getFilegeneric();
        $files = [];
        foreach ($fileList as $file) {
          $files[$file->getOriginalName()] = $file->getDocumentLink();
        }
        /*
        $userLang =$recipient->getLangapp();
        if($userLang) {
            $this->translator->setLocale($userLang);
        }*/
        $plainText = $this->cleanHtmlToText($message->getText());
        $this->mailer->send([
              'type' => 'emails/message-transfered',
              'message' => $message,
              'text' => $plainText,
              'user' => $user,
              'recipients' => $recipients,
              'messageSender' => $messageAuthor,
              'subject' => $this->translator->trans('email.messagetransfert.title', ['%{username}' => ""], 'email'),
              'urlapplication' => $this->container->getParameter('app_client_url'),
              'urlapplication' => $this->container->getParameter('api_url')."/redirection.php?project=".$message->getProject()->getId()
              ."&message=".$message->getSmartNumber()."&type=".$message->getType(),
              'tag' => $tag,
              'files' => $files,
        ]);

        $this->logger->info(sprintf(
            'onMessageTransfered error')
        );
    }

    /**
     * Message sent to recipient.
     *
     * @param \App\Event\HelpEvent $event
     */
    public function onHelpReceived(HelpEvent $event)
    {

        $help       = $event->getHelp();
        $helpAuthor = $help->getUser();
        $recipients = ['mimounfiras1994@gmail.com'];

        
        $this->mailer->send([
              'type' => 'emails/help-received',
              'text' => $help->getText(),
              'user' => $helpAuthor,
              'recipients' => $recipients,
              'messageSender' => $helpAuthor,
              'subject' => $this->translator->trans('email.helpreceived.title', ['%{username}' => ""], 'email'),
        ]);

        $this->logger->info(sprintf(
            'onHelpReceived error')
        );
    }

    /**
     * Message sent to recipient.
     *
     * @param \App\Event\ProjectCSVEvent $event
     */
    public function onProjectCSVCretaed(ProjectCSVEvent $event)
    {
        
        $user       = $event->getUser();
        $project          = $event->getProject();
        $plainPassword     = $event->getPlainPassword();
        $userLang =$user->getLangapp();
        if($userLang) {
            $this->translator->setLocale($userLang);
        }
        $this->mailer->send([
            'type' => 'emails/user-created-csv',
            'email' => $user->getEmail(),
            'username' => $user->getFullName(),
            'plainPassword' => $plainPassword,
            'recipients' => [$user->getEmail()],
            'subject' => $this->translator->trans('email.usercsvcreated.title', [], 'email'),
            'urlapplication' => $this->container->getParameter('app_client_url'),
            'urlconfirmation' => $this->container->getParameter('app_client_url'),
        ]);
        $this->logger->info(sprintf(
                'onUserCSVCreated error')
        );
    }

    /**
     * Message sent to copy.
     */
    public function onMessageCopy($message, $copy)
    {


        if($message->getIsMettingMessage()){
            $urimessage = str_replace(['{idproject}', '{number}', '{type}'],
                [$message->getProject()->getId(), $message->getSmartNumber(), $message->getType()],
                $this->container->getParameter('uri_meeting'));
            $urimessagemobile = str_replace(['{idproject}', '{number}', '{type}'],
                [$message->getProject()->getId(), $message->getSmartNumber(), $message->getType()],
                $this->container->getParameter('uri_mobile_params'));/*
            $inittype = $message->getCompany()->getCategory();
            $typeproject = "Groupe";
                        if ($inittype === "Réseaux de Clients"){
                            $typeproject = "Client";
                        } else if ($inittype === "Réseaux de Magasins"){
                            $typeproject = "Magasin";
                        }*/
            /*$this->mailer->send([
                'type' => 'emails/user-copy-message-meeting',
                'typeproject' => "Groupe",
                'message' => $message,
                'recipient' => $copy->getUser(),
                'recipients' => [$copy->getUser()->getEmail()],
                'subject' => $this->translator->trans('email.usercopymessagemetting.title', ['%{username}' => $message->getRecipient()], 'email'),
                'urlmessage' => $this->container->getParameter('app_client_url').$urimessage,
                'buttonurlmobile' => $this->container->getParameter('api_url').$this->container->getParameter('uri_mobile_meeting').$urimessagemobile,
            ]);*/
        }else if($message->getIsActionMessage()){
            $urimessage = str_replace(['{idproject}', '{number}', '{type}'],
                [$message->getProject()->getId(), $message->getSmartNumber(), $message->getType()],
                $this->container->getParameter('uri_action'));
            $urimessagemobile = str_replace(['{idproject}', '{number}', '{type}'],
                [$message->getProject()->getId(), $message->getSmartNumber(), $message->getType()],
                $this->container->getParameter('uri_mobile_params'));
            $tag = $message->getTags()[0]->getLibelle();/*
            $inittype = $message->getCompany()->getCategory();
            $typeproject = "Groupe";
                        if ($inittype === "Réseaux de Clients"){
                            $typeproject = "Client";
                        } else if ($inittype === "Réseaux de Magasins"){
                            $typeproject = "Magasin";
                        }*/
            /*$this->mailer->send([
                'type' => 'emails/user-copy-message-action',
                'typeproject' => "Groupe",
                'message' => $message,
                'tag' => $tag,
                'recipient' => $copy->getUser(),
                'recipients' => [$copy->getUser()->getEmail()],
                'subject' => $this->translator->trans('email.userreceivedaction.titlecopy', ['%{username}' => $message->getRecipient()], 'email'),
                'urlmessage' => $this->container->getParameter('app_client_url').$urimessage,
                'buttonurlmobile' => $this->container->getParameter('api_url').$this->container->getParameter('uri_mobile_action').$urimessagemobile,
            ]);*/

        }else{
            $numberMsg = $message->getType() == Message::TYPE_COMMENT ? $message->getNumber() : $message->getSmartNumber();
            $tag = $message->getTags()[0]->getLibelle();

            $urimessage = str_replace(['{idproject}', '{idmessage}', '{type}'],
                [$message->getProject()->getId(), $numberMsg, $message->getType()],
                $this->container->getParameter('uri_message'));
            $urimessagemobile = str_replace(['{idproject}', '{number}', '{type}'],
                [$message->getProject()->getId(), $numberMsg, $message->getType()],
                $this->container->getParameter('uri_mobile_params'));/*
            $inittype = $message->getCompany()->getCategory();
            $typeproject = "Groupe";
                        if ($inittype === "Réseaux de Clients"){
                            $typeproject = "Client";
                        } else if ($inittype === "Réseaux de Magasins"){
                            $typeproject = "Magasin";
                        }*/
            /*$this->mailer->send([
                'type' => 'emails/user-copy-message',
                'typeproject' => "Groupe",
                'message' => $message,
                'recipient' => $copy->getUser(),
                'tag' => $tag,
                'recipients' => [$copy->getUser()->getEmail()],
                'subject' => $this->translator->trans('email.usercopymessage.title', [], 'email'),
                'urlmessage' => $this->container->getParameter('app_client_url').$urimessage,
                'buttonurlmobile' => $this->container->getParameter('api_url').$this->container->getParameter('uri_mobile_com').$urimessagemobile,
            ]);*/
        }

        $this->logger->info(sprintf(
            'onMessageCopy error')
        );
    }

    /**
     * Message sent to copy.
     */
    public function onMessageCopyAnswered($message, $copy)
    {


        if($message->getIsActionMessage()) {
            $urimessage = str_replace(['{idproject}', '{number}', '{type}'],
                [$message->getProject()->getId(), $message->getSmartNumber(), $message->getType()],
                $this->container->getParameter('uri_action'));
            $tag = $message->getTags()[0]->getLibelle();


            if ($message->getActionStatus() == 'WAITING') {
                $subject   = 'email.useransweredactioncopy.title';
                $template  = 'emails/user-answered-action-copy';
            } elseif ($message->getActionStatus() == 'DONE') {
                $subject   = 'email.useransweredactioncopy.titledone';
                $template  = 'emails/user-answered-action-done-copy';
            } elseif ($message->getActionStatus() == 'REFUSED') {
                $subject   = 'email.useransweredactioncopy.titlerefuse';
                $template  = 'emails/user-answered-action-refuse-copy';
            }
            $urimessagemobile = str_replace(['{idproject}', '{number}', '{type}'],
                    [$message->getProject()->getId(), $message->getSmartNumber(), $message->getType()],
                    $this->container->getParameter('uri_mobile_params'));/*
            $inittype = $message->getCompany()->getCategory();
            $typeproject = "Groupe";
                        if ($inittype === "Réseaux de Clients"){
                            $typeproject = "Client";
                        } else if ($inittype === "Réseaux de Magasins"){
                            $typeproject = "Magasin";
                        }*/
            /*$this->mailer->send([
                'type' => $template,
                'typeproject' => "Groupe",
                'message' => $message,
                'tag' => $tag,
                'recipient' => $copy->getUser(),
                'recipients' => [$copy->getUser()->getEmail()],
                'subject' => $this->translator->trans($subject, ['%{username}' => $message->getAuthor()->getGivenName()], 'email'),
                'urlmessage' => $this->container->getParameter('app_client_url').$urimessage,
                'buttonurlmobile' => $this->container->getParameter('api_url').$this->container->getParameter('uri_mobile_action').$urimessagemobile,
            ]);*/
        }else{
            $numberMsg = $message->getType() == Message::TYPE_COMMENT ? $message->getNumber() : $message->getSmartNumber();
            $urimessage = str_replace(['{idproject}', '{idmessage}', '{type}'],
                [$message->getProject()->getId(), $numberMsg, $message->getType()],
                $this->container->getParameter('uri_message'));
            $tag = $message->getTags()[0]->getLibelle();/*
            $inittype = $message->getCompany()->getCategory();
            $typeproject = "Groupe";
                        if ($inittype === "Réseaux de Clients"){
                            $typeproject = "Client";
                        } else if ($inittype === "Réseaux de Magasins"){
                            $typeproject = "Magasin";
                        }*/
            /*$this->mailer->send([
                'type' => 'emails/user-copy-answered-message',
                'typeproject' => "Groupe",
                'message' => $message,
                'tag' => $tag,
                'recipient' => $copy->getUser(),
                'recipients' => [$copy->getUser()->getEmail()],
                'subject' => $this->translator->trans('email.usercopyansweredmessage.title', [], 'email'),
                'urlmessage' => $this->container->getParameter('app_client_url').$urimessage,
                'buttonurlmobile' => $this->container->getParameter('api_url').$this->container->getParameter('uri_mobile_app').'project?'.$message->getProject()->getId(),
            ]);*/
        }

        $this->logger->info(sprintf(
            'onMessageCopyAnswered error')
        );
    }


    /**
     * Existing user is added to company.
     *
     * @param \App\Event\UserAddedCompanyEvent $event
     */
    /*
    public function onUserAddedCompany(UserAddedCompanyEvent $event)
    {
        $userCompany = $event->getUserCompany();

        $this->mailer->send([
            'type' => 'emails/user-added-company',
            'userCompany' => $userCompany,
            'recipients' => [$userCompany->getUser()->getEmail()],
            'subject' => $this->translator->trans('email.useraddedcompany.title', [], 'email'),
            'urlapplication' => $this->container->getParameter('app_client_url'),
            'buttonurlmobile' => $this->container->getParameter('api_url').$this->container->getParameter('uri_mobile_app').'invitation',
        ]);
        $this->logger->info(sprintf(
                'onUserAddedCompany error')
        );
    }
    */

    /**
     * Existing user is added to company.
     *
     * @param \App\Event\UserAddedCompanyEvent $event
     */
    public function onUserAddedCompany(UserAddedCompanyEvent $event)
    {
        $userProject = $event->getUserProject();
        $user = $event->getUser();

        $this->mailer->send([
            'type' => 'emails/user-added-company',
            'userProject' => $userProject,
            'recipients' => [$user->getEmail()],
            'subject' => $this->translator->trans('email.useraddedcompany.title', [], 'email'),
            'urlapplication' => $this->container->getParameter('app_client_url'),
            //'buttonurlmobile' => $this->container->getParameter('api_url').$this->container->getParameter('uri_mobile_app').'invitation',
        ]);
        $this->logger->info(sprintf(
                'onUserAddedCompany error')
        );
    }

    
    /**
     * New Email is added to company.
     *
     * @param \App\Event\EmailAddedCompanyEvent $event
     */
    /*
    public function onEmailAddedCompany(EmailAddedCompanyEvent $event)
    {
        $userCompany = $event->getUserCompany();
        $this->mailer->send([
            'type' => 'emails/email-added-company',
            'userCompany' => $userCompany,
            'recipients' => [$userCompany->getEmail()],
            'subject' => $this->translator->trans('email.emailaddedcompany.title', [], 'email'),
            'urlapplication' => $this->container->getParameter('app_client_url'),
        ]);
        $this->logger->info(sprintf(
                'onEmailAddedCompany error')
        );
    }*/

    /**
     * New Email is added to company.
     *
     * @param \App\Event\EmailAddedCompanyEvent $event
     */
    public function onEmailAddedCompany(EmailAddedCompanyEvent $event)
    {
        $userProject = $event->getUserProject();
        $this->mailer->send([
            'type' => 'emails/email-added-company',
            'userProject' => $userProject,
            'recipients' => [$userProject->getUser()->getEmail()],
            'subject' => $this->translator->trans('email.emailaddedcompany.title', [], 'email'),
            //'urlapplication' => $this->container->getParameter('app_client_url'),
            'urlapplication' => $this->container->getParameter('api_url')."/redirection.php?register=1",
        ]);
        $this->logger->info(sprintf(
                'onEmailAddedCompany error')
        );
    }

    /**
     * New Email is added to company.
     *
     * @param \App\Event\CompanyCreatedEvent $event
     */
    public function onCompanyCreated(CompanyCreatedEvent $event)
    {
        $user = $event->getUser();
        $this->mailer->send([
            'type' => 'emails/activation-company',
            'user' => $user,
            'recipients' => [$user->getEmail()],
            'subject' => $this->translator->trans('email.registrationCompany.title', [], 'email'),
            'urlconfirmation' => $this->container->getParameter('api_url')."/redirection.php?token=".$user->getConfirmationToken(),
            /*
            'urlapplication' => $this->container->getParameter('app_client_url'),
            'urlconfirmation' => $this->container->getParameter('app_client_url').
                                 $this->container->getParameter('uri_confirmation_registration').
                                 $user->getConfirmationToken(),*/
            'code' => $user->getConfirmationToken(),
        ]);
        $this->logger->info(sprintf(
                'onCompanyCreated error')
        );
    }
}
