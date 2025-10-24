<?php
namespace App\Command;

use App\Entity\Message;
use App\Services\AppMailer;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Translation\TranslatorInterface;

class RecallActionCommand extends Command
{
    private $em;
    protected $container;
    protected $translator;
    protected $mailer;
    protected static $defaultName = 'app:action:recall';

    public function __construct( EntityManagerInterface $em, AppMailer $mailer, ContainerInterface $container, TranslatorInterface $translator)
    {
        parent::__construct();
        $this->mailer       = $mailer;
        $this->em           = $em;
        $this->container    = $container;
        $this->translator   = $translator;
    }


    protected function configure()
    {
        $this
            ->setName('app:action:recall')
            ->setDescription('Send action recall')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output)
    {

       // $actions = $this->em->getRepository("App:Action")->getActionToNotify();
        /*
        $actions = $this->em->getRepository("App:Message")->getMessageToNotify();

        $output->writeln("-------------Begin Recall empty action--------------".count($actions));
        $count  = 0;
        $date_now = date("Y-m-d");
        foreach ($actions as $action){
            $relance1 = $action->getRelance1();
            $relance2 = $action->getRelance2();
            $relance3 = $action->getRelance3();
            $urimessage = str_replace(['{idproject}', '{idaction}'],
                [$action->getProject()->getId(), $action->getId()],
                $this->container->getParameter('uri_action'));
            $this->mailer->send([
                'type'            => 'emails/batch-auto-reminder-action',
                'recipients'      => [$action->getRecipientt()->getEmail()],
                'recipient'       => $action->getRecipientt(),
                'action'          => $action,
                'deadline'        => $action->getDeadline() ? $action->getDeadline()->format('Y-m-d') : '',
                'subject'         => $this->translator->trans('email.batchreminderaction.title', [], 'email'),
                'urlmessage'      => $this->container->getParameter('app_client_url').$urimessage,
                'buttonurlmobile' => $this->container->getParameter('api_url').$this->container->getParameter('uri_mobile_app'),
            ]);


            if($relance1 && $relance1->format('Y-m-d') == $date_now){
                $action->setRelance1(null);
            }


            if($relance2 && $relance2->format('Y-m-d') == $date_now){
                $action->setRelance2(null);
            }

            if($relance3 && $relance3->format('Y-m-d') == $date_now){
                $action->setRelance3(null);
            }

            $this->em->persist($action);
            $count++;
        }
        $this->em->flush();
        $output->writeln($count." Recall action");*/

        $this->recallMessage($input, $output);
        $this->deadlineMessage($input, $output);
        //return 0;
    }

    protected function recallMessage(InputInterface $input, OutputInterface $output)
    {
        $messages = $this->em->getRepository("App:Message")->getMessageToNotify();
        $output->writeln("-------------Begin Recall empty message--------------".count($messages));
        $count  = 0;
        $date_now = date("Y-m-d");
        foreach ($messages as $message){
            $relance1 = $message->getRelance1();
            $relance2 = $message->getRelance2();
            $relance3 = $message->getRelance3();

            $urimessage = str_replace(['{idproject}', '{idmessage}', '{type}'],
                    [$message->getProject()->getId(), $message->getSmartNumber(), Message::TYPE_QESTION],
                    $this->container->getParameter('uri_message'));


            $this->mailer->send([
                'type'            => 'emails/batch-reminder-message',
                'recipients'      => [$message->getRecipient()->getEmail()],
                'recipient'       => $message->getRecipient(),
                'message'         => $message,
                'deadline'        => $message->getDeadline() == NULL ? '---' : $message->getDeadline()->format('Y-m-d'),
                'subject'         => $this->translator->trans('email.batchremindermessage.title', [], 'email'),
                'urlmessage'      => $this->container->getParameter('api_url').$urimessage,
                //'buttonurlmobile' => $this->container->getParameter('api_url').$this->container->getParameter('uri_mobile_app'),
            ]);


            if($relance1 && $relance1->format('Y-m-d') == $date_now){
                $message->setRelance1(null);
            }


            if($relance2 && $relance2->format('Y-m-d') == $date_now){
                $message->setRelance2(null);
            }

            if($relance3 && $relance3->format('Y-m-d') == $date_now){
                $message->setRelance3(null);
            }

            $this->em->persist($message);
            $count++;
        }
        $this->em->flush();
        $output->writeln($count." Recall message");
        return 0;
    }

    protected function deadlineMessage(InputInterface $input, OutputInterface $output)
    {
        $messages = $this->em->getRepository("App:Message")->getMessageDeadlineToNotify();
        $output->writeln("-------------Begin Recall deadline empty message--------------".count($messages));
        $count  = 0;
        $date_now = date("Y-m-d");
        foreach ($messages as $message){
            $deadline = $message->getDeadline();

            $urimessage = str_replace(['{idproject}', '{idmessage}', '{type}'],
                    [$message->getProject()->getId(), $message->getSmartNumber(), Message::TYPE_QESTION],
                    $this->container->getParameter('uri_message'));


            $this->mailer->send([
                'type'            => 'emails/batch-deadline-message',
                'recipients'      => [$message->getRecipient()->getEmail()],
                'recipient'       => $message->getRecipient(),
                'message'         => $message,
                'deadline'        => $message->getDeadline()->format('Y-m-d'),
                'subject'         => $this->translator->trans('email.batchremindermessage.title', [], 'email'),
                'urlmessage'      => $this->container->getParameter('api_url').$urimessage,
                //'buttonurlmobile' => $this->container->getParameter('api_url').$this->container->getParameter('uri_mobile_app'),
            ]);

            $this->mailer->send([
                'type'            => 'emails/batch-deadlinereceiver-message',
                'recipients'      => [$message->getAuthor()->getEmail()],
                'recipient'       => $message->getAuthor(),
                'message'         => $message,
                'deadline'        => $message->getDeadline()->format('Y-m-d'),
                'date'        => $message->getDateCreated()->format('Y-m-d'),
                'subject'         => $this->translator->trans('email.batchreminderreceivermessage.title', [], 'email'),
                'urlmessage'      => $this->container->getParameter('api_url').$urimessage,
                //'buttonurlmobile' => $this->container->getParameter('api_url').$this->container->getParameter('uri_mobile_app'),
            ]);

            $this->em->persist($message);
            $count++;
        }
        $this->em->flush();
        $output->writeln($count." Deadline message");
        return 0;
    }

    private function dateDiffCompare($thedate, $thedatetocompare)
    {
        if (is_string($thedatetocompare) && 'now' == $thedatetocompare) {
            $thedatetocompare = date('Y-m-d H:i:s');
        }

        $thedate = strtotime($thedate->format('Y-m-d H:i:s'));
        $thedatetocompare = strtotime($thedatetocompare);

        $diff = ($thedatetocompare - $thedate);
        if($diff > 900){
            return true;
        }else{
            return false;
        }
    }

}
