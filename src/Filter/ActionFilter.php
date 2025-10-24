<?php
namespace App\Filter;
use ApiPlatform\Core\Bridge\Doctrine\Orm\Filter\AbstractContextAwareFilter;
use ApiPlatform\Core\Bridge\Doctrine\Orm\Util\QueryNameGeneratorInterface;
use App\Entity\Message;
use Doctrine\Common\Persistence\ManagerRegistry;
use Doctrine\ORM\QueryBuilder;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Csrf\TokenStorage\TokenStorageInterface;
use Symfony\Component\Serializer\NameConverter\NameConverterInterface;

final class ActionFilter extends AbstractContextAwareFilter
{
    private const FILTER_KEY = 'filter';
    private $tokenStorage;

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

        $rootAlias     = $queryBuilder->getRootAliases()[0];
        $idUser = null;
        $type = null;
        if($value){
            $values = explode('_', $value);
            if(count($values) == 2){
                if(array_key_exists(0, $values)) $type = $values[0];
                if(array_key_exists(1, $values)) $idUser = $values[1];
            }else{
                $type = $value;
            }
        }
        if($type == 'true'){
            $queryBuilder
                ->andWhere(
                    $queryBuilder->expr()->orX(
                        $rootAlias.'.type = :QUESTION_TYPE and '.$rootAlias.'.isRecipientRead = false',
                        '('.$rootAlias.'.type = :COMMENT_TYPE or '.$rootAlias.'.type = :ANSWER_TYPE) and '.$rootAlias.'.actionStatus = :STATUS'
                    )
                );
            $queryBuilder->setParameter('STATUS', Message::STATUS_WAITING);
            $queryBuilder->setParameter('COMMENT_TYPE', Message::TYPE_COMMENT);
            $queryBuilder->setParameter('ANSWER_TYPE', Message::TYPE_ANSWER);
            $queryBuilder->setParameter('QUESTION_TYPE', Message::TYPE_QESTION);

        }else if($type == 'recv'){
            $queryBuilder
                ->andWhere(
                    $queryBuilder->expr()->orX(
                        $rootAlias.'.type = :QUESTION_TYPE and '.$rootAlias.'.recipient = :USER and '.$rootAlias.'.isRecipientRead = false and '.$queryBuilder->expr()->in($rootAlias.'.actionStatus', [Message::STATUS_WAITING, Message::STATUS_REFUSED, Message::STATUS_DONE]),
                        $rootAlias.'.type = :QUESTION_TYPE and '.$rootAlias.'.author = :USER and '.$rootAlias.'.actionStatus = :STATUS_AUTHOR'
                    )
                );
            $queryBuilder->setParameter('STATUS_AUTHOR', 'TO_VALIDATE');
            $queryBuilder->setParameter('QUESTION_TYPE', Message::TYPE_QESTION);
            $queryBuilder->setParameter('USER', $idUser);
        }else if($type == 'send'){
            $queryBuilder
                ->andWhere(
                    $queryBuilder->expr()->orX(
                        $rootAlias.'.type = :QUESTION_TYPE and '.$rootAlias.'.author = :USER and '.$queryBuilder->expr()->in($rootAlias.'.actionStatus', [Message::STATUS_WAITING, Message::STATUS_REFUSED]),
                        $rootAlias.'.type = :QUESTION_TYPE and '.$rootAlias.'.recipient = :USER and '.$queryBuilder->expr()->in($rootAlias.'.actionStatus', [Message::STATUS_TOVALIDATE])
                    )
                );
            $queryBuilder->setParameter('QUESTION_TYPE', Message::TYPE_QESTION);
            $queryBuilder->setParameter('USER', $idUser);

        }else if($type == 'copy' || strlen($type) > 9){
            $queryBuilder
                ->andWhere(
                    $queryBuilder->expr()->orX(
                        $rootAlias.'.type = :QUESTION_TYPE or '.$rootAlias.'.type = :ANSWER_TYPE',
                            $rootAlias.'.type = :COMMENT_TYPE and '.$rootAlias.'.isProposal = true and IDENTITY('.$rootAlias.'.author) != :USERINCOPY and IDENTITY('.$rootAlias.'.recipient) != :USERINCOPY'
                    )
                );
            $queryBuilder->setParameter('USERINCOPY', $idUser);
            $queryBuilder->setParameter('COMMENT_TYPE', Message::TYPE_COMMENT);
            $queryBuilder->setParameter('ANSWER_TYPE', Message::TYPE_ANSWER);
            $queryBuilder->setParameter('QUESTION_TYPE', Message::TYPE_QESTION);
        }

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
