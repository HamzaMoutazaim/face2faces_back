<?php
namespace App\Filter;
use ApiPlatform\Core\Bridge\Doctrine\Orm\Filter\AbstractContextAwareFilter;
use ApiPlatform\Core\Bridge\Doctrine\Orm\Util\QueryNameGeneratorInterface;
use Doctrine\ORM\QueryBuilder;
final class OrSearchFilterInit extends AbstractContextAwareFilter
{
    private const FILTER_KEY = 'orSearch_text';
    /**
     * Passes a property through the filter.
     *
     * @param string $property
     * @param $value
     * @param QueryBuilder $queryBuilder
     * @param QueryNameGeneratorInterface $queryNameGenerator
     * @param string $resourceClass
     * @param string|null $operationName
     */
    protected function filterProperty(
        string $property,
        $value,
        QueryBuilder $queryBuilder,
        QueryNameGeneratorInterface $queryNameGenerator,
        string $resourceClass,
        string $operationName = null
    ): void {
        if (null === $value || false === strpos($property, self::FILTER_KEY)) {
            return;
        }
        $parameterName = $queryNameGenerator->generateParameterName($property);
        $search = [];
        $more = '';
        $mappedJoins = [];
        $currentAlias = null;
        foreach ($this->properties as $groupName => $fields) {

            foreach ($fields as $field) {
                $joins = explode('.', $field);
                for ($lastAlias = 'o', $i = 0, $num = \count($joins); $i < $num; $i++) {
                    $currentAlias = $joins[$i];
                        if ($i === $num - 1) {
                            if($currentAlias == 'answer' && in_array($value, ['true', 'false', '1', '0'])){
                                $search[] = "{$lastAlias}.{$currentAlias} = :{$parameterName}";
                            }else if(($currentAlias == 'number' && is_numeric($value)) || $currentAlias == 'id' && !is_numeric($value)){
                                $search[] = "{$lastAlias}.{$currentAlias} = :{$parameterName}";
                            }else if ('is' === substr($currentAlias, 0, 2) && in_array($value, ['true', 'false', '1', '0'])) {
                                if($value == 'true'){
                                    $more = "({$lastAlias}.{$currentAlias} = true OR {$lastAlias}.isRecipientRead = true)";
                                }else{
                                    $more = "({$lastAlias}.{$currentAlias} = false OR {$lastAlias}.isRecipientRead = false)";
                                }

                               //$search[] = "{$lastAlias}.{$currentAlias} is not :{$parameterName}";
                            }else if(!in_array($currentAlias, ['isMessageAnswered', 'number']) && !is_numeric($value) ){
                                $search[] = "{$lastAlias}.{$currentAlias} LIKE LOWER(:{$parameterName})";
                            }
                        } else {
                            $join = "{$lastAlias}.{$currentAlias}";
                            if (!\in_array($currentAlias, $queryBuilder->getAllAliases())) {
                                $queryBuilder->leftJoin($join, $currentAlias);
                                $mappedJoins[] = $join;
                            }
                        }
                        $lastAlias = $currentAlias;
                   // }
                }
            }
        }

        if($more){
            $queryBuilder->andWhere($more);
        }else{
           // die('('.implode(' OR ', $search).')'.$more);
            $queryBuilder->andWhere(implode(' OR ', $search));
            if(is_numeric($value) || $this->isValidUuid($value)){
                $queryBuilder->setParameter($parameterName, $value);
            }else if(in_array($value, ['true', 'false'])){
                $value = $value == 'true' ? true : false;
                $queryBuilder->setParameter($parameterName, $value);
            }else{
                $queryBuilder->setParameter($parameterName, '%' . $value . '%');
            }
        }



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
        foreach ($this->properties as $groupName => $fields) {
            $description[self::FILTER_KEY . '_' . $groupName] = [
                'property' => self::FILTER_KEY,
                'type' => 'string',
                'required' => false,
                'swagger' => ['description' => 'OrSearchFilter on ' . implode(', ', $fields)],
            ];
        }
        return $description;
    }
}
