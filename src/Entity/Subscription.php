<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use App\Filter\SupportUnderscoreSearchFilter;
use ApiPlatform\Core\Bridge\Doctrine\Orm\Filter\OrderFilter;
use ApiPlatform\Core\Bridge\Doctrine\Orm\Filter\DateFilter;
use ApiPlatform\Core\Annotation\ApiFilter;

/**
 * @ApiFilter(SupportUnderscoreSearchFilter::class, properties={"user": "exact", "formula": "exact", "status": "exact"})
 * @ApiFilter(OrderFilter::class, properties={"startdate", "enddate", "dateCreated", "dateModified"}, arguments={"orderParameterName"="order"})
 * @ApiFilter(DateFilter::class, properties={"dateCreated", "dateModified", "startdate", "enddate"})
 * @ORM\Entity(repositoryClass="App\Repository\SubscriptionRepository")
 */
class Subscription
{
    /**
     * @ORM\Column(type="guid")
     * @ORM\Id
     * @ORM\GeneratedValue(strategy="UUID")
     * @Groups({"subscriptionRead", "subscriptionMiniRead"})
     */
    private $id;

    /**
     * @ORM\Column(type="date", nullable=true)
     * @Groups({"subscriptionRead", "subscriptionWrite", "subscriptionMiniRead"})
     */
    private $startdate;

    /**
     * @ORM\Column(type="date", nullable=true)
     * @Groups({"subscriptionRead", "subscriptionWrite", "subscriptionMiniRead"})
     */
    private $enddate;

    /**
     * @ORM\Column(type="boolean", nullable=true)
     * @Groups({"subscriptionRead", "subscriptionWrite", "subscriptionMiniRead"})
     */
    private $isTacitAgreement;

    /**
     * @ORM\Column(type="string", length=100, nullable=false)
     */
    private $tokenSuccess;

    /**
     * @ORM\Column(type="string", length=100, nullable=false)
     */
    private $tokenCancel;

    /**
     * @ORM\Column(type="string", length=40, nullable=true)
     * @Groups({"subscriptionRead", "subscriptionMiniRead"})
     */
    private $status;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"subscriptionRead", "subscriptionMiniRead"})
     */
    private $dateModified;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"subscriptionRead", "subscriptionMiniRead"})
     */
    private $dateCreated;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\User", inversedBy="subscription")
     * @ORM\JoinColumn(name="user_id", referencedColumnName="id")
     * @Groups({"subscriptionRead", "subscriptionWrite"})
     */
    private $user;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Formula", inversedBy="subscription")
     * @ORM\JoinColumn(name="formula_id", referencedColumnName="id")
     * @Groups({"subscriptionRead", "subscriptionWrite", "subscriptionMiniRead"})
     */
    private $formula;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Company")
     * @ORM\JoinColumn(name="company_id", referencedColumnName="id", nullable=true)
     */
    private $company;


    /**
     * Constructor.
     */
    public function __construct()
    {
        $this->dateCreated = new \DateTime('now');
    }

    /**
     * @return mixed
     */
    public function getStartdate()
    {
        return $this->startdate;
    }

    /**
     * @param mixed $startdate
     */
    public function setStartdate($startdate): void
    {
        $this->startdate = $startdate;
    }

    /**
     * @return mixed
     */
    public function getId()
    {
        return $this->id;
    }

    /**
     * @param mixed $id
     */
    public function setId($id): void
    {
        $this->id = $id;
    }

    /**
     * @return mixed
     */
    public function getEnddate()
    {
        return $this->enddate;
    }

    /**
     * @param mixed $enddate
     */
    public function setEnddate($enddate): void
    {
        $this->enddate = $enddate;
    }

    /**
     * @return mixed
     */
    public function getIsTacitAgreement()
    {
        return $this->isTacitAgreement;
    }

    /**
     * @param mixed $isTacitAgreement
     */
    public function setIsTacitAgreement($isTacitAgreement): void
    {
        $this->isTacitAgreement = $isTacitAgreement;
    }

    /**
     * @return mixed
     */
    public function getTokenSuccess()
    {
        return $this->tokenSuccess;
    }

    /**
     * @param mixed $tokenSuccess
     */
    public function setTokenSuccess($tokenSuccess): void
    {
        $this->tokenSuccess = $tokenSuccess;
    }

    /**
     * @return mixed
     */
    public function getTokenCancel()
    {
        return $this->tokenCancel;
    }

    /**
     * @param mixed $tokenCancel
     */
    public function setTokenCancel($tokenCancel): void
    {
        $this->tokenCancel = $tokenCancel;
    }

    /**
     * @return mixed
     */
    public function getStatus()
    {
        return $this->status;
    }

    /**
     * @param mixed $status
     */
    public function setStatus($status): void
    {
        $this->status = $status;
    }

    /**
     * @return mixed
     */
    public function getCreatedAt()
    {
        return $this->createdAt;
    }

    /**
     * @param mixed $createdAt
     */
    public function setCreatedAt($createdAt): void
    {
        $this->createdAt = $createdAt;
    }

    /**
     * @return mixed
     */
    public function getUser()
    {
        return $this->user;
    }

    /**
     * @param mixed $user
     */
    public function setUser($user): void
    {
        $this->user = $user;
    }

    /**
     * @return mixed
     */
    public function getFormula()
    {
        return $this->formula;
    }

    /**
     * @param mixed $formula
     */
    public function setFormula($formula): void
    {
        $this->formula = $formula;
    }

    /**
     * Set company.
     *
     * @param \App\Entity\Company $company
     *
     * @return Copy
     */
    public function setCompany(Company $company = null)
    {
        $this->company = $company;

        return $this;
    }

    /**
     * Get company.
     *
     * @return \App\Entity\Company
     */
    public function getCompany()
    {
        return $this->company;
    }

    /**
     * @return mixed
     */
    public function getDateModified()
    {
        return $this->dateModified;
    }

    /**
     * @param mixed $dateModified
     */
    public function setDateModified($dateModified): void
    {
        $this->dateModified = $dateModified;
    }
}
