<?php

namespace App\EntityListener;

use Doctrine\ORM\Event\LifecycleEventArgs;
use App\Entity\Drivefile;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Imagick;
use Imagine\Image\ImagineInterface;


class DrivefileListener
{
    private $dispatcher;
    private $tokenStorage;
    private $em;
    private $container;
    private $imagine;


    public function __construct(EventDispatcherInterface $dispatcher, TokenStorageInterface $tokenStorage, EntityManagerInterface $em, ContainerInterface $container, ImagineInterface $imagine)
    {
        $this->dispatcher = $dispatcher;
        $this->em = $em;
        $this->tokenStorage = $tokenStorage;
        $this->container = $container;
        $this->imagine = $imagine;

    }

    /**
     * This will be called on newly created entities.
     */
    public function prePersist(Drivefile $entity, LifecycleEventArgs $args)
    {
        if ($entity instanceof Drivefile) {
            $user = $this->tokenStorage->getToken()->getUser();
            $entity->setUser($user);
        }
    }

    public function postPersist(Drivefile $drivefile, LifecycleEventArgs $event)
    {   
        if($drivefile->getType() === 'FILE'){
            if ($drivefile->getExtension() === 'application/pdf') {
                $fileNameWithoutExtension = pathinfo($drivefile->getContentUrl(), PATHINFO_FILENAME);
                $filename = $fileNameWithoutExtension. '.jpeg';
                $drivefile->setThumbnailPath($filename);
                $em = $event->getObjectManager();
                $em->flush();

                $pdfPath = $this->container->getParameter('kernel.project_dir').'/public/media/drive/'.$drivefile->getContentUrl();
                $fileNameWithoutExtension = pathinfo($drivefile->getContentUrl(), PATHINFO_FILENAME);
                $thumbnailPath = $this->container->getParameter('kernel.project_dir').'/public/media/drive/'.$fileNameWithoutExtension. '.jpeg';
                $this->em->getRepository('App:MessageInstant')->generateThumbnailFromPDF($pdfPath, $thumbnailPath);
            } else if($drivefile->getFile() && (strpos($drivefile->getExtension(), 'image') === 0)){
                //$imagePath = "https://api.face2faces.fr/media/instant/da3991437d621ce5d8926b595abbcff6509a9380.png";
                $fileNameWithoutExtension = pathinfo($drivefile->getContentUrl(), PATHINFO_FILENAME);
                $filename = $fileNameWithoutExtension. '_thumbnail.jpeg';
                $drivefile->setThumbnailPath($filename);

                $imagePath = "https://api.face2faces.fr/media/drive/".$drivefile->getContentUrl();
                $image = $this->imagine->open($imagePath);

                // Obtenir les dimensions
                $dimensions = $image->getSize();

                // Accéder à la largeur et à la hauteur
                $width = $dimensions->getWidth();
                $height = $dimensions->getHeight();
                $drivefile->setFileWidth($width);
                $drivefile->setFileHeight($height);
                $em = $event->getObjectManager();
                $em->flush();

                $imagePath = $this->container->getParameter('kernel.project_dir') . '/public/media/drive/' . $drivefile->getContentUrl();
                $fileNameWithoutExtension = pathinfo($drivefile->getContentUrl(), PATHINFO_FILENAME);
                $thumbnailPath = $this->container->getParameter('kernel.project_dir') . '/public/media/drive/thumbnails/' . $fileNameWithoutExtension . '_thumbnail.jpeg';
                $this->em->getRepository('App:MessageInstant')->generateThumbnailFromImage($imagePath, $thumbnailPath);
            }
        }
    }
    

}
