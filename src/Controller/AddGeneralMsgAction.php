<?php

namespace App\Controller;

use App\Entity\User;
use App\Entity\Message;
use App\Entity\Copy;
use App\Entity\UserProject;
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


final class AddGeneralMsgAction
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

        $type = $request->get('type');
        $text = $request->get('text');
        $project = $request->get('project');
        die("id ".$request->get('text'));
        $author = $request->get('author');
        $tag = $request->get('tagid');
        $projectid = str_replace('/api/projects/', '', $project);
        $authorid = str_replace('/api/projects/', '', $author);
        $tagid = str_replace('/api/projects/', '', $tag);
        
        $user = $this->em->getRepository('App:User')->find($authorid);
        $project = $this->em->getRepository('App:User')->find($projectid);
        if(!is_object($user)){
            throw new BadRequestHttpException('user does not exist');
        }
        if (!is_object($project)) {
            throw new BadRequestHttpException('project does not exist');
        }
        $user = $this->em->getRepository('App:User')->findOneByEmail($email);
        
        $message = new Message();
        $message->setType($type);
        $message->setText($text);
        $message->setProject($project);
        $message->setAuthor($user);
        $message->setRecipient($user);
        $message->setIsMessageDisabled(true);
        $message->setIsRecipientRead(true);
        $message->setIsReadAnswer(false);
        $message->setIsActionMessage(true);
        $message->setIsGeneral(true);
        $message->setCompany($company);
        $parentusers = $em->getRepository('App:UserProject')->findBy([
            'project'           =>  $project,
            'status'            =>  UserProject::STATUS_ACCEPTED
        ]);
        foreach ($parentusers as $usr) {
            if($usr->getId != $this->user->getId) {
                $copy = new Copy();
                $copy->setUser($usr);
                $message->addCopy($copy);
            }
        }
        $this->em->persist($message);
        
        $results = $entityManager->getRepository('App:Project')->findByParentItem($project);
        if($results && ($results !== "") && ($results !== [])) {
            foreach ($results as $key => $projectitem) {
                $messagechild = new Message();
                $messagechild->setType($type);
                $messagechild->setText($type);
                $messagechild->setProject($projectitem);
                $messagechild->setAuthor($user);
                $messagechild->setRecipient($user);
                $messagechild->setIsMessageDisabled(true);
                $messagechild->setIsRecipientRead(true);
                $messagechild->setIsReadAnswer(false);
                $messagechild->setIsActionMessage(true);
                $messagechild->setIsGeneral(true);
                $messagechild->setCompany($company);
                $users = $em->getRepository('App:UserProject')->findBy([
                    'project'           =>  $projectitem,
                    'status'            =>  UserProject::STATUS_ACCEPTED
                ]);
                foreach ($users as $value) {
                    if($usr->getId != $this->user->getId) {
                        $copy = new Copy();
                        $copy->setUser($usr);
                        $messagechild->addCopy($copy);
                    }
                }
                $this->em->persist($messagechild);
            }
        }
        //$this->dispatcher->dispatch(UserInvitedConfEvent::NAME, new UserInvitedConfEvent($configuration, $this->user));
        $this->em->flush();

        return $message;;
    }

}
