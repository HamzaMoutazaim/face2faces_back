<?php
namespace App\Filter;

use ApiPlatform\Core\Bridge\Doctrine\Orm\Filter\AbstractContextAwareFilter;
use ApiPlatform\Core\Bridge\Doctrine\Orm\Util\QueryNameGeneratorInterface;
use Doctrine\ORM\QueryBuilder;
use App\Entity\UserProject;

final class UserWithMessage extends AbstractContextAwareFilter
{

    protected function filterProperty(string $property, $value, QueryBuilder $queryBuilder, QueryNameGeneratorInterface $queryNameGenerator, string $resourceClass, string $operationName = null)
    {
        if ($property != "UserWithMessage_id")
        {
            return;
        }

        $values = explode('_', $value);

        $proj   = $queryNameGenerator->generateParameterName("up2");
        $msg    = $queryNameGenerator->generateParameterName("up3");

        $alias  = $queryBuilder->getRootAliases()[0];

        $queryBuilder->innerJoin($alias.'.project', $proj);
        $queryBuilder->innerJoin($proj.'.message', $msg);
        if($values[0] == 1){
            $queryBuilder->andWhere($msg.'.author = '.$alias.'.user');
        }else{
            $queryBuilder->andWhere($msg.'.recipient = '.$alias.'.user');
        }

        if(count($values) == 2){
            $idTag  = $values[1];
            $idTag  = $this->isValidUuid($idTag) ? $idTag : null;
            $tag    = $queryNameGenerator->generateParameterName("up4");
            $queryBuilder->innerJoin($msg.'.tags', $tag);
            $queryBuilder->andWhere($tag.'.id = :TAG');
            $queryBuilder->setParameter('TAG', $idTag);
        }
    }

    // This function is only used to hook in documentation generators (supported by Swagger and Hydra)
    public function getDescription(string $resourceClass): array
    {
        if (!$this->properties) {
            return [];
        }

        $description = [];
        foreach ($this->properties as $property => $strategy) {
            $description["UserWithMessage_$property"] = [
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
