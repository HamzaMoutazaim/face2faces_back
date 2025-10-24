<?php

namespace App\Doctrine;

use ApiPlatform\Core\Bridge\Doctrine\Orm\Extension\QueryCollectionExtensionInterface;
use ApiPlatform\Core\Bridge\Doctrine\Orm\Util\QueryNameGeneratorInterface;
use App\Entity\Project;
use Doctrine\ORM\QueryBuilder;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Doctrine\ORM\EntityManagerInterface;
use App\Entity\UserProject;
use App\Entity\MessageInstant;

final class ProjectExtension implements QueryCollectionExtensionInterface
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
        $this->addWhere($queryBuilder, $resourceClass, $operationName, $queryNameGenerator);
    }

    /**
     * {@inheritdoc}
     */
    public function applyToItem(QueryBuilder $queryBuilder, QueryNameGeneratorInterface $queryNameGenerator, string $resourceClass, array $identifiers, string $operationName = null, array $context = [])
    {
        $this->addWhere($queryBuilder, $resourceClass, $operationName, $queryNameGenerator);
    }

    /**
     * @param QueryBuilder $queryBuilder
     * @param string       $resourceClass
     * @param string       $operationName
     */
    private function addWhere(QueryBuilder $queryBuilder, string $resourceClass, string $operationName, QueryNameGeneratorInterface $queryNameGenerator)
    {
        $user = $this->tokenStorage->getToken()->getUser();
        if ('get' == $operationName && Project::class === $resourceClass && !$this->authorizationChecker->isGranted('ROLE_ADMIN')) {
            $parameterName = $queryNameGenerator->generateParameterName("up");
            $parameterName2 = $queryNameGenerator->generateParameterName("up2");
            $alias = $queryBuilder->getRootAliases()[0];
            $queryBuilder->innerJoin($alias.'.userProject', $parameterName);
            //$queryBuilder->leftJoin($alias.'.messageinstant', $parameterName2);
            $queryBuilder->andWhere($parameterName.'.user = :user and '.$parameterName.'.status = :status');
            $queryBuilder->setParameter('user', $user->getId());
            $queryBuilder->setParameter('status', UserProject::STATUS_ACCEPTED);
            //$queryBuilder->setFirstResult(0);
            //$queryBuilder->setMaxResults(20);
        }
    }
}
