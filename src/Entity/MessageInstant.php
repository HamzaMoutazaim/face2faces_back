<?php

namespace App\Entity;

use App\Repository\CopyRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Serializer\Annotation\Groups;
use ApiPlatform\Core\Annotation\ApiProperty;
use ApiPlatform\Core\Bridge\Doctrine\Orm\Filter\BooleanFilter;
use App\Validator\Constraints as MessageAssert;
use ApiPlatform\Core\Annotation\ApiFilter;
use ApiPlatform\Core\Bridge\Doctrine\Orm\Filter\DateFilter;
use App\Filter\SupportUnderscoreSearchFilter;
use Symfony\Component\HttpFoundation\Request;
use ApiPlatform\Core\Bridge\Doctrine\Orm\Filter\OrderFilter;
use Symfony\Component\Serializer\Annotation\MaxDepth;
use App\Filter\OrSearchFilterInst;
use App\Filter\InstMessageFilter;
use App\Filter\OrSimpleFilter;
use App\Filter\ActionFilter;
use App\Filter\messageValidatedFilter;
use ApiPlatform\Core\Bridge\Doctrine\Orm\Filter\ExistsFilter;
//  @ApiFilter(OrSearchFilterInst::class, properties={"text": {"text"}})
/**
 * @ApiFilter(OrSearchFilterInst::class, properties={"text"})
 * @ApiFilter(InstMessageFilter::class, properties={"instant"})
 * @ApiFilter(SupportUnderscoreSearchFilter::class, properties={"id": "exact", "project": "exact", "author": "exact", "number": "exact", "filegeneric.extension": "ipartial", "filegeneric.extensionfile": "ipartial"})
 * @ApiFilter(BooleanFilter::class, properties={"isDrive", "isTransfered"})
 * @ApiFilter(DateFilter::class, properties={"dateCreated"})
 * @ApiFilter(OrderFilter::class, properties={"dateCreated", "number"}, arguments={"orderParameterName"="order"})
 * @ApiFilter(ActionFilter::class, properties={"action":{"author"}})
 * @ORM\Entity(repositoryClass="App\Repository\MessageInstantRepository")
 * @ORM\EntityListeners({"App\EntityListener\MessageInstantListener"})
 */
class MessageInstant
{


    /**
     * Identifiant unique du message.
     *
     * @ORM\Column(type="guid")
     * @ORM\Id
     * @ORM\GeneratedValue(strategy="UUID")
     * @Groups({"messageRead", "messageMiniRead"})
     */
    private $id;


