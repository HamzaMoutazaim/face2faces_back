<?php

namespace App\Controller;
use Symfony\Component\HttpFoundation\Request;
use App\Services\AppMailer;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\Translation\TranslatorInterface;
use Stripe\Stripe;

final class CheckoutSuccessAction
{
    protected $mailer;
    protected $container;
    protected $translator;

    public function __construct(AppMailer $mailer, ContainerInterface $container, TranslatorInterface $translator)
    {
        $this->mailer      = $mailer;
        $this->container   = $container;
        $this->translator  = $translator;
    }

    public function __invoke(Request $request)
    {
        echo var_dump($_POST);
        die('ok');
    }
}
