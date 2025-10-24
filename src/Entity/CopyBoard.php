<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Serializer\Annotation\Groups;
use ApiPlatform\Core\Annotation\ApiFilter;
use App\Annotation\UserAware;
use App\Filter\SupportUnderscoreSearchFilter;
use ApiPlatform\Core\Bridge\Doctrine\Orm\Filter\BooleanFilter;
use ApiPlatform\Core\Bridge\Doctrine\Orm\Filter\OrderFilter;

/**
 * @ApiFilter(SupportUnderscoreSearchFilter::class, properties={"board.type": "exact", "board.number": "exact", "board.id": "exact", "board": "exact", "user": "exact", "project": "exact"})
 * @ApiFilter(BooleanFilter::class, properties={"isRead"})
 * @ApiFilter(OrderFilter::class, properties={"project.libelle", "board.type", "user.fullName", "isRead", "createdAt", "readAt"}, arguments={"orderParameterName"="order"})
 * @ORM\Entity(repositoryClass="App\Repository\CopyBoardRepository")
 * @UniqueEntity(fields = {"project","message","user"}, message="copy.post.exist")
 * @UserAware(userFieldName="user_id")
 */
class CopyBoard
{
    /**
     * @ORM\Column(type="guid")
     * @ORM\Id
     * @ORM\GeneratedValue(strategy="UUID")
     * @Groups({"copyBoardRead", "copyBoardMiniRead"})
     */
    private $id;

    /**
     * @ORM\Column(type="boolean", nullable=true)
     * @Groups({"copyBoardRead", "copyBoardMiniRead", "copyBoardWrite", "copyBoardUpdate"})
     */
    private $isRead = false;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"copyBoardRead", "copyBoardMiniRead", "copyBoardAdminUpdate"})
     */
    private $readAt;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"copyBoardRead", "copyBoardMiniRead"})
     */
    private $updatedAt;

    /**
     * @ORM\Column(type="datetime", nullable=false)
     * @Groups({"copyBoardRead", "copyBoardMiniRead"})
     */
    private $createdAt;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Project", inversedBy="copyBoard")
     * @ORM\JoinColumn(name="project_id", referencedColumnName="id", nullable=false, onDelete="CASCADE")
     * @Groups({"copyBoardRead", "copyBoardWrite"})
     */
    private $project;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Board", inversedBy="copyBoard")
     * @ORM\JoinColumn(name="board_id", referencedColumnName="id", onDelete="CASCADE")
     * @Groups({"copyBoardRead", "copyBoardWrite", "copyBoardAdminMiniRead"})
     */
    private $board;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\User", inversedBy="copyBoard")
     * @ORM\JoinColumn(name="user_id", referencedColumnName="id")
     * @Assert\NotNull()
     * @Groups({"copyBoardRead", "copyBoardMiniRead", "copyBoardWrite", "copyBoardAttach"})
     */
    private $user;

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
     * Set readAt.
     *
     * @param \DateTime $readAt
     *
     * @return Copy
     */
    public function setReadAt($readAt)
    {
        $this->readAt = $readAt;

        return $this;
    }

    /**
     * Get readAt.
     *
     * @return \DateTime
     */
    public function getReadAt()
    {
        return $this->readAt;
    }

    /**
     * Set updatedAt.
     *
     * @param \DateTime $updatedAt
     *
     * @return Copy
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
     * Set createdAt.
     *
     * @param \DateTime $createdAt
     *
     * @return Copy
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
     * Set project.
     *
     * @param \App\Entity\Project $project
     *
     * @return Copy
     */
    public function setProject(Project $project)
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
     * Set message.
     *
     * @param \App\Entity\Message $message
     *
     * @return Copy
     */
    public function setMessage(Message $message = null)
    {
        $this->message = $message;

        return $this;
    }

    /**
     * Get message.
     *
     * @return \App\Entity\Message
     */
    public function getMessage()
    {
        return $this->message;
    }

    /**
     * Set user.
     *
     * @param \App\Entity\User $user
     *
     * @return Copy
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
     * Set isRead.
     *
     * @param bool $isRead
     *
     * @return Copy
     */
    public function setIsRead($isRead)
    {
        $this->isRead = $isRead;

        return $this;
    }

    /**
     * Get isRead.
     *
     * @return bool
     */
    public function getIsRead()
    {
        return $this->isRead;
    }

    /**
     * @return mixed
     */
    public function getBoard()
    {
        return $this->board;
    }

    /**
     * @param mixed $board
     */
    public function setBoard($board): void
    {
        $this->board = $board;
    }
}
