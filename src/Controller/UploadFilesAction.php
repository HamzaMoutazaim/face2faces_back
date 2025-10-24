<?php

namespace App\Controller;

use App\Entity\Filegenericinstant;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use App\Form\FilegenericinstantType;
use ApiPlatform\Core\Bridge\Symfony\Validator\Exception\ValidationException;
use Symfony\Bridge\Doctrine\RegistryInterface;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\Routing\Annotation\Route;

final class UploadFilesAction
{
    private $validator;
    private $doctrine;
    private $factory;
    private $user;

    public function __construct(RegistryInterface $doctrine, FormFactoryInterface $factory, ValidatorInterface $validator, TokenStorageInterface $tokenStorage, AuthorizationCheckerInterface $authorizationChecker)
    {
        $this->validator = $validator;
        $this->doctrine = $doctrine;
        $this->factory = $factory;
        $this->user = $tokenStorage->getToken()->getUser();
        $this->authorizationChecker = $authorizationChecker;
    }

    public function __invoke(Request $request)
    {
        $url = $request->get('url'); // Récupérez l'URL depuis la requête
 
        // Téléchargez le fichier depuis l'URL distante
        $response = new BinaryFileResponse($url);
    
        // Définissez le nom de fichier pour la réponse
        $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, 'nom_de_fichier.png');
    
        return $response;
    }
}
