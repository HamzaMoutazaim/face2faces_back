<?php

namespace App\Entity;

use App\Repository\ConfigurationRepository;
use Doctrine\ORM\Mapping as ORM;
use App\Annotation\UserAware;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use ApiPlatform\Core\Annotation\ApiProperty;
use Symfony\Component\Validator\Constraints as Assert;
use ApiPlatform\Core\Annotation\ApiFilter;
use App\Filter\SupportUnderscoreSearchFilter;
use ApiPlatform\Core\Bridge\Doctrine\Orm\Filter\OrderFilter;
use Symfony\Component\HttpFoundation\File\File;
use Vich\UploaderBundle\Mapping\Annotation as Vich;

/**
 * @ApiFilter(SupportUnderscoreSearchFilter::class, properties={"user": "exact", "company": "exact"})
 * @ApiFilter(OrderFilter::class, properties={"dateCreated", "dateModified"}, arguments={"orderParameterName"="order"})
 * @ORM\Entity(repositoryClass="App\Repository\CompanyRepository")
 * @Vich\Uploadable
 */
class Company
{
    /**
     * @ORM\Column(type="guid")
     * @ORM\Id
     * @ORM\GeneratedValue(strategy="UUID")
     * @Groups({"companyRead", "companyMiniRead", "userRead", "userMiniRead"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"companyRead", "companyMiniRead", "companyWrite", "companyUpdate", "userRead", "userMiniRead"})
     */
    private $name;


