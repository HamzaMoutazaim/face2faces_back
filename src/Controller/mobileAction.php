<?php

namespace App\Controller;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\Translation\TranslatorInterface;

final class mobileAction
{
    protected $mailer;
    protected $container;
    protected $translator;

    public function __construct(ContainerInterface $container, TranslatorInterface $translator)
    {
        $this->container = $container;
        $this->translator = $translator;
    }

    public function __invoke(Request $request)
    {


        $url     = $request->get('url', null);
        if($url && strlen($url) > 8 && substr($url, 0, 8) == 'facework') {
            header('Location: '.$url);
            die('ok');
        }


        $iPod    = stripos($_SERVER['HTTP_USER_AGENT'],"iPod");
        $iPhone  = stripos($_SERVER['HTTP_USER_AGENT'],"iPhone");
        $iPad    = stripos($_SERVER['HTTP_USER_AGENT'],"iPad");
        $Android = stripos($_SERVER['HTTP_USER_AGENT'],"Android");
        $webOS   = stripos($_SERVER['HTTP_USER_AGENT'],"webOS");

        if($Android){
            header('Location: https://play.google.com/store/apps/details?id=faceAndYou.com');
        }else{
            header('Location: https://itunes.apple.com/fr/app/faceandyou/id1164056989?mt=8');
        }
        return ["result"=>true];
    }
}
