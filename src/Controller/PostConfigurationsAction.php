<?php

namespace App\Controller;

use App\Entity\Configuration;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Bridge\Doctrine\RegistryInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use ApiPlatform\Core\Bridge\Symfony\Validator\Exception\ValidationException;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

final class PostConfigurationsAction
{
    private $doctrine;
    private $user;
    private $container;
    private $authorizationChecker;

    public function __construct(RegistryInterface $doctrine, TokenStorageInterface $tokenStorage, ContainerInterface $container, AuthorizationCheckerInterface $authorizationChecker)
    {
        $this->doctrine = $doctrine;
        $this->user = $tokenStorage->getToken()->getUser();
        $this->container = $container;
        $this->authorizationChecker = $authorizationChecker;
    }

    public function __invoke(Request $request): Configuration
    {
        $datas = json_decode($request->getContent());
        $em = $this->doctrine->getManager();

        if ($this->authorizationChecker->isGranted('ROLE_ADMIN') && null != $datas->user) {
            $this->user = $em->getRepository('App:User')->find(str_replace('/api/users/', '', $datas->user));
        }

        $configuration = $em->getRepository('App:Configuration')->findOneBy(['user' => $this->user, 'propertyID' => $datas->propertyID]);
        if (!$configuration) {
            $configuration = new Configuration();
            $configuration->setUser($this->user);
        }

        $configuration->setPropertyID($datas->propertyID);
        $configuration->setValue($datas->value);

        $validator = $this->container->get('validator');
        $errors = $validator->validate($configuration);

        if ((0 == count($errors))) {
            $em->persist($configuration);
            $em->flush();
        } else {
            throw new ValidationException($errors);
        }

        return $configuration;
    }
}
