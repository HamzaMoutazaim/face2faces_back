<?php
namespace App\Filter;

use ApiPlatform\Core\Bridge\Doctrine\Orm\Filter\AbstractContextAwareFilter;
use ApiPlatform\Core\Bridge\Doctrine\Orm\Util\QueryNameGeneratorInterface;
use Doctrine\ORM\QueryBuilder;

final class OrExtensionfileFilter extends AbstractContextAwareFilter
{
    private const FILTER_KEY = 'orEntension_text';  
    protected function filterProperty(
        string $property,
        $value,
        QueryBuilder $queryBuilder,
        QueryNameGeneratorInterface $queryNameGenerator,
        string $resourceClass,
        string $operationName = null
    ) {
        if (empty($value) || !$this->isPropertyEnabled($property, $resourceClass) || ($value !== "xl" && $value !== "csv")) {
            return;
        }

        // Modify the query builder as needed to implement the OR search logic.
        // For example, you can use `andWhere` to add OR conditions.
        $alias = $queryBuilder->getRootAliases()[0];
        $parameterName = $queryNameGenerator->generateParameterName($property);

        $queryBuilder
            ->andWhere('LOWER(' . $alias . '.' . $property . ') LIKE LOWER(:' . $parameterName . ')')
            //->andWhere('LOWER(' . $alias . '.' . $property . ') LIKE LOWER(:' . $parameterName . ')')
            //->orWhere('LOWER(' . $alias . '.' . $property . ') LIKE LOWER(:' . $parameterName . ')') // Add more OR conditions as needed
            ->setParameter($parameterName, ''.$value.'%');
    }

    public function isValidUuid( $uuid ) {
        if (!is_string($uuid) || (preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $uuid) !== 1)) {
            return false;
        }
        return true;
    }

    /**
     * Gets the description of this filter for the given resource.
     *
     * Returns an array with the filter parameter names as keys and array with the following data as values:
     *   - property: the property where the filter is applied
     *   - type: the type of the filter
     *   - required: if this filter is required
     *   - strategy: the used strategy
     *   - swagger (optional): additional parameters for the path operation,
     *     e.g. 'swagger' => [
     *       'description' => 'My Description',
     *       'name' => 'My Name',
     *       'type' => 'integer',
     *     ]
     * The description can contain additional data specific to a filter.
     *
     * @see \ApiPlatform\Core\Swagger\Serializer\DocumentationNormalizer::getFiltersParameters
     *
     * @param string $resourceClass
     *
     * @return array
     */
    public function getDescription(string $resourceClass): array
    {
        return [
            'extension' => [
                'property' => 'extension',
                'type' => 'array',
                'required' => false,
                'swagger' => [
                    'description' => 'Filter entities by extension (e.g., ["xl", "csv"])',
                    'name' => 'Extension',
                    'type' => 'string',
                ],
            ],
        ];
    }

    // Override other methods as needed
}

?>
