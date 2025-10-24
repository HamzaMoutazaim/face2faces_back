<?php

namespace App\Entity;

use App\Repository\ExportRequestRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use ApiPlatform\Core\Annotation\ApiResource;
use ApiPlatform\Core\Annotation\ApiFilter;
use App\Filter\SupportUnderscoreSearchFilter;
use ApiPlatform\Core\Bridge\Doctrine\Orm\Filter\OrderFilter;

/**
 * @ApiFilter(SupportUnderscoreSearchFilter::class, properties={"user": "exact", "smartNumber": "exact", "originalName": "exact"})
 * @ApiFilter(OrderFilter::class, properties={"createdAt", "smartNumber"}, arguments={"orderParameterName"="order"})
 * @ORM\Entity(repositoryClass="App\Repository\ExportRequestRepository")
 * @ORM\EntityListeners({"App\EntityListener\ExportRequestListener"})
 */
class ExportRequest
{

    /**
     * @ORM\Column(type="guid")
     * @ORM\Id
     * @ORM\GeneratedValue(strategy="UUID")
     * @Groups({"exportRead"})
     */
    private $id;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\User", inversedBy="exportRequests")
     * @ORM\JoinColumn(name="user_id", referencedColumnName="id", nullable=true)
     * @Groups({"exportRead", "exportWrite"})
     */
    private $user;

     /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"exportRead", "exportWrite"})
     */
    private $originalName;

    /**
     * @ORM\Column(type="string", length=20)
     * @Groups({"exportRead", "exportWrite"})
     */
    private $status = 'pending'; // 'pending', 'ready', 'failed'

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"exportRead", "exportWrite"})
     */
    private $filePath;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"exportRead", "exportWrite"})
     */
    private $beforeDays;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"exportRead", "exportWrite"})
     */
    private $createdAt;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"exportRead", "exportWrite"})
     */
    private $readyAt;


    public function __construct()
    {
        $this->createdAt = new \DateTime();
        $this->status = 'pending';
    }

    // Getters et Setters

    public function getId()
    {
        return $this->id;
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
     * Set originalName.
     *
     * @param string $originalName
     *
     * @return string
     */
    public function setOriginalName($originalName)
    {
        $this->originalName = $originalName;

        return $this;
    }

    /**
     * Get originalName.
     *
     * @return string
     */
    public function getOriginalName()
    {
        return $this->originalName;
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

    public function getFilePath(): ?string
    {
        return $this->filePath;
    }

    public function setFilePath(?string $filePath): self
    {
        $this->filePath = $filePath;

        return $this;
    }

    public function getCreatedAt()
    {
        return $this->createdAt;
    }

    public function setCreatedAt($createdAt): void
    {
        $this->createdAt = $createdAt;
    }

    public function getReadyAt()
    {
        return $this->readyAt;
    }

    public function setReadyAt($readyAt): void
    {
        $this->readyAt = $readyAt;
    }

    /**
     * Get the value of beforeDays
     */ 
    public function getBeforeDays()
    {
        return $this->beforeDays;
    }

    /**
     * Set the value of beforeDays
     *
     * @return  self
     */ 
    public function setBeforeDays($beforeDays): void
    {
        $this->beforeDays = $beforeDays;
    }
}
