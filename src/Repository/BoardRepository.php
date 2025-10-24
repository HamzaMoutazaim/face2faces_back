<?php

namespace App\Repository;

use App\Entity\Board;
use Doctrine\ORM\EntityRepository;

class BoardRepository extends EntityRepository
{

    public function getNextCompteur($idproject)
    {
        $qb = $this->createQueryBuilder('b');
        $qb->select('(MAX(b.line) + 1) as maxcompteur')
            ->where('b.project = :idproject')
            ->setParameter('idproject', $idproject);
        $number = $qb->getQuery()->getSingleScalarResult();
        $number = ('' == $number) ? 1 : $number;

        return $number;
    }

    public function getEmptyBoard(){
        $qb = $this->createQueryBuilder('b');
        $qb->leftJoin('b.actions', 'a');
        $qb->where('a.id is NULL and b.type: :TYPE');
        $qb->setParameter('TYPE', Board::TYPE_PAD);
        return $qb->getQuery()->getResult();
    }

}
