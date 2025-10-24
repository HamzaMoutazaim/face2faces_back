<?php

namespace App\EntityListener;

use Doctrine\ORM\Event\LifecycleEventArgs;
use App\Entity\Tag;
use App\Entity\Message;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use App\Event\MessageReceivedEvent;
use App\Event\MessageAnsweredEvent;
use App\Event\MessageCommentedEvent;
use App\Services\FilegenericService;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\DependencyInjection\ContainerInterface;

class MessageListener
{
    private $dispatcher;
    private $tokenStorage;
    private $filegeneric;
    private $container;

    public function __construct(EventDispatcherInterface $dispatcher, TokenStorageInterface $tokenStorage, FilegenericService $filegeneric, ContainerInterface $container)
    {
        $this->dispatcher = $dispatcher;
        $this->tokenStorage = $tokenStorage;
        $this->filegeneric = $filegeneric;
        $this->container = $container;
    }

    /**
     * This will be called on newly created entities.
     */
    public function prePersist(Message $entity, LifecycleEventArgs $args)
    {
        if ($entity instanceof Message) {
            $entityManager = $args->getEntityManager();
            $user = $this->tokenStorage->getToken()->getUser();
            $userprojects = $entity->getProject()->getUserProject();
            $tags  = $entity->getTags();
            $type = $entity->getType();
            if($type == 'COMMENT') {
                $idRecipient  = $entity->getParentItem()->getRecipient()->getId();
                $idAuthor  = $entity->getParentItem()->getAuthor()->getId();
                $userprojects = $entity->getParentItem()->getProject()->getUserProject();
                $copies = $entity->getParentItem()->getCopy();
            } else {
                $copies = $entity->getCopy();
                $idRecipient  = $entity->getRecipient()->getId();
            }
            
            $files = $entity->getFilegeneric();
            if($type == 'COMMENT') {
                foreach ($userprojects as $key => $userproject) {  
                    if($userproject->getUser()){
                        if(($userproject->getUser()->getId() == $idRecipient) || ($userproject->getUser()->getId() == $idAuthor) )  {
                            $userproject->setLastface(new \DateTime('now'));
                            $userproject->setLastmsg(new \DateTime('now'));
                            $userproject->setLasttext($entity->getText());
                            if($userproject->getUser()->getId() !== $user->getId()){
                                $userproject->setFace($userproject->getFace()+1);
                            }

                        }
                        if($copies) {
                            foreach ($copies as $key => $copy) {
                                    $idCopy = $copy->getUser()->getId();
                                    if ($idCopy == $userproject->getUser()->getId()) {
                                            $userproject->setLastface(new \DateTime('now'));
                                            $userproject->setLastmsg(new \DateTime('now'));
                                            $userproject->setLasttext($entity->getText());
                                            if($userproject->getUser()->getId() !== $user->getId()){
                                                $userproject->setFace($userproject->getFace()+1);
                                            }
                                    }
                            }
                        }
                    }
                }
            } else if($type == 'QUESTION') {
                foreach ($userprojects as $key => $userproject) {
                    if($userproject->getUser() && ($userproject->getUser()->getId() == $idRecipient || $userproject->getUser()->getId() == $user->getId()) ) {
                        //$userproject->setFace($userproject->getFace()+1);
                        $userproject->setNotanswered($userproject->getNotanswered()+1);
                        $userproject->setLastface(new \DateTime('now'));
                        $userproject->setLastmsg(new \DateTime('now'));
                        $userproject->setLasttext($entity->getText());
                        if($userproject->getUser()->getId() !== $user->getId()){
                            $userproject->setFace($userproject->getFace()+1);
                        }
                    }
                    if($copies && $userproject->getUser()) {
                        foreach ($copies as $key => $copy) {
                                $idCopy = $copy->getUser()->getId();
                                if ($idCopy == $userproject->getUser()->getId()) {
                                        $userproject->setLastface(new \DateTime('now'));
                                        $userproject->setLastmsg(new \DateTime('now'));
                                        $userproject->setFace($userproject->getFace()+1);
                                        $userproject->setLasttext($entity->getText());
                                }
                        }
                    }
                }
            } else if($type == 'ANSWER') {
                foreach ($userprojects as $key => $userproject) {
                    if($userproject->getUser() && ($userproject->getUser()->getId() == $idRecipient) ) {
                        $userproject->setLastface(new \DateTime('now'));
                        $userproject->setLastmsg(new \DateTime('now'));
                        $userproject->setLasttext($entity->getText());
                        $userproject->setFace($userproject->getFace()+1);
                        if($userproject->getNotanswered() > 0) $userproject->setNotanswered($userproject->getNotanswered()-1);
                    }
                    if($userproject->getUser() && ($userproject->getUser()->getId() == $user->getId()) ) {
                        $userproject->setLastface(new \DateTime('now'));
                        $userproject->setLastmsg(new \DateTime('now'));
                        $userproject->setLasttext($entity->getText());
                        $userproject->setFace($userproject->getFace()-1);
                        if($userproject->getNotanswered() > 0) $userproject->setNotanswered($userproject->getNotanswered()-1);
                    } 
                    if($copies && $userproject->getUser()) {
                        foreach ($copies as $key => $copy) {
                                $idCopy = $copy->getUser()->getId();
                                if ($idCopy == $userproject->getUser()->getId()) {
                                        $userproject->setLastface(new \DateTime('now'));
                                        $userproject->setLastmsg(new \DateTime('now'));
                                        $userproject->setFace($userproject->getFace()+1);
                                        $userproject->setLasttext($entity->getText());
                                }
                        }
                    }
                }
            }
            $fileSize = 0;
            foreach ($files as $key => $file) {
                $file->setUser($entity->getAuthor());
                $fileSize = $fileSize + $file->getSize();
            }
            $this->updateStorageUsage($entityManager, $user->getCompany(), $fileSize);

            foreach ($tags as $key => $tag) {
                if (null != $tag->getTagId()) {
                    $idTag = str_replace('/api/tags/', '', $tag->getTagId());
                    $results = $entityManager->getRepository('App:Tag')->findOneBy(['id' => $idTag]);
                    $results->setTagId(null);
                    $results->setUpdatedAt(new \DateTime('now'));
                } else {
                    $results = $entityManager->getRepository('App:Tag')->findTagByProjectLibelle($entity->getProject()->getId(), $tag->getLibelle());
                }
                if ($results) {
                    $tags[$key] = $results;
                } else {
                    $tags[$key]->setIsPrivate($entity->getIsPrivate());
                    $tags[$key]->setProject($entity->getProject());
                }
            }
        }
    }

