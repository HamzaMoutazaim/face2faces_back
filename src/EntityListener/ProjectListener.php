<?php

namespace App\EntityListener;

use Doctrine\ORM\Event\LifecycleEventArgs;
use App\Entity\Project;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

class ProjectListener
{
    private $dispatcher;
    private $tokenStorage;
    private $container;
    
    public function __construct(EventDispatcherInterface $dispatcher, TokenStorageInterface $tokenStorage, ContainerInterface $container)
    {
        $this->dispatcher = $dispatcher;
        $this->tokenStorage = $tokenStorage;
        $this->container = $container;
    }

    /**
     * This will be called on newly created entities.
     */
    public function prePersist(Project $entity, LifecycleEventArgs $args)
    {
        $user = $this->tokenStorage->getToken()->getUser();
        $paiementAllow = $this->container->getParameter('paiement_allow');
        if ($entity instanceof Project) {
            $entityManager = $args->getEntityManager();
            $company = $user->getCompany();
            $now = new \DateTime();
            if ($paiementAllow && $company !== null) {
                if(!$company->getHasPaid()){
                    $projectCount = $entityManager->getRepository('App:Project')->count(['company' => $company]);

                    if ($projectCount >= 10) {
                        throw new HttpException(403, 'Vous avez dépassé la limite des projets pour une entreprise non payée.');
                    }
                } else if ($company->getSubscriptionEndDate() < $now) {
                    throw new HttpException(402, 'Votre abonnement a expiré. Veuillez renouveler votre paiement.');
                    //throw new \Exception('Votre abonnement a expiré. Veuillez renouveler votre paiement.');
                }
            }
            
            $userprojects  = $entity->getUserProject();
            $couleurs = array( "#dededc", "#3498db", "#2ecc71", "#e74c3c", "#f39c12", "#9b59b6", "#1abc9c", "#e67e22", "#34495e", "#d35400", "#27ae60", "#c0392b", "#f1c40f", "#7f8c8d", "#16a085" );
            $i = 0;

            if($userprojects && ($userprojects !== "") && ($userprojects !== [])) {
                foreach ($userprojects as $key => $userproject) {
                    $userproject->setColor($couleurs[$i]);
                    $i = $i +1;
                    if($userproject->getCompany() === null){
                        $userproject->setCompany($entity->getCompany());
                    }
                    if($entity->getIsPrivate()) $userproject->setIsAdmin(true);
                }
            }
        }
    }

    public function postPersist(Project $project, LifecycleEventArgs $event)
    {
    }

}
