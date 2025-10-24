<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Vich\UploaderBundle\Mapping\Annotation as Vich;
use Symfony\Component\Serializer\Annotation\Groups;
use ApiPlatform\Core\Annotation\ApiProperty;
use Symfony\Component\HttpFoundation\File\File;
use ApiPlatform\Core\Annotation\ApiFilter;
use App\Filter\SupportUnderscoreSearchFilter;
use ApiPlatform\Core\Bridge\Doctrine\Orm\Filter\OrderFilter;
use ApiPlatform\Core\Bridge\Doctrine\Orm\Filter\ExistsFilter;
use ApiPlatform\Core\Bridge\Doctrine\Orm\Filter\DateFilter;
use ApiPlatform\Core\Bridge\Doctrine\Orm\Filter\BooleanFilter;
use App\Filter\OrExtensionfileFilter;
// @ApiFilter(OrExtensionfileFilter::class, properties={"extensionfile": {"extensionfile"} })
/**
 * @ApiFilter(SupportUnderscoreSearchFilter::class, properties={"message.author": "exact", "message.number": "exact", "message.text": "ipartial",  "extension": "ipartial",  "extensionfile": "ipartial",  "type": "ipartial",  "libelle": "ipartial",  "message.number": "exact",  "message.project": "exact", "message.id": "exact", "message": "exact"})
 * @ApiFilter(DateFilter::class, properties={"message.dateCreated"})
 * @ApiFilter(OrderFilter::class, properties={"message.dateCreated", "message.number", "libelle", "size", "extension", "extensionfile", "type", "createdAt"}, arguments={"orderParameterName"="order"})
 * @ORM\Entity(repositoryClass="App\Repository\FilegenericInstantRepository")
 * @ApiFilter(OrExtensionfileFilter::class, properties={"extensionfile": {"extensionfile"} })
 * @Assert\Expression(
 *     "this.getType() == constant('App\\Entity\\Filegenericinstant::TYPE_FILE') || this.getContentUrl() != NULL && this.getType() != constant('App\\Entity\\Filegenericinstant::TYPE_FILE')",
 *     message="filegenericinstant.post.logic_contentUrl_empty"
 * )
 * @ORM\EntityListeners({"App\EntityListener\FilegenericinstantListener"})
 * @Vich\Uploadable
 */
class Filegenericinstant
{
    const TYPE_FILE = 'FILE';
    const TYPE_YOUTUBE = 'YOUTUBE';
    const TYPE_DAILYMOTION = 'DAILYMOTION';

    /**
     * @var File|null
     * @Groups({"filegenericWrite", "fileAttach"})
     * @Assert\NotNull(
     *      groups={"filegenericWrite"}
     * )
     * @Vich\UploadableField(mapping="media_instant", fileNameProperty="contentUrl")
     */
    public $file;

    /**
     * @ORM\Column(type="guid")
     * @ORM\Id
     * @ORM\GeneratedValue(strategy="UUID")
     * @Groups({"FilegenericRead", "filegenericMiniRead"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=50, nullable=false)
     * @Groups({"FilegenericRead", "filegenericWrite", "filegenericMiniRead", "fileAttach", "filegenericAdminUpdate"})
     * @Assert\Choice(callback="getAvailableTypes")
     * @ApiProperty(
     *     attributes={
     *         "swagger_context"={
     *             "type"="string",
     *             "enum"={"FILE", "YOUTUBE", "DAILYMOTION"},
     *             "example"="FILE"
     *         }
     *     }
     * )
     */
    private $type;

    /**
     * @var string
     * @ORM\Column(nullable=true)
     * @ApiProperty(iri="http://schema.org/contentUrl")
     * @Groups({"FilegenericRead", "filegenericMiniRead", "filegenericWrite", "filegenericAdminUpdate", "messageAction"})
     */
    private $contentUrl;

