<?php

namespace App\Controller;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Bridge\Doctrine\RegistryInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;
use App\Services\AppHelper;
use App\Services\AppPush;
use App\Entity\UserProject;

final class GetStatsAction
{
    private $appHelper;
    private $user;
    private $container;
    private $entityManager;
    private $em;

     public function __construct( AppHelper $appHelper, RegistryInterface $doctrine, TokenStorageInterface $tokenStorage, ContainerInterface $container, EntityManagerInterface $entityManager)
    {
        $this->appHelper     = $appHelper;
        $this->em            = $doctrine->getManager();
        $this->user          = $tokenStorage->getToken()->getUser();
        $this->container     = $container;
        $this->entityManager = $entityManager;
    }


    function formatSizeUnits($bytes)
    {
        if ($bytes >= 1073741824)
        {
            $bytes = number_format($bytes / 1073741824, 2) . ' GB';
        }
        elseif ($bytes >= 1048576)
        {
            $bytes = number_format($bytes / 1048576, 2) . ' MB';
        }
        elseif ($bytes >= 1024)
        {
            $bytes = number_format($bytes / 1024, 2) . ' KB';
        }
        elseif ($bytes > 1)
        {
            $bytes = $bytes . ' bytes';
        }
        elseif ($bytes == 1)
        {
            $bytes = $bytes . ' byte';
        }
        else
        {
            $bytes = '0 bytes';
        }

        return $bytes;
    }


