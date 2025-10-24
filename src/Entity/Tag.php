<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use App\Filter\SupportUnderscoreSearchFilter;
use ApiPlatform\Core\Annotation\ApiFilter;
use ApiPlatform\Core\Bridge\Doctrine\Orm\Filter\OrderFilter;
use ApiPlatform\Core\Bridge\Doctrine\Orm\Filter\BooleanFilter;
use Symfony\Component\Serializer\Annotation\MaxDepth;
use ApiPlatform\Core\Annotation\ApiResource;

/**
 * @ApiFilter(SupportUnderscoreSearchFilter::class, properties={"libelle": "ipartial",  "project": "exact",  "createdAt": "exact", "message": "exact"})
 * * @ApiFilter(BooleanFilter::class, properties={"isGeneral"})
 * @ApiFilter(OrderFilter::class, properties={"libelle", "project.libelle", "createdAt"}, arguments={"orderParameterName"="order"})
 * @ORM\Entity(repositoryClass="App\Repository\TagRepository")
 * @UniqueEntity(fields = {"project", "libelle"}, message="tag.post.exist")
 * @ORM\EntityListeners({"App\EntityListener\TagListener"})
 * @ApiResource(
 *     normalizationContext={"groups"={"userTagRead", "tagMiniRead"}, "enable_max_depth"=true}
 * )
 */
class Tag
{
    /**
     * @ORM\Column(type="guid")
     * @ORM\Id
     * @ORM\GeneratedValue(strategy="UUID")
     * @Groups({"tagRead", "tagMiniRead"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"tagRead", "tagUpdate", "tagMiniRead", "tagWrite", "tagAttach", "tagAdminUpdate", "projectWrite"})
     */
    private $libelle;

