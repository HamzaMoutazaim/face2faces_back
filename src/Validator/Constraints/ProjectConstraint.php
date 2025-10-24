<?php

namespace App\Validator\Constraints;

use Symfony\Component\Validator\Constraint;

// use Doctrine\ORM\EntityManager;

/**
 * @Annotation
 */
class ProjectConstraint extends Constraint
{
    public $message = 'Erreur lors de la validation des utilisateurs du projet';

    public function validatedBy()
    {
        return get_class($this).'Validator';
    }

    public function getTargets()
    {
        return self::CLASS_CONSTRAINT;
    }
}
