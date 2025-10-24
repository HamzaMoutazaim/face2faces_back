<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use App\Annotation\UserAware;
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

/**
 * @ApiFilter(SupportUnderscoreSearchFilter::class, properties={"project": "exact", "action": "exact", "action.manager": "exact", "action.resource": "exact", "creator":"exact", "libelle": "ipartial", "status":"exact", "col":"exact", "row":"exact"})
 * @ApiFilter(OrderFilter::class, properties={"dateCreated", "dateModified"}, arguments={"orderParameterName"="order"})
 * @ORM\Entity(repositoryClass="App\Repository\TaskRepository")
 * @Vich\Uploadable
 */
class Task
{

    const STATUS_WAITING = 'WAITING';
    const STATUS_DONE = 'DONE';
    const STATUS_CANCELED = 'CANCELED';

    /**
     * @ORM\Column(type="guid")
     * @ORM\Id
     * @ORM\GeneratedValue(strategy="UUID")
     * @Groups({"taskRead", "taskMiniRead"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"taskRead", "taskMiniRead", "taskWrite", "taskUpdate"})
     */
    private $libelle;

    /**
     * @ORM\Column(type="text", nullable=true)
     * @Groups({"taskRead", "taskMiniRead", "taskWrite", "taskUpdate"})
     */
    private $description;

    /**
     * @Assert\Choice(callback="getAvailableStatus")
     * @ORM\Column(type="string", length=100, nullable=true)
     * @Groups({"taskRead", "taskMiniRead", "taskWrite", "taskUpdate"})
     */
    private $status;

    /**
     * @ORM\Column(type="string", length=50, nullable=true)
     * @Groups({"taskRead", "taskMiniRead", "taskWrite", "taskUpdate"})
     */
    private $col;


    /**
     * @ORM\Column(type="string", length=50, nullable=true)
     * @Groups({"taskRead", "taskMiniRead", "taskWrite", "taskUpdate"})
     */
    private $row;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"taskRead", "taskMiniRead", "taskWrite", "taskUpdate"})
     */
    private $document;


    /**
     * NOTE: This is not a mapped field of entity metadata, just a simple property.
     *
     * @Groups({"boardWrite", "imageAttach"})
     * @Vich\UploadableField(mapping="pad_media", fileNameProperty="document")
     * @Assert\File(
     * maxSize="20000k",
     * maxSizeMessage="Le fichier excède 20000Ko.",
     * mimeTypes={"image/png", "image/jpeg", "image/jpg", "image/svg+xml", "image/gif", "application/pdf", "application/x-pdf", "application/vnd.ms-excel", "application/vnd.ms-powerpoint"},
     * mimeTypesMessage= "formats autorisés: png, jpeg, jpg, svg, gif"
     * )
     * @var File
     */
    private $documentFile;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"taskRead", "taskMiniRead"})
     */
    private $dateModified;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"taskRead", "taskMiniRead"})
     */
    private $dateCreated;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Action", inversedBy="tasks")
     * @ORM\JoinColumn(name="action_id", referencedColumnName="id")
     * @Groups({"taskRead", "taskMiniRead", "taskWrite", "taskUpdate"})
     */
    private $action;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\User", inversedBy="tasksCreator")
     * @ORM\JoinColumn(name="creator_id", referencedColumnName="id")
     * @Groups({"taskRead", "taskMiniRead"})
     */
    private $creator;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Project", inversedBy="tasks")
     * @ORM\JoinColumn(name="project_id", referencedColumnName="id", nullable=false)
     * @Groups({"taskRead", "taskMiniRead"})
     */
    private $project;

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
        $this->dateCreated = new \DateTime('now');

        $request = Request::createFromGlobals();
        if (null !== $request->files->get('documentFile')) {
            $this->setDocumentFile($request->files->get('documentFile'));
        }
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

    public static function getAvailableStatus()
    {
        return [
            self::STATUS_WAITING,
            self::STATUS_DONE,
            self::STATUS_CANCELED,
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
    public function getStatus()
    {
        return $this->status;
    }

    /**
     * @param mixed $status
     */
    public function setStatus($status): void
    {
        $this->status = $status;
    }

    /**
     * @return mixed
     */
    public function getPosition()
    {
        return $this->position;
    }

    /**
     * @param mixed $position
     */
    public function setPosition($position): void
    {
        $this->position = $position ? strtoupper($position) : $position;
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
    public function getCol()
    {
        return $this->col;
    }

    /**
     * @param mixed $col
     */
    public function setCol($col): void
    {
        $this->col = $col;
    }

    /**
     * @return mixed
     */
    public function getRow()
    {
        return $this->row;
    }

    /**
     * @param mixed $row
     */
    public function setRow($row): void
    {
        $this->row = $row;
    }

}