    /**
     * @ORM\Column(type="boolean", nullable=true, options={"default":0})
     * @Groups({"tagRead", "tagUpdate", "tagMiniRead", "tagWrite", "tagAttach", "tagAdminUpdate", "projectWrite"})
     */
    private $isGeneral = false;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"tagRead", "tagMiniRead"})
     */
    private $updatedAt;

    /**
     * @ORM\Column(type="datetime", nullable=false)
     * @Groups({"tagRead", "tagMiniRead"})
     */
    private $createdAt;

    /**
     * @ORM\OneToMany(targetEntity="Tag", mappedBy="tag")
     * @Groups({"tagRead", "tagWrite", "tagUpdate"})
     */
    private $tagParent;

    /**
     * @ORM\ManyToOne(targetEntity="Project", inversedBy="tags")
     * @ORM\JoinColumn(name="project_id", referencedColumnName="id")
     * @Groups({"tagRead", "tagWrite", "tagAdminMiniRead"})
     */
    private $project;

    /**
     * @ORM\ManyToOne(targetEntity="Tag", inversedBy="tagParent")
     * @ORM\JoinColumn(name="tag_parent", referencedColumnName="id")
     */
    private $tag;

    /**
     * @ORM\OneToMany(targetEntity="UserTag", mappedBy="tag", cascade="all")
     * @MaxDepth(1)
     * @Groups({"userTagRead", "tagRead", "tagMiniRead", "tagWrite", "tagAdminMiniRead", "projectWrite"})
     */
    private $userTag;

    /**
     * @ORM\ManyToMany(targetEntity="Message", mappedBy="tags")
     * @Groups({"tagUpdate", "tagRead", "tagWrite"})
     */
    private $message;

    /**
     * @var string
     * @Groups({"tagWrite"})
     */
    private $tagId = null;

    /**
     * @ORM\Column(type="boolean", nullable=true, options={"default":0})
     * @Groups({"tagRead", "tagUpdate", "tagMiniRead", "tagAdminUpdate"})
     */
    private $isPrivate = false;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Action", mappedBy="tag")
     */
    private $actions;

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
        $this->tagParent = new \Doctrine\Common\Collections\ArrayCollection();
        $this->message = new \Doctrine\Common\Collections\ArrayCollection();
    }

    /**
     * Get id.
     *
     * @return int
     */
    public function getTagId()
    {
        return $this->tagId;
    }

    /**
     * Get tagId.
     *
     * @return int
     */
    public function setTagId($tagid)
    {
        return $this->tagId = $tagid;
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
     * Set libelle.
     *
     * @param string $libelle
     *
     * @return Tag
     */
    public function setLibelle($libelle)
    {
        $this->libelle = $libelle;

        return $this;
    }

    /**
     * Get libelle.
     *
     * @return string
     */
    public function getLibelle()
    {
        return $this->libelle;
    }

    /**
     * Set isGeneral.
     *
     * @param bool $isGeneral
     *
     * @return Message
     */
    public function setIsGeneral($isGeneral)
    {
        $this->isGeneral = $isGeneral;

        return $this;
    }

    /**
     * Get isGeneral.
     *
     * @return bool
     */
    public function getIsGeneral()
    {
        return $this->isGeneral;
    }

    /**
     * Set updatedAt.
     *
     * @param \DateTime $updatedAt
     *
     * @return Tag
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
     * @return Tag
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
     * Add tagParent.
     *
     * @param \App\Entity\Tag $tagParent
     *
     * @return Tag
     */
    public function addTagParent(Tag $tagParent)
    {
        $this->tagParent[] = $tagParent;

        return $this;
    }

    /**
     * Remove tagParent.
     *
     * @param \App\Entity\Tag $tagParent
     */
    public function removeTagParent(Tag $tagParent)
    {
        $this->tagParent->removeElement($tagParent);
    }

    /**
     * Get tagParent.
     *
     * @return \Doctrine\Common\Collections\Collection
     */
    public function getTagParent()
    {
        return $this->tagParent;
    }

    /**
     * Set project.
     *
     * @param \App\Entity\Project $project
     *
     * @return Tag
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
     * Set tag.
     *
     * @param \App\Entity\Tag $tag
     *
     * @return Tag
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
     * Add message.
     *
     * @param \App\Entity\Message $message
     *
     * @return Tag
     */
    public function addMessage(Message $message)
    {
        if ($this->message->contains($message)) {
            return;
        }

        $this->message[] = $message;
        $message->addTag($this);

        return $this;
    }

    /**
     * Remove message.
     *
     * @param \App\Entity\Message $message
     */
    public function removeMessage(Message $message)
    {
        if (!$this->message->contains($message)) {
            return;
        }
        $this->message->removeElement($message);
        $message->removeTag($this);
    }

    /**
     * Get message.
     *
     * @return \Doctrine\Common\Collections\Collection
     */
    public function getMessage()
    {
        return $this->message;
    }

     /**
     * Set isPrivate.
     *
     * @param bool $isPrivate
     *
     * @return Message
     */
    public function setIsPrivate($isPrivate)
    {
        $this->isPrivate = $isPrivate;

        return $this;
    }

    /**
     * Get isPrivate.
     *
     * @return bool
     */
    public function getIsPrivate()
    {
        return $this->isPrivate;
    }

    /**
     * @return mixed
     */
    public function getActions()
    {
        return $this->actions;
    }

    /**
     * @param mixed $actions
     */
    public function setActions($actions): void
    {
        $this->actions = $actions;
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
     * Add userTag.
     *
     * @param \App\Entity\UserTag $userTag
     *
     * @return Tag
     */
    public function addUserTag(UserTag $userTag)
    {
        $userTag->setTag($this);
        //$userTag->setCompany($this->getCompany());
        $this->userTag[] = $userTag;

        return $this;
    }

    /**
     * Remove userTag.
     *
     * @param \App\Entity\UserTag $userTag
     */
    public function removeUserTag(UserTag $userTag)
    {
        $this->userTag->removeElement($userTag);
    }

    /**
     * Get userTag.
     *
     * @return \Doctrine\Common\Collections\Collection
     */
    public function getUserTag()
    {
        return $this->userTag;
    }

    /**
     * Set userTag.
     *
     * @return \Doctrine\Common\Collections\Collection
     */
    public function setUserTag($userTag): void
    {
        $this->userTag = $userTag;
    }

}
