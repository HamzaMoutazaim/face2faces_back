<?php

namespace App\Controller;
use App\Services\StripeService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use App\Services\AppMailer;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Translation\TranslatorInterface;
use Symfony\Component\Routing\RouterInterface;
use Stripe\Stripe;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;


final class PreviewUpPackAction
{
    protected $mailer;
    protected $container;
    protected $translator;
    protected $router;
    protected $stripeService;
    protected $em;
    private $user;

    public function __construct(EntityManagerInterface $entityManager, TokenStorageInterface $tokenStorage, StripeService $stripeService, RouterInterface $router, AppMailer $mailer, ContainerInterface $container, TranslatorInterface $translator)
    {
        $this->mailer        = $mailer;
        $this->container     = $container;
        $this->translator    = $translator;
        $this->router        = $router;
        $this->stripeService = $stripeService;
        $this->em            = $entityManager;
        $this->user = $tokenStorage->getToken()->getUser();
    }

    public function getStorageForPack($packType) {
        switch ($packType) {
            case 'starter':
                return 5 * 1024 * 1024 * 1024; // 5 Go
            case 'basic':
                return 10 * 1024 * 1024 * 1024; // 10 Go
            case 'medium':
                return 25 * 1024 * 1024 * 1024; // 20 Go
            case 'pro':
                return 50 * 1024 * 1024 * 1024; // 20 Go
            case 'gold':
                return 100 * 1024 * 1024 * 1024; // 20 Go
            default:
                return 0; // Aucun stockage
        }
    }

    public function getAmountForPack($packType) {
        switch ($packType) {
            case 'starter':
                return 30*100; // Montant pour le pack gratuit
            case 'basic':
                return 50*100; // Montant pour le pack gratuit
            case 'medium':
                return 100 * 100; // 10 USD en cents
            case 'pro':
                return 170 * 100; // 10 USD en cents
            case 'gold':
                return 300 * 100; // 20 USD en cents
            default:
                throw new \InvalidArgumentException('Invalid pack type');
        }
    }

    public function __invoke(Request $request)
    {
        $user = $this->user;
        $company = $user->getCompany();
        $subscriptionId = $company->getSubscriptionId();

        $data = json_decode($request->getContent(), true);
        $newPackType = $data['packType'] ?? null;

        if (!$newPackType) {
            return new JsonResponse(['error' => 'PackType manquant'], 400);
        }

        $stripeSecretKey = $_ENV['STRIPE_SECRET_KEY'];
        Stripe::setApiKey($stripeSecretKey);

        try {
            // Récupère l'ID de l'item de l'abonnement existant
            $subscriptionItemId = $company->getSubscriptionId(); // à adapter selon ton modèle

            // Récupération du prix Stripe pour le nouveau pack
            $prices = [
                'starter' => 'price_1SDQeUFqvuHDQiWGvB21rZLL',
                'basic'   => 'price_1SDQfsFqvuHDQiWGzAHHB0Jx',
                'medium'  => 'price_1SDQg3FqvuHDQiWGDBSK7sQR',
                'pro'     => 'price_1SDQgFFqvuHDQiWG3WgXxi25',
                'gold'    => 'price_1SDQgRFqvuHDQiWGgYyClZST',
            ];

            if (!isset($prices[$newPackType])) {
                return new JsonResponse(['error' => 'Pack invalide'], 400);
            }

            // ⚡ Simule la facture à venir
            $upcomingInvoice = \Stripe\Invoice::upcoming([
                'customer' => $user->getStripeCustomerId(),
                'subscription' => $subscriptionId,
                'subscription_items' => [
                    [
                        'id' => $subscriptionItemId,
                        'price' => $prices[$newPackType],
                    ],
                ],
                'subscription_proration_behavior' => 'create_prorations',
            ]);

            // Montant à payer maintenant et montant mensuel
            $amountNow = $upcomingInvoice->amount_due; // en cents
            $amountMonthly = $upcomingInvoice->lines->data[0]->price->unit_amount; // en cents

            return new JsonResponse([
                'amountNow' => $amountNow,
                'amountMonthly' => $amountMonthly
            ]);
        } catch (\Exception $e) {
            return new JsonResponse(['error' => $e->getMessage()], 500);
        }
    }
}
