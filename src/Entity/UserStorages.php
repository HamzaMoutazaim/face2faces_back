<?php
// src/Entity/UserStorage.php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use App\Repository\ConfigurationRepository;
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
 * @ORM\Entity(repositoryClass="App\Repository\UserStorageRepository")
 * @Vich\Uploadable
 */
class UserStorages
{
    /**
     * @ORM\Column(type="guid")
     * @ORM\Id
     * @ORM\GeneratedValue(strategy="UUID")
     * @Groups({"companyRead", "companyMiniRead", "userRead", "userMiniRead"})
     */
    private $id;

    /**
     * @ORM\OneToOne(targetEntity="App\Entity\User", inversedBy="userStorage")
     * @ORM\JoinColumn(nullable=false)
     */
    private $user;

    /**
     * @ORM\Column(type="float", options={"default" : 0})
     */
    private $storageUsed = 0;

    /**
     * @ORM\Column(type="float", options={"default" : 0})
     */
    private $storageFree = 0;

    /**
     * @ORM\Column(type="float")
     */
    private $totalStorage;

    /**
     * @ORM\Column(type="datetime", nullable=false)
     * @ORM\GeneratedValue(strategy="AUTO")
     */
    private $dateCreated;

    /**
     * @ORM\Column(type="datetime", nullable=false)
     */
    private $dateModified;

    public function __construct()
    {
        $this->dateCreated = new \DateTime(); // Date de création initiale
        $this->dateModified = new \DateTime(); // Date de modification initiale
    }

    // Getters et setters pour tous les champs

    /**
     * Get id.
     *
     * @return int
     */
    public function getId()
    {
        return $this->id;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(User $user): self
    {
        $this->user = $user;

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

    public function getStorageFree(): ?float
    {
        return $this->storageFree;
    }

    public function setStorageFree(float $storageFree): self
    {
        $this->storageFree = $storageFree;

        return $this;
    }

    public function getTotalStorage(): ?float
    {
        return $this->totalStorage;
    }

    public function setTotalStorage(float $totalStorage): self
    {
        $this->totalStorage = $totalStorage;

        return $this;
    }

    public function getDateCreated(): ?\DateTimeInterface
    {
        return $this->dateCreated;
    }

    public function setDateCreated(\DateTimeInterface $dateCreated): self
    {
        $this->dateCreated = $dateCreated;

        return $this;
    }

    public function getDateModified(): ?\DateTimeInterface
    {
        return $this->dateModified;
    }

    public function setDateModified(\DateTimeInterface $dateModified): self
    {
        $this->dateModified = $dateModified;

        return $this;
    }
}
