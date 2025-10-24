<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use ApiPlatform\Core\Annotation\ApiProperty;
use ApiPlatform\Core\Annotation\ApiFilter;
use ApiPlatform\Core\Bridge\Doctrine\Orm\Filter\BooleanFilter;
use ApiPlatform\Core\Bridge\Doctrine\Orm\Filter\OrderFilter;
use App\Filter\SupportUnderscoreSearchFilter;
use App\Annotation\UserAware;
use App\Filter\UserWithMessage;

/**
 * @ApiFilter(BooleanFilter::class, properties={"isAdmin", "isCreator", "isArchived"})
 * @ApiFilter(SupportUnderscoreSearchFilter::class, properties={"file": "exact", "file.libelle": "ipartial", "user": "exact"})
 * @ApiFilter(OrderFilter::class, properties={"user.fullName", "file.libelle", "isAdmin", "isCreator", "createdAt"}, arguments={"orderParameterName"="order"})
 * @ORM\Entity(repositoryClass="App\Repository\UserFileRepository")
 * @ORM\Table(name="user_file")
 * @Assert\Expression(
 *     "this.getUser() == ''",
 *     message="userFile.post.logic_user"
 * )
 * @UserAware(userFieldName="user_id")
 * @ORM\EntityListeners({"App\EntityListener\UserFileListener"})
 */
class UserFile
{

    /**
     * @ORM\Column(type="guid")
     * @ORM\Id
     * @ORM\GeneratedValue(strategy="UUID")
     * @Groups({"userFileRead", "userFileMiniRead"})
     * @Assert\Uuid
     */
    private $id;

    /**
     * @ORM\Column(type="boolean", nullable=true)
     * @Groups({"userFileRead", "userFileMiniRead", "userFileWrite", "userFileUpdate", "fileUpdate"})
     */
    private $isAdmin = false;

    /**
     * @ORM\Column(type="boolean", nullable=true)
     * @Groups({"userFileRead", "userFileMiniRead", "userFileWrite"})
     */
    private $isCreator = false;

    /**
     * @ORM\Column(type="boolean", nullable=true)
     * @Groups({"userFileRead", "userFileMiniRead", "userFileWrite", "userFileUpdate"})
     */
    private $isArchived = false;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"userFileRead", "userFileMiniRead"})
     */
    private $updatedAt;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"userFileRead", "userFileMiniRead"})
     */
    private $createdAt;

    /**
     * @ORM\ManyToOne(targetEntity="User", inversedBy="userFile")
     * @ORM\JoinColumn(name="user_id", referencedColumnName="id", nullable=true)
     * @Groups({"userFileRead", "userFileMiniRead", "userFileWrite", "userAttach", "userFileAdminUpdate", "fileUpdate", "fileWrite"})
     */
    private $user;

    /**
     * @ORM\ManyToOne(targetEntity="Drivefile", inversedBy="userFile")
     * @ORM\JoinColumn(name="file_id", referencedColumnName="id", nullable=false)
     * @Assert\NotNull()
     * @Groups({"userFileRead", "userFileMiniRead", "userFileWrite"})
     */
    private $file;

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
        $this->createdAt = new \DateTime('now');
        $this->updatedAt = new \DateTime('now');
    }

    /**
     * Add userFile.
     *
     * @param App\Entity\UserFile $userFile
     *
     * @return User
     */
    public function addUserFile(UserFile $userFile)
    {
        $this->userFile[] = $userFile;

        return $this;
    }

    /**
     * Remove userFile.
     *
     * @param App\Entity\UserFile $userFile
     */
    public function removeUserFile(UserFile $userFile)
    {
        $this->userFile->removeElement($userFile);
    }

    /**
     * Get userFile.
     *
     * @return \Doctrine\Common\Collections\Collection
     */
    public function getUserFile()
    {
        return $this->userFile;
    }

    /**
     * Get id.
     *
     * @return int
     */
    public function getId()
    {
        return $this->id;
    }

    /**
     * Set isAdmin.
     *
     * @param bool $isAdmin
     *
     * @return UserFile
     */
    public function setIsAdmin($isAdmin)
    {
        if ($isAdmin !== $this->isAdmin) {
            $this->aclWasChanged = true;
        }
        $this->isAdmin = $isAdmin;

        return $this;
    }

    /**
     * Get isAdmin.
     *
     * @return bool
     */
    public function getIsAdmin()
    {
        return $this->isAdmin;
    }

    /**
     * Set isCreator.
     *
     * @param bool $isCreator
     *
     * @return UserFile
     */
    public function setIsCreator($isCreator)
    {
        if ($isCreator !== $this->isCreator) {
            $this->aclWasChanged = true;
        }
        $this->isCreator = $isCreator;

        return $this;
    }

    /**
     * Get isCreator.
     *
     * @return bool
     */
    public function getIsCreator()
    {
        return $this->isCreator;
    }

    
    /**
     * Set isArchived.
     *
     * @param bool $isArchived
     *
     * @return UserFile
     */
    public function setIsArchived($isArchived)
    {
        if ($isArchived !== $this->isArchived) {
            $this->statusWasChanged = true;
        }
        $this->isArchived = $isArchived;

        return $this;
    }

    /**
     * Get isArchived.
     *
     * @return bool
     */
    public function getIsArchived()
    {
        return $this->isArchived;
    }

    /**
     * Get createdAt.
     *
     * @return \DateTime
     */
    public function getCreatedAt()
    {
        return $this->createdAt;
    }

    /**
     * Set createdAt.
     *
     * @param \DateTime $createdAt
     *
     * @return UserFile
     */
    public function setCreatedAt($createdAt)
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    /**
     * Set user.
     *
     * @param \App\Entity\User $user
     *
     * @return UserFile
     */
    public function setUser(User $user = null)
    {
        $this->user = $user;

        return $this;
    }

    /**
     * Get user.
     *
     * @return \App\Entity\User
     */
    public function getUser()
    {
        return $this->user;
    }

    /**
     * Set drivefile.
     *
     * @param \App\Entity\Drivefile $drivefile
     *
     * @return UserFile
     */
    public function setFile(Drivefile $file = null)
    {
        $this->file = $file;

        return $this;
    }

    /**
     * Get file.
     *
     * @return \App\Entity\Drivefile
     */
    public function getFile()
    {
        return $this->file;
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
     * Set updatedAt.
     *
     * @param \DateTime $updatedAt
     *
     * @return UserFile
     */
    public function setUpdatedAt($updatedAt)
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }

    /**
     * Get updatedAt.
     *
     * @return \DateTime
     */
    public function getUpdatedAt()
    {
        return $this->updatedAt;
    }
}
