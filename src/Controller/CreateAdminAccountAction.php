<?php
namespace App\Controller;

use Stripe\Stripe;
use Stripe\Account;
use Stripe\Exception\ApiErrorException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class CreateAdminAccountAction
{

    public function __construct()
    {
        $stripeSecretKey = $_ENV['STRIPE_SECRET_KEY'];
        Stripe::setApiKey($stripeSecretKey);
    }

    public function __invoke(Request $request)
    {
        try {
            // Créer un compte Stripe Connect pour l'administrateur
            $account = \Stripe\Account::create([
                'type' => 'express',
                'country' => 'FR',
                'email' => 'firasmm847@gmail.com',
            ]);

            // Créer un lien d'inscription
            $accountLink = \Stripe\AccountLink::create([
                'account' => $account->id,
                //'refresh_url' => 'https://example.com/reauth', // URL pour rediriger en cas d'échec
                //'return_url' => 'https://example.com/success', // URL à rediriger après l'inscription
                'refresh_url' => 'https://app.face2faces.com/', // URL pour rediriger en cas d'échec
                'return_url' => 'https://app.facerh.com/', // URL à rediriger après l'inscription
                'type' => 'account_onboarding',
            ]);

            // Rediriger l'utilisateur vers l'URL d'inscription
            return new Response(sprintf("Redirect to: %s", $accountLink->url)); // Affiche l'URL pour vérification
        } catch (ApiErrorException $e) {
            return new Response("Error: " . $e->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
