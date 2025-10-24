<?php

namespace App\Repository;

use Doctrine\Common\Collections\Criteria;
use Doctrine\ORM\EntityRepository;
use App\Entity\UserProject;


class UserProjectRepository extends EntityRepository
{

    public function countBy(array $criteria)
    {
        $persister = $this->_em->getUnitOfWork()->getEntityPersister($this->_entityName);
        return $persister->count($criteria);
    }


    public function affectProjectUser($user)
    {
        $qb = $this->createQueryBuilder('up');
        $query = $qb->update('App:UserProject', 'up')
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

    public function affectTagUser($user)
    {
        $qb = $this->createQueryBuilder('up');
        $query = $qb->update('App:UserTag', 'up')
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



    public function markReadProjectUser($user, $project)
    {
        $qb = $this->createQueryBuilder('up');
        $query = $qb->update('App:UserProject', 'up')
                ->set('up.number', '?1')
                ->where('up.user = :user')
                ->andWhere('up.project = :project')
                ->setParameter(1, 0)
                ->setParameter('user', $user)
                //->setParameter('company', $user->getCompany())
                ->setParameter('project', $project)
                ->getQuery();
        $query->execute();
    }

    public static function getUserProjectByUser($user)
    {
        return Criteria::create()
            ->andWhere(Criteria::expr()->eq('user', $user));
    }

    public static function getUserProjectAcceptedByUser($user)
    {
        return Criteria::create()
            ->andWhere(Criteria::expr()->eq('user', $user))
            ->andWhere(Criteria::expr()->eq('status', "ACCEPTED"));
    }

    public function getTotalMessagesInstant($user)
    {
        $qb = $this->createQueryBuilder('up');
        $qb->select('SUM(up.number) as total')
            ->where('up.user = :user')
            ->andWhere('up.status = :status')
            ->setParameter('user', $user)
            ->setParameter('status', 'ACCEPTED');

        $query = $qb->getQuery();
        return $query->getSingleScalarResult();
    }

    public function getAllInvitations($user)
    {
        $qb = $this->createQueryBuilder('up');
        $qb->select('count(up) as invitations')
            ->where('up.user = :user')
            ->andWhere('up.status = :status')
            ->setParameter('user', $user)
            ->setParameter('status', 'PENDING');

        $query = $qb->getQuery();
        return $query->getSingleScalarResult();
    }

    public function getSumNotifBloc($userId)
    {
        $qb = $this->createQueryBuilder('up')
            ->select('SUM(up.face) as totalFace')
            ->where('up.status = :status')
            ->andWhere('up.user = :userId')
            ->setParameter('status', 'ACCEPTED')
            ->setParameter('userId', $userId);

        $result = $qb->getQuery()->getSingleScalarResult();

        return $result;
    }

    public function getSumNotifFil($userId)
    {
        $qb = $this->createQueryBuilder('up')
            ->select('SUM(up.number) as totalNumber')
            ->where('up.status = :status')
            ->andWhere('up.user = :userId')
            ->setParameter('status', 'ACCEPTED')
            ->setParameter('userId', $userId);

        $result = $qb->getQuery()->getSingleScalarResult();

        return $result;
    }

    public function getSumAllNotif($userId)
    {
        $qb = $this->createQueryBuilder('up')
            ->select('SUM(up.face + up.number) as total')
            ->where('up.status = :status')
            ->andWhere('up.user = :userId')
            ->setParameter('status', 'ACCEPTED')
            ->setParameter('userId', $userId);

        $result = $qb->getQuery()->getSingleScalarResult();

        return $result;
    }

    
}
