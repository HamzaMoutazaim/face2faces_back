<?php

namespace App\Controller;

use App\Entity\Configuration;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Bridge\Doctrine\RegistryInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;
use App\Services\AppPush;
use App\Services\AppMailer;
use Psr\Log\LoggerInterface;
use Symfony\Component\Translation\TranslatorInterface;

final class SendMailAction
{
    private $mailer;
    private $doctrine;
    private $user;
    private $container;
    private $entityManager;
    protected $translator;
    private $logger;


    public function __construct( LoggerInterface $logger, TranslatorInterface $translator, AppMailer $mailer, RegistryInterface $doctrine, TokenStorageInterface $tokenStorage, ContainerInterface $container, EntityManagerInterface $entityManager)
    {
        $this->mailer = $mailer;
        $this->doctrine = $doctrine;
        $this->user = $tokenStorage->getToken()->getUser();
        $this->container = $container;
        $this->entityManager = $entityManager;
        $this->logger = $logger;
        $this->translator = $translator;
    }


    public function __invoke(Request $request)
    {
        $page = $request->query->getInt('page', 1);
        $project = $request->query->get('project');
        $em              = $this->doctrine->getManager();
        /*$this->mailer->send([
           'type' => 'emails/user-activation',
            'user' => $this->user,
            'recipients' => ['firas123@yopmail.com'],
            'subject' => 'test subject',
            'urlconfirmation' => 'test.com',
            'code' => $this->user->getConfirmationToken(),
        ]);*/
        $parameters = [
            'type' => 'emails/user-activation',
            //'recipients' => ['firas123@yopmail.com'],
            'recipients' => ['firasmm847@gmail.com'],
            'subject' => 'Test Email',
            'body' => 'Ceci est un email de test.',
        ];
    
        try {
            $result = $this->mailer->send($parameters);
            if ($result === 1) {
                return ('L\'email a été envoyé avec succès!');
            }
            return ('L\'envoi de l\'email a échoué.');
        } catch (\Exception $e) {
            return ('Erreur lors de l\'envoi de l\'email: ' . $e->getMessage());
        }
        //$this->logger->info(sprintf('send email error %s'));
        $this->logger->info(sprintf('New action #%s signed up with email %s', $this->user->getId(), $this->user->getEmail()));
        return "sended";
    }
}
