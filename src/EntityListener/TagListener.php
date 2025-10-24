<?php

namespace App\EntityListener;

use Doctrine\ORM\Event\LifecycleEventArgs;
use App\Entity\Tag;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

class TagListener
{
    

    /**
     * This will be called on newly created entities.
     */
    public function prePersist(Tag $entity, LifecycleEventArgs $args)
    {
        if ($entity instanceof Tag) {
            $entityManager = $args->getEntityManager();
            $project  = $entity->getProject();
            $libelle  = $entity->getLibelle();
            

            if (null != $project->getId()) {
                $idProject = str_replace('/api/projects/', '', $project->getId());
                $results = $entityManager->getRepository('App:Project')->findByParentItem($project);
                if($results && ($results !== "") && ($results !== [])) {
                    foreach ($results as $key => $project) {
                        $tag = new Tag();
                        $tag->setLibelle($libelle);
                        $tag->setProject($project);
                        $tag->setCompany($project->getCompany());
                        $entityManager->persist($tag);
                    }
                }
            }
        }
    }

    public function postPersist(Tag $tag, LifecycleEventArgs $event)
    {
    
    }

}
