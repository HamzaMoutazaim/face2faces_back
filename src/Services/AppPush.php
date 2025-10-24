<?php

namespace App\Services;
require_once '/var/www/prod/api/vendor/autoload.php';
use App\Entity\Message;
use Doctrine\ORM\EntityManagerInterface;
use RMS\PushNotificationsBundle\Message\iOSMessage;
use RMS\PushNotificationsBundle\Service\OS\AppleNotification;
//use Firebase\JWT\JWT;
require_once '/var/www/prod/api/vendor/firebase/php-jwt/src/JWT.php';
//require './../vendor/autoload.php';
//require_once '/var/www/prod/api/vendor/autoload.php';
//var_dump(class_exists('Firebase\JWT\JWT'));
//require_once __DIR__ . '/../../vendor/autoload.php';

//use Firebase\JWT\JWT;

//"firebase/php-jwt": "^6.4"

class AppPush
{
    protected $notification;
    private $em;

    public function __construct(AppleNotification $notification, EntityManagerInterface $em)
    {
        $this->notification         = $notification;
        $this->em                   = $em;
    }

    public function send($notification)
    {
        if(strtolower($notification['platform']) == 'ios' && $notification['deviceToken']){
            $this->sendIOS($notification);
        }else if(strtolower($notification['platform']) == 'android' && $notification['deviceToken']){
            $this->sendANDROID($notification);
        }
    }

    public function sendIOS($notification)
    {
        $deviceToken = $notification['deviceToken'];
        $message     = new iOSMessage();

        $recipient   = $this->em->getRepository('App:User')->findOneBy(['pushToken'=>$deviceToken]);
        //$badge       = $this->em->getRepository('App:Message')->getNotifNotAnswer($recipient);
        //$badge       = $badge[0]["total"];
        $sent        = $this->em->getRepository("App:Message")->getNotifSent($recipient);
        $recv        = $this->em->getRepository("App:Message")->getNotifNotAnswer($recipient);
        $copy        = $this->em->getRepository("App:Copy")->getNotifTotallByUser($recipient);
        $answerRead  = $this->em->getRepository("App:Message")->getNotifReceiveNotReceive($recipient);
        $total       = $copy[0]["total"] + $recv[0]["total"] + $sent[0]["total"] + $answerRead[0]["total"];
        $badge       = $total;

        if($notification['silent']){
            $message->setMessage(['content-available'=> 1]);
        }else{
            $message->setMessage(['title'=> $notification['title'], 'body'=>$notification['body'], 'badge' => $badge]);
        }

        $message->setAPSBadge(1);
        if($notification['sound']) $message->setAPSSound($notification['sound']);

        $isSilent = $notification['silent'] ? 1 : 0;

        $message->setAPSContentAvailable(1);
        $body = array(
            'fullname'    => $notification['title'],
            'libelle'     => $notification['projectName'],
            'description' => $notification['body'],
            'idproject'   => $notification['projectId'] ? "/api/projects/".$notification['projectId'] : null,
            'messageId'   => $notification['messageId'],
            'actionId'    => $notification['actionId'] ? "/api/actions/".$notification['actionId'] : null,
            'isSilent'    => $isSilent,
            'number'      => $notification['number'],
            'type'        => $notification['type']
        );
        $message->setData($body);
        $message->setDeviceIdentifier($deviceToken);
        //$this->notification->send($message);

        // "Première ligne.\nDeuxième ligne.\nTroisième ligne."
        $payload = [
            "aps" => [
                'alert' => [
                    'title'=> $notification['title'],
                    'subtitle' => $notification['subtitle'],
                    'body' =>$notification['body'],
                ],
                'badge' => $badge,
                'sound' => $notification['sound'],
                'content-available' => 1
            ],
            'fullname'    => $notification['title'],
            'libelle'     => $notification['projectName'],
            'description' => $notification['body'],
            'idproject'   => $notification['projectId'] ? "/api/projects/".$notification['projectId'] : null,
            'messageId'   => $notification['messageId'],
            'actionId'    => $notification['actionId'] ? "/api/actions/".$notification['actionId'] : null,
            'boardId'     => $notification['boardId'] ? "/api/boards/".$notification['boardId'] : null,
            'isSilent'    => $isSilent,
            'number'      => $notification['number'],
            'type'        => $notification['type'],
            'sender'        => $notification['sender'],
            'subject'        => $notification['subject']
            /*
            "data" => [
                'fullname'    => $notification['title'],
                'libelle'     => $notification['projectName'],
                'description' => $notification['body'],
                'idproject'   => $notification['projectId'] ? "/api/projects/".$notification['projectId'] : null,
                'messageId'   => $notification['messageId'],
                'actionId'    => $notification['actionId'] ? "/api/actions/".$notification['actionId'] : null,
                'isSilent'    => $isSilent,
                'number'      => $notification['number'],
                'type'        => $notification['type']
            ]*/
        ];

        $http2ch = \curl_init();
        curl_setopt($http2ch, CURLOPT_HTTP_VERSION, CURL_HTTP_VERSION_2_0);


        $apple_cert 	 = '/var/www/prod/api/config/push/key.pem';
        if(!file_exists($apple_cert)){
            $apple_cert 	 = '/srv/api/config/push/key.pem';
        }

        $message 		 = json_encode($payload);
        $token 			 = $deviceToken;
        //$http2_server   = 'https://api.development.push.apple.com';   // or 'api.push.apple.com' if production
        $http2_server    = 'https://api.push.apple.com';   // or 'api.push.apple.com' if production
        $app_bundle_id   = 'com.facework';
        //sdqqdzdzq

        // close connection
        $status = $this->sendHTTP2Push($http2ch, $http2_server, $apple_cert, $app_bundle_id, $message, $token);
        /*echo "okkk";
        echo $status;
        echo "----";*/
        //dump("status ".$status);
    }

