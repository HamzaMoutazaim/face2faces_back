<?php

namespace App\EntityListener;

use Doctrine\ORM\Event\LifecycleEventArgs;
use App\Entity\MessageInstant;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Doctrine\ORM\EntityManagerInterface;
use App\Services\ProjectService;
use App\Event\MessageInstantEvent;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Imagick;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class MessageInstantListener
{
    private $dispatcher;
    private $tokenStorage;
    private $projectService;
    private $em;
    private $container;

    public function __construct(EventDispatcherInterface $dispatcher, TokenStorageInterface $tokenStorage, EntityManagerInterface $em, ProjectService $projectService, ContainerInterface $container)
    {
        $this->dispatcher = $dispatcher;
        $this->em = $em;
        $this->tokenStorage = $tokenStorage;
        $this->projectService = $projectService;
        $this->container = $container;
    }

    /**
     * This will be called on newly created entities.
     */
    public function prePersist(MessageInstant $entity, LifecycleEventArgs $args)
    {
        /*
        die("yes".$entity->getParentid());
        echo("ok".$entity->getParentid());*/
        if ($entity instanceof MessageInstant) {
            $entityManager = $args->getEntityManager();
            $user = $this->tokenStorage->getToken()->getUser();
            $userprojects = $entity->getProject()->getUserProject();
            $entity->setCompany($user->getCompany());
            $entity->setAuthor($user);
            $number = $this->em->getRepository('App:MessageInstant')->getNextCompteur($entity->getProject()->getId());
            if($entity->getParentid()){
                $parent = $this->em->getRepository('App:MessageInstant')->find($entity->getParentid());
                $entity->setParentItem($parent);
            }
            $entity->setNumber($number);
            $files = $entity->getFilegeneric();
            /*
            if(!($entity->getIsDrive())){
                $this->projectService->updateMotionProjectInstant($entity->getProject(), $entity->getText());
            }
            */
            $fileSize = 0;
            foreach ($files as $key => $file) {
                $file->setUser($entity->getAuthor());
                $fileSize = $fileSize + $file->getSize();
                /*
                if ($file->getFile() && $file->getFile()->getClientOriginalExtension() === 'pdf') {
                    //$pdfPath = $file->getFile()->getRealPath();
                    //$thumbnailPath = $file->getContentUrl() . '.jpg';
                    $pdfPath = $this->container->getParameter('kernel.project_dir').'/public/media/instant/2286fdcd7e9603de0ba11da0358cd81c8c137863.pdf';
                    $thumbnailPath = pathinfo("2286fdcd7e9603de0ba11da0358cd81c8c137863.pdf", PATHINFO_FILENAME);
                    $thumbnailPath = $this->container->getParameter('kernel.project_dir').'/public/media/instant/'. $thumbnailPath . '.jpg';
                    //$thumbnailPath = $this->getParameter('media_instant')['upload_destination'] . '/' . $thumbnailPath . '.jpg';
                    //var_dump($pdfPath, $thumbnailPath);
                    try {
                        $imagick = new \Imagick($pdfPath . '[0]'); // [0] pour récupérer la première page
                        $imagick->setImageFormat('jpg');
                        $imagick->writeImage($thumbnailPath);
                    } catch (\Exception $e) {
                        // Gérer les erreurs Imagick ici
                        echo 'Erreur Imagick : ' . $e->getMessage();
                    }
        
                    $file->setThumbnailPath($thumbnailPath);
                }*/
            }
            $this->updateStorageUsage($entityManager, $user->getCompany(), $fileSize);

            foreach ($userprojects as $key => $userproject) {
                if($userproject->getUser()){
                    if($userproject->getUser()->getId() != $user->getId()){
                        $userproject->setNumber($userproject->getNumber()+1);
                    }
                    $userproject->setLastinstant(new \DateTime('now'));
                    $userproject->setLastmsg(new \DateTime('now'));
                    if($entity->getText() == ""){
                        $userproject->setLasttext("Documents");
                    } else $userproject->setLasttext($entity->getText());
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
        $storageFree = $companyStorage->getTotalStorage() - $newStorageUsed;
        /*if($paiementAllow && $company !== null && !$company->getHasPaid() && ($companyStorage->getStorageFree() == 0 || $fileSize > $companyStorage->getStorageFree())){
            throw new HttpException(403, 'Vous avez dépassé la taille limite de 200 Mo.');
        }*/
        if($paiementAllow && $company !== null /*&& !$company->getHasPaid()*/ && ($companyStorage->getStorageFree() == 0 || $fileSize > $companyStorage->getStorageFree())){
            throw new HttpException(403, json_encode([
                'message' => 'Vous avez dépassé la taille limite.',
                'subscriptionPack' => $company->getSubscriptionPack()  // Ajoute le pack d'abonnement
            ])); 
        } 

        // Mettre à jour les valeurs dans user_storage
        $companyStorage->setStorageUsed($newStorageUsed);
        $companyStorage->setStorageFree($storageFree);
        $companyStorage->setDateModified(new \DateTime());

        // Sauvegarder les changements dans la base de données
        $entityManager->flush();
    }

    public function postPersist(MessageInstant $message, LifecycleEventArgs $event)
    {
        $number = $this->em->getRepository('App:MessageInstant')->getNextCompteur($message->getProject()->getId());
        $message->setNumber($number);
        
        $files = $message->getFilegeneric();
        foreach ($files as $key => $file) {
            $file->setUser($message->getAuthor());
            if ($file->getFile() && $file->getExtension() === 'application/pdf') {
                $pdfPath = $this->container->getParameter('kernel.project_dir').'/public/media/instant/'.$file->getContentUrl();
                $fileNameWithoutExtension = pathinfo($file->getContentUrl(), PATHINFO_FILENAME);
                $thumbnailPath = $this->container->getParameter('kernel.project_dir').'/public/media/instant/'.$fileNameWithoutExtension. '.jpeg';
                $this->em->getRepository('App:MessageInstant')->generateThumbnailFromPDF($pdfPath, $thumbnailPath);
            } else if ($file->getFile() && (strpos($file->getExtension(), 'image') === 0)) {
                $imagePath = $this->container->getParameter('kernel.project_dir') . '/public/media/instant/' . $file->getContentUrl();
                $fileNameWithoutExtension = pathinfo($file->getContentUrl(), PATHINFO_FILENAME);
                $thumbnailPath = $this->container->getParameter('kernel.project_dir') . '/public/media/instant/thumbnails/' . $fileNameWithoutExtension . '_thumbnail.jpeg';
                
                // Replace the following line with your actual function to generate thumbnails from images
                $this->em->getRepository('App:MessageInstant')->generateThumbnailFromImage($imagePath, $thumbnailPath);
            }
        }
        $this->dispatcher->dispatch(MessageInstantEvent::NAME, new MessageInstantEvent($message));
    }
    

}
