<?php

namespace App\Filter;

use App\Annotation\UserAware;
use Doctrine\ORM\Mapping\ClassMetaData;
use Doctrine\ORM\Query\Filter\SQLFilter;
use Doctrine\Common\Annotations\Reader;

final class UserFilter extends SQLFilter
{
    private $reader;

    // public function addFilterConstraint(ClassMetadata $targetEntity, string $targetTableAlias): string
    public function addFilterConstraint(ClassMetadata $targetEntity, $targetTableAlias)
    {
        if (null === $this->reader) {
            throw new \RuntimeException(sprintf('An annotation reader must be provided. Be sure to call "%s::setAnnotationReader()".', __CLASS__));
        }

        $userAware = $this->reader->getClassAnnotation($targetEntity->getReflectionClass(), UserAware::class);
        if (!$userAware) {
            return '';
        }

        $fieldName   = $userAware->userFieldName;
        $includeNull = $userAware->includeNull;
        try {
            $userId = $this->getParameter('id');
        } catch (\InvalidArgumentException $e) {
            return '';
        }

        if (empty($fieldName) || empty($userId)) {
            return '';
        }


        $res = null;

        if($includeNull){
            $res = sprintf('%s.%s = %s OR %s.%s IS NULL', $targetTableAlias, $fieldName, $userId, $targetTableAlias, $fieldName);
        }else{
            $res = sprintf('%s.%s = %s', $targetTableAlias, $fieldName, $userId);
        }

        return $res;
    }

    public function setAnnotationReader(Reader $reader): void
    {
        $this->reader = $reader;
    }
}
