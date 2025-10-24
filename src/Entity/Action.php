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
use App\Filter\OrSearchFilter;
use App\Filter\NotEqualFilter;
use ApiPlatform\Core\Bridge\Doctrine\Orm\Filter\DateFilter;
use ApiPlatform\Core\Bridge\Doctrine\Orm\Filter\BooleanFilter;

/**
 * @ApiFilter(SupportUnderscoreSearchFilter::class, properties={"project": "exact", "manager": "exact", "resource": "exact", "creator": "exact", "board": "exact", "board.creator": "exact", "tag": "exact", "libelle": "ipartial", "status":"exact", "line":"exact"})
 * @ApiFilter(OrderFilter::class, properties={"dateCreated", "dateModified", "deadline", "priority"}, arguments={"orderParameterName"="order"})
 * @ApiFilter(OrSearchFilter::class, properties={"actor": {"manager.id", "resource.id"}})
 * @ApiFilter(BooleanFilter::class, properties={"isResponsableRead"})
 * @ApiFilter(NotEqualFilter::class, properties={"resource", "manager"})
 * @ApiFilter(DateFilter::class, properties={"dateCreated", "deadline"})
 * @ORM\Entity(repositoryClass="App\Repository\ActionRepository")
 * @ORM\EntityListeners({"App\EntityListener\ActionListener"})
 * @Vich\Uploadable
 */
class Action
{
    const STATUS_WAITING = 'WAITING';
    const STATUS_DONE = 'DONE';
    const STATUS_VALIDATED = 'VALIDATED';
    const STATUS_REFUSED  = 'REFUSED';

    /**
     * @ORM\Column(type="guid")
     * @ORM\Id
     * @ORM\GeneratedValue(strategy="UUID")
     * @Groups({"actionRead", "actionMiniRead", "actionExtraRead"})
     */
    private $id;

    /**
     * @ORM\Column(type="integer", nullable=false)
     * @Groups({"actionRead", "actionMiniRead", "actionExtraRead"})
     */
    private $line;


    /**
     * @ORM\Column(type="string", length=20, nullable=true)
     * @Groups({"actionRead", "actionMiniRead", "actionExtraRead", "actionWrite", "actionUpdate"})
     */
    private $priority;

    /**
     * @ORM\Column(type="text", nullable=false)
     * @Groups({"actionRead", "actionMiniRead", "actionWrite", "actionUpdate", "actionExtraRead"})
     */
    private $libelle;

    /**
     * @ORM\Column(type="text", nullable=false)
     * @Groups({"actionRead", "actionMiniRead", "actionWrite", "actionUpdate", "actionExtraRead"})
     */
    private $description;

