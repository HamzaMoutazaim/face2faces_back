<?php

namespace App\Doctrine;

use ApiPlatform\Core\Bridge\Doctrine\Orm\Extension\QueryCollectionExtensionInterface;
use ApiPlatform\Core\Bridge\Doctrine\Orm\Util\QueryNameGeneratorInterface;
use Doctrine\ORM\QueryBuilder;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Doctrine\ORM\EntityManagerInterface;

final class MyContactsExtension implements QueryCollectionExtensionInterface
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
        $this->addWhere($queryBuilder, $operationName);
    }

    /**
     * @param QueryBuilder $queryBuilder
     * @param string       $operationName
     */
    private function addWhere(QueryBuilder $queryBuilder, string $operationName)
    {

       // if ('getcontacts' === $operationName || 'getuserprojects' === $operationName) {
        if(in_array($operationName, ['getRecipient', 'getExpeditors', 'getcontacts', 'getuserprojects', 'getPorteur', 'getManager', 'getallcontacts', 'gettodayContacts', 'getyesterdaycontacts', 'getbeforeyesterdaycontacts', 'getweekcontacts', 'getmonthcontacts'])) {
            $user = $this->tokenStorage->getToken()->getUser();
            $rootAlias = $queryBuilder->getRootAliases()[0];
            $qb2 = $this->entityManager->createQueryBuilder();
            $qb3 = $this->entityManager->createQueryBuilder();

            if($operationName == 'getManager'){
                $subquery = $qb2->select('IDENTITY(up2.user)')->distinct()
                    ->from('App:UserProject', 'up2')
                    ->innerJoin('App:Message', 'act', 'WITH', 'up2.user = act.author')
                    ->where(
                        $queryBuilder->expr()->in(
                            'act.project',
                            $qb3->select('IDENTITY(up3.project)')->distinct()
                                ->from('App:UserProject', 'up3')
                                ->where('up3.user = :idUser')
                                ->andwhere('up3.status = :status')
                                ->getDQL()
                        )
                    )
                    ->andWhere('up2.status = :status')->getDQL();
            }else if($operationName == 'getPorteur'){
                $subquery = $qb2->select('IDENTITY(up2.user)')->distinct()
                    ->from('App:UserProject', 'up2')
                    ->innerJoin('App:Action', 'act', 'WITH', 'up2.user = act.resource')
                    ->where(
                        $queryBuilder->expr()->in(
                            'act.project',
                            $qb3->select('IDENTITY(up3.project)')->distinct()
                                ->from('App:UserProject', 'up3')
                                ->where('up3.user = :idUser')
                                ->andwhere('up3.status = :status')
                                ->getDQL()
                        )
                    )
                    ->andWhere('up2.status = :status')->getDQL();
            }else if($operationName == 'getExpeditors'){
                $subquery = $qb2->select('IDENTITY(up2.user)')->distinct()
                    ->from('App:UserProject', 'up2')
                    ->innerJoin('App:Message', 'msg', 'WITH', 'up2.user = msg.author')
                    ->where(
                        $queryBuilder->expr()->in(
                            'up2.project',
                            $qb3->select('IDENTITY(up3.project)')->distinct()
                                ->from('App:UserProject', 'up3')
                                ->where('up3.user = :idUser')
                                ->andwhere('up3.status = :status')
                                ->getDQL()
                        )
                    )
                    ->andWhere('up2.status = :status')->getDQL();
            } else if($operationName == 'getRecipient'){
                $subquery = $qb2->select('IDENTITY(up2.user)')->distinct()
                    ->from('App:UserProject', 'up2')
                    ->innerJoin('App:Message', 'msg', 'WITH', 'up2.user = msg.recipient')
                    ->where(
                        $queryBuilder->expr()->in(
                            'up2.project',
                            $qb3->select('IDENTITY(up3.project)')->distinct()
                                ->from('App:UserProject', 'up3')
                                ->where('up3.user = :idUser')
                                ->andwhere('up3.status = :status')
                                ->getDQL()
                        )
                    )
                    ->andWhere('up2.status = :status')->getDQL();
            } else if($operationName == 'getcontacts'){
                $subquery = $qb2->select('IDENTITY(up2.user)')->distinct()
                        ->from('App:UserProject', 'up2')
                        ->where(
                            $queryBuilder->expr()->in(
                                'up2.project',
                                $qb3->select('IDENTITY(up3.project)')->distinct()
                                    ->from('App:UserProject', 'up3')
                                    ->where('up3.user = :idUser')
                                    ->andwhere('up3.status = :status')
                                    ->getDQL()
                            )
                        )->andWhere('up2.status = :status')->getDQL();
            }  else if($operationName == 'getallcontacts'){
                $subquery = $qb2->select('up2')->distinct()
                        ->from('App:User', 'up2')->getDQL();
                        /*
                        ->where(
                            $queryBuilder->expr()->in(
                                'up2.project',
                                $qb3->select('IDENTITY(up3.project)')->distinct()
                                    ->from('App:UserProject', 'up3')
                                    ->where('up3.user = :idUser')
                                    ->andwhere('up3.status = :status')
                                    ->getDQL()
                            )
                        )->andWhere('up2.status = :status')->getDQL();*/
            } else if($operationName == 'gettodayContacts'){
                $datecreated = date('Y-m-d', strtotime("today"));
                $subquery = $qb2->select('up2')->distinct()
                        ->from('App:User', 'up2')
                        ->andWhere('up2.createdAt > :datecreated')
                        ->getDQL();
                        /*
                        ->where(
                            $queryBuilder->expr()->in(
                                'up2.project',
                                $qb3->select('IDENTITY(up3.project)')->distinct()
                                    ->from('App:UserProject', 'up3')
                                    ->where('up3.user = :idUser')
                                    ->andwhere('up3.status = :status')
                                    ->getDQL()
                            )
                        )->andWhere('up2.status = :status')->getDQL();*/
            } else if($operationName == 'getyesterdaycontacts'){
                $subquery = $qb2->select('up2')->distinct()
                        ->from('App:User', 'up2')
                        ->where('up2.createdAt > :yesterday')
                        ->andWhere('up2.createdAt < :today')->getDQL();
                        /*
                        ->where(
                            $queryBuilder->expr()->in(
                                'up2.project',
                                $qb3->select('IDENTITY(up3.project)')->distinct()
                                    ->from('App:UserProject', 'up3')
                                    ->where('up3.user = :idUser')
                                    ->andwhere('up3.status = :status')
                                    ->getDQL()
                            )
                        )->andWhere('up2.status = :status')->getDQL();*/
            } else if($operationName == 'getbeforeyesterdaycontacts'){
                $subquery = $qb2->select('up2')->distinct()
                        ->from('App:User', 'up2')
                        ->where('up2.createdAt > :beforeYesterday')
                        ->andWhere('up2.createdAt < :yesterday')->getDQL();
                        /*
                        ->where(
                            $queryBuilder->expr()->in(
                                'up2.project',
                                $qb3->select('IDENTITY(up3.project)')->distinct()
                                    ->from('App:UserProject', 'up3')
                                    ->where('up3.user = :idUser')
                                    ->andwhere('up3.status = :status')
                                    ->getDQL()
                            )
                        )->andWhere('up2.status = :status')->getDQL();*/
            } else if($operationName == 'getweekcontacts'){
                $subquery = $qb2->select('up2')->distinct()
                        ->from('App:User', 'up2')
                        ->where('up2.createdAt > :datecreated')->getDQL();
                        /*
                        ->where(
                            $queryBuilder->expr()->in(
                                'up2.project',
                                $qb3->select('IDENTITY(up3.project)')->distinct()
                                    ->from('App:UserProject', 'up3')
                                    ->where('up3.user = :idUser')
                                    ->andwhere('up3.status = :status')
                                    ->getDQL()
                            )
                        )->andWhere('up2.status = :status')->getDQL();*/
            } else if($operationName == 'getmonthcontacts'){
                $subquery = $qb2->select('up2')->distinct()
                        ->from('App:User', 'up2')
                        ->where('up2.createdAt > :datecreated')->getDQL();
                        /*
                        ->where(
                            $queryBuilder->expr()->in(
                                'up2.project',
                                $qb3->select('IDENTITY(up3.project)')->distinct()
                                    ->from('App:UserProject', 'up3')
                                    ->where('up3.user = :idUser')
                                    ->andwhere('up3.status = :status')
                                    ->getDQL()
                            )
                        )->andWhere('up2.status = :status')->getDQL();*/
            }else{
                $subquery =  $qb2->select('IDENTITY(up2.user)')->distinct()
                    ->from('App:UserProject', 'up2')
                    ->where(
                        $queryBuilder->expr()->in(
                            'up2.project',
                            $qb3->select('IDENTITY(up3.project)')->distinct()
                                ->from('App:UserProject', 'up3')
                                ->where('up3.user = :idUser')
                                ->andwhere('up3.status = :status')
                                ->getDQL()
                        )
                    )->getDQL();;
            }

            $queryBuilder->where(
                $queryBuilder->expr()->in(
                    $rootAlias.'.id',
                    $subquery
                )
            );

            if('getcontacts' === $operationName) $queryBuilder->andWhere($rootAlias.'.id != :idUser');
            if($operationName == 'gettodayContacts'){
                $datecreated = date('Y-m-d', strtotime("today"));
                $queryBuilder->setParameter('datecreated', $datecreated);
            } else if($operationName == 'getyesterdaycontacts') {
                $today = date('Y-m-d', strtotime("today"));
                $yesterday = date('Y-m-d', strtotime("yesterday"));
                $queryBuilder->setParameter('yesterday', $yesterday);
                $queryBuilder->setParameter('today', $today);
            } else if($operationName == 'getbeforeyesterdaycontacts'){
                $beforeYesterday = date('Y-m-d', strtotime("-2 days"));
                $yesterday = date('Y-m-d', strtotime("-1 day"));
                $queryBuilder->setParameter('beforeYesterday', $beforeYesterday);
                $queryBuilder->setParameter('yesterday', $yesterday);
            } else if($operationName == 'getweekcontacts'){
                $datecreated = date('Y-m-d', strtotime("-1 week"));
                $queryBuilder->setParameter('datecreated', $datecreated);
            } else if($operationName == 'getmonthcontacts'){
                $datecreated = date('Y-m-d', strtotime("-1 month"));
                $queryBuilder->setParameter('datecreated', $datecreated);
            } else if($operationName !== 'getallcontacts'){
                $queryBuilder->setParameter('idUser', $user->getId());
                $queryBuilder->setParameter('status', 'ACCEPTED');
            }
        }
    }

}