    public function sendANDROID($notification)
    {

        $registrationIds    = $notification['deviceToken'];
        //$registrationIds    = "fHT1mQODSeikWYdzM5hMyV:APA91bFOrzc7PJuut1pfLcDVpxRtuPaDxForH4LK-2HDNn5Cyt9xWuGXyRpb-dxbl0tThnSxOzOB0GAr5EPFbHFui-8aaaMlmKi71efOPQh6EmZzhMXtrHIKYL5gazfcFdxeT_8St7WD";
        //$API_ACCESS_KEY = "AAAAZcCdo1E:APA91bEitCXPg2XUcQpsWphitpNBtDUVskNwNC5qTf70YnziE55tPE2OpRjqLsokFrhodmiCttbV6uPX32c5rBbCoT-p4CnnR5DjSElq8IV1f14x9xEdezwm9M3WZm-C2lvktN1OAvcL";
        $API_ACCESS_KEY = "c-wtdyW8TUmZ4IfRkmYKMO:APA91bE2yJ-KDAO4EBD36fHNCMlVHBg8usyTpGAiK2Y1QV1Z4vTKOo9Fvn5VBwrSdVGwylHQHLBmIGCbvSsujMQp3MWPEGUzgH4KGW9xxuoxqwLncxNATg8";

        $msg = [
            'icon' => 'ic_stat_distriqt_default',
            'alert' => $notification['projectName'],
            'title' => $notification['title'],
            'body' => $notification['body'],
            'sound' => $notification['sound'] ? $notification['sound'] : 'default',
            'vibrate' => 'true',
            'priority'  => 'high'
        ];

        $customData = array(
            'fullname'     => $notification['title'],
            'libelle'      => $notification['projectName'],
            'description'  => $notification['body'],
            'idproject'    => $notification['projectId'] ? "/api/projects/".$notification['projectId'] : null,
            'messageId'    => $notification['messageId'],
            'actionId'     => $notification['actionId'] ? "/api/actions/".$notification['actionId'] : null,
            'boardId'      => $notification['boardId'] ? "/api/boards/".$notification['boardId'] : null,
            'number'       => $notification['number'],
            'type'         => $notification['type'],
            'sender'        => $notification['sender'],
            'subject'        => $notification['subject']
        );

        /*$fields = array
        (
            'to'			=> $registrationIds,
            'notification'	=> $msg,
            'data'   		=> $customData
        );*/
        $fields = [
            'message' => [
                'token' => $registrationIds, // Utilisez ici le token du device
                'notification' => [
                    'title' => $notification['title'],
                    'body' => $notification['body'],
                ],
                'data' => $customData
            ]
        ];

        /*$headers = array
        (
            'Authorization: key=' . $API_ACCESS_KEY,
            'Content-Type: application/json'
        );*/
        $privateKeyFile = '/var/www/prod/api/src/Services/facework-d4584-c2dda0d2930d.json';
        
        $json = json_decode(file_get_contents($privateKeyFile), true);

        // Récupérer la clé privée et les informations nécessaires
        $privateKey = $json['private_key'];
        $clientEmail = $json['client_email'];

        // Définir les claims (revendications) pour le JWT
        $issuedAt = time();
        $expirationTime = $issuedAt + 3600;  // Token valable 1 heure
        $audience = 'https://fcm.googleapis.com/';
        //die($clientEmail);

        $payload = [
            'iss' => $clientEmail,         // L'email du client
            'sub' => $clientEmail,         // Le client sous
            'aud' => $audience,            // L'audience de l'API
            'iat' => $issuedAt,            // Heure d'émission
            'exp' => $expirationTime       // Heure d'expiration
        ];

        // Signer le JWT avec la clé privée
        $jwt = \Firebase\JWT\JWT::encode($payload, $privateKey, 'RS256');
        // Préparer l'en-tête avec le jeton d'accès
        $headers = [
            'Authorization: Bearer ' . $jwt,
            'Content-Type: application/json'
        ];

        $ch = \curl_init();
        
        //curl_setopt( $ch,CURLOPT_URL, 'https://fcm.googleapis.com/fcm/send' );
        curl_setopt( $ch,CURLOPT_URL, 'https://fcm.googleapis.com/v1/projects/facework-d4584/messages:send' );
        curl_setopt( $ch,CURLOPT_POST, true );
        curl_setopt( $ch,CURLOPT_HTTPHEADER, $headers );
        curl_setopt( $ch,CURLOPT_RETURNTRANSFER, true );
        curl_setopt( $ch,CURLOPT_SSL_VERIFYPEER, false );
        curl_setopt( $ch,CURLOPT_POSTFIELDS, json_encode( $fields ) );
        $result = curl_exec($ch );
        curl_close( $ch );
        //die($result);
    }