    /**
     * @var string
     * @Groups({"FilegenericRead", "filegenericMiniRead", "filegenericAdminUpdate", "filegenericAdminUpdate"})
     */
    private $documentUrl;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"FilegenericRead", "filegenericMiniRead", "filegenericAdminUpdate"})
     */
    private $originalName;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"FilegenericRead", "filegenericMiniRead", "filegenericWrite", "fileAttach", "filegenericAdminUpdate"})
     */
    private $libelle;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"FilegenericRead", "filegenericMiniRead", "filegenericWrite", "fileAttach", "filegenericAdminUpdate"})
     */
    private $tag;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"filegenericAdminMiniRead", "filegenericAdminRead", "filegenericAdminUpdate"})
     */
    private $size = 0;

    /**
     * @ORM\Column(type="string", length=200, nullable=true)
     * @Groups({"FilegenericRead", "filegenericMiniRead", "filegenericAdminUpdate"})
     */
    private $extensionfile;

    /**
     * @ORM\Column(type="string", length=200, nullable=true)
     * @Groups({"FilegenericRead", "filegenericMiniRead", "filegenericAdminUpdate"})
     */
    private $extension;

    /**
     * @ORM\Column(type="string", length=200, nullable=true)
     * @Groups({"FilegenericRead", "filegenericMiniRead", "filegenericWrite", "filegenericAdminUpdate"})
     */
    private $fileWidth;

    /**
     * @ORM\Column(type="string", length=200, nullable=true)
     * @Groups({"FilegenericRead", "filegenericMiniRead", "filegenericWrite", "filegenericAdminUpdate"})
     */
    private $fileHeight;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"FilegenericRead", "filegenericMiniRead", "filegenericAdminUpdate"})
     */
    private $thumbnailPath;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"FilegenericRead"})
     */
    private $updatedAt;

    /**
     * @ORM\Column(type="datetime", nullable=false)
     * @Groups({"FilegenericRead", "filegenericMiniRead"})
     */
    private $createdAt;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\MessageInstant", inversedBy="filegeneric")
     * @ORM\JoinColumn(name="message_id", referencedColumnName="id", nullable=true)
     * @Assert\NotBlank()
     * @Groups({"FilegenericRead","filegenericMiniRead", "filegenericWrite", "filegenericAdminMiniRead", "filegenericAdminRead"})
     */
    private $message;
    

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Project", inversedBy="filegeneric")
     * @ORM\JoinColumn(name="project_id", referencedColumnName="id")
     * @Assert\NotBlank()
     * @Groups({"FilegenericRead", "filegenericMiniRead", "filegenericWrite", "filegenericAdminMiniRead", "filegenericAdminRead"})
     */
    private $project;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\User", inversedBy="filegeneric")
     * @ORM\JoinColumn(name="user_id", referencedColumnName="id")
     * @Groups({"filegenericWrite", "filegenericAdminMiniRead", "filegenericAdminRead", "filegenericAdminUpdate"})
     */
    private $user;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Company")
     * @ORM\JoinColumn(name="company_id", referencedColumnName="id", nullable=true)
     */
    private $company;

    public function __construct()
    {
        $this->setCreatedAt(new \DateTime('now'));
    }

    public function getDocumentLink()
    {
        return ($this->contentUrl != null && $this->type == 'FILE') ? "media/instant/".$this->contentUrl : $this->contentUrl;
    }


    public function getDocumentUrl()
    {
        // return ($this->contentUrl != null && $this->type == 'FILE') ? "http://".$_SERVER['HTTP_HOST']."/media/instant/".$this->contentUrl : $this->contentUrl;
        return $this->contentUrl;
    }

    public function setFile(File $image = null)
    {
        $this->file = $image;

        return $this;
    }

    /**
     * @return File|null
     */
    public function getFile()
    {
        return $this->file;
    }

    /**
     * Get array of available types.
     *
     * @return array
     */
    public static function getAvailableTypes()
    {
        return [
            self::TYPE_FILE,
            self::TYPE_YOUTUBE,
            self::TYPE_DAILYMOTION,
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
     * Set type.
     *
     * @param string $type
     *
     * @return File
     */
    public function setType($type)
    {
        $this->type = $type;

        return $this;
    }

    /**
     * Get type.
     *
     * @return string
     */
    public function getType()
    {
        return $this->type;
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

    /**
     * Set contentUrl.
     *
     * @param string $contentUrl
     *
     * @return File
     */
    public function setContentUrl($contentUrl)
    {
        $this->contentUrl = $contentUrl;

        return $this;
    }

    /**
     * Get contentUrl.
     *
     * @return string
     */
    public function getContentUrl()
    {
        return $this->contentUrl;
    }

    /**
     * Set size.
     *
     * @param float $size
     *
     * @return File
     */
    public function setSize($size)
    {
        $this->size = $size;

        return $this;
    }

    /**
     * Get size.
     *
     * @return float
     */
    public function getSize()
    {
        return $this->size;
    }

    /**
     * Set extension.
     *
     * @param string $extension
     *
     * @return File
     */
    public function setExtension($extension)
    {
        $this->extension = $extension;

        return $this;
    }

    /**
     * Get extension.
     *
     * @return string
     */
    public function getExtension()
    {
        return $this->extension;
    }

    /**
     * Set updatedAt.
     *
     * @param \DateTime $updatedAt
     *
     * @return File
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
     * @return File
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
     * @param \App\Entity\MessageInstant $message
     *
     * @return File
     */
    public function setMessage(MessageInstant $message = null)
    {
        $this->message = $message;

        return $this;
    }

    /**
     * Get message.
     *
     * @return \App\Entity\MessageInstant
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
     * @return File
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
     * @return mixed
     */
    public function getProject()
    {
        return $this->project;
    }

    /**
     * @param mixed $project
     */
    public function setProject($project): void
    {
        $this->project = $project;
    }

    /**
     * Set libelle.
     *
     * @param string $libelle
     *
     * @return Filegeneric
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
     * Get the value of tag
     */ 
    public function getTag()
    {
        return $this->tag;
    }

    /**
     * Set the value of tag
     *
     * @return  self
     */ 
    public function setTag($tag)
    {
        $this->tag = $tag;

        return $this;
    }

    /**
     * Get the value of thumbnailPath
     */ 
    public function getThumbnailPath()
    {
        return $this->thumbnailPath;
    }

    /**
     * Set the value of thumbnailPath
     *
     * @return  self
     */ 
    public function setThumbnailPath($thumbnailPath)
    {
        $this->thumbnailPath = $thumbnailPath;

        return $this;
    }

    /**
     * Get the value of fileWidth
     */ 
    public function getFileWidth()
    {
        return $this->fileWidth;
    }

    /**
     * Set the value of fileWidth
     *
     * @return  self
     */ 
    public function setFileWidth($fileWidth)
    {
        $this->fileWidth = $fileWidth;

        return $this;
    }

    /**
     * Get the value of fileHeight
     */ 
    public function getFileHeight()
    {
        return $this->fileHeight;
    }

    /**
     * Set the value of fileHeight
     *
     * @return  self
     */ 
    public function setFileHeight($fileHeight)
    {
        $this->fileHeight = $fileHeight;

        return $this;
    }

    /**
     * Get the value of extensionfile
     */ 
    public function getExtensionfile()
    {
        return $this->extensionfile;
    }

    /**
     * Set the value of extensionfile
     *
     * @return  self
     */ 
    public function setExtensionfile($extensionfile)
    {
        $this->extensionfile = $extensionfile;

        return $this;
    }
}
