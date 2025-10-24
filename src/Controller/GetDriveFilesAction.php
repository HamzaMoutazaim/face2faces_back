<?php

namespace App\Controller;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Bridge\Doctrine\RegistryInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

final class GetDriveFilesAction
{
    private $doctrine;
    private $user;
    private $container;

    public function __construct(RegistryInterface $doctrine, TokenStorageInterface $tokenStorage, ContainerInterface $container)
    {
        $this->doctrine = $doctrine;
        $this->user = $tokenStorage->getToken()->getUser();
        $this->container = $container;
    }

    public function __invoke(Request $request)
    {
        $em = $this->doctrine->getManager();
        $users = $em->getRepository('App:Filegeneric')->getAllMyFiles($this->user);
        $users = $em->getRepository('App:FilegenericInstant')->getAllMyFiles($this->user);

        return $users;
    }
}
