<?php 
namespace App\Filter;

use ApiPlatform\Core\Bridge\Doctrine\Orm\Filter\AbstractFilter;
use ApiPlatform\Core\Bridge\Doctrine\Orm\Util\QueryNameGeneratorInterface;
use Doctrine\ORM\QueryBuilder;

final class CustomPaginationFilter extends AbstractFilter
{
    public function apply(QueryBuilder $queryBuilder, QueryNameGeneratorInterface $queryNameGenerator, string $resourceClass, string $operationName = null): void
    {
        $request = $this->requestStack->getCurrentRequest();

        $limit = $request->query->getInt('limit', 0);
        $offset = $request->query->getInt('offset', 0);

        if ($limit > 0 && $offset >= 0) {
            $queryBuilder->setMaxResults($limit);
            $queryBuilder->setFirstResult($offset);
        } else {
            // Fallback to traditional pagination
            parent::apply($queryBuilder, $queryNameGenerator, $resourceClass, $operationName);
        }
    }

    protected function filterProperty(string $property, $value, QueryBuilder $queryBuilder, QueryNameGeneratorInterface $queryNameGenerator, string $resourceClass, string $operationName = null)
    {
        // Cette méthode est requise par la classe parente AbstractFilter,
        // mais elle n'est pas utilisée dans notre cas car nous appliquons le filtre au niveau de la collection d'entités.
        // Vous pouvez laisser le corps de cette méthode vide.
    }

    public function getDescription(string $resourceClass): array
    {
        // You can define your filter documentation here
        return [
            'limit' => [
                'property' => 'limit',
                'type' => 'integer',
                'required' => false,
                'swagger' => [
                    'description' => 'Number of items to return.',
                    'name' => 'Limit',
                    'type' => 'integer',
                ],
            ],
            'offset' => [
                'property' => 'offset',
                'type' => 'integer',
                'required' => false,
                'swagger' => [
                    'description' => 'Offset from which to start returning items.',
                    'name' => 'Offset',
                    'type' => 'integer',
                ],
            ],
        ];
    }
}
