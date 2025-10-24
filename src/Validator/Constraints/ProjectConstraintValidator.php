<?php

namespace App\Validator\Constraints;

use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use App\Entity\Project;
use Doctrine\ORM\EntityManagerInterface;

class ProjectConstraintValidator extends ConstraintValidator
{

    private $em;

    public function __construct(EntityManagerInterface $em)
    {
        $this->em = $em;
    }


    public function validate($project, Constraint $constraint)
    {
        //Dedoublonnage
        $listUsers = $project->getUserProject();
        if($listUsers) $this->cleanOldUser($project, $listUsers);
        return true;
    }


    private function cleanOldUser($project, $listUsers)
    {

        foreach ($listUsers as $value) {
            // Supprimer l'utilisateur s'il est déjà invité dans le projet
            // Si son identifiant n'est pas renseigné
            if($value->getId() == NULL){

                if($value->getEmail() != NULL)
                    $item = $this->em->getRepository('App:UserProject')->findOneBy(['email' => $value->getEmail(), 'project' => $value->getProject()]);
                else
                    $item = $this->em->getRepository('App:UserProject')->findOneBy(['user' => $value->getUser(), 'project' => $value->getProject()]);

                if($item){
                    $project->removeUserProject($value);
                }
            }
        }
         return true;
    }

}

