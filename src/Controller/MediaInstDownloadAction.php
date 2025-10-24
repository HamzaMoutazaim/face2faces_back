<?php

namespace App\Controller;

use App\Entity\User;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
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

final class MediaInstDownloadAction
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

    public function __invoke(Request $request): Response
    {
        $em = $this->doctrine->getManager();
        $media = $em->getRepository('App:Filegeneric')->find($request->get('id'));

        if (!$media) {
            throw new NotFoundHttpException('Le fichier n\'existe pas.');
        }
        // Chemin vers le fichier basé sur le répertoire public de Symfony
        $filePath = '/var/www/prod/api/public/media/instant/' . $media->getContentUrl();
        //die("filePath : ".$filePath);

        if (!file_exists($filePath)) {
            throw new NotFoundHttpException('Le fichier n\'existe pas sur le serveur.');
        } //else die("filePath : ".$filePath);
        $mimeTypes = new MimeTypes();
        $mimeType = $mimeTypes->guessMimeType($filePath);
        if (!$mimeType) {
            $mimeType = 'application/octet-stream';  // Fallback pour un fichier binaire inconnu
        }

        // Création de la réponse
        $response = new Response(file_get_contents($filePath));
        $response->headers->set('Content-Type', $mimeType);

        // Définition de l'en-tête pour le téléchargement
        $disposition = $response->headers->makeDisposition(
            ResponseHeaderBag::DISPOSITION_ATTACHMENT,
            basename($filePath)
        );
        $response->headers->set('Content-Disposition', $disposition);

        return $response;
        /*
        // Récupérez le nom de fichier d'origine
        $originalName = $media->getOriginalName();

        // Créez la réponse de téléchargement avec le nom original
        return new Response(
            file_get_contents($filePath),
            200,
            [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="monfichier.pdf"',
            ]
        );
        */
        //------------
        /*
        $em = $this->doctrine->getManager();
        $media = $em->getRepository('App:Filegeneric')->find($request->get('id'));
        if (null == $user) {
            throw new NotFoundHttpException('The user does not exist');
        }
        if (!$this->authorizationChecker->isGranted('UPDATE', $user)) {
            throw new AccessDeniedException();
        }

        if (!$request->files->get('imageFile')) {
            throw new NotFoundHttpException('imageFile not found');
        }
        $user = $this->userService->saveFile($user, $request->files->get('imageFile'));

        return $user;
        */
    }
}
