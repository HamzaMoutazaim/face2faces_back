<?php
namespace App\Controller;

use Stripe\Stripe;
use Stripe\Webhook;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpFoundation\JsonResponse;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use App\Entity\Payment;

class StripeWebhookController extends AbstractController
{

    private $em;

    public function __construct(EntityManagerInterface $em)
    {
        $this->em = $em;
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

    /**
     * @Route("/api/webhook/stripe", name="evenstripe", methods={"POST"})
     */
    public function handleStripeWebhook(Request $request): JsonResponse
    {
        $stripeSecretKey = $_ENV['STRIPE_SECRET_KEY'];
        Stripe::setApiKey($stripeSecretKey);
        
        // Récupérer la clé secrète du webhook depuis .env
       // $endpointSecret = 'whsec_hMkXBShRCWElB77a2bOzHrEgYawiKIbs';
        $endpointSecret = 'whsec_sbWmU3id0JS6QcINxvNY55bzAvvJbukz';
        $payload = $request->getContent();
        $sigHeader = $request->headers->get('stripe-signature');

        try {
            $event = Webhook::constructEvent($payload, $sigHeader, $endpointSecret);
        } catch (\Exception $e) {
            return new JsonResponse(['error' => $e->getMessage()], 400);
        }

        if ($event->type === 'checkout.session.completed') {
            $session = $event->data->object;

            if ($session->payment_status === 'paid') {
                $customerEmail = $session->customer_email;
                $user = $this->em->getRepository('App:User')->findOneBy(['email' => $customerEmail]);

                if ($user) {
                    // Récupération des métadonnées
                    $packType = $session->metadata->packType ?? 'free';
                    $userCount = $session->metadata->userCount ?? 0;
                    $amountPaid = $session->metadata->amount ?? ($session->amount_total / 100); // Sécurité si la metadata est absente
                    $storageAdded = $this->getStorageForPack($packType);

                    // 💰 Enregistrement du paiement
                    $payment = new Payment();
                    $payment->setAmount($amountPaid);
                    $payment->setPaymentDate(new \DateTime());
                    $payment->setStatus('success');
                    $payment->setUser($user);
                    $payment->setCompany($user->getCompany());
                    $payment->setPaymentMethod('Stripe');
                    $payment->setUserCount($userCount);
                    $payment->setStripePaymentId($session->id);
                    $user->setFirstConnection(true);

                    $this->em->persist($payment);

                    // Mise à jour de l'entreprise
                    $company = $user->getCompany();
                    if ($company) {
                        $company->setStoragePaid($storageAdded);
                        $company->setPaymentDate(new \DateTime());
                        $company->setSubscriptionId($session->subscription);
                        $company->setHasPaid(true);
                        $currentDate = new \DateTime();
                        $company->setSubscriptionEndDate($currentDate->modify('+1 month'));
                        $company->setSubscriptionPack($packType);
                        $this->em->persist($company);
                    }

                    // Mise à jour du stockage
                    $companyStorage = $this->em->getRepository('App:CompanyStorage')->findOneBy(['company' => $company]);
                    if ($companyStorage) {
                        $companyStorage->setTotalStorage($storageAdded);
                        $companyStorage->setStorageFree($storageAdded - $companyStorage->getStorageUsed());
                        $companyStorage->setDateModified(new \DateTime());
                        $this->em->persist($companyStorage);
                    }

                    
                    $this->em->flush();
                }
            }
        } 
        if ($event->type === 'customer.subscription.updated') {
            $subscription = $event->data->object;

            // On récupère le price du nouvel abonnement
            $priceId = $subscription->items->data[0]->price->id;
            //$paymentStripeId = $subscription->items->data[0]->id;
            $amountPaid = $subscription->items->data[0]->price->unit_amount / 100; // en euros

            // Convertir priceId -> packType
            $packType = $this->mapPriceToPack($priceId);
            //$packType = $prices[$priceId];
            $storageAdded = $this->getStorageForPack($packType);

            // Récupérer la company via l’abonnement
            $company = $this->em->getRepository('App:Company')->findOneBy([
                'subscriptionId' => $subscription->id
            ]);

            if ($company) {
                $company->setSubscriptionPack($packType);
                $company->setStoragePaid($storageAdded);
                $currentDate = new \DateTime();
                $company->setSubscriptionEndDate($currentDate->modify('+1 month'));
                //$company->setSubscriptionEndDate((new \DateTime())->setTimestamp($subscription->current_period_end));
                $this->em->persist($company);

                // Update stockage lié
                $companyStorage = $this->em->getRepository('App:CompanyStorage')->findOneBy(['company' => $company]);
                if ($companyStorage) {
                    $companyStorage->setTotalStorage($storageAdded);
                    $companyStorage->setStorageFree($storageAdded - $companyStorage->getStorageUsed());
                    $companyStorage->setDateModified(new \DateTime());
                    $this->em->persist($companyStorage);
                }

                $this->em->flush();
            }
        }
        if ($event->type === 'invoice.payment_succeeded') {
            $invoice = $event->data->object;

            $subscriptionId = $invoice->subscription;
            $amountPaid = $invoice->amount_paid / 100; // en euros

            $company = $this->em->getRepository('App:Company')->findOneBy([
                'subscriptionId' => $subscriptionId
            ]);

            if ($company) {
                // Enregistrer un "Payment" en DB
                $payment = new Payment();
                $payment->setAmount($amountPaid);
                $payment->setPaymentDate(new \DateTime());
                $payment->setStatus('success');
                $payment->setCompany($company);
                $payment->setPaymentMethod('Stripe');
                $payment->setStripePaymentId($invoice->id);

                $this->em->persist($payment);
                $this->em->flush();
            }
        }


        return new JsonResponse(['message' => 'Webhook reçu et traité']);
    }

    private function mapPriceToPack(string $priceId): string
    {
        return [
            'price_1SDQeUFqvuHDQiWGvB21rZLL' => 'starter',
            'price_1SDQfsFqvuHDQiWGzAHHB0Jx' => 'basic',
            'price_1SDQg3FqvuHDQiWGDBSK7sQR' => 'medium',
            'price_1SDQgFFqvuHDQiWG3WgXxi25' => 'pro',
            'price_1SDQgRFqvuHDQiWGgYyClZST' => 'gold',
        ][$priceId] ?? 'unknown';
    }

}
