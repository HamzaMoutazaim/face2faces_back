<?php

namespace App\Doctrine;

use ApiPlatform\Core\Bridge\Doctrine\Orm\Extension\QueryCollectionExtensionInterface;
use ApiPlatform\Core\Bridge\Doctrine\Orm\Util\QueryNameGeneratorInterface;
use App\Entity\MessageInstant;
use App\Entity\UserProject;
use Doctrine\ORM\QueryBuilder;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\RequestStack;

final class MessageInstantExtension implements QueryCollectionExtensionInterface
{

    private $tokenStorage;
    private $authorizationChecker;
    private $entityManager;
    private $requestStack; 

    public function __construct(TokenStorageInterface $tokenStorage, AuthorizationCheckerInterface $checker, EntityManagerInterface $entityManager, RequestStack $requestStack)
    {
        $this->tokenStorage = $tokenStorage;
        $this->authorizationChecker = $checker;
        $this->entityManager = $entityManager;
        $request = $requestStack->getCurrentRequest();
        $this->offset = $request ? $request->query->getInt('offset', 0) : 0;
    }

    /**
     * {@inheritdoc}
     */
    public function applyToCollection(QueryBuilder $queryBuilder, QueryNameGeneratorInterface $queryNameGenerator, string $resourceClass, string $operationName = null)
    {
        $this->addWhere($queryBuilder, $resourceClass, $operationName, $this->offset);
    }

    /**
     * {@inheritdoc}
     */
    public function applyToItem(QueryBuilder $queryBuilder, QueryNameGeneratorInterface $queryNameGenerator, string $resourceClass, array $identifiers, string $operationName = null, array $context = [])
    {
        $this->addWhere($queryBuilder, $resourceClass, $operationName);
    }

    /**
     * @param QueryBuilder $queryBuilder
     * @param string       $resourceClass
     * @param string       $operationName
     * @param string       $typeMessage
     */
    private function addWhere(QueryBuilder $queryBuilder, string $resourceClass, string $operationName, $typeMessage = null, int $offset = 0)
    {

        if (('get' == $operationName || 'message-instants' == $operationName) && MessageInstant::class === $resourceClass && !$this->authorizationChecker->isGranted('ROLE_ADMIN')) {
            $user = $this->tokenStorage->getToken()->getUser();
            $alias = $queryBuilder->getRootAliases()[0];
            $qb2 = $this->entityManager->createQueryBuilder();
            $qb3 = $this->entityManager->createQueryBuilder();

            $queryBuilder->andWhere(
                $queryBuilder->expr()->in(
                    'IDENTITY('.$alias.'.project)',
                    $qb2->select('IDENTITY(up2.project)')->distinct()
                        ->from('App:UserProject', 'up2')
                        ->andWhere('up2.status = :status and up2.user = :user')->getDQL()
                )
                );
            $queryBuilder->setParameter('user', $user->getId());
            $queryBuilder->setParameter('status', UserProject::STATUS_ACCEPTED);
            /*$queryBuilder->setFirstResult($offset);*/
            $queryBuilder->setMaxResults(5);
            $queryBuilder->setFirstResult(2);
            //var_dump("offxx ".$offset);


        }
    }

    /**
     * {@inheritdoc}
     */
    public function getDescription(string $resourceClass): array
    {
        return ['priority' => 1000]; // Priorité élevée pour s'exécuter avant les extensions de pagination par défaut
    }

}
