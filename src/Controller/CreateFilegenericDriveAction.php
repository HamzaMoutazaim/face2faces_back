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

final class CreateFilegenericDriveAction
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
        $em = $this->doctrine->getManager();
        $datas = json_decode($request->getContent());
        

        //---------
        $uploadedFiles = $request->files->get('filegeneric');
        //$idproject = $request->get('project');
        //$projectid = str_replace('/api/projects/', '', $idproject);
        die("id ".$request->get('project')."-----".$request->request->get('project'));
        $project = $this->em->getRepository('App:Project')->find($request->get('project'));

        if (!empty($uploadedFiles)) {
            foreach ($uploadedFiles as $fileData) {
                $uploadedFile = $fileData['file'];
                $type = $fileData['type'];
                $tag = $fileData['tag'];

                if ($uploadedFile instanceof UploadedFile) {
                    $fileEntity = new Filegenericinstant();
                    $fileEntity->setFile($uploadedFile);
                    $fileEntity->setType($type);
                    $fileEntity->setTag($tag);
                    $originalName = $uploadedFile->getClientOriginalName();
                    $extension = $uploadedFile->getClientOriginalExtension();
                    $size = $uploadedFile->getSize(); 
                    $fileEntity->setOriginalName($originalName);
                    $fileEntity->setExtension($extension);
                    $fileEntity->setSize($size);
                    $fileEntity->setUser($this->user);
                    $fileEntity->setCompany($this->user->getCompany());
                    $fileEntity->setProject($project);

                    // Ajoutez d'autres manipulations si nécessaire

                    $entityManager = $this->getDoctrine()->getManager();
                    $entityManager->persist($fileEntity);
                }
            }

            $entityManager->flush();

            return new JsonResponse(['message' => 'Fichiers ajoutés avec succès'], JsonResponse::HTTP_CREATED);
        }
        return new JsonResponse(['message' => 'Aucun fichier n\'a été envoyé'], JsonResponse::HTTP_BAD_REQUEST);
    }
}
