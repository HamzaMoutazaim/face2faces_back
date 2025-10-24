<?php
namespace App\Command;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

class RemoveEmptyBoardCommand extends Command
{
    private $em;
    protected static $defaultName = 'app:board:disable';

    public function __construct( EntityManagerInterface $em)
    {
        parent::__construct();
        $this->em           = $em;
    }


    protected function configure()
    {
        $this
            ->setName('app:board:disable')
            ->setDescription('Desable unused board')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output)
    {
        $boards = $this->em->getRepository("App:Board")->getEmptyBoard();
        $output->writeln("-------------Begin delete empty board--------------");
        $count  = 0;
        foreach ($boards as $board){
            $mustdelete = $this->dateDiffCompare($board->getDateCreated(), 'now');
            if($mustdelete){
                $count++;
                $this->em->remove($board);
            }
        }
        $this->em->flush();
        $output->writeln($count." Board was deleted of ".count($boards));
        $output->writeln("-------------End delete empty board----------------");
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
