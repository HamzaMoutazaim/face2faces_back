<?php

namespace App\Controller;
require '/mnt/newDisk/www/prod/api/vendor/autoload.php';
require '/mnt/newDisk/www/prod/api/vendor/PHPExcel-1.8/Classes/PHPExcel.php';

//require '/mnt/newDisk/www/prod/api/vendor/autoload.php';
//require '/mnt/newDisk/www/prod/api/vendor/phpspreadsheet/src/PhpSpreadsheet/IOFactory.php';
//use PhpOffice\PhpSpreadsheet\IOFactory;
//use PhpOffice\PhpSpreadsheet\Shared\File;
use PHPExcel_IOFactory;
use App\Entity\User;
use App\Entity\Configuration;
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
use Symfony\Component\HttpKernel\Exception\HttpException;
//require '/mnt/newDisk/www/prod/api/vendor/phpspreadsheet/src/PhpSpreadsheet';


final class ImportUserAction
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
        $serializer = $this->container->get('serializer');
        $paiementAllow = $this->container->getParameter('paiement_allow');
        $company = $this->user->getCompany();
        $now = new \DateTime();
        $userCount = $this->em->getRepository('App:Company')->countUniqueUsersForCompany($company->getId());
        if ($paiementAllow && $company !== null && $company->getHasPaid() && ($company->getSubscriptionEndDate() < $now)) {
            throw new HttpException(402, 'Votre abonnement a expiré. Veuillez renouveler votre paiement.');
        } /*else if ($paiementAllow && $company !== null && !$company->getHasPaid() && $userCount >= 10) {
            throw new HttpException(429, 'Vous avez dépassé la limite de 10 utilisateurs pour une entreprise non payée.');
        }*/
        /*
        if(!($this->user->getProfil() == "HRD" || $this->user->getProfil() == "HR")){
            throw new AccessDeniedException("User must have profil HRD or HR");
        }*/

        
        $uploadedFile = $request->files->get('file');
        if (!$uploadedFile) {
            throw new BadRequestHttpException('"file" is required');
        }
        $serializer = $this->container->get('serializer');
        $datas1     = $serializer->decode(file_get_contents($uploadedFile), 'csv');
        $datas1     = $this->appHelper->utf8_encode_array($datas1);

        $datas2     = $serializer->decode(file_get_contents($uploadedFile), 'csv', array(CsvEncoder::DELIMITER_KEY => ';'));
        $datas2     = $this->appHelper->utf8_encode_array($datas2);

        $datas = count($datas1[0]) > 4 ? $datas1 : $datas2;
        $log["result"] = true;
        $user_exist = array();
        $user_invited = array();
        $datascount = count($datas);
        if ($paiementAllow && $company !== null && !$company->getHasPaid() && (($userCount + $datascount)  >= 10)) {
            throw new HttpException(429, 'Vous avez dépassé la limite de 10 utilisateurs pour une entreprise non payée.');
        }
        foreach($datas as $data){
            $user = $this->em->getRepository('App:User')->findOneByEmail($data['email']);
            if(is_object($user)){
                $user_exist[] = $user->getEmail();
            } else {
                $configuration = new Configuration();
                $configuration->setValue($data['email']);
                $configuration->setPropertyID('USER_INVITED');
                $configuration->setCompany($this->user->getCompany());
                $user_invited[] = $data['email'];
                $this->em->persist($configuration);
                $this->dispatcher->dispatch(UserInvitedConfEvent::NAME, new UserInvitedConfEvent($configuration, $this->user));
            }
        }

        /** deuxieme solution */
        /*
        $uploadedFile = $request->files->get('file');
        $fileContent = file_get_contents($uploadedFile);

        // Utilisation de la fonction fgetcsv() pour mieux gérer les CSV
        $handle = fopen('php://memory', 'r+');
        fwrite($handle, $fileContent);
        rewind($handle);

        $datas = [];
        while (($row = fgetcsv($handle, 0, ';')) !== FALSE) {
            $datas[] = $row;
        }

        // Supprimer les deux premières lignes (l'entête)
        if (count($datas) > 2) {
            array_shift($datas); // Supprimer la première ligne
            array_shift($datas); // Supprimer la deuxième ligne
        }
        $log["result"] = true;
        $user_exist = array();
        $user_invited = array();
        foreach ($datas as $data) {
            // Récupérer l'email depuis la première colonne (assumons que l'email est à l'index 0)
            $email = isset($data[0]) ? $data[0] : null;
        
            if ($email) {
                // Recherche de l'utilisateur par email
                $user = $this->em->getRepository('App:User')->findOneByEmail($email);
                
                if (is_object($user)) {
                    // Si l'utilisateur existe déjà
                    $user_exist[] = $user->getEmail();
                } else {
                    // Sinon, créer un nouvel utilisateur invité
                    $user_invited[] = $email;
                    

                    $configuration = new Configuration();
                    $configuration->setValue($email);
                    $configuration->setPropertyID('USER_INVITED');
                    $configuration->setCompany($this->user->getCompany());
                    $user_invited[] = $email;
        
                    // Persister les données dans la base
                    $this->em->persist($configuration);
                    $this->dispatcher->dispatch(UserInvitedConfEvent::NAME, new UserInvitedConfEvent($configuration, $this->user));
                    
                }
            }
        }
        */
        /* 3eme solution */
        //try {
            // Chemin du fichier Excel
            //$inputFileName = '/chemin/vers/ton/fichier.xlsx';
            /*
            $uploadedFile = $request->files->get('file');
            if (!$uploadedFile) {
                throw new BadRequestHttpException("Aucun fichier n'a été téléchargé.");
            }
        
            $fileContent = file_get_contents($uploadedFile);
            $inputFileName = $uploadedFile->getPathname();
            try {
                $spreadsheet = IOFactory::load($inputFileName);
        
                // Accéder à la première feuille
                $sheet = $spreadsheet->getActiveSheet();
        
                // Lire les données à partir de la deuxième ligne (pour ignorer l'entête)
                $rows = $sheet->toArray(null, true, true, true); // On récupère toutes les données sous forme de tableau
        
                // Ignorer la première ligne qui contient l'en-tête
                //array_shift($rows);
        
                // Maintenant, traiter chaque ligne comme avant
                foreach ($rows as $data) {
                    $email = $data['A']; // Ici, la première colonne correspond à 'email'
                    // Récupère les autres colonnes comme 'nom', 'prenom', 'metier', etc.
                    $nom = $data['B']; 
                    $prenom = $data['C'];
                    $metier = $data['D'];
        
                    // Effectuer ton traitement
                    $user = $this->em->getRepository('App:User')->findOneByEmail($email);
                    if (is_object($user)) {
                        $user_exist[] = $user->getEmail();
                    } else {
                        $configuration = new Configuration();
                        $configuration->setValue($email);
                        $configuration->setPropertyID('USER_INVITED');
                        $configuration->setCompany($this->user->getCompany());
                        $user_invited[] = $email;
                        $this->em->persist($configuration);
                        $this->dispatcher->dispatch(UserInvitedConfEvent::NAME, new UserInvitedConfEvent($configuration, $this->user));
                    }
                }
            } catch (\Exception $e) {
                // Gérer l'exception ici (par exemple, log ou retourner une erreur)
                echo 'Erreur lors du traitement du fichier : ' . $e->getMessage();
            }
            */
        
        /*} catch (Exception $e) {
            echo 'Erreur : ' . $e->getMessage();
        }*/
        // 4eme solution
        /*
        $uploadedFile = $request->files->get('file'); // Récupère le fichier téléchargé

        if (!$uploadedFile) {
            throw new BadRequestHttpException('"file" is required');
        }

        // Charger le fichier Excel
        $inputFileName = $uploadedFile->getRealPath();
        $objPHPExcel = PHPExcel_IOFactory::load($inputFileName);

        // Récupérer la première feuille
        $sheet = $objPHPExcel->getSheet(0); 

        // Récupérer toutes les données de la feuille sous forme de tableau
        $datas = $sheet->toArray(null, true, true, true);  // Convertir en tableau associatif

        // Supprimer la première ligne (l'entête)
        array_shift($datas);

        // Traitement des données
        $user_exist = array();
        $user_invited = array();

        foreach ($datas as $data) {
            $email = $data['email'];  // Récupère l'email de chaque ligne
            
            $user = $this->em->getRepository('App:User')->findOneByEmail($email);
            
            if (is_object($user)) {
                $user_exist[] = $user->getEmail();
            } else {
                $configuration = new Configuration();
                $configuration->setValue($email);
                $configuration->setPropertyID('USER_INVITED');
                $configuration->setCompany($this->user->getCompany());
                $user_invited[] = $email;
                
                $this->em->persist($configuration);
                $this->dispatcher->dispatch(UserInvitedConfEvent::NAME, new UserInvitedConfEvent($configuration, $this->user));
            }
        }*/

        $this->em->flush();
        $result = Array('user_invited'=>$user_invited,'user_existed'=>$user_exist);



//         if(count(file($uploadedFile)) == 2){
//             if(count($datas) <= 1){
//                 $datas = explode(';', $datas);
//             }
//             $datas = [$datas];
//         }


        // foreach ($datas as $key=>$data){
            // $newkey = $key + 1;
            // $ret = $this->compService->createCompanyAndUser($data, $newkey, $this->user, true);
            // if(!is_object($ret)){
            //     unset($log["result"]);
            //     $log[$key] = $ret;
            // }
        // }

        $response = new Response(
            $serializer->serialize($result, 'json'),
            Response::HTTP_OK,
            ['Content-type' => 'application/json']
        );
        return $response;
    }

}
