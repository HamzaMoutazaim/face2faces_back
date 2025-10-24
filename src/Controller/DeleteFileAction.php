<?php

namespace App\Controller;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Bridge\Doctrine\RegistryInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use App\Entity\MessageInstant;

final class DeleteFileAction
{
    private $em;
    private $user;
    private $doctrine;
    private $container;

    public function __construct(TokenStorageInterface $tokenStorage, ContainerInterface $container, RegistryInterface $doctrine)
    {
        $this->user = $tokenStorage->getToken()->getUser();
        $this->container = $container;
        $this->doctrine = $doctrine;

    }

    public function __invoke(Request $request)
    {
        $iddoc = $request->get("iddoc");
        $idmsg = $request->get("idmsg");
        $em  = $this->doctrine->getManager();
        $msg = $em->getRepository('App:MessageInstant')->find($idmsg);
        $file = $em->getRepository('App:Filegenericinstant')->find($iddoc);
        if(isset($file)){
            $msg = $msg->removeFilegeneric($file);
            $em->persist($msg);
            $em->merge($msg);
            $em->flush();
            return $msg;
        }
        return (" not deleted");
    }
}
