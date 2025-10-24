<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use ApiPlatform\Core\Annotation\ApiFilter;
use App\Filter\SupportUnderscoreSearchFilter;

/**
 * @ApiFilter(SupportUnderscoreSearchFilter::class, properties={"user": "exact", "message.number": "exact",  "message.project": "exact", "message": "exact", "message.recipient": "exact"})
 * @ORM\Entity(repositoryClass="App\Repository\RecallRepository")
 * @UniqueEntity(
 *     fields={"message", "action", "user", "daycall"},
 *     errorPath="message",
 *     ignoreNull=false,
 *     message="recall.post.already_sent"
 * )
 * @Assert\Expression(
 *     "this.getMessage() && this.getMessage().getType() == 'QUESTION' && this.getMessage().getAnswer() == NULL || this.getAction() && this.getAction().getStatus() != 'DONE' && this.getAction().getStatus() != 'VALIDATED'",
 *     message="recall.post.logic_recall_post"
 * )
 */
class Recall
{
    /**
     * @ORM\Column(type="guid")
     * @ORM\Id
     * @ORM\GeneratedValue(strategy="UUID")
     * @Groups({"recallRead", "recallMiniRead"})
     */
    private $id;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"recallRead", "recallMiniRead"})
     */
    private $createdAt;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Message", inversedBy="recall")
     * @ORM\JoinColumn(name="message_id", referencedColumnName="id", onDelete="CASCADE")
     * @Groups({"recallRead", "recallWrite", "recallAdminMiniRead", "recallAdminRead"})
     */
    private $message;


    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Action", inversedBy="recall")
     * @ORM\JoinColumn(name="action_id", referencedColumnName="id", onDelete="CASCADE")
     * @Groups({"recallRead", "recallWrite", "recallAdminMiniRead", "recallAdminRead"})
     */
    private $action;

    /**
     * @ORM\Column(type="date", nullable=true)
     * @Groups({"recallRead", "recallMiniRead", "recallAdminWrite", "recallAdminUpdate"})
     */
    private $daycall;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\User", inversedBy="recall")
     * @ORM\JoinColumn(name="sender", referencedColumnName="id")
     * @Assert\NotBlank()
     * @Groups({"recallRead", "recallMiniRead", "recallAdminWrite", "recallAdminUpdate"})
     */
    private $user;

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
        $this->daycall = new \DateTime('now');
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
     * @return Recall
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
     * Set message.
     *
     * @param \App\Entity\Message $message
     *
     * @return Recall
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
     * @return Recall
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
     * Set daycall.
     *
     * @param \DateTime $daycall
     *
     * @return Recall
     */
    public function setDaycall($daycall)
    {
        $this->daycall = $daycall;

        return $this;
    }

    /**
     * Get daycall.
     *
     * @return \DateTime
     */
    public function getDaycall()
    {
        return $this->daycall;
    }

    /**
     * @return mixed
     */
    public function getAction()
    {
        return $this->action;
    }

    /**
     * @param mixed $action
     */
    public function setAction($action): void
    {
        $this->action = $action;
    }
}
