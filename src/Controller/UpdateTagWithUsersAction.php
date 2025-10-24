<?php

namespace App\Controller;

use App\Entity\Tag;
use App\Entity\UserTag;
use App\Entity\UserProject;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Bridge\Doctrine\RegistryInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use ApiPlatform\Core\Bridge\Symfony\Validator\Exception\ValidationException;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

final class UpdateTagWithUsersAction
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

    public function __invoke(Request $request): Tag
    {
        $em = $this->doctrine->getManager();
        $tagId = $request->attributes->get('id');
        $libelle = $request->request->get('libelle');
        $datas = $request->getContent();
        $userIds = $request->request->get('usersid');
        $externalEmails = $request->request->get('externalEmails', []);

        $tag = $em->getRepository('App:Tag')->find($tagId);
        $tag->setLibelle($libelle);
        $em->persist($tag);
        $existingUserTags = $em->getRepository('App:UserTag')->findBy(['tag' => $tagId, 'isAdmin' => false, 'email' => null]);
        //die("existingUserTags ". sizeof($existingUserTags));
        $existingUserIds = array_map(function($userTag) {
            return $userTag->getUser()->getId();
        }, $existingUserTags);
        //die("existingUserTags ". implode(', ', $existingUserIds));
        foreach ($existingUserTags as $userTag) {
            // On supprime uniquement les utilisateurs avec isAdmin = false qui ne sont plus dans $userIds
            if (!in_array($userTag->getUser()->getId(), $userIds)) {
                $em->remove($userTag);
            }
        }
        foreach ($userIds as $userId) {
            // Vérifier que l'utilisateur n'est pas déjà associé au tag et n'est pas déjà dans $existingUserIds
            if (!in_array($userId, $existingUserIds)) {
                //die("FIRST ".$userId);
                $user = $em->getRepository('App:User')->find($userId);
                if ($user) {
                    // Créer une nouvelle entrée dans UserTag pour associer cet utilisateur au tag
                    $userTag = new UserTag();
                    $userTag->setTag($tag);  // Associer le tag
                    $userTag->setUser($user);  // Associer l'utilisateur
                    $userTag->setIsAdmin(false);  // On définit isAdmin à false ici, ou tu peux le changer selon le cas
                    $userTag->setIsCreator(false);
                    $userTag->setCompany($this->user->getCompany());
                    
                    $em->persist($userTag);

                    $project = $tag->getProject(); // ⚠️ à adapter selon ton modèle
                    $existingUserProject = $em->getRepository('App:UserProject')->findOneBy([
                        'user' => $user,
                        'project' => $project
                    ]);

                    if (!$existingUserProject) {
                        // 🟢 3. Ajouter dans le projet avec status 'ACCEPTED'
                        $userProject = new UserProject();
                        $userProject->setUser($user);
                        $userProject->setProject($project);
                        $userProject->setStatus('ACCEPTED');
                        $userProject->setColor("#e74c3c");
                        $userProject->setIsAdmin(false);
                        $userProject->setCompany($this->user->getCompany());
                        $em->persist($userProject);
                    }
                }
            }
        }
        foreach ($externalEmails as $email) {
            $email = strtolower(trim($email));
            if (!$email) continue;

            $existingUser = $em->getRepository('App:User')->findOneBy(['email' => $email]);

            if ($existingUser) {
                // s’il existe déjà → comportement normal
                $this->addUserToTagAndProject($em, $existingUser, $tag);
            } else {
                // sinon → créer UserTag & UserProject “invitation par email”
                $this->addEmailInviteToTagAndProject($em, $email, $tag);
            }
        }
        $em->flush();

        // Réponse après mise à jour
        return $tag;
    }

    private function addUserToTagAndProject($em, $user, $tag)
    {
        // --- UserTag
        $userTag = new UserTag();
        $userTag->setTag($tag);
        $userTag->setUser($user);
        $userTag->setIsAdmin(false);
        $userTag->setIsCreator(false);
        $userTag->setCompany($this->user->getCompany());
        $em->persist($userTag);

        // --- UserProject
        $project = $tag->getProject();
        $existing = $em->getRepository('App:UserProject')->findOneBy([
            'user' => $user,
            'project' => $project
        ]);

        if (!$existing) {
            $userProject = new UserProject();
            $userProject->setUser($user);
            $userProject->setProject($project);
            $userProject->setStatus('ACCEPTED');
            $userProject->setColor("#e74c3c");
            $userProject->setCompany($this->user->getCompany());
            $em->persist($userProject);
        }
    }

    private function addEmailInviteToTagAndProject($em, string $email, $tag)
    {
        $company = $this->user->getCompany();
        $project = $tag->getProject();

        // --- UserTag sans user
        $userTag = new UserTag();
        $userTag->setTag($tag);
        $userTag->setUser(null);
        $userTag->setEmail($email);
        $userTag->setIsAdmin(false);
        $userTag->setIsCreator(false);
        $userTag->setCompany($company);
        $em->persist($userTag);

        // --- UserProject sans user
        $userProject = new UserProject();
        $userProject->setUser(null);
        $userProject->setEmail($email);
        $userProject->setProject($project);
        $userProject->setColor("#e74c3c");
        $userProject->setStatus('PENDING'); // ou 'PENDING' si tu veux faire une distinction
        $userProject->setCompany($company);
        $em->persist($userProject);
    }
}
