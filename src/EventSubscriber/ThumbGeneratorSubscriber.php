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
use App\Entity\Project;
use App\Entity\User;


class ThumbGeneratorSubscriber implements EventSubscriberInterface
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
        return true;
        if($event->getObject() instanceof Project || $event->getObject() instanceof User){
            $imageName = $event->getObject()->getImage();
            $path      = $event->getMapping()->getUploadDestination();
            $path      = str_replace("/srv/api/public/", "", $path);
            $path      = str_replace("/var/www/api.neoface.app/public/", "", $path);
            $path      = str_replace("/var/www/api.face2faces.fr/public/", "", $path);
            $resourcePath = $this->filterService->getUrlOfFilteredImage($path.'/'.$imageName, 'thumbnail');
        }
    }
}