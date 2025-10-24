<?php

namespace App\EntityListener;

use Doctrine\ORM\Event\LifecycleEventArgs;
use App\Entity\Copy;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class CopyListener
{
    private $dispatcher;
    private $tokenStorage;

    public function __construct(EventDispatcherInterface $dispatcher, TokenStorageInterface $tokenStorage)
    {
        $this->dispatcher = $dispatcher;
        $this->tokenStorage = $tokenStorage;
    }

    /**
     * This will be called on newly created entities.
     */
    public function prePersist(Copy $entity, LifecycleEventArgs $args)
    {
    }

    public function postPersist(Copy $copy, LifecycleEventArgs $event)
    {

    }


    public function postUpdate(Copy $entity, LifecycleEventArgs $args)
    {
        $entity = $args->getObject();

        // S'assurer que l'entité est bien une instance de Copy
        if ($entity instanceof Copy) {
            $em = $args->getEntityManager();
            $user = $this->tokenStorage->getToken()->getUser();
            // Vérifier si isRead a été modifié
            $changeSet = $em->getUnitOfWork()->getEntityChangeSet($entity);
            if (isset($changeSet['isRead']) && $changeSet['isRead'][1] === true) {
                $read = 0;
                $userprojects = $entity->getProject()->getUserProject();
                $message = $entity->getMessage();
                /*if($message->getType() == "ANSWER"){
                    $parentItem = $message->getParentItem();
                    $item = $em->getRepository('App:Copy')->findOneBy(['user' => $user, 'message' => $parentItem]);
                    if($item && $item->getIsRead() == false){
                        $item->setIsRead(1);
                        $read += 1;
                    }
                } else if($message->getType() == "QUESTION"){
                    $answer = $message->getAnswer();
                    if($answer){
                        $item = $em->getRepository('App:Copy')->findOneBy(['user' => $user, 'message' => $answer]);
                        if($item && $item->getIsRead() == false){
                            $item->setIsRead(1);
                            $read += 1;
                        }
                    }
                } */
                foreach ($userprojects as $key => $userproject) {
                    if($userproject->getUser() && $userproject->getUser()->getId() == $user->getId()){
                        //$userproject->setFace($userproject->getFace()- ($read + 1));
                        $userproject->setFace($userproject->getFace()- 1);
                        $em->persist($userproject);
                        break;
                    }
                }
                $em->flush();
            }
        }
    }

}
