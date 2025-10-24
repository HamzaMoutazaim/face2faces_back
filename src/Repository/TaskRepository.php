<?php

namespace App\Repository;
use Doctrine\ORM\EntityRepository;

class TaskRepository extends EntityRepository
{

    public function getNotification($idaction){
        $qb = $this->createQueryBuilder('c');
        $qb->select('count(c) as total, IDENTITY(c.action) as idaction');
        $qb->where('c.action = :ACTION');
        // $qb->andWhere('c.status = :STATUS');
        $qb->setParameter('ACTION', $idaction);
        //$qb->setParameter('STATUS', Action::STATUS_WAITING);
        $qb->groupBy('c.action');

        return $qb->getQuery()->getResult();
    }

}
