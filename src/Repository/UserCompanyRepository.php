<?php

namespace App\Repository;

use Doctrine\ORM\EntityRepository;

class UserCompanyRepository extends EntityRepository
{

    public function affectCompanyUser($user)
    {
        $qb = $this->createQueryBuilder('up');
        $query = $qb->update('App:UserCompany', 'uc')
            ->set('uc.user', '?1')
            ->set('uc.email', 'NULL')
            ->set('uc.dateModified', ':now')
            ->where('uc.email = :email')
            ->setParameter(1, $user->getId())
            ->setParameter('email', $user->getEmail())
            ->setParameter('now', new \DateTime('now'))
            ->getQuery();
        $query->execute();
    }

}
