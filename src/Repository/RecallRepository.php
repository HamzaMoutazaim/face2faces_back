<?php

namespace App\Repository;

use Doctrine\ORM\EntityRepository;

class RecallRepository extends EntityRepository
{
    public function findAllPaginated($message, $count = 0, $offset_start = 0, $nb_objects = 30, $keyword = '', array $sorting = [])
    {
        $qb = $this->createQueryBuilder('r');
        if ($count) {
            $qb->select($qb->expr()->countDistinct('r.id'));
        }

        //Recuperer les projets de l'utilisateurs
        $qb->leftJoin('r.user', 'u');
        $qb->where('r.message = :MESSAGE')
           ->setParameter('MESSAGE', $message);

        //Recherche au niveau du libellé du projet
        if ('' != $keyword) :
            $qb->andWhere('u.firstname LIKE :KEYWORD or u.lastname LIKE :KEYWORD')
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
                $qb->addOrderBy('r.'.$field, $direction);
            }
        }

        if ($count):
            return $qb->getQuery()->getSingleScalarResult(); else :
            return $qb->getQuery()->getResult();
        endif;
    }
}
