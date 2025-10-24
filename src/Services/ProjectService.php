<?php

namespace App\Services;

use Doctrine\ORM\EntityManagerInterface;
use App\Entity\UserProject;
use App\Entity\Tag;
use App\Entity\Project;

class ProjectService
{

    private $em;

    public function __construct(EntityManagerInterface $entityManager)
    {
        $this->em = $entityManager;
    }

    public function addGeneralTagProject($user, $project)
    {
        $tag = new Tag();
        $tag->setLibelle('general');
        $tag->setIsGeneral(true);
        $tag->setProject($project);
        $tag->setCompany($user->getCompany());
        $this->em->persist($tag);
        $this->em->flush();
    }

    //GESTION DES MEMBRES DU PROJET
    private function addUserProject($hote, $user, $project, $admin = false, $creator = false, $member = false, $archived = false, $status = UserProject::STATUS_PENDING)
    {
        $userProject = $this->em
                             ->getRepository('App:UserProject')
                             ->findOneBy(['user' => $user, 'project' => $project]);

        if (!is_object($userProject)) {
            $userProject = new UserProject();
        }
        $userProject->setUserhote($hote);
        $userProject->setUser($user);
        $userProject->setProject($project);
        $userProject->setIsAdmin($admin);
        $userProject->setIsCreator($creator);
        $userProject->setIsMember($member);
        $userProject->setIsArchived($archived);
        $userProject->setStatus($status);
        $userProject->setCompany($user->getCompany());
        $this->em->persist($userProject);
        $this->em->flush();
    }


    //GESTION DES MEMBRES DU PROJET
    private function setNumberMsgProject($number, $user, $project)
    {
        $userProject = $this->em
                             ->getRepository('App:UserProject')
                             ->findOneBy(['user' => $user, 'project' => $project]);

        if (!is_object($userProject)) {
            $userProject = new UserProject();
        }
        $userProject->setNumber($number);
        $this->em->persist($userProject);
        $this->em->flush();
    }


    public function addMemberProject($hote, $user, $project)
    {
        $this->addUserProject($hote, $user, $project, false, false, true, false, UserProject::STATUS_PENDING);
    }

    public function addCreatorProject($user, $project)
    {
        $this->addUserProject($user, $user, $project, true, true, true, false, UserProject::STATUS_ACCEPTED);
    }

    public function addAdminProject($hote, $user, $project)
    {
        $this->addUserProject($hote, $user, $project, true, false, true, false, UserProject::STATUS_PENDING);
    }

    public function setAdminProject($user, $project, $admin = true)
    {
        $userProject = $this->em
                             ->getRepository('App:UserProject')
                             ->findOneBy(['user' => $user, 'project' => $project]);

        if (!is_object($userProject)) {
            //throw 404 not found
        }
        $userProject->setIsAdmin($admin);
        $this->em->persist($userProject);
        $this->em->flush();
    }

    public function removeMemberProject($user, $project)
    {
        $userProject = $this->em
                             ->getRepository('App:UserProject')
                             ->findOneBy(['user' => $user, 'project' => $project]);
        if (!is_object($userProject)) {
            $this->em->remove($userProject);
            $this->em->flush();
        }
    }

    public function isUserAcceptedProject($user, $project)
    {
        foreach ($project->getUserProject() as $userproject) {
            if ($userproject->getUser() == $user && UserProject::STATUS_ACCEPTED == $userproject->getStatus()) {
                return true;
            }
        }

        return false;
    }


    public function updateMotionProject($project, $text=null)
    {
        if($text != null) $project->setLastmsgextrait($text);
        $project->setMotionAt(new \DateTime('now'));
        $this->em->persist($project);
        $this->em->flush();
    }

    public function updateMotionProjectInstant($project, $text=null)
    {
        if($text != null && $text != '' && $text != 'undefined') $project->setLastmsgextraitinstant($text);
        $project->setMotionAt(new \DateTime('now'));
        $this->em->persist($project);
        $this->em->flush();
    }

    public function saveFile($project, $file)
    {
        if (isset($file)) {
            $project->setImageFile($file);
            $this->em->persist($project);
            $this->em->flush();

            return $project;
        }
        return false;
    }

    public function savePadFile($object, $file)
    {
        if (isset($file)) {
            $object->setDocumentFile($file);
            $this->em->persist($object);
            $this->em->flush();

            return $object;
        }
        return false;
    }


    public function isUserAffectedCompany($userprojects, $user)
    {
        $bad_users = [];
        if($userprojects && ($userprojects !== "") && ($userprojects !== [])) {
            foreach($userprojects as $userproject){
                if($userproject->getUser() && $userproject->getUser()->getCompany() !== $user->getCompany()){
                    $bad_users[] = $userproject->getUser()->getEmail();
                }

                if($userproject->getEmail()){
                    $useradded = $this->em
                    ->getRepository('App:UserProject')
                    ->findOneBy(['email' => $userproject->getEmail()]);
                    if(is_object($useradded) && $useradded->getCompany() !== $user->getCompany()){
                        $bad_users[] = $userproject->getEmail();
                    }
                }
            }
        }
        return $bad_users;
    
    }

    public function getPayloadProject(Project $project){

        $payload     = []; 
        $tag         = [];
        $userProject = [];

        $payload['libelle']     = $project->getLibelle();
        $payload['description'] = $project->getDescription();

        foreach ($project->getTags() as $value) {
            $users = [];
            if($value->getLibelle()){
                //$tag[] = ['id'=>$value->getId(),'libelle'=>$value->getLibelle(), 'users'=>$value->getUserTag()];
                foreach ($value->getUserTag() as $userTag) {
                    $user = $userTag->getUser(); // ou adapte selon ton modèle
                    if ($user) {
                //die('nbr '.sizeof($value->getUserTag()).' - '.$value->getUserTag()[0]->getUser()->getId());
                        $users[] = [
                            'id'    => $user->getId(),
                            'email' => $user->getEmail(), // adapte les champs selon besoin
                            'imageUrl' => $user->getImageUrl(),
                            'givenName' => $user->getGivenName(),
                            'familyName' => $user->getFamilyName(),
                            'fullName' => $user->getFullName(),
                            'image' => $user->getImage()
                        ];
                    }
                }
                $tag[] = ['id'=>$value->getId(),'libelle'=>$value->getLibelle(), 'users'=>$users];
            }
        }
        $payload['tag'] = $tag;

        foreach ($project->getUserProject() as $value) {
            if($value->getUser()){
                $userProject[] = ['user'  => '/api/users/'.$value->getUser()->getId()];
            }else if($value->getEmail()){
                $userProject[] = ['email' => '/api/users/'.$value->getEmail()];
            }
        }
        $payload['userProject'] = $userProject;
        return $payload;
    }

}
