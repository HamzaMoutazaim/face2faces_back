<?php

namespace App\Doctrine;

use ApiPlatform\Core\Bridge\Doctrine\Orm\Extension\QueryCollectionExtensionInterface;
use ApiPlatform\Core\Bridge\Doctrine\Orm\Util\QueryNameGeneratorInterface;
use App\Entity\Filegeneric;
use Doctrine\ORM\QueryBuilder;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Doctrine\ORM\EntityManagerInterface;

final class FilegenericExtension implements QueryCollectionExtensionInterface
{
    private $tokenStorage;
    private $authorizationChecker;
    private $entityManager;

    public function __construct(TokenStorageInterface $tokenStorage, AuthorizationCheckerInterface $checker, EntityManagerInterface $entityManager)
    {
        $this->tokenStorage = $tokenStorage;
        $this->authorizationChecker = $checker;
        $this->entityManager = $entityManager;
    }

    /**
     * {@inheritdoc}
     */
    public function applyToCollection(QueryBuilder $queryBuilder, QueryNameGeneratorInterface $queryNameGenerator, string $resourceClass, string $operationName = null)
    {
        $this->addWhere($queryBuilder, $resourceClass, $operationName);
    }

    /**
     * @param QueryBuilder $queryBuilder
     * @param string       $resourceClass
     * @param string       $operationName
     */
    private function addWhere(QueryBuilder $queryBuilder, string $resourceClass, string $operationName)
    {
        $user = $this->tokenStorage->getToken()->getUser();
        if ('get' == $operationName && Filegeneric::class === $resourceClass && !$this->authorizationChecker->isGranted('ROLE_ADMIN')) {
            $alias = $queryBuilder->getRootAliases()[0];
            $qb2 = $this->entityManager->createQueryBuilder();
            $qb3 = $this->entityManager->createQueryBuilder();

            $queryBuilder->innerJoin($alias.'.message', 'msg');
            $queryBuilder->andWhere(
                $queryBuilder->expr()->in(
                    'IDENTITY('.$alias.'.project)',
                    $qb2->select('IDENTITY(up2.project)')->distinct()
                        ->from('App:UserProject', 'up2')
                        ->andWhere('up2.status = :status and up2.user = :user')->getDQL()
                )
            )->andWhere('( msg.author = :user or msg.recipient = :user or '.
                $queryBuilder->expr()->in(
                    ':user',
                    $qb3->select('IDENTITY(cp.user)')->distinct()
                        ->from('App:Copy', 'cp')
                        ->andWhere('cp.message = '.$alias.'.message')->getDQL().')'
                )
            );
            $queryBuilder->setParameter('user', $user->getId());
            $queryBuilder->setParameter('status', 'ACCEPTED');
        }
    }
}
