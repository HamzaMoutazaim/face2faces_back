<?php

namespace App\Repository;

use Doctrine\Common\Collections\Criteria;
use Doctrine\ORM\EntityRepository;

class ConfigurationRepository extends EntityRepository
{
    public static function getConfigurationByType($type)
    {
        return Criteria::create()
            ->andWhere(Criteria::expr()->eq('type', $type));
    }


    public function getUsersInvited($company)
    {
        $qb = $this->createQueryBuilder('conf');
        $query = $qb->select('conf.value')->distinct()
            ->where('conf.company = :company')
            ->andWhere('conf.propertyID = :property')
            ->setParameter('company', $company)
            ->setParameter('property', 'USER_INVITED')
            ->getQuery();
        return $query->getResult();
    }
}
