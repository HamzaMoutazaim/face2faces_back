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


final class UpgradePackAction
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
        //$user = $this->em->getRepository("App:User")->findOneBy(["email"=>"mimounfiras1994@gmail.com"]);
        $customerEmail = $this->user->getEmail();
        $userId = $this->user->getId();
        $data = json_decode($request->getContent(), true);
        $token = $data['token'] ?? null;
        $packType = $data['packType'] ?? null;
        //$subscriptionId = $data['subscriptionId'] ?? null;
        $storageAdded = $this->getStorageForPack($packType);
        $amount = $this->getAmountForPack($packType);
        $company = $this->user->getCompany();
        $subscriptionId = $company->getSubscriptionId();
        $numUsersInCompany = $this->em->getRepository("App:User")->count(['company' => $company]);
        //$amount = $numUsersInCompany * 2.99 * 100;
        //$price = $data['price']; // Récupérer le prix envoyé depuis Angular
        if($company->getSubscriptionPack() === $packType){
            throw new \InvalidArgumentException('Vous êtes déjà sur l’offre '.$packType.'.');
        }

        try {
            $session = $this->stripeService->upgradePack($subscriptionId, $packType, $customerEmail, $userId, $numUsersInCompany);
            //return new JsonResponse(['id' => $session->id]);
            return new JsonResponse([
                'status' => 'success',
                'currentPack' => $packType,
                'subscriptionId' => $session->id,
                'currentPeriodEnd' => $session->current_period_end,
            ]);
        } catch (\Exception $e) {
            return new JsonResponse(['error' => $e->getMessage()], 500);
        }
    }
}
