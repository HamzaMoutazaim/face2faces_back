<?php

namespace App\Repository;

use Doctrine\ORM\EntityRepository;
use Doctrine\Common\Collections\Criteria;
use App\Entity\UserProject;

class CopyRepository extends EntityRepository
{
    public static function getCopyByUser($user)
    {
        return Criteria::create()
            ->andWhere(Criteria::expr()->eq('user', $user));
    }

    public function getNotifByUser($user)
    {
        $qb = $this->createQueryBuilder('c');
        $qb->select('count(c) as total, IDENTITY(c.project) as id');
        $qb->innerJoin('c.project', 'p');
        $qb->innerJoin('p.userProject', 'up');
        $qb->where('up.user = :USER and up.status = :STATUS');
        $qb->andWhere('c.isRead = false and c.user = :USER');
        $qb->setParameter('USER', $user)
            ->setParameter('STATUS', UserProject::STATUS_ACCEPTED);
        $qb->groupBy('c.project');

        return $qb->getQuery()->getResult();
    }

    public function getNotifTotallByUser($user)
    {
        $qb = $this->createQueryBuilder('c');
        $qb->select('count(c) as total');
        $qb->innerJoin('c.project', 'p');
        $qb->innerJoin('c.message', 'm');
        $qb->innerJoin('p.userProject', 'up');
        $qb->where('up.user = :USER and up.status = :STATUS');
        $qb->andWhere('c.isRead = false and c.user = :USER and m.action is NULL and m.numberAction is NULL and m.isMessageDisabled = false');
        $qb->setParameter('USER', $user)
            ->setParameter('STATUS', UserProject::STATUS_ACCEPTED);
        //$qb->groupBy('c.project');

        return $qb->getQuery()->getResult();
    }
}
