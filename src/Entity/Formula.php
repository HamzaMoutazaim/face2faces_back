<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use App\Filter\SupportUnderscoreSearchFilter;
use ApiPlatform\Core\Bridge\Doctrine\Orm\Filter\OrderFilter;
use ApiPlatform\Core\Bridge\Doctrine\Orm\Filter\DateFilter;
use ApiPlatform\Core\Annotation\ApiFilter;


/**
 * @ApiFilter(SupportUnderscoreSearchFilter::class, properties={"code": "exact", "libelle": "ipartial", "monthlyPrice": "exact", "yealyPrice": "exact"})
 * @ApiFilter(OrderFilter::class, properties={"startdate", "enddate", "dateCreated", "dateModified"}, arguments={"orderParameterName"="order"})
 * @ApiFilter(DateFilter::class, properties={"dateCreated", "dateModified", "startdate", "enddate"})
 * @ORM\Entity(repositoryClass="App\Repository\FormulaRepository")
 */
class Formula
{
    /**
     * @ORM\Column(type="guid")
     * @ORM\Id
     * @ORM\GeneratedValue(strategy="UUID")
     * @Groups({"formulaRead", "formulaMiniRead"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"formulaRead", "formulaWrite", "formulaMiniRead"})
     */
    private $code;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"formulaRead", "formulaWrite", "formulaMiniRead"})
     */
    private $libelle;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"formulaRead", "formulaWrite", "formulaMiniRead"})
     */
    private $monthlyPrice;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"formulaRead", "formulaWrite", "formulaMiniRead"})
     */
    private $yearlyPrice;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"formulaRead", "formulaMiniRead"})
     */
    private $dateModified;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"formulaRead", "formulaMiniRead"})
     */
    private $dateCreated;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Subscription", mappedBy="formula")
     */
    private $subscription;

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
    public function getCode()
    {
        return $this->code;
    }

    /**
     * @param mixed $code
     */
    public function setCode($code): void
    {
        $this->code = $code;
    }

    /**
     * @return mixed
     */
    public function getLibelle()
    {
        return $this->libelle;
    }

    /**
     * @param mixed $libelle
     */
    public function setLibelle($libelle): void
    {
        $this->libelle = $libelle;
    }

    /**
     * @return mixed
     */
    public function getMonthlyPrice()
    {
        return $this->monthlyPrice;
    }

    /**
     * @param mixed $monthlyPrice
     */
    public function setMonthlyPrice($monthlyPrice): void
    {
        $this->monthlyPrice = $monthlyPrice;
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
    public function getSubscription()
    {
        return $this->subscription;
    }

    /**
     * @param mixed $subscription
     */
    public function setSubscription($subscription): void
    {
        $this->subscription = $subscription;
    }

    /**
     * @return mixed
     */
    public function getYearlyPrice()
    {
        return $this->yearlyPrice;
    }

    /**
     * @param mixed $yearlyPrice
     */
    public function setYearlyPrice($yearlyPrice): void
    {
        $this->yearlyPrice = $yearlyPrice;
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
