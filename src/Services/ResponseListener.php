<?php

namespace App\Services;

use Symfony\Component\HttpKernel\Event\FilterResponseEvent;

class ResponseListener
{
    public function onKernelResponse(FilterResponseEvent $event)
    {
        $request = $event->getRequest();

        // set the custom header of the response
        // $response = $event->getResponse();
        // $response->headers->set('Access-Control-Allow-Headers', 'origin, content-type, accept');
        // $event->setResponse($response);

        // $event->getResponse()->headers->set('Access-Control-Allow-Headers', 'origin, content-type, accept');
        // $event->getResponse()->headers->set('Access-Control-Allow-Origin', '*');
        // $event->getResponse()->headers->set('Access-Control-Allow-Methods', 'POST, GET, PUT, DELETE, PATCH, OPTIONS');
    }
}
