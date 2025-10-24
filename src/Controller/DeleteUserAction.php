<?php

namespace App\Controller;

use App\Entity\User;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Bridge\Doctrine\RegistryInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use App\Services\UserService;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

final class DeleteUserAction
{
    private $em;
    private $user;
    private $container;
    private $userService;
    private $authorizationChecker;

    public function __construct(RegistryInterface $doctrine, TokenStorageInterface $tokenStorage, ContainerInterface $container, UserService $userService, AuthorizationCheckerInterface $authorizationChecker)
    {
        $this->em = $doctrine->getManager();;
        $this->user = $tokenStorage->getToken()->getUser();
        $this->userService = $userService;
        $this->authorizationChecker = $authorizationChecker;
    }

    public function __invoke(Request $request)
    {

        $type      = $request->get("type");
        $user = $this->em->getRepository('App:User')->find($request->get('id'));
        if (null == $user) {
            throw new NotFoundHttpException('The user does not exist');
        }
        if ($this->user->getId() != $user->getId() && $type != 'RESTORE') {
            throw new AccessDeniedException();
        }

        if($type == 'RESTORE'){
            $email = str_replace('userdeleted-', '', $user->getEmail());
            $user->setEmail($email);
            $this->em->persist($user);
            $this->em->flush();
        }else if( !(strpos($user->getEmail(), 'userdeleted-') !== false)) {
            $user->setEmail('userdeleted-'.$user->getEmail());
            $this->em->persist($user);
            $this->em->flush();
        }

        return ["result"=>true];
    }
}
