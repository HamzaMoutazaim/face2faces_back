<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use App\Annotation\UserAware;
use ApiPlatform\Core\Annotation\ApiFilter;
use App\Filter\SupportUnderscoreSearchFilter;
use ApiPlatform\Core\Bridge\Doctrine\Orm\Filter\OrderFilter;

/**
 * @ApiFilter(SupportUnderscoreSearchFilter::class, properties={"user": "exact", "title": "ipartial", "message": "ipartial"})
 * @ApiFilter(OrderFilter::class, properties={"message.number", "user.fullName", "daycall", "createdAt"}, arguments={"orderParameterName"="order"})
 * @UserAware(userFieldName="user_id", includeNull=true)
 * @ORM\Entity(repositoryClass="App\Repository\QuickanswerRepository")
 */
class Quickanswer
{
    /**
     * @ORM\Column(type="guid")
     * @ORM\Id
     * @ORM\GeneratedValue(strategy="UUID")
     * @Groups({"quickanswerRead", "quickanswerMiniRead"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255, nullable=false)
     * @Groups({"quickanswerRead", "quickanswerMiniRead", "quickanswerWrite", "quickanswerUpdate"})
     */
    private $title;

    /**
     * @ORM\Column(type="text", nullable=false)
     * @Groups({"quickanswerRead", "quickanswerMiniRead", "quickanswerWrite", "quickanswerUpdate"})
     */
    private $message;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"quickanswerRead", "quickanswerMiniRead"})
     */
    private $updatedAt;

    /**
     * @ORM\Column(type="datetime", nullable=false)
     * @Groups({"quickanswerRead", "quickanswerMiniRead"})
     */
    private $createdAt;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\User", inversedBy="quickanswer")
     * @ORM\JoinColumn(name="user_id", referencedColumnName="id")
     * @Groups({"quickanswerAdminMiniRead", "quickanswerAdminRead", "quickanswerAdminUpdate", "quickanswerAdminWrite"})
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
     * Set message.
     *
     * @param string $message
     *
     * @return Quickanswer
     */
    public function setMessage($message)
    {
        $this->message = $message;

        return $this;
    }

    /**
     * Get message.
     *
     * @return string
     */
    public function getMessage()
    {
        return $this->message;
    }

    /**
     * Set updatedAt.
     *
     * @param \DateTime $updatedAt
     *
     * @return Quickanswer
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
     * @return Quickanswer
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
     * @return Quickanswer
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
     * Set title.
     *
     * @param string $title
     *
     * @return Quickanswer
     */
    public function setTitle($title)
    {
        $this->title = $title;

        return $this;
    }

    /**
     * Get title.
     *
     * @return string
     */
    public function getTitle()
    {
        return $this->title;
    }
}
