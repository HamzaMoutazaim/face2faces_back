<?php

namespace App\Entity;

use App\Repository\UserProjectRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use ApiPlatform\Core\Annotation\ApiProperty;
use Symfony\Component\Validator\Constraints as Assert;
use ApiPlatform\Core\Annotation\ApiFilter;
use ApiPlatform\Core\Bridge\Doctrine\Orm\Filter\BooleanFilter;
use ApiPlatform\Core\Annotation\ApiResource;
use App\Filter\SupportUnderscoreSearchFilter;
use App\Filter\CustomSearchFilter;
use ApiPlatform\Core\Bridge\Doctrine\Orm\Filter\OrderFilter;
use App\Filter\WithUserFilter;
use Symfony\Component\HttpFoundation\File\File;
use Vich\UploaderBundle\Mapping\Annotation as Vich;
use Symfony\Component\HttpFoundation\Request;
use App\Validator\Constraints as ProjectAssert;
use App\Repository\TagRepository;

/**
 * @ApiFilter(SupportUnderscoreSearchFilter::class, properties={"libelle": "ipartial", "libelleminus": "ipartial", "description": "ipartial", "creator": "exact", "privateuser": "exact", "id": "exact"})
 * @ApiFilter(BooleanFilter::class, properties={"isPrivate"})
 * @ApiFilter(OrderFilter::class, properties={"dateCreated", "motionAt", "deadline", "libelle"}, arguments={"orderParameterName"="order"})
 * @ApiFilter(WithUserFilter::class, properties={"id": "ipartial"})
 * @ApiFilter(CustomSearchFilter::class, properties={"searchproject"})
 * @ORM\Entity(repositoryClass="App\Repository\ProjectRepository")
 * @ProjectAssert\ProjectConstraint
 * @Vich\Uploadable
 * @ORM\EntityListeners({"App\EntityListener\ProjectListener"})
 */
class Project
{

    const TYPE_PARENT = 'PARENT';
    const TYPE_CHILD  = 'CHILD';


    /**
     * Identifiant unique du projet.
     *
     * @ORM\Column(type="guid")
     * @ORM\Id
     * @ORM\GeneratedValue(strategy="UUID")
     * @Groups({"oneProjectRead", "projectRead", "fullproject","projectMiniRead", "projectMessage"})
     */
    private $id;


    /**
     * @var string|null An image of the item. This can be a \[\[URL\]\] or a fully described \[\[ImageObject\]\].
     *
     * @ApiProperty(iri="http://schema.org/image")
     * @ORM\Column(name="image", type="string", length=255, nullable=true)
     * @Groups({"oneProjectRead", "projectRead", "fullproject","projectMiniRead"})
     */
    protected $image;


    /**
     * @var string
     * @Groups({"oneProjectRead", "projectRead", "fullproject","projectMiniRead", "projectMessage"})
     */
    private $imageUrl;

    /**
     * NOTE: This is not a mapped field of entity metadata, just a simple property.
     *
     * @Groups({"imageAttach"})
     * @Vich\UploadableField(mapping="projects_media", fileNameProperty="image")
     * @Assert\File(
     * maxSize="20000k",
     * maxSizeMessage="Le fichier excède 20000ko.",
     * mimeTypes={"image/png", "image/jpeg", "image/jpg", "image/svg+xml", "image/gif", "application/pdf", "application/x-pdf", "application/vnd.ms-excel", "application/vnd.ms-powerpoint"},
     * mimeTypesMessage= "formats autorisés: png, jpeg, jpg, svg, gif"
     * )
     *
     * @var File
     */
    private $imageFile;

    /**
     * @Assert\NotBlank()
     * @ORM\Column(type="string", length=255, nullable=false)
     * @Groups({"oneProjectRead", "projectRead", "fullproject","projectMiniRead", "projectWrite", "projectUpdate", "projectCaption", "projectMessage"})
     */
    private $libelle;

    /**
     * @Assert\NotBlank()
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"oneProjectRead", "projectRead", "fullproject","projectMiniRead", "projectWrite", "projectUpdate", "projectCaption", "projectMessage"})
     */
    private $libelleminus;

    /**
     * @var string|null a description of the item
     *
     * @ORM\Column(type="text", nullable=true)
     * @ApiProperty(iri="http://schema.org/description")
     * @Groups({"oneProjectRead", "projectRead", "fullproject","projectMiniRead", "projectWrite", "projectUpdate"})
     */
    private $description;

