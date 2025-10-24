<?php

namespace App\Controller;
use Symfony\Component\HttpFoundation\Request;
use App\Services\AppMailer;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\Translation\TranslatorInterface;

final class ContactUsAction
{
    protected $mailer;
    protected $container;
    protected $translator;

    public function __construct(AppMailer $mailer, ContainerInterface $container, TranslatorInterface $translator)
    {
        $this->mailer = $mailer;
        $this->container = $container;
        $this->translator = $translator;
    }

    public function __invoke(Request $request)
    {
        $type      = $request->get("type");
        $object    = $request->get("object");
        $givenName = $request->get("givenName");
        $lastName  = $request->get("lastName");
        $email     = $request->get("email");
        $message   = $request->get("message");

        $this->mailer->send([
            'type' => 'emails/contact-us',
            'nature' => $type,
            'object' => $object,
            'givenName' => $givenName,
            'lastName' => $lastName,
            'email' => $email,
            'message' => $message,
            //'recipients' => ['forda@yopmail.com'],
            'recipients' => [$this->container->getParameter('app_admin')],
            'subject' => $this->translator->trans('email.contactus.subject', [], 'email')
        ]);

        return ["result"=>true];
    }
}
