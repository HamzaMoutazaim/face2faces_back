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
 * @ApiFilter(BooleanFilter::class, properties={"isAdmin", "isCreator", "isMember", "isArchived"})
 * @ApiFilter(SupportUnderscoreSearchFilter::class, properties={"project": "exact", "project.libelle": "ipartial", "user": "exact", "userhote": "exact", "email": "exact", "status": "exact", "role": "exact"})
 * @ApiFilter(OrderFilter::class, properties={"userhote.fullName", "user.fullName", "project.libelle", "email", "status", "isAdmin", "isCreator", "createdAt", "lastface", "lastinstant", "lastmsg"}, arguments={"orderParameterName"="order"})
 * @ORM\Entity(repositoryClass="App\Repository\UserProjectRepository")
 * @ApiFilter(UserWithMessage::class, properties={"id": "ipartial"})
 * @ORM\Table(name="user_project")
 * @Assert\Expression(
 *     "this.getUser() != '' || this.getEmail() != ''",
 *     message="userProject.post.logic_user_or_email"
 * )
 * @Assert\Expression(
 *     "this.getUser() == '' || this.getEmail() == ''",
 *     message="userProject.post.logic_email_or_user"
 * )
 * @UserAware(userFieldName="user_id")
 * @ORM\EntityListeners({"App\EntityListener\UserProjectListener"})
 */
class UserProject
{
    const STATUS_ACCEPTED = 'ACCEPTED';
    const STATUS_REFUSED = 'REFUSED';
    const STATUS_PENDING = 'PENDING';

    private $statusWasChanged = false;
    private $aclWasChanged = false;

