<?php

namespace App\Repository;

use Doctrine\ORM\EntityRepository;
use Doctrine\Common\Collections\Criteria;
use App\Entity\UserProject;

class CopyBoardRepository extends EntityRepository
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
        $qb->innerJoin('p.userProject', 'up');
        $qb->where('up.user = :USER and up.status = :STATUS');
        $qb->andWhere('c.isRead = false and c.user = :USER');
        $qb->setParameter('USER', $user)
            ->setParameter('STATUS', UserProject::STATUS_ACCEPTED);

        return $qb->getQuery()->getResult();
    }

    public function offNotifByUser($user){
        $qb = $this->createQueryBuilder('c');
        $query = $qb->update('App:CopyBoard', 'c')
            ->set('c.isRead', '?1')
            ->where('c.user = ?2 and c.isRead=false')
            ->setParameter(1, TRUE)
            ->setParameter(2, $user)
            ->getQuery();
        return $query->execute();
    }
}
