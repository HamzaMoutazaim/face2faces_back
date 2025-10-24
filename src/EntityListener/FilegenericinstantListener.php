<?php

namespace App\EntityListener;

use Doctrine\ORM\Event\LifecycleEventArgs;
use App\Entity\Filegenericinstant;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Doctrine\ORM\EntityManagerInterface;
use App\Services\ProjectService;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Imagick;
use Imagine\Image\ImagineInterface;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\RequestOptions;
use FFMpeg\FFMpeg;
//use FFMpeg\Format\Audio\MP3;
use FFMpeg\FFProbe;
//use FFMpeg\Exception\RuntimeException;
//use getID3;
//use getid3_lib;
// TO DO j'ai pas import" ffprobe hier


class FilegenericinstantListener
{
    private $dispatcher;
    private $tokenStorage;
    private $projectService;
    private $em;
    private $container;
    private $imagine;


    public function __construct(EventDispatcherInterface $dispatcher, TokenStorageInterface $tokenStorage, EntityManagerInterface $em, ProjectService $projectService, ContainerInterface $container, ImagineInterface $imagine, GuzzleClient $guzzleClient)
    {
        $this->dispatcher = $dispatcher;
        $this->em = $em;
        $this->tokenStorage = $tokenStorage;
        $this->projectService = $projectService;
        $this->container = $container;
        $this->imagine = $imagine;
        $this->guzzleClient = $guzzleClient;

    }

    /**
     * This will be called on newly created entities.
     */
    public function prePersist(Filegenericinstant $entity, LifecycleEventArgs $args)
    {
    }

