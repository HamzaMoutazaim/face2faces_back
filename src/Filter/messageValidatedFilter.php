<?php

// api/src/Filter/RegexpFilter.php

namespace App\Filter;

use ApiPlatform\Core\Bridge\Doctrine\Orm\Filter\AbstractFilter;
use ApiPlatform\Core\Bridge\Doctrine\Orm\Util\QueryNameGeneratorInterface;
use Doctrine\ORM\QueryBuilder;

final class messageValidatedFilter extends AbstractFilter
{
    protected function filterProperty(string $property, $value, QueryBuilder $queryBuilder, QueryNameGeneratorInterface $queryNameGenerator, string $resourceClass, string $operationName = null)
    {
        if ($property != "messageValidated")
        {
            return;
        }
        $parameterName = $queryNameGenerator->generateParameterName($property); // Generate a unique parameter name to avoid collisions with other filters
        $rootAlias     = $queryBuilder->getRootAliases()[0];
        $queryBuilder
            ->andWhere('('.$rootAlias.'.actionStatus = :DONE and '.$rootAlias.'.isRecipientRead = FALSE) OR ('.$rootAlias.'.actionStatus != :DONE)' )
            ->setParameter('DONE', 'DONE');
    }

    // This function is only used to hook in documentation generators (supported by Swagger and Hydra)
    public function getDescription(string $resourceClass): array
    {
        if (!$this->properties) {
            return [];
        }

        $description = [];
        foreach ($this->properties as $property => $strategy) {
            $description["messageValidated"] = [
                'property' => $property,
                'type' => 'string',
                'required' => false,
                'swagger' => [
                    'description' => 'Fetch validated and read tasks!',
                    'name' => 'messageValidated',
                    'type' => 'string',
                ],
            ];
        }

        return $description;
    }
}
