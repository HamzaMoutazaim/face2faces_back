<?php

namespace App\Controller;

use App\Entity\Project;
use App\Entity\User;
use App\Entity\UserProject;
//use App\Form\FilegenericinstantType;
use ApiPlatform\Core\Bridge\Symfony\Validator\Exception\ValidationException;
use Symfony\Bridge\Doctrine\RegistryInterface;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Encoder\UserPasswordEncoderInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use App\Event\ProjectCSVEvent;
use Symfony\Component\HttpKernel\Exception\HttpException;

final class CreateProjectDuppAction
{
    private $validator;
    private $doctrine;
    private $factory;
    private $user;
    private $passwordEncoder;
    private   $dispatcher;

    public function __construct(RegistryInterface $doctrine, FormFactoryInterface $factory, ValidatorInterface $validator, TokenStorageInterface $tokenStorage, AuthorizationCheckerInterface $authorizationChecker, UserPasswordEncoderInterface $passwordEncoder, EventDispatcherInterface $dispatcher)
    {
        $this->validator = $validator;
        $this->doctrine = $doctrine;
        $this->factory = $factory;
        $this->user = $tokenStorage->getToken()->getUser();
        $this->authorizationChecker = $authorizationChecker;
        $this->passwordEncoder = $passwordEncoder;
        $this->dispatcher = $dispatcher;
    }

    public function __invoke(Request $request): Project
    {
        $paiementAllow = $this->container->getParameter('paiement_allow');
        $company = $this->user->getCompany();
        $now = new \DateTime();
        $userCount = $this->em->getRepository('App:Company')->countUniqueUsersForCompany($company->getId());
        if ($paiementAllow && $company !== null && $company->getHasPaid() && ($company->getSubscriptionEndDate() < $now)) {
            throw new HttpException(402, 'Votre abonnement a expiré. Veuillez renouveler votre paiement.');
        }

        $project = new Project();
        $em = $this->doctrine->getManager();
        $datas = $request->request->all();
        $libelle = $datas['libelle'];
        $description = $datas['description'];
        $type = $datas['type'];
        $userProjects = $datas['userProject'] ?? [];
        $countUserProjects = count($userProjects);
        if ($paiementAllow && $company !== null && !$company->getHasPaid() && (($userCount + $countUserProjects)  >= 10)) {
            throw new HttpException(429, 'Vous avez dépassé la limite de 10 utilisateurs pour une entreprise non payée.');
        }
        //-------------
        $project = new Project();
        $project->setLibelle($datas['libelle'] ?? ''); // Récupérer le libellé
        $project->setDescription($datas['description'] ?? ''); // Récupérer la description
        $project->setType($datas['type'] ?? '');
        $project->setCreator($this->user);
        $em->persist($project);
        $userProjectAd = new UserProject();
        $userProjectAd->setUserhote($this->user);
        $userProjectAd->setUser($this->user);
        $userProjectAd->setProject($project);
        $userProjectAd->setIsAdmin(true);
        $userProjectAd->setIsCreator(true);
        $userProjectAd->setIsMember(true);
        $userProjectAd->setStatus("ACCEPTED");
        $userProjectAd->setCompany(null);
        $em->persist($userProjectAd);
        //--------------
        foreach ($userProjects as $key => $userProjectData) {
            if (isset($userProjectData['user'])) {
                $user = $em->getRepository('App:User')->find(str_replace('/api/users/', '', $userProjectData['user']));
                $userProject = new UserProject();
                $userProject->setUserhote($this->user);
                $userProject->setUser($user);
                $userProject->setProject($project);
                $userProject->setIsAdmin(false);
                $userProject->setIsCreator(false);
                $userProject->setIsMember(true);
                $userProject->setIsArchived(false);
                $userProject->setStatus("PENDING");
                $userProject->setCompany(null);
                $em->persist($userProject);
            } else {
                // Créer un nouvel utilisateur si 'user' n'est pas une référence
                //echo("user : ".$userProjectData['email']." - ".$userProjectData['nom']."********");
                $user = new User();
                $user->setFamilyName($userProjectData['nom']);
                $user->setGivenName($userProjectData['prenom']);
                $user->setFullName($userProjectData['prenom']." ".$userProjectData['nom']);
                $user->setEmail($userProjectData['email']);
                $user->setJobTitle($userProjectData['metier'] ?? '');

                // Générer et encoder le mot de passe
                $plainPassword = bin2hex(random_bytes(4)); // Exemple de mot de passe aléatoire
                $encodedPassword = $this->passwordEncoder->encodePassword($user, $plainPassword);
                $user->setPassword($encodedPassword);
                $user->setIsEnabled(true);
                $em->persist($user);

                $userProject = new UserProject();
                $userProject->setUserhote($this->user);
                $userProject->setUser($user);
                $userProject->setProject($project);
                $userProject->setIsAdmin(false);
                $userProject->setIsCreator(false);
                $userProject->setIsMember(true);
                $userProject->setIsArchived(false);
                $userProject->setStatus("ACCEPTED");
                $userProject->setCompany(null);
                $em->persist($userProject);
                $this->dispatcher->dispatch(ProjectCSVEvent::NAME, 
                new ProjectCSVEvent($project, $user, $plainPassword));
            }
        }
        $em->flush();
        return $project;
    }
}
