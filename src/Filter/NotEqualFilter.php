<?php
// api/src/Filter/RegexpFilter.php

namespace App\Filter;

use ApiPlatform\Core\Bridge\Doctrine\Orm\Filter\AbstractContextAwareFilter;
use ApiPlatform\Core\Bridge\Doctrine\Orm\Util\QueryNameGeneratorInterface;
use Doctrine\ORM\QueryBuilder;

final class NotEqualFilter extends AbstractContextAwareFilter
{
    protected function filterProperty(string $property, $value, QueryBuilder $queryBuilder, QueryNameGeneratorInterface $queryNameGenerator, string $resourceClass, string $operationName = null)
    {
        if (
            $property != 'noteq' ||
            !is_array($value)
        ) {
            return;
        }

        foreach ($value as $key=>$item) {
            $parameterName = $queryNameGenerator->generateParameterName($property);
            $queryBuilder->andWhere(sprintf('o.%s != :%s', $key, $parameterName))
                ->setParameter($parameterName, $item);
        }
    }

    public function getDescription(string $resourceClass): array
    {
        if (!$this->properties) {
            return [];
        }

        $description = [];
        foreach ($this->properties as $property => $strategy) {
            $description["noteq[$property]"] = [
                'property' => $property,
                'type' => 'string',
                'required' => false,
                'swagger' => [
                    'name' => "noteq[$property]",
                    'type' => 'string',
                ],
            ];
        }

        return $description;
    }
}
