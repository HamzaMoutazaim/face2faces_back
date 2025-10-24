<?php

namespace App\Repository;

use Doctrine\ORM\EntityRepository;

class QuickanswerRepository extends EntityRepository
{
    public function findAllPaginated($user, $count = 0, $offset_start = 0, $nb_objects = 30, $keyword = '', array $sorting = [])
    {
        $qb = $this->createQueryBuilder('q');
        if ($count) {
            $qb->select($qb->expr()->countDistinct('q.id'));
        }

        //Recuperer les quickanswer de l'utilisateur
        $qb->where('q.user = :USER')
           ->setParameter('USER', $user);

        //Recherche au niveau des champs title et message
        if ('' != $keyword) :
            $qb->andWhere('q.title LIKE :KEYWORD or q.message = :KEYWORD')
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
}