    /**
     * @ORM\Column(type="guid")
     * @ORM\Id
     * @ORM\GeneratedValue(strategy="UUID")
     * @Groups({"oneProjectRead", "userProjectRead", "userProjectMiniRead"})
     * @Assert\Uuid
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"oneProjectRead", "userProjectRead", "userProjectMiniRead", "userProjectWrite", "userProjectUpdate", "projectUpdate", "projectWrite"})
     * @Assert\Email(
     *     message = "The email '{{ value }}' is not a valid email.",
     *     checkMX = true
     * )
     */
    private $email;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"oneProjectRead", "userProjectRead", "userProjectMiniRead"})
     */
    private $color;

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
     * @ORM\Column(type="boolean", nullable=true)
     * @Groups({"oneProjectRead", "userProjectRead", "userProjectMiniRead", "userProjectWrite", "userProjectUpdate", "projectUpdate"})
     */
    private $isMember = true;

    /**
     * @ORM\Column(type="boolean", nullable=true)
     * @Groups({"oneProjectRead", "userProjectRead", "userProjectWrite", "userProjectUpdate"})
     */
    private $isArchived = false;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"oneProjectRead", "userProjectRead", "userProjectWrite", "userProjectUpdate"})
     */
    private $role = 'collaborator';

    /**
     * @ORM\Column(type="string", length=20, nullable=true)
     * @Assert\NotBlank()
     * @Assert\Choice(callback="getAvailableStatus")
     * @ApiProperty(
     *     attributes={
     *         "swagger_context"={
     *             "type"="string",
     *             "enum"={"ACCEPTED", "REFUSED", "PENDING"},
     *             "example"="PENDING"
     *         }
     *     }
     * )
     * @Groups({"oneProjectRead", "userProjectRead", "userProjectMiniRead", "userProjectUpdate"})
     */
    private $status = self::STATUS_PENDING;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"oneProjectRead", "userProjectRead", "userProjectMiniRead", "userProjectUpdate"})
     */
    private $number = 0; 
    
    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"userProjectRead", "userProjectMiniRead", "userProjectUpdate"})
     */
    private $face = 0; 

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"userProjectRead", "userProjectMiniRead", "userProjectUpdate"})
     */
    private $notanswered = 0; 

    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"oneProjectRead", "userProjectRead", "userProjectMiniRead"})
     */
    private $updatedAt;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"oneProjectRead", "userProjectRead", "userProjectMiniRead"})
     */
    private $createdAt;

    /**
     * @var string|null the textual content of this CreativeWork
     *
     * @ORM\Column(type="text", nullable=true)
     * @ApiProperty(iri="http://schema.org/text")
     * @Groups({"userProjectRead", "userProjectMiniRead"})
     */
    private $lasttext;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"userProjectRead", "userProjectMiniRead"})
     */
    private $lastface;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"userProjectRead", "userProjectMiniRead"})
     */
    private $lastinstant;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"userProjectRead", "userProjectMiniRead"})
     */
    private $lastmsg;

    /**
     * @ORM\ManyToOne(targetEntity="User", inversedBy="userProject")
     * @ORM\JoinColumn(name="user_id", referencedColumnName="id", nullable=true)
     * @Groups({"oneProjectRead", "userProjectRead", "userMiniRead", "userProjectMiniRead", "userProjectWrite", "userAttach", "userProjectAdminUpdate", "projectUpdate", "projectWrite"})
     */
    private $user;

    /**
     * @ORM\ManyToOne(targetEntity="Project", inversedBy="userProject")
     * @ORM\JoinColumn(name="project_id", referencedColumnName="id", nullable=false)
     * @Assert\NotNull()
     * @Groups({"userProjectRead", "userProjectMiniRead", "userProjectWrite"})
     */
    private $project;

    /**
     * @ORM\ManyToOne(targetEntity="User", inversedBy="userProjectHote")
     * @ORM\JoinColumn(name="user_hote", referencedColumnName="id", nullable=false)
     * @Groups({"userProjectRead", "userProjectMiniRead", "userProjectAdminUpdate", "userProjectAdminWrite"})
     */
    private $userhote;

    /**
     * @ORM\Column(type="boolean", options={"default": true})
     * @Groups({"userProjectRead", "userProjectUpdate", "userProjectMiniRead", "userProjectAdminUpdate"})
     */
    private $notificationsEnabled = true;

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
        $this->lastface = new \DateTime('now');
        $this->lastinstant = new \DateTime('now');
        $this->lastmsg = new \DateTime('now');
        $this->notanswered = 0;
    }

    /**
     * Get array of available types.
     *
     * @return array
     */
    public static function getAvailableStatus()
    {
        return [
            self::STATUS_ACCEPTED,
            self::STATUS_REFUSED,
            self::STATUS_PENDING,
        ];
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
     * Set isAdmin.
     *
     * @param bool $isAdmin
     *
     * @return UserProject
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
     * @return UserProject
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
     * Set isMember.
     *
     * @param bool $isMember
     *
     * @return UserProject
     */
    public function setIsMember($isMember)
    {
        if ($isMember !== $this->isMember) {
            $this->aclWasChanged = true;
        }
        $this->isMember = $isMember;

        return $this;
    }

    /**
     * Get isMember.
     *
     * @return bool
     */
    public function getIsMember()
    {
        return $this->isMember;
    }

    /**
     * Set isArchived.
     *
     * @param bool $isArchived
     *
     * @return UserProject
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
     * Get statusWasChanged.
     *
     * @return string
     */
    public function getStatusWasChanged()
    {
        return $this->statusWasChanged;
    }

    /**
     * Get aclWasChanged.
     *
     * @return string
     */
    public function getAclWasChanged()
    {
        return $this->aclWasChanged;
    }

    /**
     * Set status.
     *
     * @param string $status
     *
     * @return UserProject
     */
    public function setStatus($status)
    {
        if ($status !== $this->status) {
            $this->statusWasChanged = true;
        }
        $this->status = $status;

        return $this;
    }

    /**
     * Get status.
     *
     * @return string
     */
    public function getStatus()
    {
        return $this->status;
    }

    /**
     * Set role.
     *
     * @param string $role
     *
     * @return UserProject
     */
    public function setRole($role)
    {
        $this->role = $role;

        return $this;
    }

    /**
     * Get role.
     *
     * @return string
     */
    public function getRole()
    {
        return $this->role;
    }

    /**
     * Set number.
     *
     * @param int $number
     *
     * @return Message
     */
    public function setNumber($number)
    {
        $this->number = $number;

        return $this;
    }

    /**
     * Get number.
     *
     * @return int
     */
    public function getNumber()
    {
        return $this->number;
    }

    /**
     * Set createdAt.
     *
     * @param \DateTime $createdAt
     *
     * @return UserProject
     */
    public function setCreatedAt($createdAt)
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function setLasttext(?string $lasttext): void
    {
        $this->lasttext = $lasttext;
    }

    public function getLasttext(): ?string
    {
        return $this->lasttext;
    }

    /**
     * Get lastface.
     *
     * @return \DateTime
     */
    public function getLastface()
    {
        return $this->lastface;
    }

    /**
     * Set lastface.
     *
     * @param \DateTime $lastface
     *
     * @return UserProject
     */
    public function setLastface($lastface)
    {
        $this->lastface = $lastface;

        return $this;
    }

    /**
     * Get lastinstant.
     *
     * @return \DateTime
     */
    public function getLastinstant()
    {
        return $this->lastinstant;
    }

    /**
     * Set lastinstant.
     *
     * @param \DateTime $lastinstant
     *
     * @return UserProject
     */
    public function setLastinstant($lastinstant)
    {
        $this->lastinstant = $lastinstant;

        return $this;
    }

    /**
     * Get lastmsg.
     *
     * @return \DateTime
     */
    public function getLastmsg()
    {
        return $this->lastmsg;
    }

    /**
     * Set lastmsg.
     *
     * @param \DateTime $lastmsg
     *
     * @return UserProject
     */
    public function setLastmsg($lastmsg)
    {
        $this->lastmsg = $lastmsg;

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
     * @return UserProject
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
     * Set project.
     *
     * @param \App\Entity\Project $project
     *
     * @return UserProject
     */
    public function setProject(Project $project = null)
    {
        $this->project = $project;

        return $this;
    }

    /**
     * Get project.
     *
     * @return \App\Entity\Project
     */
    public function getProject()
    {
        return $this->project;
    }

    /**
     * Set userhote.
     *
     * @param \App\Entity\User $userhote
     *
     * @return UserProject
     */
    public function setUserhote(User $userhote)
    {
        $this->userhote = $userhote;

        return $this;
    }

    /**
     * Get userhote.
     *
     * @return \App\Entity\User
     */
    public function getUserhote()
    {
        return $this->userhote;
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
     * @return UserProject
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
     * Get the value of face
     */ 
    public function getFace()
    {
        return $this->face;
    }

    /**
     * Set the value of face
     *
     * @return  self
     */ 
    public function setFace($face)
    {
        $this->face = max(0, $face);
        //$this->face = $face;

        return $this;
    }

    /**
     * Get the value of color
     */ 
    public function getColor()
    {
        return $this->color;
    }

    /**
     * Set the value of color
     *
     * @return  self
     */ 
    public function setColor($color)
    {
        $this->color = $color;

        return $this;
    }

    /**
     * Get the value of notanswered
     */ 
    public function getNotanswered()
    {
        return $this->notanswered;
    }

    /**
     * Set the value of notanswered
     *
     * @return  self
     */ 
    public function setNotanswered($notanswered)
    {
        $this->notanswered = $notanswered;

        return $this;
    }

    public function isNotificationsEnabled(): bool
    {
        return $this->notificationsEnabled;
    }

    public function setNotificationsEnabled(bool $notificationsEnabled): self
    {
        $this->notificationsEnabled = $notificationsEnabled;
        return $this;
    }

}
