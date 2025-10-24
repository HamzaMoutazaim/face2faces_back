<?php

namespace App\Controller;

use App\Entity\User;
use App\Entity\Configuration;
use App\Services\AppHelper;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\Finder\Exception\AccessDeniedException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\HttpKernel\Exception\HttpException;

use Symfony\Component\Serializer\Serializer;
use Symfony\Component\Serializer\Encoder\CsvEncoder;
use Symfony\Component\Serializer\Normalizer\ObjectNormalizer;
use App\Event\UserInvitedConfEvent;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;


final class AddUserAction
{
    private $em;
    private $user;
    private $authorizationChecker;
    private $container;
    private $appHelper;
    private $dispatcher;

    public function __construct(AppHelper $appHelper, ContainerInterface $container, EntityManagerInterface $em, TokenStorageInterface $tokenStorage, AuthorizationCheckerInterface $authChecker, EventDispatcherInterface $dispatcher)
    {
        $this->em           = $em;
        $this->user         = $tokenStorage->getToken()->getUser();
        $this->authChecker  = $authChecker;
        $this->container    = $container;
        $this->appHelper    = $appHelper;
        $this->dispatcher = $dispatcher;
    }


    public function __invoke(Request $request)
    {
        /*
        if(!($this->user->getProfil() == "HRD" || $this->user->getProfil() == "HR")){
            throw new AccessDeniedException("User must have profil HRD or HR");
        }*/
        $paiementAllow = $this->container->getParameter('paiement_allow');
        $company = $this->user->getCompany();
        $userCount = $this->em->getRepository('App:Company')->countUniqueUsersForCompany($company->getId());
        //die("userCount ".$userCount);
        if ($paiementAllow && $company !== null && $company->getHasPaid() && ($company->getSubscriptionEndDate() < $now)) {
            throw new HttpException(402, 'Votre abonnement a expiré. Veuillez renouveler votre paiement.');
        } else if ($paiementAllow && $company !== null && !$company->getHasPaid() && $userCount >= 10) {
            throw new HttpException(429, 'Vous avez dépassé la limite de 10 utilisateurs pour une entreprise non payée.');
        }

        $email = $request->get('email');
        if (!$email) {
            throw new HttpException(401,'"email" is required');
        }
        $user = $this->em->getRepository('App:User')->findOneByEmail($email);
        if(is_object($user)){
            throw new HttpException(401,'Cet email est déjà associé à une autre entreprise');
        }
        $configuration = new Configuration();
        $configuration->setValue($email);
        $configuration->setPropertyID('USER_INVITED');
        $configuration->setCompany($this->user->getCompany());
        $this->em->persist($configuration);
        $this->dispatcher->dispatch(UserInvitedConfEvent::NAME, new UserInvitedConfEvent($configuration, $this->user));
        $this->em->flush();

        return $configuration;;
    }

}
