<?php

namespace App\Repository;

use Doctrine\ORM\EntityRepository;

class FilegenericInstantRepository extends EntityRepository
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

    public function updateThumbnailPath($id, $filename)
    {
        //var_dump($filename, $id);
        try {
        $qb = $this->_em->createQueryBuilder();
        //$qb = $this->createQueryBuilder('up');
        $query = $qb->update('App:FilegenericInstant', 'up')
                ->set('up.thumbnailPath', ':libelle')
                ->where('up.id = :id')
                //->andWhere('up.company = :company')
                ->setParameter('libelle', $filename)
                ->setParameter('id', $id)
                ->getQuery();
                $query->execute();
                $this->_em->flush();
                $sql = $query->getSQL();
                var_dump($id, $filename, $sql);
        } catch (\Exception $e) {
            echo 'Erreur lors de l\'exécution de la requête : ' . $e->getMessage();
        }
    }

}