    public function __invoke(Request $request)
    {
        
        $stats     = [];
        if($request->get('id')){
            $iduser = $request->get('id');
            $user = $this->em->getRepository("App:User")->find($request->get('id'));
            if($user){
                $stats["hydra:member"]["user"]        = $user->getEmail();
                $stats["hydra:member"]["iidduser"]        = $iduser;
                $stats["hydra:member"]["totalMessageUser"]     = $this->em->getRepository("App:Message")->countBy(["type"=>"QUESTION", "author"=>$user]) + $this->em->getRepository("App:Message")->countBy(["type"=>"QUESTION", "recipient"=>$user]) + $this->em->getRepository("App:Message")->countBy(["type"=>"ANSWER", "author"=>$user]) + $this->em->getRepository("App:Message")->countBy(["type"=>"ANSWER", "recipient"=>$user]);
                $stats["hydra:member"]["totalFaceUser"]        = $this->em->getRepository("App:Message")->countBy(["type"=>"QUESTION", "author"=>$user]) + $this->em->getRepository("App:Message")->countBy(["type"=>"QUESTION", "recipient"=>$user]) - $this->em->getRepository("App:Message")->countBy(["type"=>"QUESTION", "recipient"=>$user, "author"=>$user]);
                $stats["hydra:member"]["totalFacePrivateUser"] = $this->em->getRepository("App:Message")->countBy(["type"=>"QUESTION", "isPrivate"=>true, "author"=>$user]) + $this->em->getRepository("App:Message")->countBy(["type"=>"QUESTION", "isPrivate"=>true, "recipient"=>$user]);
                $stats["hydra:member"]["totalFileUser"]        = $this->em->getRepository("App:Filegeneric")->countBy(["user"=>$user]);
                $stats["hydra:member"]["totalProjectUser"]     = $this->em->getRepository("App:UserProject")->countBy(["user"=>$user, "status"=>"ACCEPTED"]);
            }
        } else {
            $stats["hydra:member"]["dayUser"]        = $this->em->getRepository("App:User")->getCountLastDayUsers();
            $stats["hydra:member"]["weekUser"]        = $this->em->getRepository("App:User")->getCountLastWeekUsers();
            $stats["hydra:member"]["todayUser"]        = $this->em->getRepository("App:User")->getCountTodayUsers();
            $stats["hydra:member"]["yesterdayUser"]        = $this->em->getRepository("App:User")->getCountYesterdayUsers();
            $stats["hydra:member"]["beforeYesterdayUser"]        = $this->em->getRepository("App:User")->getCountBeforeYesterdayUsers();
            $stats["hydra:member"]["currentMonthUser"]        = $this->em->getRepository("App:User")->getCountCurrentMonthUsers();
            $stats["hydra:member"]["last30daysUser"]        = $this->em->getRepository("App:User")->getCountLast30days();
            $stats["hydra:member"]["lastMonthUser"]        = $this->em->getRepository("App:User")->getCountLastMonthUsers();
            $stats["hydra:member"]["allUsers"]        = $this->em->getRepository("App:User")->countBy([]);
            
            $stats["hydra:member"]["totalUser"]        = 0;
            $stats["hydra:member"]["totalMessage"]     = $this->em->getRepository("App:MessageInstant")->countBy(["company"=>$this->user->getCompany()]);
            //$stats["hydra:member"]["totalMessage"]     = $this->em->getRepository("App:Message")->countBy(["type"=>"QUESTION", "author"=>$this->user]) + $this->em->getRepository("App:Message")->countBy(["type"=>"QUESTION", "recipient"=>$this->user]) + $this->em->getRepository("App:Message")->countBy(["type"=>"ANSWER", "author"=>$this->user]) + $this->em->getRepository("App:Message")->countBy(["type"=>"ANSWER", "recipient"=>$this->user]);
            $stats["hydra:member"]["totalFace"]        = $this->em->getRepository("App:Message")->countBy(["type"=>"QUESTION", "author"=>$this->user]) + $this->em->getRepository("App:Message")->countBy(["type"=>"QUESTION", "recipient"=>$this->user]) - $this->em->getRepository("App:Message")->countBy(["type"=>"QUESTION", "recipient"=>$this->user, "author"=>$this->user]);
            $stats["hydra:member"]["totalFacePrivate"] = $this->em->getRepository("App:Message")->countBy(["type"=>"QUESTION", "isPrivate"=>true, "author"=>$this->user]) + $this->em->getRepository("App:Message")->countBy(["type"=>"QUESTION", "isPrivate"=>true, "recipient"=>$this->user]);
            $stats["hydra:member"]["totalFile"]        = $this->em->getRepository("App:Filegeneric")->countBy(["company"=>$this->user->getCompany()]) + $this->em->getRepository("App:Filegenericinstant")->countBy(["company"=>$this->user->getCompany()]);
        }
        $stats["hydra:member"]["totalProject"]     = $this->em->getRepository("App:UserProject")->countBy(["user"=>$this->user, "status"=>"ACCEPTED"]);

        if($request->get('id')){
            $userprojects = $this->em->getRepository("App:UserProject")->findBy(['user' => $user, 'status' => "ACCEPTED"]);
        } else {
            $userprojects = $this->em->getRepository("App:UserProject")->findBy(['user' => $this->user, 'status' => "ACCEPTED"]);
        }
        //$userprojects = $this->em->getRepository("App:UserProject")->findBy(['user' => $this->user, 'status' => "ACCEPTED"]);
        $somme_tags = 0;
        $somme_collab = 0;
        if($userprojects){
            //$somme_tags = 99;
            //$somme_tags = $userprojects;
            foreach($userprojects as $userproj){
                //$somme_tags = 10;
                $somme_tags = $somme_tags + $this->em->getRepository("App:Tag")->countBy(["project"=>$userproj->getProject()]);
                $somme_collab = $somme_collab + $this->em->getRepository("App:UserProject")->countBy(["project"=>$userproj->getProject(), 'status' => "ACCEPTED"]);;
            }
        }
        //$stats["hydra:member"]["totalUser"]        = $somme_collab - $stats["hydra:member"]["totalProject"];
        //$stats["hydra:member"]["totalTag"]         = $somme_tags;
        /*
        $total = $this->em->getRepository("App:Filegeneric")->getTotalSize($this->user);
        $total = $this->formatSizeUnits($total[0]["total"]);
        */
        if($request->get('id')){
            $stats["hydra:member"]["totalUserUser"]        = $somme_collab - $stats["hydra:member"]["totalProjectUser"];
            $stats["hydra:member"]["totalTagUser"]         = $somme_tags;
            $iduser = $request->get('id');
            $user = $this->em->getRepository('App:User')->find($iduser);
            $totalbloc = $this->em->getRepository("App:Filegeneric")->getTotalSize($user);
            $totalinstant = $this->em->getRepository("App:Filegenericinstant")->getTotalSize($user);
            $total = $this->formatSizeUnits(($totalbloc[0]["total"] + $totalinstant[0]["total"]));
        } else {
            $stats["hydra:member"]["totalUser"]        = $somme_collab - $stats["hydra:member"]["totalProject"];
            $stats["hydra:member"]["totaUserCompany"]         = $this->em->getRepository("App:User")->countBy(["company"=> $this->user->getCompany()]);
            $stats["hydra:member"]["totalTag"]         = $somme_tags;
            //$totalbloc = $this->em->getRepository("App:Filegeneric")->getTotalSize($this->user);
            //$totalinstant = $this->em->getRepository("App:Filegenericinstant")->getTotalSize($this->user);
            $total = $this->formatSizeUnits($this->em->getRepository("App:Company")->getTotalSize($this->user->getCompany()->getId()));
            //$totalinstant = $this->formatSizeUnits($totalinstant[0]["total"]);
        }
        $stats["hydra:member"]["totalSize"]        = $total;

        return new Response(json_encode($stats), Response::HTTP_OK, array('content-type' => 'application/json'));
    }
}
