<?php

namespace App\Controller;

use App\Entity\Company;
use App\Services\CompanyService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Bridge\Doctrine\RegistryInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

final class LinkFileToCompanyAction
{
    private $doctrine;
    private $user;
    private $container;
    private $companyService;
    private $authorizationChecker;

    public function __construct(RegistryInterface $doctrine, TokenStorageInterface $tokenStorage, ContainerInterface $container, CompanyService $companyService, AuthorizationCheckerInterface $authorizationChecker)
    {
        $this->doctrine = $doctrine;
        $this->user = $tokenStorage->getToken()->getUser();
        $this->companyService = $companyService;
        $this->authorizationChecker = $authorizationChecker;
    }

    public function __invoke(Request $request): Company
    {
        $em = $this->doctrine->getManager();
        $company = $em->getRepository('App:Company')->find($request->get('id'));
        if (null == $company) {
            throw new NotFoundHttpException('The company does not exist');
        }
        if (!$this->authorizationChecker->isGranted('UPDATE', $company)) {
            throw new AccessDeniedException();
        }

        if (!$request->files->get('imageFile')) {
            throw new NotFoundHttpException('imageFile not found');
        }
        $company = $this->companyService->saveFile($company, $request->files->get('imageFile'));

        return $company;
    }
}
