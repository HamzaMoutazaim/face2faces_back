<?php

namespace App\Repository;

use Doctrine\ORM\EntityRepository;
use Doctrine\Common\Collections\Criteria;

class TagRepository extends EntityRepository
{
    public function findAllPaginated($project, $count = 0, $offset_start = 0, $nb_objects = 30, $keyword = '', array $sorting = [])
    {
        $qb = $this->createQueryBuilder('p');
        if ($count) {
            $qb->select($qb->expr()->countDistinct('p.id'));
        }

        $qb->where('p.project = :PROJECT')
           ->setParameter('PROJECT', $project);

        //Recherche au niveau du libellé du projet
        if ('' != $keyword) :
            $qb->andWhere('p.libelle LIKE :KEYWORD')
               ->setParameter('KEYWORD', "%$keyword%");
        endif;

        //Gestion de la pagination
        if (0 == $count) {
            $qb->setFirstResult($offset_start);
            if ('-1' != $nb_objects) {
                $qb->setMaxResults($nb_objects);
            }
        }

        //Gestion des sorts
        $fields = array_keys($this->getClassMetadata()->fieldMappings);
        foreach ($fields as $field) {
            if (isset($sorting[$field])) {
                $direction = ('asc' === $sorting[$field]) ? 'asc' : 'desc';
                $qb->addOrderBy('p.'.$field, $direction);
            }
        }

        if ($count):
            return $qb->getQuery()->getSingleScalarResult(); else :
            return $qb->getQuery()->getResult();
        endif;
    }


    public function findTagByProjectLibelle($project, $libelle){
        $qb = $this->createQueryBuilder('t');
        $qb->where('IDENTITY(t.project) = :PROJECT and upper(t.libelle) = upper(:LIBELLE)')
        ->setParameter('PROJECT', $project)
        ->setParameter('LIBELLE', $libelle);
        return $qb->getQuery()->getOneOrNullResult();
    }

    public static function getTagByPrivate($private)
    {
        return Criteria::create()
            ->andWhere(Criteria::expr()->neq('isPrivate', $private));
    }

    public function countBy(array $criteria)
    {
        $persister = $this->_em->getUnitOfWork()->getEntityPersister($this->_entityName);
        return $persister->count($criteria);
    }

    public function GetUserSubjects($userId, $projectId){
        /*
        $qb = $this->createQueryBuilder('p');
        $qb->select('p');
        $qb->innerJoin('p.userTag', 'up');
        $qb->where('up.user = :USER');
        $qb->andWhere('p.project = :PROJECT');
        $qb->setParameter('USER', $userId);
        $qb->setParameter('PROJECT', $projectId);
        //$qb->orderBy('up.lastmsg', 'DESC');

        return $qb->getQuery()->getResult();*/
        $qb = $this->createQueryBuilder('p');
        $qb->select('p')
        ->leftJoin('p.userTag', 'up')
        ->where(
            $qb->expr()->orX(
                $qb->expr()->eq('up.user', ':USER'),
                $qb->expr()->lt('p.createdAt', ':DATE')
            )
        )
        ->andWhere('p.project = :PROJECT')
        ->setParameter('USER', $userId)
        ->setParameter('PROJECT', $projectId)
        ->setParameter('DATE', new \DateTime('2025-05-12'));
        /*->orderBy('up.lastmsg', 'DESC')
        ->addOrderBy('p.createdAt', 'DESC');*/

    return $qb->getQuery()->getResult();
        
    }
}
