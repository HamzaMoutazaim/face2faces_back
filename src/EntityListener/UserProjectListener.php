<?php

namespace App\EntityListener;

use Doctrine\ORM\Event\LifecycleEventArgs;
use App\Entity\Tag;
use App\Entity\UserProject;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use App\Event\UserInvitedProjectEvent;
use App\Event\UserInvitedEmailEvent;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Doctrine\ORM\EntityManagerInterface;

class UserProjectListener
{
    private $em;
    private $dispatcher;
    private $tokenStorage;
    private $container;
    private $user;

    public function __construct(EventDispatcherInterface $dispatcher, EntityManagerInterface $em, TokenStorageInterface $tokenStorage, ContainerInterface $container)
    {
        $this->em  = $em;
        $this->dispatcher = $dispatcher;
        $this->tokenStorage = $tokenStorage;
        $this->container    = $container;
    }

    /**
     * This will be called on newly created entities.
     */
    public function prePersist(UserProject $entity, LifecycleEventArgs $args)
    {
        $user = $this->tokenStorage->getToken()->getUser();
        $company = $user->getCompany();
        $existingUser = $this->em->getRepository('App:User')->findBy([
            'email' => $entity->getEmail(),
            'company' => $company
        ]);
        $existingConfig = $this->em->getRepository('App:Configuration')->findBy([
            'value' => $entity->getEmail(),
            'company' => $company,
            'propertyID' => 'USER_INVITED'
        ]);
        $paiementAllow = $this->container->getParameter('paiement_allow');
        $userCount = $this->em->getRepository('App:Company')->countUniqueUsersForCompany($company->getId());
        if ($paiementAllow && $company !== null && $company->getHasPaid() && ($company->getSubscriptionEndDate() < $now)) {
            throw new HttpException(402, 'Votre abonnement a expiré. Veuillez renouveler votre paiement.');
        } else if ($paiementAllow && $company !== null && !$company->getHasPaid() && $userCount >= 10 && !$existingUser && !$existingConfig) {
            throw new HttpException(429, 'Vous avez dépassé la limite de 10 utilisateurs pour une entreprise non payée.');
        }
        if ($entity instanceof UserProject) {
            if($entity->getUserhote() == null){
                $entity->setUserhote($user);
            }
        }
    }

    public function postPersist(UserProject $userProject, LifecycleEventArgs $event)
    {
        if (null == $userProject->getEmail()) :
            $this->dispatcher->dispatch(UserInvitedProjectEvent::NAME, new UserInvitedProjectEvent($userProject)); else:
            $this->dispatcher->dispatch(UserInvitedEmailEvent::NAME, new UserInvitedEmailEvent($userProject));
        endif;
    }

}
