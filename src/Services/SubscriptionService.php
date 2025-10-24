<?php

namespace App\Services;

use App\Entity\Subscription;
use Doctrine\ORM\EntityManagerInterface;
use App\Entity\Configuration;

class SubscriptionService
{
    private $em;

    public function __construct(EntityManagerInterface $entityManager)
    {
        $this->em = $entityManager;
    }

    public function prepareSubscription($user, $formula='SIMPLE'){
        $today        = date('Y-m-d');
        $subscription = $this->em->getRepository('App:Subscription')->findOneBy(['startdate'=>$today]);
        $formula      = $this->em->getRepository('App:Formula')->findOneByCode($formula);

        if(!is_object($subscription)){
            $subscription = new Subscription();
            $subscription->setUser($user);
            $subscription->setFormula($formula);
        }
    }

}
