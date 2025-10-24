<?php

namespace App\Repository;

use Doctrine\ORM\EntityRepository;
use App\Entity\CompanyStorage;

class CompanyStorageRepository extends EntityRepository
{
    
    public function countBy(array $criteria)
    {
        $persister = $this->_em->getUnitOfWork()->getEntityPersister($this->_entityName);
        return $persister->count($criteria);
    }

}
