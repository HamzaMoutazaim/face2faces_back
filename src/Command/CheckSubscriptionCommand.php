<?php
namespace App\Command;

use App\Entity\Message;
use App\Entity\ExportRequest;
use App\Services\AppMailer;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Translation\TranslatorInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use App\Event\ExportRequestEvent;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class CheckSubscriptionCommand extends Command
{
    private $em;
    protected $container;
    protected $translator;
    protected $mailer;
    private $dispatcher;
    private $httpClient;
    protected static $defaultName = 'app:pack:pay';

    public function __construct(HttpClientInterface $httpClient, EventDispatcherInterface $dispatcher, EntityManagerInterface $em, AppMailer $mailer, ContainerInterface $container, TranslatorInterface $translator)
    {
        parent::__construct();
        $this->dispatcher = $dispatcher;
        $this->mailer       = $mailer;
        $this->em           = $em;
        $this->container    = $container;
        $this->translator   = $translator;
        $this->httpClient       = $httpClient;
    }


    protected function configure()
    {
        $this
            ->setName('app:pack:pay')
            ->setDescription('Remind pack payment')
        ;
    }

     protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $today = new \DateTimeImmutable();
        $twoDaysLater = $today->modify('+2 days');

        // Récupérer les companies qui expirent dans 2 jours
        $companies = $this->em->getRepository("App:Company")->createQueryBuilder('c')
            ->where('c.subscriptionEndDate >= :date')
            ->setParameter('date', $twoDaysLater->format('Y-m-d'))
            ->getQuery()
            ->getResult();
        $output->writeln(" Pack count companies ".$twoDaysLater->format('Y-m-d'). " - ".count($companies));
        foreach ($companies as $company) {
            // Récupérer les managers de la company
            $users = $this->em->getRepository("App:User")->findBy(['company' => $company]);
            $managers = array_filter($users, function ($user) {
                return in_array('ROLE_MANAGER', $user->getRoles());
            });
            /*$managers = $this->em->getRepository("App:User")->createQueryBuilder('u')
                ->where('u.company = :company')
                ->andWhere("JSONB_EXISTS_ANY(u.roles, ARRAY['ROLE_MANAGER']) = true")
                //->andWhere('u.roles LIKE :role')
                ->setParameter('company', $company->getId())
                //->setParameter('role', '%ROLE_MANAGER%')
                ->getQuery()
                ->getResult();*/

            foreach ($managers as $manager) {

                $this->mailer->send([
                    'type'            => 'emails/pack-reminder',
                    'recipients'      => [$manager->getEmail()],
                    'recipient'       => $manager,
                    //'message'         => $message,
                    //'deadline'        => $message->getDeadline() == NULL ? '---' : $message->getDeadline()->format('Y-m-d'),
                    'subject'         => $this->translator->trans('email.batchremindermessage.title', [], 'email'),
                    //'urlmessage'      => $this->container->getParameter('api_url').$urimessage,
                    'urlmessage' => $this->container->getParameter('api_url')."/redirection.php?packs=1",
                    //'buttonurlmobile' => $this->container->getParameter('api_url').$this->container->getParameter('uri_mobile_app'),
                ]);
                $output->writeln(" Pack reminder sent for ".$manager->getEmail());
            }
        }
        $output->writeln(" Pack reminder finish");
        return 1;
    }

    /*protected function execute(InputInterface $input, OutputInterface $output)
    {
        $io = new SymfonyStyle($input, $output);

        $exportRequests = $this->em->getRepository("App:ExportRequest")->findBy(['status' => 'pending']);

        if (count($exportRequests) === 0) {
            $io->success('Aucune demande d’export en attente.');
            return 0;
        }

        foreach ($exportRequests as $request) {
            $user = $request->getUser();

            // 1. Récupérer les données de l’utilisateur
            $userData = [
                'email' => $user->getEmail(),
                'name' => $user->getFullName(),
                'gender' => $user->getGender(),
                'birthDate' => $user->getBirthDate() ? $user->getBirthDate()->format('Y-m-d') : null,
                'jobTitle' => $user->getJobTitle(),
                'telephone' => $user->getTelephone(),
                'country' => $user->getCountry(),
                'created_at' => $user->getCreatedAt()->format('Y-m-d H:i:s'),
            ];

            $projectGroupedMessages = [];

            //$sevenDaysAgo = new \DateTime('-7 days');
            $beforeDays = $request->getBeforeDays();
            $beforeDate = new \DateTime("-{$beforeDays} days");

            // 1. Messages structurés
            $structuredMessages = $this->em->getRepository("App:Message")->createQueryBuilder('m')
                ->where('m.author = :user OR m.recipient = :user')
                ->andWhere('m.dateCreated >= :beforeDate')
                ->setParameter('user', $user)
                ->setParameter('beforeDate', $beforeDate)
                ->getQuery()
                ->getResult();

            foreach ($structuredMessages as $msg) {
                $project = $msg->getProject();
                if (!$project) continue;

                $projectId = $project->getId();

                if (!isset($projectGroupedMessages[$projectId])) {
                    $projectGroupedMessages[$projectId] = [
                        'name' => $project->getLibelle(),
                        'messages' => [
                            'structured' => [],
                            'instant' => [],
                        ],
                    ];
                }

                $projectGroupedMessages[$projectId]['messages']['structured'][] = [
                    'from' => $msg->getAuthor()->getEmail(),
                    'to' => $msg->getRecipient()->getEmail(),
                    'content' => $msg->getText(),
                    'sent_at' => $msg->getDateCreated()->format('Y-m-d H:i:s'),
                ];
            }

            // 2. Messages instantanés
            $instantMessages = $this->em->getRepository("App:MessageInstant")->createQueryBuilder('m')
                ->where('m.author = :user')
                ->andWhere('m.dateCreated >= :beforeDate')
                ->setParameter('user', $user)
                ->setParameter('beforeDate', $beforeDate)
                ->getQuery()
                ->getResult();

            foreach ($instantMessages as $msg) {
                $project = $msg->getProject();
                if (!$project) continue;

                $projectId = $project->getId();

                if (!isset($projectGroupedMessages[$projectId])) {
                    $projectGroupedMessages[$projectId] = [
                        'name' => $project->getLibelle(),
                        'messages' => [
                            'structured' => [],
                            'instant' => [],
                        ],
                    ];
                }

                $projectGroupedMessages[$projectId]['messages']['instant'][] = [
                    'from' => $msg->getAuthor()->getEmail(),
                    'content' => $msg->getText(),
                    'sent_at' => $msg->getDateCreated()->format('Y-m-d H:i:s'),
                ];
            }

            $projectsData = array_values($projectGroupedMessages);



            // 3. Créer le fichier JSON temporaire
            $exportArray = [
                'user' => $userData,
                'projects' => $projectsData,
            ];

            $tempDir = $this->container->getParameter('kernel.project_dir') . '/public/media/user-export';
            if (!is_dir($tempDir)) {
                mkdir($tempDir, 0775, true);
            }

            $fileNameBase = 'export_user_' . $user->getId() . '_' . date('YmdHis');
            
            $htmlPath = $tempDir . '/' . $fileNameBase . '.html';
            $htmlContent = $this->renderHtmlExport($userData, $projectsData);
            file_put_contents($htmlPath, $htmlContent);

            $zipPath = $tempDir . '/' . $fileNameBase . '.zip';
            $fileName = $fileNameBase . '.zip';
            $zip = new \ZipArchive();

            if ($zip->open($zipPath, \ZipArchive::CREATE) === TRUE) {
                $zip->addFile($htmlPath, 'user_data.html');
                $zip->close();

                unlink($htmlPath); // supprimer le fichier HTML temporaire

                // Mettre à jour la requête
                $request->setStatus('ready');
                $request->setOriginalName($fileName);
                $request->setFilePath($zipPath);
                $request->setReadyAt(new \DateTime());
                $this->em->persist($request);

                $this->dispatcher->dispatch(ExportRequestEvent::NAME, new ExportRequestEvent($user));
                $this->mailer->send([
                    'type'            => 'emails/export-request-data',
                    'recipients'      => [$user->getEmail()],
                    'recipient'       => $user,
                    'subject'         => $this->translator->trans('export.user.title', [], 'email'),
                    'urlmessage'      => $this->container->getParameter('api_url').'/media/user-export/'.$fileName,
                    //'buttonurlmobile' => $this->container->getParameter('api_url').'/media/user-export/'.$fileName,
                ]);
                $this->httpClient->request('POST', 'https://socket.face2faces.fr/emit', [
                    'json' => [
                        'room' => '0',
                        'message' => [
                            'id' => '0',
                            'action' => '0',
                            'type' => 'EXPORTREQUEST',
                            'author' => [],
                            'recipient' => $user->getId(),
                            'text' => '',
                            'copy' => [],
                            'private' => false,
                            'res' => '',
                            'project_lib' => '',
                            'date' => (new \DateTime())->format('c'),
                        ]
                    ]
                ]);
                $io->success('Email sent for '.$user->getEmail());
            } else {
                $io->error("Impossible de créer le fichier ZIP pour l’utilisateur ID " . $user->getId());
                $request->setStatus('failed');
                $this->em->persist($request);
            }
            
        }

        $this->em->flush();
        $io->success('Tous les exports ont été traités.');
        return 0;
    }*/

    private function renderHtmlExport(array $user, array $projects): string
    {
        ob_start();
        ?>
    <!DOCTYPE html>
    <html lang="fr">
    <head>
        <meta charset="UTF-8">
        <title>Export de <?= htmlspecialchars($user['name']) ?></title>
        <style>
            body {
                font-family: "Segoe UI", sans-serif;
                margin: 0;
                padding: 2rem;
                background-color: #f9f9f9;
                color: #333;
            }

            header {
                margin-bottom: 2rem;
                border-bottom: 2px solid #ccc;
                padding-bottom: 1rem;
            }

            h1 {
                color: #1a73e8;
            }

            .user-info {
                margin-bottom: 1rem;
            }

            .project {
                margin-bottom: 3rem;
                background: #fff;
                border-radius: 8px;
                padding: 1rem 1.5rem;
                box-shadow: 0 2px 6px rgba(0,0,0,0.05);
            }

            .project h2 {
                border-bottom: 1px solid #eee;
                padding-bottom: 0.5rem;
                margin-bottom: 1rem;
            }

            .message-type {
                font-weight: bold;
                margin-top: 1.5rem;
                font-size: 1.1rem;
                color: #555;
            }

            .message {
                margin-top: 1rem;
                padding: 0.75rem;
                border-left: 4px solid #1a73e8;
                background-color: #f1f8ff;
                border-radius: 4px;
            }

            .message p {
                margin: 0.3rem 0;
            }

            .message .meta {
                font-size: 0.85rem;
                color: #777;
            }
        </style>
    </head>
    <body>

    <header>
        <h1>Export des données utilisateur</h1>
        <div class="user-info">
            <p><strong>Nom :</strong> <?= htmlspecialchars($user['name']) ?></p>
            <p><strong>Email :</strong> <?= htmlspecialchars($user['email']) ?></p>
            <p><strong>Sexe :</strong> <?= htmlspecialchars($user['gender']) ?></p>
            <p><strong>Date de naissance :</strong> <?= htmlspecialchars($user['birthDate']) ?></p>
            <p><strong>Profession :</strong> <?= htmlspecialchars($user['jobTitle']) ?></p>
            <p><strong>Telephone :</strong> <?= htmlspecialchars($user['telephone']) ?></p>
            <p><strong>Pays :</strong> <?= htmlspecialchars($user['country']) ?></p>
            <p><strong>Compte créé le :</strong> <?= htmlspecialchars($user['created_at']) ?></p>
        </div>
    </header>

    <main>
        <?php foreach ($projects as $project): ?>
            <div class="project">
                <h2>Projet : <?= htmlspecialchars($project['name']) ?></h2>

                <div class="message-type">Messages structurés</div>
                <?php foreach ($project['messages']['structured'] as $msg): ?>
                    <div class="message">
                        <p class="meta">De <strong><?= htmlspecialchars($msg['from']) ?></strong> à <strong><?= htmlspecialchars($msg['to']) ?></strong> — <?= $msg['sent_at'] ?></p>
                        <p><?= nl2br(htmlspecialchars($msg['content'])) ?></p>
                    </div>
                <?php endforeach; ?>

                <div class="message-type">Messages instantanés</div>
                <?php foreach ($project['messages']['instant'] as $msg): ?>
                    <div class="message">
                        <p class="meta">De <strong><?= htmlspecialchars($msg['from']) ?></strong> </strong> — <?= $msg['sent_at'] ?></p>
                        <p><?= nl2br(htmlspecialchars($msg['content'])) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </main>

    </body>
    </html>
        <?php
        return ob_get_clean();
    }



}
