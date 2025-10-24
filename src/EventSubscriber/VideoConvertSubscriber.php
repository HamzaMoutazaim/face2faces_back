<?php
namespace App\EventSubscriber;

use Symfony\Component\HttpKernel\Event\GetResponseForExceptionEvent;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use App\Service\Configuration;
use Vich\UploaderBundle\Event\Event;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Liip\ImagineBundle\Service\FilterService;
use Liip\ImagineBundle\Factory\Config\FilterFactoryInterface;
use Liip\ImagineBundle\Controller\ImagineController;
use App\Entity\Filegeneric;
use FFMpeg\FFMpeg;
use FFMpeg\Coordinate\TimeCode;
use FFMpeg\Format\Video\X264;


class VideoConvertSubscriber implements EventSubscriberInterface
{

    private $container;
    private $filterService;

    public function __construct(FilterService $filterService, ContainerInterface $container)
    {
        $this->container = $container;
        $this->filterService = $filterService;
    }

    public static function getSubscribedEvents()
    {
        return array(
           'vich_uploader.post_upload' => 'onVichUploaderPostUpload',
        );
    }

    public function onVichUploaderPostUpload(Event $event)
    {
        //@todo check MOV extension
        if($event->getObject() instanceof Filegeneric){
            $imageName = $event->getObject()->getDocumentUrl();
            $ext = pathinfo($imageName, PATHINFO_EXTENSION);
            if(strtolower($ext) == 'movm'){
                $ffmpeg =  FFMpeg::create();
                $videosDirectory = $event->getMapping()->getUploadDestination();

                $video = $ffmpeg->open($videosDirectory . '/' . $imageName);
                $mp4Format = new X264();
                $mp4Format->setAudioCodec("libmp3lame");

                $imageNewName = str_replace('.mov', '', strtolower($imageName));

                $video->frame(TimeCode::fromSeconds(1))->save($videosDirectory . '/' . $imageNewName . '.jpg');
                $video->save($mp4Format, $videosDirectory . '/' . $imageNewName . '.mp4');
            }
        }
    }
}
