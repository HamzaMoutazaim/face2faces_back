<?php

namespace App\Controller;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Bridge\Doctrine\RegistryInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use ApiPlatform\Core\Bridge\Symfony\Validator\Exception\ValidationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;

final class GetNotifBlocAction
{
    private $doctrine;
    private $user;

    public function __construct(RegistryInterface $doctrine, TokenStorageInterface $tokenStorage)
    {
        $this->doctrine = $doctrine;
        $this->user = $tokenStorage->getToken()->getUser();

    }

    public function __invoke(Request $request)
    {
        $em              = $this->doctrine->getManager();
        $type = $request->query->get('type');
        if($type == 'bloc'){
            $result     =  $em->getRepository('App:UserProject')->getSumNotifBloc($this->user->getId());
        } else if($type == 'fil'){
            $result  =  $em->getRepository('App:UserProject')->getSumNotifFil($this->user->getId());
        } else $result  =  $em->getRepository('App:UserProject')->getSumAllNotif($this->user->getId());
        return $result;
    }
}
