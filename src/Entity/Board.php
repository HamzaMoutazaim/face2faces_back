<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use ApiPlatform\Core\Annotation\ApiProperty;
use Symfony\Component\Validator\Constraints as Assert;
use ApiPlatform\Core\Annotation\ApiFilter;
use App\Filter\SupportUnderscoreSearchFilter;
use ApiPlatform\Core\Bridge\Doctrine\Orm\Filter\OrderFilter;
use Vich\UploaderBundle\Mapping\Annotation as Vich;
use ApiPlatform\Core\Bridge\Doctrine\Orm\Filter\DateFilter;

/**
 * @ApiFilter(SupportUnderscoreSearchFilter::class, properties={"project": "exact", "libelle": "ipartial", "creator":"exact", "type": "exact"})
 * @ApiFilter(OrderFilter::class, properties={"dateCreated", "dateModified"}, arguments={"orderParameterName"="order"})
 * @ApiFilter(DateFilter::class, properties={"dateCreated", "dateMeeting"})
 * @ORM\Entity(repositoryClass="App\Repository\BoardRepository")
 * @Vich\Uploadable
 */
class Board
{

    const TYPE_PAD = 'PAD';
    const TYPE_MEETING = 'MEETING';

    /**
     * @ORM\Column(type="guid")
     * @ORM\Id
     * @ORM\GeneratedValue(strategy="UUID")
     * @Groups({"boardRead", "boardMiniRead"})
     */
    private $id;


    /**
     * NOTE: This is not a mapped field of entity metadata, just a simple property.
     *
     * @Groups({"boardWrite", "imageAttach"})
     * @Vich\UploadableField(mapping="pad_media", fileNameProperty="document")
     * @var File
     */
    private $documentFile;

    /**
     * @ORM\Column(type="string", length=50, nullable=false)
     * @Assert\Choice(callback="getAvailableTypes")
     * @Groups({"boardRead", "boardMiniRead", "boardWrite", "boardUpdate"})
     * @Assert\NotNull()
     * @ApiProperty(
     *     attributes={
     *         "swagger_context"={
     *             "type"="string",
     *             "enum"={"PAD", "MEETING"},
     *             "example"="PAD"
     *         }
     *     }
     * )
     */
    private $type;

    /**
     * @ORM\Column(type="integer", nullable=false)
     * @Groups({"boardRead", "boardMiniRead"})
     */
    private $line;

    /**
     * @ORM\Column(type="string", length=255, nullable=false)
     * @Groups({"boardRead", "boardMiniRead", "boardWrite", "boardUpdate"})
     */
    private $libelle;