    /**
     * NOTE: This is not a mapped field of entity metadata, just a simple property.
     *
     * @Groups({"imageAttach"})
     * @Vich\UploadableField(mapping="projects_media", fileNameProperty="logo")
     * @Assert\File(
     * maxSize="20000k",
     * maxSizeMessage="Le fichier excède 20000ko.",
     * mimeTypes={"image/png", "image/jpeg", "image/jpg", "image/svg+xml", "image/gif", "application/pdf", "application/x-pdf", "application/vnd.ms-excel", "application/vnd.ms-powerpoint"},
     * mimeTypesMessage= "formats autorisés: png, jpeg, jpg, svg, gif"
     * )
     *
     * @var File
     */
    private $imageFile;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"companyRead", "companyMiniRead", "companyWrite", "companyUpdate", "userRead", "userMiniRead"})
     */
    private $logo;

    /**
     * @ORM\Column(type="string", length=100, nullable=true)
     * @Groups({"companyRead", "companyMiniRead", "companyWrite", "companyUpdate"})
     */
    private $siret;

    /**
     * @ORM\Column(type="string", length=100, nullable=true)
     * @Groups({"companyRead", "companyMiniRead", "companyWrite", "companyUpdate"})
     */
    private $category;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"companyRead", "companyMiniRead", "companyWrite", "companyUpdate"})
     */
    private $address;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"companyRead", "companyMiniRead", "companyWrite", "companyUpdate"})
     */
    private $zip;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"companyRead", "companyMiniRead", "companyWrite", "companyUpdate"})
     */
    private $city;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"companyRead", "companyMiniRead", "companyWrite", "companyUpdate"})
     */
    private $country;

    /**
     * @ORM\Column(type="string", length=100, nullable=true)
     * @Groups({"companyRead", "companyMiniRead", "companyWrite", "companyUpdate"})
     */
    private $legalForm;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"companyRead", "companyMiniRead", "companyWrite", "companyUpdate"})
     */
    private $stripeId;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"companyRead", "companyMiniRead"})
     */
    private $dateModified;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"companyRead", "companyMiniRead"})
     */
    private $dateCreated;


    /**
     * @ORM\OneToMany(targetEntity="User", mappedBy="company", cascade="all")
     * @Groups({"companyUserComp", "companyMiniRead"})
     */
    private $userComp;


    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\User", inversedBy="companies")
     * @ORM\JoinColumn(name="user_id", referencedColumnName="id", nullable=true)
     * @Groups({"userWrite", "companyMiniRead"})
     */
    private $user;

    /**
     * @ORM\OneToOne(targetEntity="App\Entity\CompanyStorage", mappedBy="company")
     * @ORM\JoinColumn(nullable=true)
     */
    private $companyStorage;

    /**
     * @ORM\Column(type="float", options={"default" : 0})
     */
    private $storageUsed = 0;

    /**
     * @ORM\Column(type="float", options={"default" : 0})
     */
    private $storagePaid = 0;  // Storage payé (ajouté en fonction des paiements)

    /**
     * @ORM\Column(type="datetime", nullable=true)
     */
    private $paymentDate;  // Date du dernier paiement effectué

    /**
     * @ORM\Column(type="boolean", options={"default": false})
     */
    private $hasPaid = false;  // Indicateur si l'entreprise a payé ou non

    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"companyRead", "companyMiniRead"})
     */
    private $subscriptionEndDate;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"companyRead", "companyMiniRead"})
     */
    private $subscriptionPack;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"companyRead", "companyMiniRead"})
     */
    private $subscriptionId;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Payment", mappedBy="company")
     */
    private $payments;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Help", mappedBy="company")
     */
    private $helps;


    /**
     * Constructor.
     */
    public function __construct()
    {
        $this->dateCreated   = new \DateTime('now');
        $this->userCompanies = new \Doctrine\Common\Collections\ArrayCollection();
        $this->payments = new \Doctrine\Common\Collections\ArrayCollection();
        $this->helps = new \Doctrine\Common\Collections\ArrayCollection();


        $request = Request::createFromGlobals();
        if (null !== $request->files->get('imageFile')) {
            $this->setImageFile($request->files->get('imageFile'));
        }
    }

    public function setImageFile(?File $image = null): void
    {
        $this->imageFile = $image;

        if (null !== $image) {
            // It is required that at least one field changes if you are using doctrine
            // otherwise the event listeners won't be called and the file is lost
            $this->dateModified = new \DateTimeImmutable();
        }
    }

    public function getImageFile(): ?File
    {
        return $this->imageFile;
    }

    /**
     * @return mixed
     */
    public function getId()
    {
        return $this->id;
    }

    /**
     * @return mixed
     */
    public function getName()
    {
        return $this->name;
    }

    /**
     * @param mixed $name
     */
    public function setName($name): void
    {
        $this->name = $name;
    }

    /**
     * @return mixed
     */
    public function getLogo()
    {
        return $this->logo;
    }

    /**
     * @param mixed $logo
     */
    public function setLogo($logo): void
    {
        $this->logo = $logo;
    }

    /**
     * @return mixed
     */
    public function getSiret()
    {
        return $this->siret;
    }

    /**
     * @param mixed $siret
     */
    public function setSiret($siret): void
    {
        $this->siret = $siret;
    }

    /**
     * @return mixed
     */
    public function getAddress()
    {
        return $this->address;
    }

    /**
     * @param mixed $address
     */
    public function setAddress($address): void
    {
        $this->address = $address;
    }

    /**
     * @return mixed
     */
    public function getZip()
    {
        return $this->zip;
    }

    /**
     * @param mixed $zip
     */
    public function setZip($zip): void
    {
        $this->zip = $zip;
    }

    /**
     * @return mixed
     */
    public function getCity()
    {
        return $this->city;
    }

    /**
     * @param mixed $city
     */
    public function setCity($city): void
    {
        $this->city = $city;
    }

    /**
     * @return mixed
     */
    public function getCountry()
    {
        return $this->country;
    }

    /**
     * @param mixed $country
     */
    public function setCountry($country): void
    {
        $this->country = $country;
    }

    /**
     * @return mixed
     */
    public function getLegalForm()
    {
        return $this->legalForm;
    }

    /**
     * @param mixed $legalForm
     */
    public function setLegalForm($legalForm): void
    {
        $this->legalForm = $legalForm;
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

    /**
     * @return mixed
     */
    public function getDateCreated()
    {
        return $this->dateCreated;
    }

    /**
     * @param mixed $dateCreated
     */
    public function setDateCreated($dateCreated): void
    {
        $this->dateCreated = $dateCreated;
    }


    public function addUserCompanies(UserCompany $UserCompanies)
    {
        $this->userCompanies[] = $UserCompanies;

        return $this;
    }

    public function removeUserCompanies(UserCompany $UserCompanies)
    {
        $this->userCompanies->removeElement($UserCompanies);
    }


    public function getUserCompanies()
    {
        return $this->userCompanies;
    }

    public function setUserCompanies($UserCompanies)
    {
        return $this->userCompanies = $UserCompanies;
    }

    public function addUserComp(User $userComp)
    {
        $userComp->setCompany($this);
        $this->userComp[] = $userComp;
        

        return $this;
    }

    public function removeUserComp(User $userComp)
    {
        $this->userComp->removeElement($userComp);
    }


    public function getUserComp()
    {
        return $this->userComp;
    }

    public function setUserComp($userComp)
    {
        return $this->userComp = $userComp;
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
    public function getCategory()
    {
        return $this->category;
    }

    /**
     * @param mixed $category
     */
    public function setCategory($category): void
    {
        $this->category = $category;
    }

    /**
     * @return mixed
     */
        public function getStripeId()
    {
        return $this->stripeId;
    }

    /**
     * @param mixed $stripeId
     */
    public function setStripeId($stripeId): void
    {
        $this->stripeId = $stripeId;
    }


    /**
     * Get the value of companyStorage
     */ 
    public function getCompanyStorage()
    {
        return $this->companyStorage;
    }

    /**
     * Set the value of companyStorage
     *
     * @return  self
     */ 
    public function setCompanyStorage($companyStorage)
    {
        $this->companyStorage = $companyStorage;

        return $this;
    }

    public function getStorageUsed(): ?float
    {
        return $this->storageUsed;
    }

    public function setStorageUsed(float $storageUsed): self
    {
        $this->storageUsed = $storageUsed;

        return $this;
    }

    public function getStoragePaid(): ?float
    {
        return $this->storagePaid;
    }

    public function setStoragePaid(float $storagePaid): self
    {
        $this->storagePaid = $storagePaid;

        return $this;
    }

    public function getPaymentDate(): ?\DateTimeInterface
    {
        return $this->paymentDate;
    }

    public function setPaymentDate(?\DateTimeInterface $paymentDate): self
    {
        $this->paymentDate = $paymentDate;

        return $this;
    }

    public function getHasPaid(): ?bool
    {
        return $this->hasPaid;
    }

    public function setHasPaid(bool $hasPaid): self
    {
        $this->hasPaid = $hasPaid;

        return $this;
    }

    public function getPayments()
    {
        return $this->payments;
    }

    public function addPayment(Payment $payment): self
    {
        if (!$this->payments->contains($payment)) {
            $this->payments[] = $payment;
            $payment->setCompany($this);
        }

        return $this;
    }

    public function removePayment(Payment $payment): self
    {
        if ($this->payments->contains($payment)) {
            $this->payments->removeElement($payment);
            // Si le paiement est supprimé, dissocier la société
            if ($payment->getCompany() === $this) {
                $payment->setCompany(null);
            }
        }

        return $this;
    }

    public function getHelps()
    {
        return $this->helps;
    }

    public function addHelp(Help $help): self
    {
        if (!$this->helps->contains($help)) {
            $this->helps[] = $help;
            $help->setCompany($this);
        }

        return $this;
    }

    public function removeHelpt(Help $help): self
    {
        if ($this->helps->contains($help)) {
            $this->helps->removeElement($help);
            // Si le paiement est supprimé, dissocier la société
            if ($help->getCompany() === $this) {
                $help->setCompany(null);
            }
        }

        return $this;
    }

    /**
     * Get the value of subscriptionEndDate
     */ 
    public function getSubscriptionEndDate()
    {
        return $this->subscriptionEndDate;
    }

    /**
     * Set the value of subscriptionEndDate
     *
     * @return  self
     */ 
    public function setSubscriptionEndDate($subscriptionEndDate)
    {
        $this->subscriptionEndDate = $subscriptionEndDate;

        return $this;
    }

    /**
     * Get the value of subscriptionPack
     */ 
    public function getSubscriptionPack()
    {
        return $this->subscriptionPack;
    }

    /**
     * Set the value of subscriptionPack
     *
     * @return  self
     */ 
    public function setSubscriptionPack($subscriptionPack)
    {
        $this->subscriptionPack = $subscriptionPack;

        return $this;
    }

    /**
     * Get the value of subscriptionId
     */ 
    public function getSubscriptionId()
    {
        return $this->subscriptionId;
    }

    /**
     * Set the value of subscriptionId
     *
     * @return  self
     */ 
    public function setSubscriptionId($subscriptionId)
    {
        $this->subscriptionId = $subscriptionId;

        return $this;
    }
}
