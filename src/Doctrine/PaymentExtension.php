<?php

namespace App\Doctrine;

use ApiPlatform\Core\Bridge\Doctrine\Orm\Extension\QueryCollectionExtensionInterface;
use ApiPlatform\Core\Bridge\Doctrine\Orm\Util\QueryNameGeneratorInterface;
use App\Entity\Payment;
use App\Entity\Project;
use Doctrine\ORM\QueryBuilder;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Doctrine\ORM\EntityManagerInterface;
use App\Entity\UserProject;

final class PaymentExtension implements QueryCollectionExtensionInterface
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
        if ('get' == $operationName && strtolower(Payment::class) === strtolower($resourceClass)) {
            $company = $this->tokenStorage->getToken()->getUser()->getCompany();
            $parameterName = $queryNameGenerator->generateParameterName("cp");
            $alias = $queryBuilder->getRootAliases()[0];
            $queryBuilder->leftJoin($alias.'.company', $parameterName);
            $queryBuilder->andWhere($parameterName.'.id = :company');
            $queryBuilder->setParameter('company', $company->getId());
        }
        
    }
}
