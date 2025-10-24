<?php

namespace App\Controller;
use App\Entity\User;
use App\Services\StripeService;
use Symfony\Component\HttpFoundation\Request;
use App\Services\AppMailer;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Translation\TranslatorInterface;
use Stripe\Stripe;

final class StripeCreateCustomerAction
{
    protected $mailer;
    protected $container;
    protected $translator;
    protected $stripeService;
    protected $user;

    public function __construct(StripeService $stripeService, TokenStorageInterface $tokenStorage, AppMailer $mailer, ContainerInterface $container, TranslatorInterface $translator)
    {
        $this->mailer        = $mailer;
        $this->container     = $container;
        $this->translator    = $translator;
        $this->stripeService = $stripeService;
        $this->user          = $tokenStorage->getToken()->getUser();
    }

    public function __invoke(Request $request)
    {
        $stripe_id = $this->stripeService->createOrGetCustomer($this->user);
        $stripe_id = $this->stripeService->createPaymentMethod($this->user);


        return new Response(json_encode(['result'=>true]), Response::HTTP_OK, array('content-type' => 'application/json'));

    }
}
