<?php

namespace App\Controller;

use App\Entity\MessageInstant;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Bridge\Doctrine\RegistryInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;
use App\Services\AppHelper;

final class ArchiveMessageAction
{
    private $appHelper;
    private $doctrine;
    private $user;
    private $container;
    private $entityManager;


    public function __construct( AppHelper $appHelper, RegistryInterface $doctrine, TokenStorageInterface $tokenStorage, ContainerInterface $container, EntityManagerInterface $entityManager)
    {
        $this->appHelper = $appHelper;
        $this->doctrine = $doctrine;
        $this->user = $tokenStorage->getToken()->getUser();
        $this->container = $container;
        $this->entityManager = $entityManager;
    }


    public function __invoke(Request $request)
    {
        $id = $request->query->get('id');
        $em              = $this->doctrine->getManager();
        $messageInstant = $em->getRepository('App:MessageInstant')->find($id);
        $messageInstant->setIsArchived(1);
        $em->persist($messageInstant);
        $em->flush();
        return $messageInstant;
    }
}
