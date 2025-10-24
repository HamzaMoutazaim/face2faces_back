<?php
namespace App\Filter;

use ApiPlatform\Core\Bridge\Doctrine\Orm\Filter\AbstractContextAwareFilter;
use ApiPlatform\Core\Bridge\Doctrine\Orm\Util\QueryNameGeneratorInterface;
use Doctrine\ORM\QueryBuilder;
use App\Entity\UserProject;

final class WithUserFilter extends AbstractContextAwareFilter
{

    protected function filterProperty(string $property, $value, QueryBuilder $queryBuilder, QueryNameGeneratorInterface $queryNameGenerator, string $resourceClass, string $operationName = null)
    {

        /*
        //ANOTHER WAY DOING THE SAME AS THE CODE NOT COMMENTED
        $userProjectClass = "App\Entity\UserProject";
        $manager    = $this->managerRegistry->getManagerForClass($userProjectClass);
        $repository = $manager->getRepository($userProjectClass);
        $qb1 = $repository->createQueryBuilder("p");

        $idUser = str_replace('/api/users/', '', $value);
        $idUser = $this->isValidUuid($idUser) ? $idUser : null;

        $rootAlias = $queryBuilder->getRootAliases()[0];
        $queryBuilder
            ->andWhere(
                $queryBuilder->expr()->in(
                    $rootAlias.'.id',
                    $qb1->select('IDENTITY(p.project)')->distinct()
                        ->where('p.user = :IDUSER and p.status = :STATUS')
                        ->getDQL()
                )
            );
        $queryBuilder->setParameter('IDUSER', $idUser);
        $queryBuilder->setParameter('STATUS', UserProject::STATUS_ACCEPTED);
        */

        if ($property != "withuser_id")
        {
            return;
        }

        $parameterName = $queryNameGenerator->generateParameterName("up2");
        $idUser = str_replace('/api/users/', '', $value);
        $idUser = $this->isValidUuid($idUser) ? $idUser : null;
        $alias = $queryBuilder->getRootAliases()[0];

        $queryBuilder->innerJoin($alias.'.userProject', $parameterName);
        $queryBuilder->andWhere($parameterName.'.user = :user2 and '.$parameterName.'.status = :status');
        $queryBuilder->setParameter('user2', $idUser);
        $queryBuilder->setParameter('status', UserProject::STATUS_ACCEPTED);

    }

    // This function is only used to hook in documentation generators (supported by Swagger and Hydra)
    public function getDescription(string $resourceClass): array
    {
        if (!$this->properties) {
            return [];
        }

        $description = [];
        foreach ($this->properties as $property => $strategy) {
            $description["withuser_$property"] = [
                'property' => $property,
                'type' => 'string',
                'required' => false,
                'swagger' => [
                    'description' => 'Filter project by project of the user given',
                    'withuser' => 'The id of user',
                    'type' => 'string',
                ],
            ];
        }

        return $description;
    }

    function isValidUuid( $uuid ) {

        if (!is_string($uuid) || (preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $uuid) !== 1)) {
            return false;
        }
        return true;
    }
}