    function sendHTTP2Push($http2ch, $http2_server, $apple_cert, $app_bundle_id, $message, $token) {

        $milliseconds = round(microtime(true) * 1000);

        // url (endpoint)
        $url = "{$http2_server}/3/device/{$token}";

        // certificate
        // $cert = realpath($apple_cert);
        $cert = $apple_cert;

        // headers
        $headers = array(
            "apns-topic: {$app_bundle_id}",
            "User-Agent: My Sender"
        );

        /*
        $message = json_encode([
            "aps" => [
                "alert" => "Hello, World!",
                "badge" => 1,
                "sound" => "default"
            ]
            ]);*/
        // other curl options
        curl_setopt_array($http2ch, array(
            CURLOPT_URL => "{$url}",
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_PORT => 443,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_POST => TRUE,
            CURLOPT_POSTFIELDS => $message,
            CURLOPT_SSL_VERIFYHOST => 0,
            //CURLOPT_RETURNTRANSFER => TRUE,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_USERPWD        => "",
            CURLOPT_SSLCERTPASSWD => "",
            CURLOPT_HEADER => 0

            /*
            CURLOPT_SSLCERT => $cert,
            // CURLOPT_SSLKEYPASSWD => 'facework',
            CURLOPT_HEADER => 1
            */
        ));
        curl_setopt($http2ch, CURLOPT_VERBOSE, true);
        curl_setopt($http2ch, CURLOPT_SSLVERSION, CURL_SSLVERSION_TLSv1_2);
        curl_setopt($http2ch, CURLINFO_HEADER_OUT, true);
        $values=curl_version();
        if(!$cert || !is_readable($cert)){
            die("error: file is not readable! realpath: \"{$cert}\" - working dir: \"".getcwd()."\" effective user: ".print_r(posix_getpwuid(posix_geteuid()),true));
        }
        curl_setopt($http2ch, CURLOPT_SSLCERT, $cert);
        curl_setopt($http2ch, CURLOPT_SSLKEYTYPE, 'PEM');
        $version = curl_version();
        //$result = curl_exec($http2ch);
        
        $result = curl_exec($http2ch);
        //echo "test".$result."ddd";

        $info = curl_getinfo($http2ch); 
        //echo "ok".$result;
        //echo "CURL Info: " . print_r($info, true);
        
        if ($result === FALSE) {
          echo 'Curl failed with error: ' . curl_error($http2ch);
        }
        
        $status = curl_getinfo($http2ch, CURLINFO_HTTP_CODE);
        $duration = round(microtime(true) * 1000) - $milliseconds;

        /*
        // go...
        $result = curl_exec($http2ch);


        if ($result === FALSE) {
            //echo 'Curl failed with error: ' . curl_error($http2ch);
        }

        // get respnse
        $status = curl_getinfo($http2ch, CURLINFO_HTTP_CODE);

        $duration = round(microtime(true) * 1000) - $milliseconds;
        */

//    echo $duration;

        return $status;
    }

}