    /**
     * @var string|null a description of the item
     *
     * @ORM\Column(type="text", nullable=true)
     * @ApiProperty(iri="http://schema.org/description")
     * @Groups({"oneProjectRead", "projectRead", "fullproject","projectMiniRead", "projectWrite", "projectUpdate", "projectCaption", "projectMessage"})
     */
    private $color;


    /**
     * @var string|null extrait of the last message
     *
     * @ORM\Column(type="text", nullable=true)
     * @Groups({"projectRead", "fullproject","projectMiniRead"})
     */
    private $lastmsgextrait;

    /**
     * @var string|null extrait of the last message
     *
     * @ORM\Column(type="text", nullable=true)
     * @Groups({"projectRead", "fullproject","projectMiniRead"})
     */
    private $lastmsgextraitinstant;

    /**
     * @ORM\Column(type="string", length=50, nullable=true)
     * @Assert\Choice(callback="getAvailableTypes")
     * @Groups({"oneProjectRead", "projectRead", "fullproject", "projectWrite", "projectMiniRead", "copyRead"})
     * @ApiProperty(
     *     attributes={
     *         "swagger_context"={
     *             "type"="string",
     *             "enum"={"PARENT", "CHILD"},
     *             "example"="PARENT"
     *         }
     *     }
     * )
     */
    private $type;

    /**
     * @ORM\Column(type="boolean", nullable=true, options={"default":0})
     * @Groups({"oneProjectRead", "projectRead", "fullproject","projectMiniRead", "projectWrite", "projectUpdate", "projectCaption", "projectMessage"})
     */
    private $isPrivate = false;
    
    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Project", mappedBy="parentItem", cascade={"remove"})
     * @Groups({"projectRead", "fullproject","projectRead"})
     * @ApiProperty(iri="http://schema.org/comment")
     */
    private $projectparent;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Project", inversedBy="projectparent")
     * @ORM\JoinColumn(nullable=true, name="parent", referencedColumnName="id")
     * @Groups({"projectRead", "fullproject","projectMiniRead", "projectWrite", "projectUpdate", "projectCaption"})
     */
    private $parentItem;

