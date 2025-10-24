<?php
// src/Filter/ExtensionFilter.php
namespace App\Filter;

use ApiPlatform\Core\Bridge\Doctrine\Orm\Util\QueryNameGeneratorInterface;
use ApiPlatform\Core\Bridge\Doctrine\Orm\Extension\QueryItemExtensionInterface;
use Doctrine\ORM\QueryBuilder;
use ApiPlatform\Core\Api\FilterInterface;

final class ExtensionFilter implements QueryItemExtensionInterface, FilterInterface
{
    public function applyToItem(QueryBuilder $queryBuilder, QueryNameGeneratorInterface $queryNameGenerator, string $resourceClass, array $identifiers, ?string $operationName = null, array $context = []): void
    {
        // Vérifier si le filtre "extension" est présent dans la requête
        if (isset($context['filters']['extensionfile'])) {
            $extension = $context['filters']['extensionfile'];

            // Modifier la requête en fonction de la valeur de "extension"
            if ($extension === 'excel') {
                $queryBuilder
                    ->andWhere($queryBuilder->expr()->orX(
                        $queryBuilder->expr()->eq('o.extensionfile', ':csv_extension'),
                        $queryBuilder->expr()->like('o.extensionfile', ':xl_extension')
                    ))
                    ->setParameter('csv_extension', 'csv')
                    ->setParameter('xl_extension', 'xl%');
            } 
        }
    }

    public function getDescription(string $resourceClass): array
    {
        return [
            'extension' => [
                'property' => 'extension',
                'type' => 'string',
                'required' => false,
                'swagger' => [
                    'description' => 'Filter by extension',
                    'name' => 'extension',
                    'type' => 'string',
                ],
            ],
        ];
    }
}


?>
