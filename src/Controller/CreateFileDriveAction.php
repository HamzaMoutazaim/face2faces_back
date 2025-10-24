<?php

namespace App\Controller;

use App\Entity\Drivefile;
use ApiPlatform\Core\Bridge\Symfony\Validator\Exception\ValidationException;
use Symfony\Bridge\Doctrine\RegistryInterface;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Serializer\SerializerInterface;
use Doctrine\ORM\EntityManagerInterface;

final class CreateFileDriveAction
{
    private $validator;
    private $doctrine;
    private $factory;
    private $user;
    private $em;

    public function __construct(EntityManagerInterface $em, RegistryInterface $doctrine, FormFactoryInterface $factory, ValidatorInterface $validator, TokenStorageInterface $tokenStorage, AuthorizationCheckerInterface $authorizationChecker)
    {
        $this->em = $em;
        $this->validator = $validator;
        $this->doctrine = $doctrine;
        $this->factory = $factory;
        $this->user = $tokenStorage->getToken()->getUser();
        $this->authorizationChecker = $authorizationChecker;
    }

    public function __invoke(Request $request)
    {
        $drivefile = $request->attributes->get('data');
        if(!($drivefile instanceof Drivefile)){
            throw new \RuntimeException("file entendu");
        }
        $file = $request->files->get('file');
        $type = $request->request->get('type');
        $idParent = str_replace("/api/drivefiles/", "", $request->request->get('parentItem'));
        $parent = $this->em->getRepository('App:Drivefile')->find($idParent);
        $drivefile->setUpdatedAt(new \Datetime());
        $drivefile->setCreatedAt(new \Datetime());
        $drivefile->setType($type);
        $drivefile->setColor($request->request->get('color'));
        $drivefile->setUser($this->user);
        $drivefile->setParentItem($parent);
        if($file) {
            $drivefile->setFile($file);
            $drivefile->setExtension($file->getMimeType());
            $drivefile->setExtensionfile($file->getClientOriginalExtension());
            $drivefile->setSize($file->getSize());
            $drivefile->setOriginalName($file->getClientOriginalName());
            $drivefile->setLibelle($file->getClientOriginalName());
        }
        return $drivefile;
        /*
        $data = $request->request->all();
        $files = $request->files->all();

        // Create a new Drivefile entity
        $drivefile = $serializer->denormalize($data, Drivefile::class);
        
        // Handle file upload
        if (!empty($files['file'])) {
            $file = $files['file'];
            // Handle file upload logic here
            // For example, move the uploaded file to the desired location
            // and set the contentUrl property of the Drivefile entity
        } else {
            return new JsonResponse(['error' => 'Missing file in request'], JsonResponse::HTTP_BAD_REQUEST);
        }

        // Validate the entity
        $errors = $this->validator->validate($drivefile);
        if (count($errors) > 0) {
            return new JsonResponse(['error' => 'errors file in request'], JsonResponse::HTTP_BAD_REQUEST);
        }

        // Persist the entity to the database
        // Example: $entityManager->persist($drivefile);
        // Example: $entityManager->flush();

        // Return a success response
        return new JsonResponse(['message' => 'Fichiers ajoutés avec succès'], JsonResponse::HTTP_CREATED);
        */
        /*
        // Récupérer les données de la demande
        $requestData = json_decode($request->getContent(), true);

        // Vérifier si le fichier est présent dans la demande
        if (!isset($requestData['file'])) {
            return new JsonResponse(['error' => 'Missing file in request'], JsonResponse::HTTP_BAD_REQUEST);
        }

        $drivefile = new Drivefile();

        // Handle file upload
        $uploadedFile = $request->files->get('file');
        if ($uploadedFile) {
            $drivefile->setFile($uploadedFile);
        } else {
            return new JsonResponse(['error' => 'Failed to upload file'], JsonResponse::HTTP_BAD_REQUEST);
        }

        // Récupérer et assigner le type
        if (isset($requestData['type'])) {
            $drivefile->setType($requestData['type']);
        } else {
            return new JsonResponse(['error' => 'Missing type in request'], JsonResponse::HTTP_BAD_REQUEST);
        }

        // D'autres attributs peuvent être définis de la même manière

        // Persister et sauvegarder l'entité
        $entityManager = $this->getDoctrine()->getManager();
        $entityManager->persist($drivefile);
        $entityManager->flush();
        return new JsonResponse(['message' => 'Fichiers ajoutés avec succès'], JsonResponse::HTTP_CREATED);
        */
    }
}