    /**
     * @ORM\Column(type="date", nullable=true)
     * @Groups({"projectRead", "fullproject", "projectWrite", "projectUpdate"})
     */
    private $deadline;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"oneProjectRead", "projectRead", "fullproject","projectMiniRead", "projectMessage"})
     */
    private $motionAt;

    /**
     * @var \DateTimeInterface|null the date on which the CreativeWork was most recently modified or when the item's entry was modified within a DataFeed
     *
     * @ORM\Column(type="datetime", nullable=true)
     * @ApiProperty(iri="http://schema.org/dateModified")
     * @Groups({"oneProjectRead", "projectRead", "fullproject","projectMiniRead"})
     * @Assert\Date
     */
    private $dateModified;

    /**
     * @var \DateTimeInterface|null the date on which the CreativeWork was created or the item was added to a DataFeed
     *
     * @ORM\Column(type="datetime", nullable=false)
     * @ApiProperty(iri="http://schema.org/dateCreated")
     * @Groups({"oneProjectRead", "projectRead", "fullproject","projectMiniRead", "projectMessage"})
     * @Assert\Date
     */
    private $dateCreated;

    /**
     * @ORM\OneToMany(targetEntity="Message", mappedBy="project", cascade="all")
     */
    private $message;
    //@Groups({"projectRead"})
    /**
     * @ORM\OneToMany(targetEntity="MessageInstant", mappedBy="project", cascade="all")
     */
    private $messageinstant;

    /**
     * @ORM\OneToMany(targetEntity="Tag", mappedBy="project", cascade="all")
     * @Groups({"oneProjectRead", "projectRead", "projectWrite"})
     */
    private $tags;

    /**
     * @ORM\OneToMany(targetEntity="Copy", mappedBy="project")
     */
    private $copy;

    /**
     * @ORM\OneToMany(targetEntity="UserProject", mappedBy="project", cascade="all")
     * @Groups({"oneProjectRead", "projectRead", "fullproject","projectMiniRead", "projectWrite", "projectUpdate"})
     */
    private $userProject;

    /**
     * @var Person|null The creator/author of this CreativeWork. This is the same as the Author property for CreativeWork.
     *
     * @ORM\ManyToOne(targetEntity="User")
     * @ORM\JoinColumn(name="user_id", referencedColumnName="id", nullable=false)
     * @Groups({"oneProjectRead", "projectRead", "fullproject", "projectMiniRead", "projectAdminUpdate", "projectAdminWrite", "projectMessage"})
     * @ApiProperty(iri="http://schema.org/creator")
     */
    private $creator;

    /**
     * @var Person|null The other user of private discussion. This is the same as the Author property for CreativeWork.
     *
     * @ORM\ManyToOne(targetEntity="User")
     * @ORM\JoinColumn(name="private_id", referencedColumnName="id", nullable=true)
     * @Groups({"oneProjectRead", "projectWrite", "projectRead", "fullproject", "projectMiniRead", "projectAdminUpdate", "projectAdminWrite", "projectMessage"})
     * @ApiProperty(iri="http://schema.org/privateuser")
     */
    private $privateuser;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"oneProjectRead", "projectRead", "fullproject","projectMiniRead", "projectWrite", "projectUpdate", "projectCaption", "projectMessage"})
     */
    private $privateemail;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Filegeneric", mappedBy="project", cascade="all")
     * @Assert\Valid
     */
    private $filegeneric;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Board", mappedBy="project", cascade="all")
     */
    private $boards;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Action", mappedBy="project", cascade="all")
     */
    private $actions;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Task", mappedBy="project", cascade="all")
     */
    private $tasks;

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
        $this->motionAt = new \DateTime('now');
        $this->message = new \Doctrine\Common\Collections\ArrayCollection();
        $this->messageinstant = new \Doctrine\Common\Collections\ArrayCollection();
        $this->projectparent = new \Doctrine\Common\Collections\ArrayCollection();
        $this->tags = new \Doctrine\Common\Collections\ArrayCollection();
        $this->copy = new \Doctrine\Common\Collections\ArrayCollection();
        $this->setColor(null);

        $request = Request::createFromGlobals();
        if (null !== $request->files->get('imageFile')) {
            $this->setImageFile($request->files->get('imageFile'));
        }
    }

    /**
     * Add projectparent.
     *
     * @param \App\Entity\Message $projectparent
     *
     * @return Projectparent
     */
    public function addProjectparent(Project $projectparent)
    {
        $this->projectparent[] = $projectparent;

        return $this;
    }

    /**
     * Remove projectparent.
     *
     * @param \App\Entity\Message $projectparent
     */
    public function removeProjectparent(Project $projectparent)
    {
        $this->projectparent->removeElement($projectparent);
    }

    /**
     * Get projectparent.
     *
     * @return \Doctrine\Common\Collections\Collection
     */
    public function getProjectparent()
    {
        return $this->projectparent;
    }


    public function setImageFile(?File $image = null): void
    {
        $this->imageFile = $image;

        if (null !== $image) {
            // It is required that at least one field changes if you are using doctrine
            // otherwise the event listeners won't be called and the file is lost
            $this->dateModified = new \DateTimeImmutable();
        }
    }

    public function getImageFile(): ?File
    {
        return $this->imageFile;
    }

    public function setImage(?string $image): void
    {
        $this->image = $image;
    }

    public function getImage(): ?string
    {
        return $this->image; //? "/media/project/".$this->image : $this->image;
    }

    public function getImageUrl()
    {
        // return $this->image ? "/media/cache/resolve/thumbnail/media/project/".$this->image : $this->image;
        return $this->image ? "/media/project_img/".$this->image : $this->image;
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
     * @return Project
     */
    public function setLibelle($libelle)
    {
        $this->libelle = $libelle;
        $this->setLibelleminus($libelle);

        return $this;
    }

    public function getLibelleminus()
    {
        return $this->libelleminus;
    }

    public function setLibelleminus(?string $libelleminus): self
    {
        // Utilisation de unaccent via iconv pour supprimer les accents
        $this->libelleminus = iconv('UTF-8', 'ASCII//TRANSLIT', $libelleminus);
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
     * Set description.
     *
     * @param string $description
     *
     * @return Project
     */
    public function setDescription($description)
    {
        $this->description = $description;

        return $this;
    }

    /**
     * Get description.
     *
     * @return string
     */
    public function getDescription()
    {
        return $this->description;
    }

    /**
     * Set color.
     *
     * @param string $color
     *
     * @return Project
     */
    public function setColor($color)
    {
        if ($color === null) {
            $color = $this->vibrantColors[array_rand($this->vibrantColors)];
        }

        $this->color = $color;

        return $this;
    }

    /**
     * Get color.
     *
     * @return string
     */
    public function getColor()
    {
        return $this->color;
    }

    public function setDateCreated(?\DateTimeInterface $dateCreated): void
    {
        $this->dateCreated = $dateCreated;
    }

    public function getDateCreated(): ?\DateTimeInterface
    {
        return $this->dateCreated;
    }

    public function setDateModified(?\DateTimeInterface $dateModified): void
    {
        $this->dateModified = $dateModified;
    }

    public function getDateModified(): ?\DateTimeInterface
    {
        return $this->dateModified;
    }

    /**
     * Add message.
     *
     * @param \App\Entity\Message $message
     *
     * @return Project
     */
    public function addMessage(Message $message)
    {
        $this->message[] = $message;

        return $this;
    }

    /**
     * Remove message.
     *
     * @param \App\Entity\Message $message
     */
    public function removeMessage(Message $message)
    {
        $this->message->removeElement($message);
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

    //**************** */
    /**
     * Add message.
     *
     * @param \App\Entity\MessageInstant $message
     *
     * @return Project
     */
    public function addMessageInstant(MessageInstant $message)
    {
        /*
        $this->messageinstant[] = $message;

        return $this;*/
        $message->setProject($this);
        $this->messageinstant[] = $message;

        return $this;
    }

    /**
     * Remove message.
     *
     * @param \App\Entity\MessageInstant $message
     */
    public function removeMessageInstant(MessageInstant $message)
    {
        $this->messageinstant->removeElement($message);
    }

    /**
     * Get message.
     *
     * @return \Doctrine\Common\Collections\Collection
     */
    public function getMessageInstant()
    {
        return $this->messageinstant;
    }
    //**************** */

    /**
     * Add tag.
     *
     * @param \App\Entity\Tag $tag
     *
     * @return Project
     */
    public function addTag(Tag $tag)
    {

        $tag->setProject($this);
        $this->tags[] = $tag;

        return $this;
    }

    /**
     * Remove tag.
     *
     * @param \App\Entity\Tag $tag
     */
    public function removeTag(Tag $tag)
    {
        $this->tags->removeElement($tag);
    }


    public function getTags()
    {
        return $this->tags->matching(
            TagRepository::getTagByPrivate(true)
        );
    }

    /**
     * Add copy.
     *
     * @param \App\Entity\Copy $copy
     *
     * @return Project
     */
    public function addCopy(Copy $copy)
    {
        $this->copy[] = $copy;

        return $this;
    }

    /**
     * Remove copy.
     *
     * @param \App\Entity\Copy $copy
     */
    public function removeCopy(Copy $copy)
    {
        $this->copy->removeElement($copy);
    }

    /**
     * Get copy.
     *
     * @return \Doctrine\Common\Collections\Collection
     */
    public function getCopy()
    {
        return $this->copy;
    }

    /**
     * Set creator.
     *
     * @param \App\Entity\User $creator
     *
     * @return Project
     */
    public function setCreator(User $creator = null)
    {
        $this->creator = $creator;

        return $this;
    }

    /**
     * Get creator.
     *
     * @return \App\Entity\User
     */
    public function getCreator()
    {
        return $this->creator;
    }

    /**
     * Get the other user of private discussion. This is the same as the Author property for CreativeWork.
     *
     * @return  Person|null
     */ 
    public function getPrivateuser()
    {
        return $this->privateuser;
    }

    /**
     * Set the other user of private discussion. This is the same as the Author property for CreativeWork.
     *
     * @param  Person|null  $privateuser  The other user of private discussion. This is the same as the Author property for CreativeWork.
     *
     * @return  self
     */ 
    public function setPrivateuser(User $privateuser = null)
    {
        $this->privateuser = $privateuser;

        return $this;
    }



    /**
     * Set motionAt.
     *
     * @param \DateTime $motionAt
     *
     * @return Project
     */
    public function setDeadline($deadline)
    {
        $this->deadline = $deadline;

        return $this;
    }

    /**
     * Get motionAt.
     *
     * @return \DateTime
     */
    public function getDeadline()
    {
        return $this->deadline;
    }



    /**
     * Set motionAt.
     *
     * @param \DateTime $motionAt
     *
     * @return Project
     */
    public function setMotionAt($motionAt)
    {
        $this->motionAt = $motionAt;

        return $this;
    }

    /**
     * Get motionAt.
     *
     * @return \DateTime
     */
    public function getMotionAt()
    {
        return $this->motionAt;
    }

    /**
     * Add userProject.
     *
     * @param \App\Entity\UserProject $userProject
     *
     * @return Project
     */
    public function addUserProject(UserProject $userProject)
    {
        $userProject->setProject($this);
        //$userProject->setCompany($this->getCompany());
        $this->userProject[] = $userProject;

        return $this;
    }

    /**
     * Remove userProject.
     *
     * @param \App\Entity\UserProject $userProject
     */
    public function removeUserProject(UserProject $userProject)
    {
        $this->userProject->removeElement($userProject);
    }

    /**
     * Get userProject.
     *
     * @return \Doctrine\Common\Collections\Collection
     */
    public function getUserProject()
    {
        return $this->userProject;
    }

    /**
     * Set userProject.
     *
     * @return \Doctrine\Common\Collections\Collection
     */
    public function setUserProject($userProject): void
    {
        $this->userProject = $userProject;
    }

    /**
     * Get userProject.
     *
     * @param \App\Entity\User $user
     *
     * @return \Doctrine\Common\Collections\Collection
     */
    public function getUserProjectByUser($user)
    {
        return $this->getUserProject()->matching(
            UserProjectRepository::getUserProjectByUser($user)
        );
    }

    /**
     * @return mixed
     */
    public function getFilegeneric()
    {
        return $this->filegeneric;
    }

    /**
     * @param mixed $filegeneric
     */
    public function setFilegeneric($filegeneric): void
    {
        $this->filegeneric = $filegeneric;
    }

    /**
     * @return null|string
     */
    public function getLastmsgextrait(): ?string
    {
        return $this->lastmsgextrait;
    }

    /**
     * @param null|string $lastmsgextrait
     */
    public function setLastmsgextrait($lastmsgextrait): void
    {
        $this->lastmsgextrait = $lastmsgextrait;
    }

    /**
     * @return null|string
     */
    public function getLastmsgextraitinstant(): ?string
    {
        return $this->lastmsgextraitinstant;
    }

    /**
     * @param null|string $lastmsgextraitinstant
     */
    public function setLastmsgextraitinstant($lastmsgextraitinstant): void
    {
        $this->lastmsgextraitinstant = $lastmsgextraitinstant;
    }

    /**
     * @return mixed
     */
    public function getBoards()
    {
        return $this->boards;
    }

    /**
     * @param mixed $boards
     */
    public function setBoards($boards): void
    {
        $this->boards = $boards;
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
     * Set parentItem.
     *
     * @param \App\Entity\Project $parentItem
     *
     * @return Question
     */
    public function setParentItem(Project $parentItem = null)
    {
        $this->parentItem = $parentItem;

        return $this;
    }

    /**
     * Get parentItem.
     *
     * @return \App\Entity\Project
     */
    public function getParentItem()
    {
        return $this->parentItem;
    }

    /**
     * Get attributes={
     */ 
    public function getType()
    {
        return $this->type;
    }

    /**
     * Set attributes={
     *
     * @return  self
     */ 
    public function setType($type)
    {
        $this->type = $type;

        return $this;
    }

    /**
     * Get array of available types.
     *
     * @return array
     */
    public static function getAvailableTypes()
    {
        return [
            self::TYPE_PARENT,
            self::TYPE_CHILD
        ];
    }

    /**
     * Get the value of isPrivate
     */ 
    public function getIsPrivate()
    {
        return $this->isPrivate;
    }

    /**
     * Set the value of isPrivate
     *
     * @return  self
     */ 
    public function setIsPrivate($isPrivate)
    {
        $this->isPrivate = $isPrivate;

        return $this;
    }

    /**
     * Get the value of privateemail
     */ 
    public function getPrivateemail()
    {
        return $this->privateemail;
    }

    /**
     * Set the value of privateemail
     *
     * @return  self
     */ 
    public function setPrivateemail($privateemail)
    {
        $this->privateemail = $privateemail;

        return $this;
    }

    private $vibrantColors = [
        "#FF5733", // Rouge vif
        "#FF8D1A", // Orange vif
        "#F9C74F", // Jaune doré
        "#4CAF50", // Vert
        "#D32F2F", // Rouge profond
        "#9C27B0", // Violet
        "#E91E63", // Rose
        "#FFEB3B", // Jaune
        "#00BCD4", // Bleu clair
        "#8BC34A", // Vert lime
        "#FF5722", // Orange foncé
        "#3F51B5", // Bleu indigo
        "#9E9D24", // Jaune-vert
        "#F44336", // Rouge éclatant
        "#00C853", // Vert vif
        "#9E1B32", // Rouge sombre
        "#F50057", // Rose fuchsia
        "#FF7043", // Orange corail
        "#8E24AA", // Violet intense
        "#388E3C"  // Vert forêt
    ];
}
