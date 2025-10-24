<?php

namespace App\Controller;
use App\Entity\User;
use App\Entity\Configuration;
use App\Services\AppHelper;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\Finder\Exception\AccessDeniedException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

use Symfony\Component\Serializer\Serializer;
use Symfony\Component\Serializer\Encoder\CsvEncoder;
use Symfony\Component\Serializer\Normalizer\ObjectNormalizer;
use App\Event\UserInvitedConfEvent;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpKernel\Exception\HttpException;
//require '/mnt/newDisk/www/prod/api/vendor/phpspreadsheet/src/PhpSpreadsheet';


final class ExportUserDataAction
{
    private $em;
    private $user;
    private $authorizationChecker;
    private $container;
    private $appHelper;
    private $dispatcher;

    public function __construct(AppHelper $appHelper, ContainerInterface $container, EntityManagerInterface $em, TokenStorageInterface $tokenStorage, AuthorizationCheckerInterface $authChecker, EventDispatcherInterface $dispatcher)
    {
        $this->em           = $em;
        $this->user         = $tokenStorage->getToken()->getUser();
        $this->authChecker  = $authChecker;
        $this->container    = $container;
        $this->appHelper    = $appHelper;
        $this->dispatcher = $dispatcher;
    }


    public function __invoke(Request $request)
    {
        
    }

}
