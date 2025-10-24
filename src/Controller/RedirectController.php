<?php
namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class RedirectController extends AbstractController
{
    /**
     * @Route("/redirect", name="redirect")
     */
    public function redirectAction(Request $request): Response
    {
        $userAgent = $request->headers->get('User-Agent');
        $mobileLink = 'facework://';
        $desktopLink = 'https://app.face2faces.com/';

        $invitations = $request->query->get('invitations');
        $project = $request->query->get('project');
        $message = $request->query->get('message');
        $login = $request->query->get('login');
        $token = $request->query->get('token');
        $type = $request->query->get('type');
        $register = $request->query->get('register');

        if ($invitations) {
            $mobileLink = 'facework://Invitation';
            $desktopLink = 'https://app.face2faces.com/';
        } elseif ($login) {
            $mobileLink = 'facework://';
            $desktopLink = 'https://app.face2faces.com/';
        }elseif ($project) {
            $mobileLink = 'facework://Project/'.$project.'/'.$message;
            $desktopLink = 'https://app.face2faces.com/project/details/'.$project.'/'.$message.'/'.$type;
        } elseif ($token) {
            $mobileLink = 'facework://VerifCode/'.$token;
            $desktopLink = 'https://app.face2faces.com/login/'.$token;
        } elseif ($register) {
            $mobileLink = 'facework://';
            $desktopLink = 'https://app.face2faces.com/CompanyRegister';
        } else {
            // Default redirection if no specific parameter is provided
            $mobileLink = 'facework://';
            $desktopLink = 'https://app.face2faces.com/';
        }
        /*
        if (preg_match('/Mobi|Android/i', $userAgent)) {
            return $this->render('redirect/redirect_page.html.twig', [
                'mobileLink' => $mobileLink, // Lien vers l'application
                'desktopLink' => $desktopLink, // Lien vers le site web
            ]);
        } else {
            return $this->redirect($desktopLink); // Redirection vers le site web si desktop
        }
        */
        if (preg_match('/Mobi|Android/i', $userAgent)) {
            return $this->redirect($mobileLink);
        } else {
            return $this->redirect($desktopLink);
        }
    }
}