    /**
     * @ORM\Column(type="text", nullable=true)
     * @Groups({"boardRead", "boardMiniRead", "boardWrite", "boardUpdate"})
     */
    private $description;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"boardRead", "boardMiniRead", "boardWrite", "boardUpdate"})
     */
    private $document;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"boardRead", "boardMiniRead", "boardWrite", "boardUpdate"})
     */
    private $originalName;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"boardRead", "boardMiniRead", "boardWrite", "boardUpdate"})
     */
    private $dateMeeting;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"boardRead", "boardMiniRead"})
     */
    private $dateModified;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"boardRead", "boardMiniRead"})
     */
    private $dateCreated;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Action", mappedBy="board")
     */
    private $actions;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Project", inversedBy="boards")
     * @ORM\JoinColumn(name="project_id", referencedColumnName="id", nullable=false)
     * @Groups({"boardRead", "boardMiniRead", "boardWrite"})
     */
    private $project;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\User", inversedBy="boardsCreator")
     * @ORM\JoinColumn(name="creator_id", referencedColumnName="id", nullable=false)
     * @Groups({"boardRead", "boardMiniRead"})
     */
    private $creator;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\CopyBoard", mappedBy="board", cascade="all")
     * @Groups({"boardRead", "boardWrite"})
     */
    private $copyBoard;

    /**
     * Constructor.
     */
    public function __construct()
    {
        $this->dateCreated = new \DateTime('now');

        $request = Request::createFromGlobals();
        if (null !== $request->files->get('documentFile')) {
            $this->setDocumentFile($request->files->get('documentFile'));
        }
        $this->copyBoard = new \Doctrine\Common\Collections\ArrayCollection();
    }

    public function setDocumentFile(?File $documentFile = null): void
    {
        $this->documentFile = $documentFile;

        if (null !== $documentFile) {
            $this->dateModified = new \DateTimeImmutable();
        }
    }

    public function getDocumentFile(): ?File
    {
        return $this->documentFile;
    }

    public static function getAvailableTypes()
    {
        return [
            self::TYPE_PAD,
            self::TYPE_MEETING
        ];
    }

    /**
     * @return mixed
     */
    public function getId()
    {
        return $this->id;
    }

    /**
     * @return mixed
     */
    public function getLibelle()
    {
        return $this->libelle;
    }

    /**
     * @param mixed $libelle
     */
    public function setLibelle($libelle): void
    {
        $this->libelle = $libelle;
    }

    /**
     * @return mixed
     */
    public function getDescription()
    {
        return $this->description;
    }

    /**
     * @param mixed $description
     */
    public function setDescription($description): void
    {
        $this->description = $description;
    }

    /**
     * @return mixed
     */
    public function getDocument()
    {
        return $this->document;
    }

    /**
     * @param mixed $document
     */
    public function setDocument($document): void
    {
        $this->document = $document;
    }

    /**
     * @return mixed
     */
    public function getDateModified()
    {
        return $this->dateModified;
    }

    /**
     * @param mixed $dateModified
     */
    public function setDateModified($dateModified): void
    {
        $this->dateModified = $dateModified;
    }

    /**
     * @return mixed
     */
    public function getDateCreated()
    {
        return $this->dateCreated;
    }

    /**
     * @param mixed $dateCreated
     */
    public function setDateCreated($dateCreated): void
    {
        $this->dateCreated = $dateCreated;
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
     * @return mixed
     */
    public function getCreator()
    {
        return $this->creator;
    }

    /**
     * @param mixed $creator
     */
    public function setCreator($creator): void
    {
        $this->creator = $creator;
    }

    /**
     * @return mixed
     */
    public function getLine()
    {
        return $this->line;
    }

    /**
     * @param mixed $line
     */
    public function setLine($line): void
    {
        $this->line = $line;
    }

    /**
     * @return mixed
     */
    public function getType()
    {
        return $this->type;
    }

    /**
     * @param mixed $type
     */
    public function setType($type): void
    {
        $this->type = $type;
    }

    /**
     * @return mixed
     */
    public function getDateMeeting()
    {
        return $this->dateMeeting;
    }

    /**
     * @param mixed $dateMeeting
     */
    public function setDateMeeting($dateMeeting): void
    {
        $this->dateMeeting = $dateMeeting;
    }

    /**
     * @return mixed
     */
    public function getOriginalName()
    {
        return $this->originalName;
    }

    /**
     * @param mixed $originalName
     */
    public function setOriginalName($originalName): void
    {
        $this->originalName = $originalName;
    }

    /**
     * @return mixed
     */
    public function getCopyBoard()
    {
        return $this->copyBoard;
    }

    /**
     * @param mixed $copyBoard
     */
    public function setCopyBoard($copyBoard): void
    {
        $this->copyBoard = $copyBoard;
    }

    /**
     * Add copy.
     *
     * @param \App\Entity\Copy $copy
     *
     * @return Message
     */
    public function addCopyBoard(CopyBoard $copyBoard)
    {
        if($this->getProject()){
            $copyBoard->setProject($this->getProject());
        }
        $copyBoard->setBoard($this);
        $copyBoard->setIsRead(false);
        $this->copyBoard[] = $copyBoard;
        return $this;
    }

    /**
     * Remove copy.
     *
     * @param \App\Entity\Copy $copy
     */
    public function removeCopyBoard(CopyBoard $copyBoard)
    {
        $this->copyBoard->removeElement($copyBoard);
    }

}
