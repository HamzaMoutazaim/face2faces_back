<?php

namespace App\Controller;

use App\Entity\Message;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Bridge\Doctrine\RegistryInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use App\Services\FilegenericService;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

final class LinkFilesToMessageAction
{
    private $doctrine;
    private $user;
    private $container;
    private $filegeneric;
    private $authorizationChecker;

    public function __construct(RegistryInterface $doctrine, TokenStorageInterface $tokenStorage, FilegenericService $filegeneric, AuthorizationCheckerInterface $authorizationChecker)
    {
        $this->doctrine = $doctrine;
        $this->user = $tokenStorage->getToken()->getUser();
        $this->filegeneric = $filegeneric;
        $this->authorizationChecker = $authorizationChecker;
    }

    public function __invoke(Request $request): Message
    {
        $datas = $request->get('filegeneric');
        $em = $this->doctrine->getManager();
        $message = $em->getRepository('App:Message')->find($request->get('id'));
        if (!$this->authorizationChecker->isGranted('UPDATE', $message)) {
            throw new AccessDeniedException();
        }
        if (null == $message) {
            throw new NotFoundHttpException('The message does not exist');
        }
        if (!$request->files->get('filegeneric')) {
            throw new NotFoundHttpException('filegeneric not found');
        }
        $message = $this->filegeneric->saveFiles($message, $request->files, $datas);

        return $message;
    }
}
