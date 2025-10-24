<?php
// src/Controller/PaymentController.php
namespace App\Controller;

use Stripe\Stripe;
use Stripe\Charge;
use App\Entity\Payment;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;

final class PaymentController
{
    private $em;
    private $user;
    private $authorizationChecker;
    private $stripeSecretKey;

    public function __construct(EntityManagerInterface $em, TokenStorageInterface $tokenStorage, AuthorizationCheckerInterface $authChecker, ParameterBagInterface $params)
    {
        $this->em = $em;
        $this->user = $tokenStorage->getToken()->getUser();
        $this->authorizationChecker = $authChecker;
        $this->stripeSecretKey = $params->get('stripe_key_dev'); // Récupère la clé secrète
    }

    public function getStorageForPack($packType) {
        switch ($packType) {
            case 'free':
                return 5 * 1024 * 1024 * 1024; // 5 Go
            case 'premium':
                return 10 * 1024 * 1024 * 1024; // 10 Go
            case 'gold':
                return 20 * 1024 * 1024 * 1024; // 20 Go
            default:
                return 0; // Aucun stockage
        }
    }

    public function getAmountForPack($packType) {
        switch ($packType) {
            case 'free':
                return 1*100; // Montant pour le pack gratuit
            case 'premium':
                return 2 * 100; // 10 USD en cents
            case 'gold':
                return 3 * 100; // 20 USD en cents
            default:
                throw new \InvalidArgumentException('Invalid pack type');
        }
    }

    public function __invoke(Request $request)
    {
        $pack = $request->get('pack');
        // Vérifie les autorisations
        if (!$this->authorizationChecker->isGranted('ROLE_USER')) {
            throw new BadRequestHttpException('Access denied');
        }

        $data = json_decode($request->getContent(), true);
        $token = $data['token'] ?? null;
        $packType = $data['packType'] ?? null;
        $storageAdded = $this->getStorageForPack($packType);
        $amount = $this->getAmountForPack($packType);

        if (!$token) {
            throw new BadRequestHttpException('"token" is required');
        }

        $stripeSecretKey = $_ENV['STRIPE_SECRET_KEY'];
        Stripe::setApiKey($stripeSecretKey);
        
        try {
            $charge = Charge::create([
                'amount' => $amount, // Montant en cents
                'currency' => 'usd',
                'description' => 'Achat test',
                'source' => $token,
            ]);
            $payment = new Payment();
            $payment->setAmount($charge->amount / 100); // Montant en dollars
            $payment->setPaymentDate(new \DateTime()); // Date actuelle
            $payment->setStatus('success'); // Statut du paiement
            $payment->setUser($this->user); // L'utilisateur qui a effectué le paiement
            // Associe le compte de l'entreprise si nécessaire
            $payment->setCompany($this->user->getCompany()); // Uncomment if necessary
            $payment->setPaymentMethod('Stripe'); // Méthode de paiement
            $payment->setStripePaymentId($charge->id); // ID du paiement Stripe

            $company = $this->user->getCompany();
            //$companyStorage = $company->getCompanyStorage();
            $companyStorage = $this->em->getRepository('App:CompanyStorage')->findOneBy(['company' => $company]);
            $company->setStoragePaid($company->getStoragePaid() + $storageAdded);
            $company->setPaymentDate(new \DateTime()); // Met à jour la date du dernier paiement
            $company->setHasPaid(true); // Indique que l'entreprise a payé
            // Enregistrer le paiement et mettre à jour l'entreprise dans la base de données
            if ($companyStorage != null) {
                $companyStorage->setTotalStorage($companyStorage->getTotalStorage() + $storageAdded);
                $companyStorage->setStorageFree($companyStorage->getStorageFree() + $storageAdded);
                $companyStorage->setDateModified(new \DateTime());
                $this->em->persist($companyStorage);
            }

            $this->em->persist($company);

            // Enregistrer le paiement dans la base de données
            $this->em->persist($payment);
            $this->em->flush();

            return new JsonResponse(['status' => 'success', 'charge' => $charge]);
        } catch (\Exception $e) {
            return new JsonResponse(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }
}
