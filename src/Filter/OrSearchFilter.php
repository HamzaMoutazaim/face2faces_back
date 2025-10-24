<?php
namespace App\Filter;

use ApiPlatform\Core\Bridge\Doctrine\Orm\Filter\AbstractContextAwareFilter;
use ApiPlatform\Core\Bridge\Doctrine\Orm\Util\QueryNameGeneratorInterface;
use Doctrine\ORM\QueryBuilder;

final class OrSearchFilter extends AbstractContextAwareFilter
{
    private const FILTER_KEY = 'orSearch_text';
    protected function filterProperty(
        string $property,
        $value,
        QueryBuilder $queryBuilder,
        QueryNameGeneratorInterface $queryNameGenerator,
        string $resourceClass,
        string $operationName = null
    ) {
        if (empty($value) || !$this->isPropertyEnabled($property, $resourceClass)) {
            return;
        }

        // Modify the query builder as needed to implement the OR search logic.
        // For example, you can use `andWhere` to add OR conditions.
        $alias = $queryBuilder->getRootAliases()[0];
        $mainParam = $queryNameGenerator->generateParameterName($property);
        $commentParam = $queryNameGenerator->generateParameterName($property);
        $answerParam = $queryNameGenerator->generateParameterName($property);
        if ($property === 'text') {
            // jointure vers parentItem (le message parent dans le cas des commentaires)
            $queryBuilder->leftJoin("$alias.comment", 'c')
                        ->leftJoin("$alias.answer", 'a')
                        ->andWhere("LOWER($alias.text) LIKE LOWER(:mainText) OR LOWER(c.text) LIKE LOWER(:commentText) OR LOWER(a.text) LIKE LOWER(:answerText)")
                        ->setParameter('mainText', '%' . $value . '%')
                        ->setParameter('commentText', '%' . $value . '%')
                        ->setParameter('answerText', '%' . $value . '%');

            /*$qb = $queryBuilder->getQuery();
$sql = $qb->getSQL();
dd($sql);*/
        }

        /*$queryBuilder
            ->andWhere('LOWER(' . $alias . '.' . $property . ') LIKE LOWER(:' . $parameterName . ')')
            //->orWhere('LOWER(' . $alias . '.' . $property . ') LIKE LOWER(:' . $parameterName . ')') // Add more OR conditions as needed
            ->setParameter($parameterName, '%'.$value.'%');*/
        /*$paths = $this->properties[$property] ?? [];

        $orExpressions = [];

        foreach ($paths as $path) {
            $parts = explode('.', $path);
            $currentAlias = $alias;

            // Créer les jointures si besoin
            for ($i = 0; $i < count($parts) - 1; $i++) {
                $joinField = $parts[$i];
                $joinAlias = $currentAlias . '_' . $joinField;

                if (!in_array($joinAlias, $queryBuilder->getAllAliases())) {
                    $queryBuilder->leftJoin($currentAlias . '.' . $joinField, $joinAlias);
                }

                $currentAlias = $joinAlias;
            }

            $finalField = $parts[count($parts) - 1];
            $orExpressions[] = "LOWER($currentAlias.$finalField) LIKE LOWER(:$parameterName)";
        }

        if (!empty($orExpressions)) {
            $queryBuilder
                ->andWhere('(' . implode(' OR ', $orExpressions) . ')')
                ->setParameter($parameterName, '%' . $value . '%');
        }*/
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
        $description = [];
        return $description;
    }

    // Override other methods as needed
}

?>
