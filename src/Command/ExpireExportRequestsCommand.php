<?php
namespace App\Command;

use App\Entity\ExportRequest;
use App\Services\AppMailer;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\ContainerInterface;

class ExpireExportRequestsCommand extends Command
{
    protected static $defaultName = 'app:action:expire-exports';

    private $em;
    private $mailer;
    private $container;

    public function __construct(EntityManagerInterface $em, AppMailer $mailer, ContainerInterface $container)
    {
        parent::__construct();
        $this->em = $em;
        $this->mailer = $mailer;
        $this->container = $container;
    }

    protected function configure()
    {
        $this
            ->setName('app:action:expire-exports')
            ->setDescription('Delete expired users files data')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output)
    {
        $io = new SymfonyStyle($input, $output);

        $now = new \DateTime();
        $expirationThreshold = (clone $now)->modify('-7 days');

        $expiredExports = $this->em->getRepository("App:ExportRequest")->createQueryBuilder('e')
            ->where('e.status = :status')
            ->andWhere('e.readyAt < :expiration_date')
            ->setParameter('status', 'ready')
            ->setParameter('expiration_date', $expirationThreshold)
            ->getQuery()
            ->getResult();

        if (count($expiredExports) === 0) {
            $io->success('Aucun fichier à expirer.');
            return 0;
        }

        foreach ($expiredExports as $export) {
            $user = $export->getUser();
            $filePath = $export->getFilePath();

            if (file_exists($filePath)) {
                unlink($filePath);
            }

            $export->setStatus('expired');
            $this->em->persist($export);

            // Envoi d'email de notification
            $this->mailer->send([
                'type'       => 'emails/export-expired',
                'recipients' => [$user->getEmail()],
                'recipient'  => $user,
                'subject'    => "Votre fichier des données personnelles ext expiré, il n'est plus disponible à télécharger",
            ]);

            $io->success("Export expiré et supprimé pour l'utilisateur : " . $user->getEmail());
        }

        $this->em->flush();
        $io->success('Tous les fichiers expirés ont été traités.');

        return 0;
    }
}
