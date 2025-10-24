<?php

namespace App\Validator\Constraints;

use Symfony\Component\Validator\Constraint;

// use Doctrine\ORM\EntityManager;

/**
 * @Annotation
 */
class MessageConstraint extends Constraint
{
    public $message = 'Il y a un destinataire ou des copies que vous avez renseigné mais qui ne sont pas membre du projet';

    public function validatedBy()
    {
        return get_class($this).'Validator';
    }

    public function getTargets()
    {
        return self::CLASS_CONSTRAINT;
    }
}
