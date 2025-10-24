<?php

$http2ch = \curl_init();
curl_setopt($http2ch, CURLOPT_HTTP_VERSION, CURL_HTTP_VERSION_2_0);


$apple_cert 	 = 'pushcert.pem';
if(!file_exists($apple_cert)){
    echo 'not existed';
    //$apple_cert 	 = '/srv/api/config/push/key.pem';
}
$payload = [
    "aps" => [
        'alert' => [
            'title'=> 'spool',
            'body' =>'test spool',
        ],
        'badge' => '22',
        'sound' => 'default',
        'content-available' => 1
    ]
];
$message 		 = json_encode($payload);
//$message = '{"aps":{"alert":"test notif!","sound":"default"}}';
$token 			 = 'f4f1bc4392969965dafadef4b78b415b60f1e2110f67398ed583bc6b9449c81d';
//$http2_server   = 'https://api.development.push.apple.com';   // or 'api.push.apple.com' if production
$http2_server    = 'https://api.push.apple.com';   // or 'api.push.apple.com' if production
$app_bundle_id   = 'faceEvent.com';

$status = sendHTTP2Push($http2ch, $http2_server, $apple_cert, $app_bundle_id, $message, $token); 
echo 'response'.$status; 


    
    function sendHTTP2Push($http2ch, $http2_server, $apple_cert, $app_bundle_id, $message, $token) {

        $milliseconds = round(microtime(true) * 1000);

        // url (endpoint)
        $url = "{$http2_server}/3/device/{$token}";
        //echo "url ".$url;
        // certificate
        // $cert = realpath($apple_cert);
        $cert = $apple_cert;
        //echo 'key = '.$cert;

        // headers
        $headers = array(
            "apns-topic: {$app_bundle_id}",
            "User-Agent: My Sender"
        );

        // other curl options
        curl_setopt_array($http2ch, array(
            CURLOPT_URL => "{$url}",
            CURLOPT_PORT => 443,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_POST => TRUE,
            CURLOPT_POSTFIELDS => $message,
            CURLOPT_RETURNTRANSFER => TRUE,
            //CURLOPT_TIMEOUT => 30,
            CURLOPT_SSL_VERIFYPEER => 0,

            CURLOPT_SSL_VERIFYHOST => 0,

            CURLOPT_SSLCERTPASSWD        => "Complices",

            CURLOPT_RETURNTRANSFER => true,

            CURLOPT_HEADER => true
        ));

        // go...
        $result = curl_exec($http2ch);


        if ($result === FALSE) {
            echo 'Curl failed with error: ' . curl_error($http2ch);
        }

        // get respnse
        $status = curl_getinfo($http2ch, CURLINFO_HTTP_CODE);

        $duration = round(microtime(true) * 1000) - $milliseconds;

//    echo $duration;

        return $status;
    }


?>