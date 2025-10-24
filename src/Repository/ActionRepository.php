<?php

namespace App\Repository;

use App\Entity\Action;
use App\Entity\UserProject;
use Doctrine\ORM\EntityRepository;

class ActionRepository extends EntityRepository
{

    public function countBy(array $criteria)
    {
        $persister = $this->_em->getUnitOfWork()->getEntityPersister($this->_entityName);
        return $persister->count($criteria);
    }


    public function setActionReadResponsable($user, $status=true){
        $qb    = $this->createQueryBuilder('u');
        $query = $qb->update('App:Action', 'u')
            ->set('u.isResponsableRead', '?1')
            ->set('u.dateModified', ':NOW')
            ->where('u.resource = :USER')
            ->setParameter(1, $status)
            ->setParameter('USER', $user->getId())
            ->setParameter('NOW', new \DateTime('now'))
            ->getQuery();
        $query->execute();
        return true;
    }


    public function getNextCompteur($idProject)
    {
        $qb = $this->createQueryBuilder('b');
        $qb->select('(MAX(b.line) + 1) as maxcompteur')
            ->where('b.project = :idProject')
            ->setParameter('idProject', $idProject);
        $number = $qb->getQuery()->getSingleScalarResult();
        $number = ('' == $number) ? 1 : $number;

        return $number;
    }

    public function getNotification($projectId){
        $qb = $this->createQueryBuilder('c');
        $qb->select('count(c) as total, IDENTITY(c.board) as idboard');
        $qb->where('c.project = :PROJECT');
       // $qb->andWhere('c.status = :STATUS');
        $qb->setParameter('PROJECT', $projectId);
        //$qb->setParameter('STATUS', Action::STATUS_WAITING);
        $qb->groupBy('c.board');

        return $qb->getQuery()->getResult();
    }


    public function getNotificationByStatus($projectId, $status){
        $qb = $this->createQueryBuilder('c');
        $qb->select('count(c) as total, IDENTITY(c.board) as idboard');
        $qb->where('c.project = :PROJECT and c.status = :STATUS');
        $qb->setParameter('PROJECT', $projectId);
        $qb->setParameter('STATUS', $status);
        $qb->groupBy('c.board');

        return $qb->getQuery()->getResult();
    }

    public function getNotificationJournal($user){
        $qb = $this->createQueryBuilder('c');
        $qb2 = $this->_em->createQueryBuilder();

        $qb->select('count(c) as total');
        $qb->andWhere(
            $qb->expr()->in(
                'IDENTITY(c.project)',
                $qb2->select('IDENTITY(up2.project)')->distinct()
                    ->from('App:UserProject', 'up2')
                    ->andWhere('up2.status = :status and up2.user = :user')->getDQL()
            )
        );
        //$qb->andWhere('c.resource != :user and (c.status = :waiting or c.status = :refused)');
        $qb->andWhere('(c.status = :waiting or c.status = :refused)');

        $qb->setParameter('user', $user);
        $qb->setParameter('status', UserProject::STATUS_ACCEPTED);
        $qb->setParameter('waiting', 'WAITING');
        $qb->setParameter('refused', 'REFUSED');

        return $qb->getQuery()->getSingleResult();
    }

    public function getActionToNotify(){
        $qb = $this->createQueryBuilder('a');
        $qb->where('a.relance1 = CURRENT_DATE() or a.relance2 = CURRENT_DATE() or a.relance3 = CURRENT_DATE()');
        $qb->andWhere('a.status != :DONE');
        $qb->setParameter('DONE', 'DONE');
        return $qb->getQuery()->getResult();
    }
}
