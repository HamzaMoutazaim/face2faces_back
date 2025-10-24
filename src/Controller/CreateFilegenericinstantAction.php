<?php

namespace App\Controller;

use App\Entity\Filegenericinstant;
use App\Form\FilegenericinstantType;
use ApiPlatform\Core\Bridge\Symfony\Validator\Exception\ValidationException;
use Symfony\Bridge\Doctrine\RegistryInterface;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

final class CreateFilegenericinstantAction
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

    public function __invoke(Request $request): Filegenericinstant
    {
        $mediaObject = new Filegenericinstant();
        $em = $this->doctrine->getManager();
        $datas = json_decode($request->getContent());
        if (($this->authorizationChecker->isGranted('ROLE_ADMIN') && null != $datas->user)) {
            $this->user = $em->getRepository('App:User')->find(str_replace('/api/users/', '', $datas->user));
        }

        if (null != $datas->message && $datas->type) {
            $message = $em->getRepository('App:MessageInstant')->find(str_replace('/api/messages/', '', $datas->message));
            $mediaObject->setMessage($message);
            $mediaObject->setType($datas->type);
        }

        $form = $this->factory->create(FilegenericinstantType::class, $mediaObject);
        $form->handleRequest($request);
        $mediaObject->setUser($this->user);
        $mediaObject->setMessage($message);
        if ($form->isSubmitted() && $form->isValid()) {
            $mediaObject->setExtension($mediaObject->file->getExtension());
            $em = $this->doctrine->getManager();
            $em->persist($mediaObject);
            $em->flush();

            // Prevent the serialization of the file property
            $mediaObject->file = null;
            return $mediaObject;
        }

        // This will be handled by API Platform and returns a validation error.
        $errors = $this->validator->validate($mediaObject);
        if (count($errors)) {
            throw new ValidationException($errors);
        }

        return $mediaObject;
    }
}
