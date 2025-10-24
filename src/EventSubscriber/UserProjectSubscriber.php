<?php

namespace App\EventSubscriber;

use ApiPlatform\Core\EventListener\EventPriorities;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\GetResponseForControllerResultEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Doctrine\ORM\EntityManagerInterface;
use App\Event\UserInvitedProjectEvent;
use App\Event\UserInvitedEmailEvent;
use App\Services\ProjectService;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Finder\Exception\AccessDeniedException;
use Symfony\Component\HttpFoundation\JsonResponse;
use App\Exception\UserInvitedException;
use App\Entity\Project;
use App\Entity\User;
use App\Entity\UserProject;

final class UserProjectSubscriber implements EventSubscriberInterface
{
    private $tokenStorage;
    private $dispatcher;
    private $em;
    private $authorizationChecker;

    public function __construct(TokenStorageInterface $tokenStorage, EntityManagerInterface $em, EventDispatcherInterface $dispatcher, AuthorizationCheckerInterface $authorizationChecker, ProjectService $projectService)
    {
        $this->tokenStorage = $tokenStorage;
        $this->em = $em;
        $this->dispatcher = $dispatcher;
        $this->authorizationChecker = $authorizationChecker;
        $this->projectService = $projectService;
    }

    public static function getSubscribedEvents()
    {
        return [
            KernelEvents::VIEW => [
                ['onPostUserProject',       EventPriorities::PRE_VALIDATE],
                ['afterPostUserProject',    EventPriorities::POST_WRITE],
                ['onPutUserProject',        EventPriorities::PRE_WRITE],
                ['onDeleteUserProject',     EventPriorities::PRE_WRITE],
                ['onDeleteUserProject',     EventPriorities::PRE_WRITE],
            ],
        ];
    }

    public function onDeleteUserProject(GetResponseForControllerResultEvent $event)
    {
        $userProject = $event->getControllerResult();
        $request = $event->getRequest();

        if ('api_user_projects_delete_item' !== $request->attributes->get('_route')) {
            return;
        }

        $user = $userProject->getUser();
        $project = $userProject->getProject();

        if (!$user || !$project) {
            return;
        }

        // Récupérer tous les tags du projet
        foreach ($project->getTags() as $tag) {
            foreach ($tag->getUserTag() as $userTag) {
                if ($userTag->getUser() === $user) {
                    $this->em->remove($userTag);
                }
            }
        }

        $this->em->flush();
    }


    public function onPostUserProject(GetResponseForControllerResultEvent $event)
    {
        $userProject = $event->getControllerResult();
        $request = $event->getRequest();
        if ('api_user_projects_post_collection' !== $request->attributes->get('_route')) {
            return;
        }
        $user = $this->tokenStorage->getToken()->getUser();
        $couleurs = array( "#dededc", "#3498db", "#2ecc71", "#e74c3c", "#f39c12", "#9b59b6", "#1abc9c", "#e67e22", "#34495e", "#d35400", "#27ae60", "#c0392b", "#f1c40f", "#7f8c8d", "#16a085" );
        $length = count($userProject->getProject()->getUserProject());
        if($length > 14){
            $length = $length % 15;
        }
        $userProject->setColor('#9b59b6');
        //$userProject->setCompany($user->getCompany());



        if ('' != $userProject->getEmail()) {
            $email = strtolower($userProject->getEmail());
            $userProject->setEmail($email);
            $userProject->setCompany($user->getCompany());
            $user = $this->em->getRepository('App:User')->findOneByEmail($userProject->getEmail());
            if (is_object($user)) {
                $userProject->setEmail(null);
                $userProject->setUser($user);
                $checkuserproj = $this->em->getRepository('App:UserProject')->findOneBy(['user' => $user,
                'project' => $userProject->getProject()]);
                if ($checkuserproj) {
                    //throw new AccessDeniedException("L'utilisateur est invité déjà");
                    throw new UserInvitedException("L'utilisateur est invité déjà");
                }
            } else if ($request->request->has('csv') && $request->attributes->get('project_processed')) {
                //$csv = $request->request->get('csv');
                //------------------------------------
                $request->attributes->set('project_processed', true);
                $userProjectsData = $request->request->get('userProject');
                foreach ($userProjectsData as $userData) {
                    $user = new User();
                    $user->setNom($userData['nom']);
                    $user->setPrenom($userData['prenom']);
                    $user->setMail($userData['email']);
                    $user->setJobTitle($userData['metier']);

                    // Générer et encoder le mot de passe
                    $plainPassword = bin2hex(random_bytes(4)); // Exemple de mot de passe aléatoire
                    $encodedPassword = $this->passwordEncoder->encodePassword($user, $plainPassword);
                    $user->setPassword($encodedPassword);
                    $user->setIsEnabled(true);

                    $this->em->persist($newUser);
                    
                    $userProject->setUserhote($user);
                    $userProject->setUser($user);
                    $userProject->setProject($userProject->getProject());
                    $userProject->setIsAdmin(false);
                    $userProject->setIsCreator(false);
                    $userProject->setIsMember(true);
                    $userProject->setIsArchived(false);
                    $userProject->setStatus("ACCEPTED");
                    //$userProject->setCompany(null);
                    $this->em->persist($userProject);/*
                    $event->getObjectManager()->persist($userProject);
                    $event->getObjectManager()->flush();*/
                }
                //------------------------------------
                // Traitez le CSV ici
            } else {
                $userproject = $this->em->getRepository('App:UserProject')->findOneBy(['email' => $userProject->getEmail(),
                'project' => $userProject->getProject()]);
                
                if (is_object($userproject)) {
                    //throw new AccessDeniedException("L'utilisateur est invité déjà");
                    $response = new JsonResponse(['error' => 'L\'utilisateur est invité déjà'], 403); 
                    return $response;
                }
            }
        }

        if (
            ($this->authorizationChecker->isGranted('ROLE_ADMIN') && null == $userProject->getUserhote()) ||
            !$this->authorizationChecker->isGranted('ROLE_ADMIN')
        ) {
            $user = $this->tokenStorage->getToken()->getUser();
            $userProject->setUserhote($user);
        }

        /*
        $bad_users = $this->projectService->isUserAffectedCompany([$userProject], $user);
        if(count($bad_users) > 0){
            throw new NotFoundHttpException('L\'utilisateurs suivant existe déjà dans une autre société : '.implode(',', $bad_users));
        }
        $userProject->setCompany($user->getCompany());
        */
    }

    public function afterPostUserProject(GetResponseForControllerResultEvent $event)
    {
        $userProject = $event->getControllerResult();
        $request = $event->getRequest();
        if ('api_user_projects_post_collection' !== $request->attributes->get('_route')) {
            return;
        }

        //TODO generate text for user invitation
        $this->projectService->updateMotionProject($userProject->getProject(), "Admin vient d'inviter un nouvel utilisateur");
        /*
         * Importer dans EntityListener/UserProjectListener
        if (null == $userProject->getEmail()) :
            $this->dispatcher->dispatch(UserInvitedProjectEvent::NAME, new UserInvitedProjectEvent($userProject)); else:
            $this->dispatcher->dispatch(UserInvitedEmailEvent::NAME, new UserInvitedEmailEvent($userProject));
        endif;
        */
    }

    public function onPutUserProject(GetResponseForControllerResultEvent $event)
    {
        $userProject = $event->getControllerResult();
        $request = $event->getRequest();
        if ('api_user_projects_put_item' !== $request->attributes->get('_route')) {
            return;
        }

        $userProject->setUpdatedAt(new \DateTime('now'));
    }
}
