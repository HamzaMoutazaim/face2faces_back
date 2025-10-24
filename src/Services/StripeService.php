<?php
namespace App\Services;

use App\Entity\Company;
use App\Entity\User;
use GuzzleHttp\ClientInterface;
use Stripe\Stripe;
use Stripe\Subscription;
use Stripe\Checkout\Session;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Csrf\TokenStorage\TokenStorageInterface;
use Vich\UploaderBundle\Storage\StorageInterface;

class StripeService
{

    private $em;

    public function __construct(ClientInterface $client, EntityManagerInterface $entityManager, TokenStorageInterface $tokenStorage, StorageInterface $storage, ContainerInterface $container){
        $this->em           = $entityManager;
        $this->tokenStorage = $tokenStorage;
        $this->guzzle       = $client;
        $this->storage      = $storage;
        $this->container    = $container;
        Stripe::setApiKey($this->container->getParameter('stripe_key_dev'));
    }

    public function createOrGetCustomer(User $user){
        $userCompany        = $user->getUserCompanies();
        $company            = count($userCompany) ? $userCompany[0]->getCompany() : null;

        if($company && $company->getStripeId() != null)  return $company->getStripeId();
        if(!$company)       return false;

        return $this->createCustomer($user, $company);
    }

    public function createCustomer(User $user, Company $company){
        $customer  = \Stripe\Customer::create([
            'email' => $user->getEmail(),
            'name'  => $user->getFullName()
        ]);

        if($customer && isset($customer['id'])){
            $company->setStripeId($customer['id']);
            $this->em->persist($company);
            $this->em->flush();
            return $customer['id'];
        }
        return false;
    }

    public function createPaymentMethod(Company $company, $data){
        $payload = [
            'type' => 'card',
            'card' => [
                'number'     => $data['number'],
                'cvc'        => $data['cvc'],
                'exp_month'  => $data['exp_month'],
                'exp_year'   => $data['exp_year']
            ],
            'billing_details' => [
                'name'       => $data['name'],
                'address'    => [
                    'postal_code' => $data['postal_code']
                ],
            ],
            'pasted_fields' => 'number'
        ];

        $payment  = \Stripe\PaymentMethod::create($payload);

        return $payment;
    }

    public function createSubscription(Company $company){
        $payment_method = \Stripe\Subscription::create([
            'customer' => $company->getStripeId(),
            'items' => [
                [
                    'price' => 'price_1KQZuSDu2rCW4C2EMEKwjX75',
                    'quantity' => 3,
                ],
            ],
            'expand' => ['latest_invoice.payment_intent', 'plan.product'],
        ]);
    }


    public function createPaymentSession($price, $packType, $customerEmail, $userId, $numUsersInCompany): Session
    {
        $stripeSecretKey = $_ENV['STRIPE_SECRET_KEY'];
        Stripe::setApiKey($stripeSecretKey);

        $prices = [
            'starter' => 'price_1SDQeUFqvuHDQiWGvB21rZLL',
            'basic'   => 'price_1SDQfsFqvuHDQiWGzAHHB0Jx',
            'medium'  => 'price_1SDQg3FqvuHDQiWGDBSK7sQR',
            'pro'     => 'price_1SDQgFFqvuHDQiWG3WgXxi25',
            'gold'    => 'price_1SDQgRFqvuHDQiWGgYyClZST',
        ];
        $user = $this->em->getRepository("App:User")->find($userId);
        if (!$user->getStripeCustomerId()) {
            $customer = \Stripe\Customer::create(['email' => $user->getEmail()]);
            $user->setStripeCustomerId($customer->id);
            $this->em->persist($user);
            $this->em->flush();
        } 

        $customerId = $user->getStripeCustomerId(); 

        // Ensuite, stocke $customer->id dans ta table User ou Company
        return \Stripe\Checkout\Session::create([
            'payment_method_types' => ['card'],
            'customer' => $customerId,
            //'customer_email' => $customerEmail,
            'line_items' => [[
                /*'price_data' => [
                    'currency' => 'eur',
                    'product_data' => [
                        'name' => 'Achat de stockage',
                    ],
                    'unit_amount' => $price, // Prix en centimes (10 USD = 1000)
                ],*/
                'price' => $prices[$packType], 
                'quantity' => 1,
            ]],
            'mode' => 'subscription', // 🔥 Paiement unique
            'success_url' => 'https://app.face2faces.com/payment-success?session_id={CHECKOUT_SESSION_ID}', // Remplace avec ton URL Angular
            'cancel_url' => 'https://app.face2faces.com/payment-cancel',
            'metadata' => [
                'userId' => $userId,
                'packType' => $packType,  // 🔥 Ajout du pack acheté
                'amount' => $price / 100,  // 🔥 Ajout du montant en dollars
                'userCount' => $numUsersInCompany,  // 🔥 nbr de users
            ]
        ]);
    }

    public function upgradePack($subscriptionId, $newPackType, $customerEmail, $userId, $numUsersInCompany)
    {
        $stripeSecretKey = $_ENV['STRIPE_SECRET_KEY'];
        Stripe::setApiKey($stripeSecretKey);
        
        $prices = [
            'starter' => 'price_1SDQeUFqvuHDQiWGvB21rZLL',
            'basic'   => 'price_1SDQfsFqvuHDQiWGzAHHB0Jx',
            'medium'  => 'price_1SDQg3FqvuHDQiWGDBSK7sQR',
            'pro'     => 'price_1SDQgFFqvuHDQiWG3WgXxi25',
            'gold'    => 'price_1SDQgRFqvuHDQiWGgYyClZST',
        ];

        if (!isset($prices[$newPackType])) {
            throw new \Exception("Pack invalide");
        }
        
        $subscription = Subscription::retrieve($subscriptionId);

        
        $updated = Subscription::update(
            $subscriptionId,
            [
                'items' => [[
                    'id' => $subscription->items->data[0]->id,
                    'price' => $prices[$newPackType],
                ]],
                'proration_behavior' => 'create_prorations', // Stripe calcule la différence
            ]
        );

        return $updated;
    }


}
