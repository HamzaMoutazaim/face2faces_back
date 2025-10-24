<?php
namespace App\Filter;
//require_once '/mnt/newDisk/www/prod/api/vendor/string/string-7.2/UnicodeString.php';

use ApiPlatform\Core\Bridge\Doctrine\Orm\Filter\AbstractContextAwareFilter;
use ApiPlatform\Core\Bridge\Doctrine\Orm\Util\QueryNameGeneratorInterface;
use Doctrine\ORM\QueryBuilder;

// Utiliser le namespace correct pour la classe UnicodeString
//use Symfony\Component\String\UnicodeString;



final class CustomSearchFilter extends AbstractContextAwareFilter
{
    private const FILTER_KEY = 'searchproject'; // Le nom du paramètre de filtre dans l'URL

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
        if ($property != "searchproject")
        {
            return;
        }

        // Initialiser l'alias de la table pour faciliter la construction de la requête
        $alias = $queryBuilder->getRootAliases()[0];
        $parameterName = $queryNameGenerator->generateParameterName($property);

        $queryBuilder
            ->leftJoin($alias . '.privateuser', 'pu') // Jointure avec privateuser
            ->leftJoin($alias . '.creator', 'c') // Jointure avec creator
            ->andWhere(
                $queryBuilder->expr()->orX(
                    // Si privateuser est null, recherche uniquement par libelle
                    $queryBuilder->expr()->like('LOWER(' . $alias . '.libelleminus)', ':' . $parameterName),
                    // Sinon, recherche par privateuser.fullName ou creator.fullName
                    $queryBuilder->expr()->andX(
                        $queryBuilder->expr()->isNotNull('pu.fullName'), // Condition: privateuser n'est pas null
                        $queryBuilder->expr()->like('LOWER(pu.fullnameminus)', ':' . $parameterName) // Recherche sur fullName de privateuser
                    ),
                    $queryBuilder->expr()->andX(
                        $queryBuilder->expr()->isNotNull('pu.fullName'), // Condition: privateuser est null
                        $queryBuilder->expr()->like('LOWER(c.fullnameminus)', ':' . $parameterName) // Recherche sur fullName de creator
                    )
                )
            )
            /*->andWhere(
                $queryBuilder->expr()->orX(
                    $queryBuilder->expr()->like('LOWER(' . $alias . '.libelle)', ':' . $parameterName), // Recherche sur le libelle
                    $queryBuilder->expr()->like('LOWER(pu.fullName)', ':' . $parameterName), // Recherche sur le nom du privateuser
                    $queryBuilder->expr()->like('LOWER(c.fullName)', ':' . $parameterName) // Recherche sur le nom du creator
                )
            )*/
            ->setParameter($parameterName, '%' . $this->enleverAccents(strtolower($value)) . '%');
            // ->setParameter($parameterName, '%' . $this->normalizeString($value) . '%');
    }

    public function normalizeString(string $input): string
    {
        // Utilisation de la bibliothèque UnicodeString de Symfony pour supprimer les accents
        /*$unicodeString = new UnicodeString($input);
        return $unicodeString->ascii()->toString(); // Suppression des accents
        */
        $normalizedString = iconv('UTF-8', 'ASCII//TRANSLIT', $input);
        return $normalizedString;
    }

    function enleverAccents($str) {
        $translittération = array(
            'á' => 'a', 'à' => 'a', 'ã' => 'a', 'ä' => 'a', 'â' => 'a', 'å' => 'a', 
            'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 
            'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i', 
            'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'ö' => 'o', 'õ' => 'o', 
            'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
            'ç' => 'c', 'ñ' => 'n', 'ý' => 'y', 'ÿ' => 'y', 
            'Á' => 'A', 'À' => 'A', 'Ã' => 'A', 'Ä' => 'A', 'Â' => 'A', 'Å' => 'A', 
            'É' => 'E', 'È' => 'E', 'Ê' => 'E', 'Ë' => 'E', 
            'Í' => 'I', 'Ì' => 'I', 'Î' => 'I', 'Ï' => 'I', 
            'Ó' => 'O', 'Ò' => 'O', 'Ô' => 'O', 'Ö' => 'O', 'Õ' => 'O', 
            'Ú' => 'U', 'Ù' => 'U', 'Û' => 'U', 'Ü' => 'U',
            'Ç' => 'C', 'Ñ' => 'N', 'Ý' => 'Y'
        );
        return strtr($str, $translittération);
    }

    /**
     * Déclare les filtres pour chaque propriété recherchée via API Platform.
     * 
     * @param string $resourceClass
     * 
     * @return array
     */
    public function getDescription(string $resourceClass): array
    {
        // Le filtre 'search' sera disponible pour rechercher par libelle ou prénom de l'utilisateur
        return [
            self::FILTER_KEY => [
                'property' => 'libelle',
                'type' => 'string',
                'required' => false,
                'swagger' => [
                    'description' => 'Filtre par libelle ou prénom de l\'utilisateur associé au projet one2one.',
                ],
            ],
        ];
    }
}
