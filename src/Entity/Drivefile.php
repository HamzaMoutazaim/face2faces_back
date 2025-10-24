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
/**
 * @ApiFilter(SupportUnderscoreSearchFilter::class, properties={"extension": "ipartial",  "extensionfile": "ipartial",  "type": "ipartial", "parentItem":"exact", "libelle": "ipartial"})
 * @ApiFilter(DateFilter::class, properties={"dateCreated"})
 * @ApiFilter(ExistsFilter::class, properties={"parentItem"})
 * @ApiFilter(OrderFilter::class, properties={"dateCreated", "libelle", "size", "extension", "extensionfile", "type", "createdAt"}, arguments={"orderParameterName"="order"})
 * @ORM\Entity(repositoryClass="App\Repository\DrivefileRepository")
 * @ApiFilter(OrExtensionfileFilter::class, properties={"extensionfile": {"extensionfile"} })
 * @ORM\EntityListeners({"App\EntityListener\DrivefileListener"})
 * @Vich\Uploadable
 */
class Drivefile
{

    /**
     * @var File|null
     * @Groups({"FileRead", "fileMiniRead", "fileWrite", "fileAttach", "fileAdminUpdate"})
     * @Assert\NotNull(
     *      groups={"fileWrite"}
     * )
     * @Vich\UploadableField(mapping="media_drive", fileNameProperty="contentUrl")
     */
    public $file;

    /**
     * @ORM\Column(type="guid")
     * @ORM\Id
     * @ORM\GeneratedValue(strategy="UUID")
     * @Groups({"fileRead", "fileMiniRead", "fileRead"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=50, nullable=true)
     * @Groups({"FileRead", "fileWrite", "fileMiniRead", "fileAttach", "fileAdminUpdate", "fileRead"})
     */
    private $type;

    /**
     * @var string
     * @ORM\Column(nullable=true)
     * @ApiProperty(iri="http://schema.org/contentUrl")
     * @Groups({"FileRead", "fileMiniRead", "fileWrite", "fileAttach", "fileAdminUpdate", "fileRead"})
     */
    private $contentUrl;

    /**
     * @var string
     * @Groups({"FileRead", "fileMiniRead", "fileAdminUpdate", "fileRead"})
     */
    private $documentUrl;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"FileRead", "fileMiniRead", "fileAdminUpdate", "fileRead"})
     */
    private $originalName;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"FileRead", "fileMiniRead", "fileRead", "fileWrite", "fileAttach", "fileAdminUpdate"})
     */
    private $libelle;

    /**
     * @ORM\Column(type="float", nullable=true)
     * @Groups({"fileAdminMiniRead", "fileAdminRead", "fileAdminUpdate", "fileRead"})
     */
    private $size = 0;

    /**
     * @ORM\Column(type="string", length=200, nullable=true)
     * @Groups({"FileRead", "fileMiniRead", "fileAdminUpdate", "fileRead"})
     */
    private $extensionfile;

    /**
     * @ORM\Column(type="string", length=200, nullable=true)
     * @Groups({"FileRead", "fileMiniRead", "fileAdminUpdate", "fileRead"})
     */
    private $extension;

    /**
     * @ORM\Column(type="string", length=200, nullable=true)
     * @Groups({"FileRead", "fileMiniRead", "fileAdminUpdate", "fileRead"})
     */
    private $fileWidth;

    /**
     * @ORM\Column(type="string", length=200, nullable=true)
     * @Groups({"FileRead", "fileMiniRead", "fileAdminUpdate", "fileRead"})
     */
    private $fileHeight;

    /**
     * @ORM\Column(type="string", length=200, nullable=true)
     * @Groups({"FileRead", "fileMiniRead", "fileAdminUpdate", "fileRead"})
     */
    private $color;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"FileRead", "fileMiniRead", "fileAdminUpdate", "fileRead"})
     */
    private $thumbnailPath;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"FileRead", "fileMiniRead", "fileRead"})
     */
    private $updatedAt;

    /**
     * @ORM\Column(type="datetime", nullable=false)
     * @Groups({"FileRead", "fileMiniRead", "fileRead"})
     */
    private $createdAt;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\User", inversedBy="filegeneric")
     * @ORM\JoinColumn(name="user_id", referencedColumnName="id")
     * @Groups({"filegenericWrite", "filegenericAdminMiniRead", "filegenericAdminRead", "filegenericAdminUpdate", "fileRead"})
     */
    private $user;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Drivefile", mappedBy="parentItem", cascade={"remove"})
     * @Groups({"fileRead"})
     * @ApiProperty(iri="http://schema.org/driveffile")
     */
    private $subfile;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Drivefile", inversedBy="subfile")
     * @ORM\JoinColumn(nullable=true, name="parent", referencedColumnName="id")
     * @Groups({"fileRead", "fileMiniRead", "fileWrite", "fileAdminUpdate"})
     */
    private $parentItem;

    /**
     * @ORM\OneToMany(targetEntity="UserFile", mappedBy="file", cascade="all")
     * @Groups({"fileRead","fileMiniRead", "fileWrite", "fileUpdate"})
     */
    private $userFile;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Company")
     * @ORM\JoinColumn(name="company_id", referencedColumnName="id", nullable=true)
     */
    private $company;

    public function __construct()
    {
        $this->setCreatedAt(new \DateTime('now'));
    }

    /**
     * Add userFile.
     *
     * @param \App\Entity\UserFile $userFile
     *
     * @return File
     */
    public function addUserFile(UserFile $userFile)
    {
        $userFile->setFile($this);
        $this->userFile[] = $userFile;

        return $this;
    }

    /**
     * Remove userFile.
     *
     * @param \App\Entity\UserFile $userFile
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
     * Set userFile.
     *
     * @return \Doctrine\Common\Collections\Collection
     */
    public function setUserFile($userFile): void
    {
        $this->userFile = $userFile;
    }

    /**
     * Get userFile.
     *
     * @param \App\Entity\User $user
     *
     * @return \Doctrine\Common\Collections\Collection
     */
    public function getUserFileByUser($user)
    {
        return $this->getUserFile()->matching(
            UserFileRepository::getUserFileByUser($user)
        );
    }

    /**
     * Set parentItem.
     *
     * @param \App\Entity\Drivefile $parentItem
     *
     * @return Question
     */
    public function setParentItem(Drivefile $parentItem = null)
    {
        $this->parentItem = $parentItem;

        return $this;
    }

    /**
     * Get parentItem.
     *
     * @return \App\Entity\Drivefile
     */
    public function getParentItem()
    {
        return $this->parentItem;
    }

    public function getDocumentLink()
    {
        return ($this->contentUrl != null && $this->type == 'FILE') ? "media/drive/".$this->contentUrl : $this->contentUrl;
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

    

    /**
     * Add subfile.
     *
     * @param \App\Entity\Drivefile $Subfile
     *
     * @return Subfile
     */
    public function addSubfile(Drivefile $subfile)
    {
        $this->subfile[] = $subfile;

        return $this;
    }

    /**
     * Remove subfile.
     *
     * @param \App\Entity\Drivefile $subfile
     */
    public function removeSubfile(Drivefile $subfile)
    {
        $this->subfile->removeElement($subfile);
    }

    /**
     * Get subfile.
     *
     * @return \Doctrine\Common\Collections\Collection
     */
    public function getSubfile()
    {
        return $this->subfile;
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
}