    public function postPersist(Filegenericinstant $fileinstant, LifecycleEventArgs $event)
    {   
            if ($fileinstant->getExtension() === 'application/pdf') {
                $fileNameWithoutExtension = pathinfo($fileinstant->getContentUrl(), PATHINFO_FILENAME);
                $filename = $fileNameWithoutExtension. '.jpeg';
                $fileinstant->setThumbnailPath($filename);
                $em = $event->getObjectManager();
                $em->flush();
            } else if($fileinstant->getExtension() === 'image/png' || $fileinstant->getExtension() === 'image/jpg' || $fileinstant->getExtension() === 'image/jpeg'){
                //$imagePath = "https://api.face2faces.fr/media/instant/da3991437d621ce5d8926b595abbcff6509a9380.png";
                $fileNameWithoutExtension = pathinfo($fileinstant->getContentUrl(), PATHINFO_FILENAME);
                $filename = $fileNameWithoutExtension. '_thumbnail.jpeg';
                $fileinstant->setThumbnailPath($filename);

                $imagePath = "https://api.face2faces.fr/media/instant/".$fileinstant->getContentUrl();
                
                try {
                    
                    $tempImagePath = tempnam(sys_get_temp_dir(), 'img');
                    $this->guzzleClient->request('GET', $imagePath, ['sink' => $tempImagePath]);
                    
                    // Obtenir les dimensions de l'image téléchargée
                    list($width, $height) = getimagesize($tempImagePath);
                    //echo '222 '.$width.' - '.$height;

                    $fileinstant->setFileWidth($width);
                    $fileinstant->setFileHeight($height);
                    
                    unlink($tempImagePath);
                } catch (\GuzzleHttp\Exception\RequestException $e) {
                    // Gérer les erreurs d'exécution de la bibliothèque Imagine
                    // Afficher un message d'erreur ou effectuer une action de récupération
                    echo 'Erreur lors de la requête HTTP : ' . $e->getMessage();
                } catch (\Exception $e) {
                    // Gérer d'autres exceptions qui pourraient survenir
                    echo 'Une erreur s\'est produite : ' . $e->getMessage();
                }
                $em = $event->getObjectManager();
                $em->flush();

            } else if ($fileinstant->getExtension() === 'video/webm') {
                // Récupérer l'URL du fichier téléchargé
                $fileUrl = $fileinstant->getContentUrl(); 
                $filePath = "https://api.face2faces.fr/media/instant/".$fileinstant->getContentUrl();
                //$filePath = '/path/to/your/media/folder/' . $fileUrl;
    
                // Utiliser FFmpeg pour convertir le fichier WebM en MP3
                try {
                    //$ffmpeg = FFMpeg::create();  // Crée une instance FFmpeg
                    $ffmpeg = FFMpeg::create([
                        'ffmpeg.binaries' => '/usr/bin/ffmpeg',  // Chemin vers ffmpeg
                        'ffprobe.binaries' => '/usr/bin/ffprobe',  // Chemin vers ffprobe
                        'timeout' => 3600,  // Temps d'attente maximum (en secondes)
                        'ffmpeg.threads' => 12,  // Nombre de threads pour FFmpeg
                    ]);
    
                    // Ouvre le fichier .webm
                    $audio = $ffmpeg->open($filePath);
    
                    // Spécifie le format MP3 pour la conversion
                    //$format = new MP3();
                    $format = new \FFMpeg\Format\Audio\Mp3();
    
                    // Sauvegarde le fichier converti en MP3
                    $mp3FilePath = '/mnt/newDisk/www/prod/api/public/media/instant/' . pathinfo($fileUrl, PATHINFO_FILENAME) . '.mp3';
                    $audio->save($format, $mp3FilePath);
    
                    // Met à jour l'entité avec le chemin du fichier MP3
                    //$fileinstant->setContentUrl($mp3FilePath);
                    $fileinstant->setExtension('audio/mp3');  // Met à jour l'extension à MP3
    
                    // Enregistrer les changements dans la base de données
                    $em = $event->getObjectManager();
                    $em->flush();
                } catch (\Exception $e) {
                    // Gérer les erreurs
                    echo 'Erreur lors de la conversion en MP3 : ' . $e->getMessage();
                }
            } else if ($fileinstant->getExtension() === 'audio/x-m4a' || $fileinstant->getExtensionfile() == 'm4a') {
                $fileinstant->setExtension('audio/mp3'); 
            }
            /*else if ($fileinstant->getExtension() === 'video/mp4' || $fileinstant->getExtension() === 'video/avi' || $fileinstant->getExtension() === 'video/mov') {
        
                $videoPath = "https://api.face2faces.fr/media/instant/".$fileinstant->getContentUrl();
                
                $ffmpeg = FFMpeg::create();

                // Ouvrir la vidéo
                $video = $ffmpeg->open($videoPath);

                // Obtenir les dimensions de la vidéo
                $videoStream = $video->getStreams()->first();
                $width = $videoStream->getDimensions()->getWidth();
                $height = $videoStream->getDimensions()->getHeight();
                die('Width: ' . $width . ', Height: ' . $height);
                
                $filePath = $videoPath;

                // Initialisation de getID3
                $getID3 = new getID3();

                // Analyser le fichier vidéo
                $fileInfo = $getID3->analyze($filePath);

                // Récupérer la résolution
                if (isset($fileInfo['video']['resolution_x']) && isset($fileInfo['video']['resolution_y'])) {
                    $width = $fileInfo['video']['resolution_x'];
                    $height = $fileInfo['video']['resolution_y'];
                    
                    // Utilisez $width et $height comme nécessaire
                    echo "Width: $width, Height: $height";
                } else {
                    echo "Impossible de récupérer les dimensions de la vidéo.";
                }
                */
                /*
                try {
                    $tempVideoPath = tempnam(sys_get_temp_dir(), 'vid');
                    $this->guzzleClient->request('GET', $videoPath, ['sink' => $tempVideoPath]);
                    
                    $ffmpeg = FFMpeg\FFMpeg::create();
                    $video = $ffmpeg->open($tempVideoPath);
                    $dimensions = $video->getStreams()->videos()->first()->getDimensions();
        
                    $width = $dimensions->getWidth();
                    $height = $dimensions->getHeight();
        
                    $fileinstant->setFileWidth($width);
                    $fileinstant->setFileHeight($height);
                    die('Width: ' . $width . ', Height: ' . $height);
                    
                    unlink($tempVideoPath);
                } catch (RuntimeException $e) {
                    die('Erreur lors de l\'exécution de FFmpeg : ' . $e->getMessage());
                } catch (\GuzzleHttp\Exception\RequestException $e) {
                    die('Erreur lors de la requête HTTP : ' . $e->getMessage());
                } catch (\Exception $e) {
                    die('Une erreur s\'est produite : ' . $e->getMessage());
                }
                $em = $event->getObjectManager();
                $em->flush();
                
            }*/
    }
    

}