    /**
     * @var string|null the textual content of this CreativeWork
     *
     * @ORM\Column(type="text", nullable=false)
     * @ApiProperty(iri="http://schema.org/text")
     * @Groups({"messageinstantWrite", "messageMiniRead", "messageRead", "messageWrite", "messageAdminUpdate", "messageAction", "messageExtraMiniRead"})
     */
    private $text;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"messageRead", "messageMiniRead", "messageinstantWrite"})
     */
    private $number;

    /**
     * @ORM\Column(type="boolean", nullable=true, options={"default":0})
     * @Groups({"messageRead", "messageMiniRead", "messageinstantWrite", "messageWrite"})
     */
    private $isDrive = false;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"messageRead", "messageMiniRead", "messageWrite", "messageWrite"})
     */
    private $transfermsg;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"messageRead", "messageMiniRead", "messageWrite", "messageWrite"})
     */
    private $fakeid;
    

    /**
     * @ORM\Column(type="boolean", nullable=true, options={"default":0})
     * @Groups({"messageRead", "messageMiniRead", "messageWrite", "messageWrite"})
     */
    private $isTransfered = false;

    /**
     * @ORM\Column(type="boolean", nullable=true, options={"default":0})
     * @Groups({"messageMiniRead", "messageRead", "questionWrite", "questionUpdate", "messageAdminUpdate"})
     */
    private $isArchived = false;
    

    /**
     * @var \DateTimeInterface|null the date on which the CreativeWork was created or the item was added to a DataFeed
     *
     * @ORM\Column(type="datetime", nullable=true)
     * @ApiProperty(iri="http://schema.org/dateCreated")
     * @Assert\Date
     * @Groups({"messageRead", "messageMiniRead"})
     */
    private $dateCreated;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"messageRead", "messageMiniRead", "messageWrite", "messageWrite"})
     */
    private $iddoc;


    /**
     * @ORM\Column(type="string", nullable=true)
     * @Groups({"messageRead", "messageMiniRead", "messageinstantWrite"})
     */
    private $indexdoc;

    /**
     * @ORM\ManyToOne(targetEntity="Project", inversedBy="messageinstant")
     * @ORM\JoinColumn(name="project_id", referencedColumnName="id")
     * @Groups({"messageRead", "messageMiniRead", "messageinstantWrite", "messageWrite", "messageAdminMiniRead", "messageAdminRead", "projectCaption", "messsageProject"})
     */
    private $project;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\MessageInstant", mappedBy="parentItem", cascade={"remove"})
     * @Groups({"messageRead", "messageMiniRead"})
     * @ApiProperty(iri="http://schema.org/comment")
     */
    private $messageparent;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"messageRead", "messageMiniRead", "messageWrite", "messageWrite"})
     */
    private $parentid;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\MessageInstant", inversedBy="messageparent")
     * @ORM\JoinColumn(nullable=true, name="parent", referencedColumnName="id")
     * @Groups({"messageinstantWrite", "messageRead", "messageMiniRead", "messageWrite", "fileAttach"})
     */
    private $parentItem;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Filegenericinstant", mappedBy="message", cascade={"persist", "remove"})
     * @Assert\Valid
     * @Groups({"messageinstantWrite", "messageRead", "messageMiniRead", "messageWrite", "fileAttach"})
     */
    private $filegeneric;

    /**
     * @ORM\Column(type="boolean", nullable=true, options={"default":0})
     * @Groups({"messageinstantWrite", "messageRead", "messageMiniRead", "messageWrite", "messageWrite"})
     */
    private $isLangdetected = false;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"messageinstantWrite", "messageRead", "messageMiniRead", "messageWrite", "messageWrite"})
     */
    private $langmsg;

    /**
     * @var Person|null The author of this content or rating. Please note that author is special in that HTML 5 provides a special mechanism for indicating authorship via the rel tag. That is equivalent to this and may be used interchangeably.
     *
     * @ORM\ManyToOne(targetEntity="App\Entity\User", inversedBy="messageSentInstant")
     * @ORM\JoinColumn(name="sender", referencedColumnName="id", nullable=true)
     * @Groups({"messageRead", "messageMiniRead", "messageAdminWrite", "messageAdminUpdate", "filegenericMiniRead", "userRead"})
     * @ApiProperty(iri="http://schema.org/author")
     */
    private $author;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Company")
     * @ORM\JoinColumn(name="company_id", referencedColumnName="id", nullable=true)
     * @Groups({"messageRead", "messageMiniRead"})
     */
    private $company;

    /**
     * Constructor.
     */
    public function __construct()
    {
        $this->dateCreated = new \DateTime('now');
        $this->filegeneric = new \Doctrine\Common\Collections\ArrayCollection();
        $this->messageparent = new \Doctrine\Common\Collections\ArrayCollection();
    }

    /**
     * Add messageparent.
     *
     * @param \App\Entity\MessageInstant $messageparent
     *
     * @return messageparent
     */
    public function addMessageparent(MessageInstant $messageparent)
    {
        $this->messageparent[] = $messageparent;

        return $this;
    }

    /**
     * Remove messageparent.
     *
     * @param \App\Entity\MessageInstant $messageparent
     */
    public function removeMessageparent(MessageInstant $messageparent)
    {
        $this->messageparent->removeElement($messageparent);
    }

    /**
     * Get messageparent.
     *
     * @return \Doctrine\Common\Collections\Collection
     */
    public function getMessageparent()
    {
        return $this->messageparent;
    }

    // public function workaroundFilegenUser($user){
    //     foreach ($this->filegeneric as $key => $value) {
    //         $this->filegeneric[$key]->setUser($user);
    //     }
    // }

    /**
     * Set parentItem.
     *
     * @param \App\Entity\MessageInstant $parentItem
     *
     * @return Question
     */
    public function setParentItem(MessageInstant $parentItem = null)
    {
        $this->parentItem = $parentItem;

        return $this;
    }

    /**
     * Get parentItem.
     *
     * @return \App\Entity\MessageInstant
     */
    public function getParentItem()
    {
        return $this->parentItem;
    }

    /**
     * Add filegeneric.
     *
     * @param \App\Entity\Filegeneric $filegeneric
     *
     * @return Message
     */
    public function addFilegenericTransfer(Filegenericinstant $filegeneric)
    {
        $this->filegeneric[] = $filegeneric;
        $filegeneric->setMessage($this);

        return $this;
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

    public function setText(?string $text): void
    {
        $this->text = $text;
    }

    public function getText(): ?string
    {
        return $this->text;
    }


    /**
     * Set indexdoc.
     *
     * @param int $indexdoc
     *
     * @return MessageInstant
     */
    public function setIndexdoc($indexdoc)
    {
        $this->indexdoc = $indexdoc;

        return $this;
    }

    /**
     * Get indexdoc.
     *
     * @return int
     */
    public function getIndexdoc()
    {
        return $this->indexdoc !== null ? (int)$this->indexdoc : null;
        //return $this->indexdoc;
    }

    /**
     * Set number.
     *
     * @param int $number
     *
     * @return Message
     */
    public function setNumber($number)
    {
        $this->number = $number;

        return $this;
    }

    /**
     * Get number.
     *
     * @return int
     */
    public function getNumber()
    {
        return $this->number;
    }
   

    /**
     * Get the value of isTransfered
     */ 
    public function getIsTransfered()
    {
        return $this->isTransfered;
    }

    /**
     * Set the value of isTransfered
     *
     * @return  self
     */ 
    public function setIsTransfered($isTransfered)
    {
        $this->isTransfered = $isTransfered;

        return $this;
    }

    /**
     * Get the value of transfermsg
     */ 
    public function getTransfermsg()
    {
        return $this->transfermsg;
    }

    /**
     * Set the value of transfermsg
     *
     * @return  self
     */ 
    public function setTransfermsg($transfermsg)
    {
        $this->transfermsg = $transfermsg;

        return $this;
    }

    public function setDateCreated(?\DateTimeInterface $dateCreated): void
    {
        $this->dateCreated = $dateCreated;
    }

    public function getDateCreated(): ?\DateTimeInterface
    {
        return $this->dateCreated;
    }

    

    /**
     * Add filegenericinstant.
     *
     * @param \App\Entity\Filegenericinstant $filegeneric
     *
     * @return Message
     */
    public function addFilegeneric(Filegenericinstant $filegeneric)
    {
        $request = Request::createFromGlobals();
        if (!isset($request->files->all()['filegeneric'][count($this->filegeneric)]['file'])) {
            return;
        }
        $file = $request->files->all()['filegeneric'][count($this->filegeneric)]['file'];
        $filegeneric->setFile($file);
        $filegeneric->setMessage($this);
        $filegeneric->setCompany($this->getProject()->getCompany());
        if($this->getProject()){
            $filegeneric->setProject($this->getProject());
        }
        if($file->getMimeType() == "image/png" || $file->getMimeType()=="image/jpeg"){
            $filePath = $file->getRealPath();
            /*$exifData = exif_read_data($filePath);
            $filegeneric->setFileWidth($exifData['COMPUTED']['Width']);
            $filegeneric->setFileHeight($file->getRealPath());*/
            /*
            $result = $reader->getMetadata($filePath);

            // Assurez-vous que les informations de dimension existent
            if (isset($result['ImageWidth']) && isset($result['ImageHeight'])) {
                $filegeneric->setFileWidth($result['ImageWidth']);
                $filegeneric->setFileHeight($result['ImageHeight']);
            } else $filegeneric->setFileWidth("10");*/
        } //else $filegeneric->setFileWidth("50");
        $filegeneric->setUser($this->getAuthor());
        $filegeneric->setExtension($file->getMimeType());
        $filegeneric->setExtensionfile($file->getClientOriginalExtension());
        $filegeneric->setSize($file->getSize());
        $filegeneric->setOriginalName($file->getClientOriginalName());
        $this->filegeneric[] = $filegeneric;

        return $this;
    }

    /**
     * Remove filegeneric.
     *
     * @param \App\Entity\Filegenericinstant $filegeneric
     */
    public function removeFilegeneric(Filegenericinstant $filegeneric)
    {
        $this->filegeneric->removeElement($filegeneric);
        $filegeneric->setMessage(null);
        return $this;
    }

    /**
     * Get filegeneric.
     *
     * @return \Doctrine\Common\Collections\Collection
     */
    public function getFilegeneric()
    {
        return $this->filegeneric;
    }



    /**
     * Set project.
     *
     * @param \App\Entity\Project $project
     *
     * @return Message
     */
    public function setProject(Project $project)
    {
        $this->project = $project;
        if(count($this->filegeneric)){
            foreach ($this->filegeneric as $key => $filegeneric) {
                $this->filegeneric[$key]->setProject($this->project);
            }
        }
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

    public function setAuthor(?User $author): void
    {
        $this->author = $author;
    }

    public function getAuthor(): ?User
    {
        return $this->author;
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
     * Get the value of isDrive
     */ 
    public function getIsDrive()
    {
        return $this->isDrive;
    }

    /**
     * Set the value of isDrive
     *
     * @return  self
     */ 
    public function setIsDrive($isDrive)
    {
        $this->isDrive = $isDrive;

        return $this;
    }

    /**
     * Get the value of iddoc
     */ 
    public function getIddoc()
    {
        return $this->iddoc;
    }

    /**
     * Set the value of iddoc
     *
     * @return  self
     */ 
    public function setIddoc($iddoc)
    {
        $this->iddoc = $iddoc;

        return $this;
    }

    

    /**
     * Get the value of fakeid
     */ 
    public function getFakeid()
    {
        return $this->fakeid;
    }

    /**
     * Set the value of fakeid
     *
     * @return  self
     */ 
    public function setFakeid($fakeid)
    {
        $this->fakeid = $fakeid;

        return $this;
    }

    /**
     * Get the value of parentid
     */ 
    public function getParentid()
    {
        return $this->parentid;
    }

    /**
     * Set the value of parentid
     *
     * @return  self
     */ 
    public function setParentid($parentid)
    {
        $this->parentid = $parentid;

        return $this;
    }

    /**
     * Get the value of langmsg
     */ 
    public function getLangmsg()
    {
        return $this->langmsg;
    }

    /**
     * Set the value of langmsg
     *
     * @return  self
     */ 
    public function setLangmsg($langmsg)
    {
        $this->langmsg = $langmsg;

        return $this;
    }

    /**
     * Get the value of isLangdetected
     */ 
    public function getIsLangdetected()
    {
        return $this->isLangdetected;
    }

    /**
     * Set the value of isLangdetected
     *
     * @return  self
     */ 
    public function setIsLangdetected($isLangdetected)
    {
        $this->isLangdetected = $isLangdetected;

        return $this;
    }

    /**
     * Get the value of isArchived
     */ 
    public function getIsArchived()
    {
        return $this->isArchived;
    }

    /**
     * Set the value of isArchived
     *
     * @return  self
     */ 
    public function setIsArchived($isArchived)
    {
        $this->isArchived = $isArchived;

        return $this;
    }
}
