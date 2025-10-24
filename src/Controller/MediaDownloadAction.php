<?php

namespace App\Controller;

use App\Entity\User;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Bridge\Doctrine\RegistryInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use App\Services\UserService;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Mime\MimeTypes;

final class MediaDownloadAction
{
    private $doctrine;
    private $user;
    private $container;
    private $userService;
    private $authorizationChecker;

    public function __construct(RegistryInterface $doctrine, TokenStorageInterface $tokenStorage, ContainerInterface $container, UserService $userService, AuthorizationCheckerInterface $authorizationChecker)
    {
        $this->doctrine = $doctrine;
        $this->user = $tokenStorage->getToken()->getUser();
        $this->userService = $userService;
        $this->authorizationChecker = $authorizationChecker;
    }

    public function __invoke(Request $request): StreamedResponse
    {
        $em = $this->doctrine->getManager();
        $media = $em->getRepository('App:Filegeneric')->find($request->get('id'));

        if (!$media) {
            throw new NotFoundHttpException('Le fichier n\'existe pas.');
        }

        $filePath = '/var/www/prod/api/public/media/facedoc/' . $media->getContentUrl();
        if (!file_exists($filePath)) {
            throw new NotFoundHttpException('Le fichier n\'existe pas sur le serveur.');
        }

        $response = new StreamedResponse(function() use ($filePath) {
            $handle = fopen($filePath, 'rb');
            while (!feof($handle)) {
                echo fread($handle, 1024 * 8);  // Lit 8 KB à la fois pour le streaming
                ob_flush();
                flush();
            }
            fclose($handle);
        });

        $mimeTypes = new MimeTypes();
        $mimeType = $mimeTypes->guessMimeType($filePath) ?: 'application/octet-stream';

        $response->headers->set('Content-Type', $mimeType);
        $response->headers->set('Content-Length', filesize($filePath));
        $filename = $media->getOriginalName();
        $filenameFallback = preg_replace(
            '#^.*\.#', 
            md5($filename) . '.', $filename
        );
        $response->headers->set('Content-Disposition', $response->headers->makeDisposition(
            ResponseHeaderBag::DISPOSITION_ATTACHMENT,
            $filename, 
            $filenameFallback
        ));

        return $response;
    }

}
