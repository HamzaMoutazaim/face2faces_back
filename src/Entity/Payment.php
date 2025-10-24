<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use ApiPlatform\Core\Annotation\ApiFilter;
use App\Filter\SupportUnderscoreSearchFilter;

/**
 * @ORM\Entity(repositoryClass="App\Repository\PaymentRepository")
 */
class Payment
{
    /**
     * @ORM\Column(type="guid")
     * @ORM\Id
     * @ORM\GeneratedValue(strategy="UUID")
     * @Groups({"paymentRead", "paymentMiniRead"})
     */
    private $id;

    /**
     * @ORM\Column(type="float")
     * @Groups({"paymentRead"})
     */
    private $amount;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"paymentRead", "paymentMiniRead"})
     */
    private $userCount = 0;

    /**
     * @ORM\Column(type="datetime")
     * @Groups({"paymentRead", "paymentMiniRead"})
     */
    private $paymentDate;

    /**
     * @ORM\Column(type="string")
     * @Groups({"paymentRead", "paymentMiniRead"})
     */
    private $status;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Company", inversedBy="payments")
     * @ORM\JoinColumn(nullable=false)
     * @Groups({"paymentRead", "paymentMiniRead"})
     */
    private $company;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\User")
     * @ORM\JoinColumn(nullable=false)
     */
    private $user;  // L'utilisateur qui a effectué le paiement

    /**
     * @ORM\Column(type="string", nullable=true)
     * @Groups({"paymentRead", "paymentMiniRead"})
     */
    private $paymentMethod;  // Méthode de paiement (Stripe, Carte, etc.)

    /**
     * @ORM\Column(type="string", nullable=true)
     * @Groups({"paymentRead", "paymentMiniRead"})
     */
    private $stripePaymentId;  // L'ID du paiement Stripe pour le suivi

    public function __construct()
    {
        $this->userCount = 0;
    }

    // Getters and setters

    public function getId()
    {
        return $this->id;
    }

    public function getAmount(): ?float
    {
        return $this->amount;
    }

    public function setAmount(float $amount): self
    {
        $this->amount = $amount;
        return $this;
    }

    public function getPaymentDate(): ?\DateTimeInterface
    {
        return $this->paymentDate;
    }

    public function setPaymentDate(\DateTimeInterface $paymentDate): self
    {
        $this->paymentDate = $paymentDate;
        return $this;
    }

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function setStatus(string $status): self
    {
        $this->status = $status;
        return $this;
    }

    public function getCompany(): ?Company
    {
        return $this->company;
    }

    public function setCompany(?Company $company): self
    {
        $this->company = $company;
        return $this;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): self
    {
        $this->user = $user;
        return $this;
    }

    public function getPaymentMethod(): ?string
    {
        return $this->paymentMethod;
    }

    public function setPaymentMethod(?string $paymentMethod): self
    {
        $this->paymentMethod = $paymentMethod;
        return $this;
    }

    public function getStripePaymentId(): ?string
    {
        return $this->stripePaymentId;
    }

    public function setStripePaymentId(?string $stripePaymentId): self
    {
        $this->stripePaymentId = $stripePaymentId;
        return $this;
    }

    /**
     * Get the value of userCount
     */ 
    public function getUserCount()
    {
        return $this->userCount;
    }

    /**
     * Set the value of userCount
     *
     * @return  self
     */ 
    public function setUserCount($userCount)
    {
        $this->userCount = $userCount;

        return $this;
    }
}
