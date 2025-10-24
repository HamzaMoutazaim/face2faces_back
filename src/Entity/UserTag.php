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
 * @ApiFilter(BooleanFilter::class, properties={"isAdmin", "isCreator"})
 * @ApiFilter(SupportUnderscoreSearchFilter::class, properties={"tag": "exact", "email": "exact", "tag.libelle": "ipartial", "user": "exact"})
 * @ApiFilter(OrderFilter::class, properties={"user.fullName", "email", "tag.libelle", "createdAt"}, arguments={"orderParameterName"="order"})
 * @ORM\Entity(repositoryClass="App\Repository\UserTagRepository")
 * @ApiFilter(UserWithMessage::class, properties={"id": "ipartial"})
 * @ORM\Table(name="user_tag")
 * @UserAware(userFieldName="user_id")
 * @ORM\EntityListeners({"App\EntityListener\UserTagListener"})
 */
class UserTag
{

    /**
     * @ORM\Column(type="guid")
     * @ORM\Id
     * @ORM\GeneratedValue(strategy="UUID")
     * @Groups({"userTagRead", "tagMiniRead", "userTagMiniRead"})
     * @Assert\Uuid
     */
    private $id;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"userTagRead", "userTagMiniRead"})
     */
    private $updatedAt;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"userTagRead", "tagMiniRead", "userTagMiniRead"})
     */
    private $createdAt;

    /**
     * @ORM\ManyToOne(targetEntity="User", inversedBy="userTag")
     * @ORM\JoinColumn(name="user_id", referencedColumnName="id", nullable=true)
     * @Groups({"userTagRead", "userMiniRead", "tagMiniRead", "userTagMiniRead", "userTagWrite", "tagUpdate", "tagWrite"})
     */
    private $user;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"userTagRead", "userTagMiniRead", "userTagWrite", "tagMiniRead"})
     * @Assert\Email(
     *     message = "The email '{{ value }}' is not a valid email.",
     *     checkMX = true
     * )
     */
    private $email;

    /**
     * @ORM\ManyToOne(targetEntity="Tag", inversedBy="userTag")
     * @ORM\JoinColumn(name="tag_id", referencedColumnName="id", nullable=false)
     * @Assert\NotNull()
     * @Groups({"userTagRead", "userTagMiniRead", "userTagWrite"})
     */
    private $tag;

    /**
     * @ORM\Column(type="boolean", nullable=true)
     * @Groups({"oneProjectRead", "userProjectRead", "userProjectMiniRead", "userProjectWrite", "userProjectUpdate", "projectUpdate"})
     */
    private $isAdmin = false;

    /**
     * @ORM\Column(type="boolean", nullable=true)
     * @Groups({"oneProjectRead", "userProjectRead", "userProjectMiniRead"})
     */
    private $isCreator = false;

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
     * Set createdAt.
     *
     * @param \DateTime $createdAt
     *
     * @return UserTag
     */
    public function setCreatedAt($createdAt)
    {
        $this->createdAt = $createdAt;

        return $this;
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
     * Set user.
     *
     * @param \App\Entity\User $user
     *
     * @return UserTag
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
     * Set email.
     *
     * @param string $email
     *
     * @return UserProject
     */
    public function setEmail($email)
    {
        $email = strtolower($email);
        if ($email !== $this->email) {
            $this->aclWasChanged = true;
        }
        $this->email = $email;

        return $this;
    }

    /**
     * Get email.
     *
     * @return string
     */
    public function getEmail()
    {
        return $this->email;
    }

    /**
     * Set tag.
     *
     * @param \App\Entity\Tag $tag
     *
     * @return UserTag
     */
    public function setTag(Tag $tag = null)
    {
        $this->tag = $tag;

        return $this;
    }

    /**
     * Get tag.
     *
     * @return \App\Entity\Tag
     */
    public function getTag()
    {
        return $this->tag;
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
     * @return UserTag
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

    /**
     * Set isAdmin.
     *
     * @param bool $isAdmin
     *
     * @return UserProject
     */
    public function setIsAdmin($isAdmin)
    {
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
     * @return UserProject
     */
    public function setIsCreator($isCreator)
    {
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
}