    /**
     * NOTE: This is not a mapped field of entity metadata, just a simple property.
     *
     * @Groups({"actionWrite", "imageAttach"})
     * @Vich\UploadableField(mapping="pad_media", fileNameProperty="document")
     * @Assert\File(
     * maxSize="20000k",
     * maxSizeMessage="Le fichier excède 20000k.",
     * mimeTypes={"image/png", "image/jpeg", "image/jpg", "image/svg+xml", "image/gif", "application/pdf", "application/x-pdf", "application/vnd.ms-excel", "application/vnd.ms-powerpoint"},
     * mimeTypesMessage= "formats autorisés: png, jpeg, jpg, svg, gif"
     * )
     * @var File
     */
    private $documentFile;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"actionRead", "actionMiniRead", "actionWrite", "actionUpdate", "actionExtraRead"})
     */
    private $document;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"actionRead", "actionMiniRead", "actionWrite", "actionUpdate", "actionExtraRead"})
     */
    private $deadline;

    /**
     * @Assert\Choice(callback="getAvailableStatus")
     * @ORM\Column(type="string", length=100, nullable=true)
     * @Groups({"actionRead", "actionMiniRead", "actionWrite", "actionUpdate", "actionExtraRead"})
     * @Assert\NotNull()
     * @ApiProperty(
     *     attributes={
     *         "swagger_context"={
     *             "type"="string",
     *             "enum"={"WAITING", "DONE", "VALIDATED", "REFUSED"},
     *             "example"="WAITING"
     *         }
     *     }
     * )
     */
    private $status;


    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"actionRead", "actionMiniRead", "actionWrite", "actionUpdate"})
     */
    private $relance1;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"actionRead", "actionMiniRead", "actionWrite", "actionUpdate"})
     */
    private $relance2;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"actionRead", "actionMiniRead", "actionWrite", "actionUpdate"})
     */
    private $relance3;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"actionRead", "actionMiniRead", "actionExtraRead"})
     */
    private $dateModified;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"actionRead", "actionMiniRead", "actionExtraRead"})
     */
    private $dateCreated;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Task", mappedBy="action", cascade="all")
     */
    private $tasks;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Board", inversedBy="actions")
     * @ORM\JoinColumn(name="board_id", referencedColumnName="id", nullable=false, onDelete="CASCADE")
     * @Groups({"actionRead", "actionMiniRead", "actionWrite", "actionUpdate", "actionExtraRead"})
     */
    private $board;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\User", inversedBy="actionsManager")
     * @ORM\JoinColumn(name="manager_id", referencedColumnName="id", nullable=false)
     * @Groups({"actionRead", "actionMiniRead", "actionWrite", "actionUpdate"})
     */
    private $manager;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\User", inversedBy="actionsResource")
     * @ORM\JoinColumn(name="resource_id", referencedColumnName="id", nullable=false)
     * @Groups({"actionRead", "actionMiniRead", "actionWrite", "actionUpdate"})
     */
    private $resource;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\User", inversedBy="actionsCreator")
     * @ORM\JoinColumn(name="creator_id", referencedColumnName="id", nullable=false)
     * @Groups({"actionRead", "actionMiniRead"})
     */
    private $creator;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Project", inversedBy="actions")
     * @ORM\JoinColumn(name="project_id", referencedColumnName="id", nullable=false)
     * @Groups({"actionRead", "actionMiniRead"})
     */
    private $project;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Tag", inversedBy="actions")
     * @ORM\JoinColumn(name="tag_id", referencedColumnName="id", nullable=false)
     * @Groups({"actionRead", "actionMiniRead", "actionWrite", "actionUpdate"})
     */
    private $tag;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Message", mappedBy="action")
     * @Groups({"actionRead", "actionMiniRead"})
     */
    private $messages;


    /**
     * @ORM\Column(type="boolean", nullable=true, options={"default":0})
     * @Groups({"actionRead", "actionMiniRead"})
     */
    private $isResponsableRead = false;


    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Recall", mappedBy="action", cascade="all")
     * @Groups({"actionRead", "actionMiniRead"})
     */
    private $recall;


    /**
     * Constructor.
     */
    public function __construct()
    {
        $this->dateCreated = new \DateTime('now');
        $this->setStatus(self::STATUS_WAITING);

        $request = Request::createFromGlobals();
        if (null !== $request->files->get('documentFile')) {
            $this->setDocumentFile($request->files->get('documentFile'));
        }
    }

    /**
     * Constructor.
     */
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
            self::STATUS_REFUSED,
            self::STATUS_VALIDATED,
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
    public function getDeadline()
    {
        return $this->deadline;
    }

    /**
     * @param mixed $deadline
     */
    public function setDeadline($deadline): void
    {
        $this->deadline = $deadline;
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
    public function getTasks()
    {
        return $this->tasks;
    }

    /**
     * @param mixed $tasks
     */
    public function setTasks($tasks): void
    {
        $this->tasks = $tasks;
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

    /**
     * @return mixed
     */
    public function getManager()
    {
        return $this->manager;
    }

    /**
     * @param mixed $manager
     */
    public function setManager($manager): void
    {
        $this->manager = $manager;
    }

    /**
     * @return mixed
     */
    public function getResource()
    {
        return $this->resource;
    }

    /**
     * @param mixed $resource
     */
    public function setResource($resource): void
    {
        $this->resource = $resource;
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
     * @return mixed
     */
    public function getTag()
    {
        return $this->tag;
    }

    /**
     * @param mixed $tag
     */
    public function setTag($tag): void
    {
        $this->tag = $tag;
    }

    /**
     * @return mixed
     */
    public function getMessages()
    {
        return $this->messages;
    }

    /**
     * @param mixed $messages
     */
    public function setMessages($messages): void
    {
        $this->messages = $messages;
    }

    /**
     * @return bool
     */
    public function isResponsableRead(): bool
    {
        return $this->isResponsableRead;
    }

    /**
     * @param bool $isResponsableRead
     */
    public function setIsResponsableRead(bool $isResponsableRead): void
    {
        $this->isResponsableRead = $isResponsableRead;
    }

    /**
     * @return mixed
     */
    public function getPriority()
    {
        return  $this->priority;
    }

    /**
     * @param mixed $priority
     */
    public function setPriority($priority): void
    {
        $this->priority = $priority;
    }

    /**
     * @return mixed
     */
    public function getRecall()
    {
        return $this->recall;
    }

    /**
     * @param mixed $recall
     */
    public function setRecall($recall): void
    {
        $this->recall = $recall;
    }

    /**
     * @return mixed
     */
    public function getRelance1()
    {
        return $this->relance1;
    }

    /**
     * @param mixed $relance1
     */
    public function setRelance1($relance1): void
    {
        $this->relance1 = $relance1;
    }

    /**
     * @return mixed
     */
    public function getRelance2()
    {
        return $this->relance2;
    }

    /**
     * @param mixed $relance2
     */
    public function setRelance2($relance2): void
    {
        $this->relance2 = $relance2;
    }

    /**
     * @return mixed
     */
    public function getRelance3()
    {
        return $this->relance3;
    }

    /**
     * @param mixed $relance3
     */
    public function setRelance3($relance3): void
    {
        $this->relance3 = $relance3;
    }

}
