<?php

namespace App\Repository;

use Doctrine\Common\Collections\Criteria;
use Doctrine\ORM\EntityRepository;
use App\Entity\UserFile;


class UserFileRepository extends EntityRepository
{

    public function countBy(array $criteria)
    {
        $persister = $this->_em->getUnitOfWork()->getEntityPersister($this->_entityName);
        return $persister->count($criteria);
    }


    public function affectFileUser($user)
    {
        $qb = $this->createQueryBuilder('up');
        $query = $qb->update('App:UserFile', 'up')
                ->set('up.user', '?1')
                ->set('up.email', 'NULL')
                ->set('up.updatedAt', ':now')
                ->where('up.email = :email')
                //->andWhere('up.company = :company')
                ->setParameter(1, $user->getId())
                ->setParameter('email', $user->getEmail())
                //->setParameter('company', $user->getCompany())
                ->setParameter('now', new \DateTime('now'))
                ->getQuery();
        $query->execute();
    }


    public static function getUserFileByUser($user)
    {
        return Criteria::create()
            ->andWhere(Criteria::expr()->eq('user', $user));
    }

    /*
    public static function getUserProjectAcceptedByUser($user)
    {
        return Criteria::create()
            ->andWhere(Criteria::expr()->eq('user', $user))
            ->andWhere(Criteria::expr()->eq('status', "ACCEPTED"));
    }*/
    

    

}
