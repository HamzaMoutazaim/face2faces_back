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

final class MessageTransfertAction
{
    private $doctrine;
    private $user;
    private $container;
    private $authorizationChecker;
    private $appHelper;
    private   $dispatcher;

    public function __construct(RegistryInterface $doctrine, TokenStorageInterface $tokenStorage, ContainerInterface $container, AuthorizationCheckerInterface $authorizationChecker, AppHelper $appHelper, EventDispatcherInterface $dispatcher)
    {
        $this->doctrine = $doctrine;
        $this->user = $tokenStorage->getToken()->getUser();
        $this->container = $container;
        $this->authorizationChecker = $authorizationChecker;
        $this->appHelper = $appHelper;
        $this->dispatcher = $dispatcher;

    }

    public function __invoke(Request $request)
    {
        $content    = json_decode($request->getContent());
        $recipient  = $content->recipient;
        $copies     = $content->copies;
        
        $message    =  $this->appHelper->checkEntityId($request->get("id"), "Message");
        $this->appHelper->isMemberOf($message, $this->user);
        $recipient = $this->appHelper->getValidEmail($recipient);
        $copies    = $this->appHelper->getArrayofEmail($copies);
        $messageSender   =  $content->message;
        

        $this->dispatcher->dispatch(MessageTransferedEvent::NAME, 
            new MessageTransferedEvent($message, $this->user, $recipient, $copies, $messageSender));

        return true;
    }
}
