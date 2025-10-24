<?php
namespace App\Filter;
use ApiPlatform\Core\Bridge\Doctrine\Orm\Filter\AbstractContextAwareFilter;
use ApiPlatform\Core\Bridge\Doctrine\Orm\Util\QueryNameGeneratorInterface;
use Doctrine\ORM\QueryBuilder;

final class OrSimpleFilter extends AbstractContextAwareFilter
{
    private const FILTER_KEY = 'orSimple';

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

        $manager       = $this->managerRegistry->getManagerForClass("App\Entity\Message");
        $repository    = $manager->getRepository("App:Message");
        $qb1           = $repository->createQueryBuilder("p");



        $parameterName = $queryNameGenerator->generateParameterName($property);
        $rootAlias     = $queryBuilder->getRootAliases()[0];
        $queryBuilder
            ->andWhere(
                $queryBuilder->expr()->orX(
                    $rootAlias.'.isMessageAnswered = FALSE and '.$rootAlias.'.type = :QUESTION_TYPE',
                    $rootAlias.'.isRecipientRead = FALSE and '.$rootAlias.'.type = :ANSWER_TYPE'
                )
            );
        $queryBuilder->setParameter('ANSWER_TYPE', 'ANSWER');
        $queryBuilder->setParameter('QUESTION_TYPE', 'QUESTION');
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
                'swagger' => ['description' => 'OrSimpleFilter on ' . implode(', ', $fields)],
            ];
        }
        return $description;
    }
}