    public function updateStorageUsage($entityManager, $company, $fileSize)
    {
        // Récupérer l'enregistrement de l'utilisateur dans user_storage
        $companyId  = $company->getId();
        $paiementAllow = $this->container->getParameter('paiement_allow');
        $companyStorage = $entityManager->getRepository('App:CompanyStorage')->findOneBy(['company' => $companyId]);
        $now = new \DateTime();
        if ($paiementAllow && $company !== null && $company->getHasPaid() && ($company->getSubscriptionEndDate() < $now)) {
            throw new HttpException(402, json_encode([
                'message' => 'Votre abonnement a expiré. Veuillez renouveler votre paiement.',
                'subscriptionPack' => $company->getSubscriptionPack()  // Ajoute le pack d'abonnement
            ]));
        }
        if (!$companyStorage) {
            //die("size ".$fileSize);
            // Si aucun enregistrement n'est trouvé pour cet utilisateur, en créer un avec les valeurs par défaut
            /*$companyStorage = new CompanyStorage();
            $companyStorage->setUserId($userId);
            $companyStorage->setStorageUsed(0);
            $companyStorage->setStorageFree(3 * 1024 * 1024 * 1024); // 3 Go de stockage par défaut
            $companyStorage->setTotalStorage(3 * 1024 * 1024 * 1024); // 3 Go de stockage total
            $companyStorage->setDateCreated(new \DateTime());
            $companyStorage->setDateModified(new \DateTime());

            $this->em->persist($companyStorage);*/
        }

        // Mettre à jour le stockage utilisé
        $newStorageUsed = $companyStorage->getStorageUsed() + $fileSize;

        // Calculer l'espace libre
        $storageFree = $companyStorage->getTotalStorage() - $newStorageUsed;
        if($paiementAllow && $company !== null /*&& !$company->getHasPaid()*/ && ($companyStorage->getStorageFree() == 0 || $fileSize > $companyStorage->getStorageFree())){
            throw new HttpException(403, json_encode([
                'message' => 'Vous avez dépassé la taille limite.',
                'subscriptionPack' => $company->getSubscriptionPack()  // Ajoute le pack d'abonnement
            ])); 
        } /*else if($paiementAllow && $company !== null && $company->getHasPaid() && ($companyStorage->getStorageFree() == 0 || $fileSize > $companyStorage->getStorageFree())){
            throw new HttpException(403, json_encode([
                'message' => 'Vous avez dépassé la taille limite de 200 Mo.',
                'subscriptionPack' => $company->getSubscriptionPack()  // Ajoute le pack d'abonnement
            ])); 
        }*/

        // Mettre à jour les valeurs dans user_storage
        $companyStorage->setStorageUsed($newStorageUsed);
        $companyStorage->setStorageFree($storageFree);
        $companyStorage->setDateModified(new \DateTime());

        // Sauvegarder les changements dans la base de données
        $entityManager->flush();
    }


    public function postPersist(Message $message, LifecycleEventArgs $event)
    {
        switch ($message->getType()) {
            case Message::TYPE_QESTION:
                $this->dispatcher->dispatch(MessageReceivedEvent::NAME, new MessageReceivedEvent($message));
                break;
            case Message::TYPE_ANSWER:
                $this->dispatcher->dispatch(MessageAnsweredEvent::NAME, new MessageAnsweredEvent($message));
                break;
            case Message::TYPE_COMMENT:
                $this->dispatcher->dispatch(MessageCommentedEvent::NAME, new MessageCommentedEvent($message));
                break;
        }
    }


    public function postUpdate(Message $entity, LifecycleEventArgs $args)
    {
        $entity = $args->getObject();

        // S'assurer que l'entité est bien une instance de Message
        if ($entity instanceof Message && $this->tokenStorage->getToken()) {
            $em = $args->getEntityManager();
            $user = $this->tokenStorage->getToken()->getUser();
            // Vérifier si isRead a été modifié
            $changeSet = $em->getUnitOfWork()->getEntityChangeSet($entity);
            if (isset($changeSet['isRecipientRead']) && $changeSet['isRecipientRead'][1] === true &&  $entity->getType() === 'ANSWER') {
                $userprojects = $entity->getProject()->getUserProject();
                foreach ($userprojects as $key => $userproject) {
                    if($userproject->getUser() && $userproject->getUser()->getId() == $user->getId()){
                        $userproject->setFace($userproject->getFace()-1);
                        $em->persist($userproject);
                        break;
                    }
                }
                $em->flush();
            }
        }
    }

}
