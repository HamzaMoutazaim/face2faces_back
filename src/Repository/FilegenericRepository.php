<?php

namespace App\Repository;

use Doctrine\ORM\EntityRepository;

class FilegenericRepository extends EntityRepository
{

	public function countBy(array $criteria)
    {
        $persister = $this->_em->getUnitOfWork()->getEntityPersister($this->_entityName);
        return $persister->count($criteria);
    }


    public function getTotalSize($user)
    {
        $qb = $this->createQueryBuilder('m');
        $qb->select('SUM(m.size) as total')->where('m.user = :user');
        $qb->setParameter('user', $user);
        return $qb->getQuery()->getResult();
    }

}
