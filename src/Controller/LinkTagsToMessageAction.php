<?php

namespace App\Controller;

use App\Entity\Tag;
use App\Entity\Message;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Bridge\Doctrine\RegistryInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use ApiPlatform\Core\Bridge\Symfony\Validator\Exception\ValidationException;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

final class LinkTagsToMessageAction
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

    public function __invoke(Request $request): Message
    {
        $datas = json_decode($request->getContent());
        $em = $this->doctrine->getManager();
        $message = $em->getRepository('App:Message')->find($request->get('id'));
        if (!$this->authorizationChecker->isGranted('UPDATE', $message)) {
            throw new AccessDeniedException();
        }
        if (null == $message) {
            throw new UserBannedException(sprintf('The message id not found.'));
        }
        foreach ($datas->tags as $value) {
            $tag = $em->getRepository('App:Tag')->findOneBy(['libelle' => $value->libelle, 'project' => $message->getProject()->getId()]);
            if (!$tag) {
                $tag = new Tag();
            }
            $tag->setLibelle($value->libelle);
            $message->addTag($tag);
        }

        $validator = $this->container->get('validator');
        $errors = $validator->validate($message);

        if ((0 == count($errors))) {
            $em->persist($message);
            $em->flush();
        } else {
            throw new ValidationException($errors);
        }

        return $message;
    }
}
