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
use App\Filter\OrSearchFilter;
use App\Filter\OrSimpleFilter;
use App\Filter\ActionFilter;
use App\Filter\messageValidatedFilter;
use ApiPlatform\Core\Bridge\Doctrine\Orm\Filter\ExistsFilter;
//* @MessageAssert\MessageConstraint
/**
 * @ApiFilter(ExistsFilter::class, properties={"action", "numberAction", "isActionMessage"})
 * @ApiFilter(SupportUnderscoreSearchFilter::class, properties={"type": "exact", "id": "exact", "project": "exact", "author": "exact", "recipient": "exact", "number": "exact", "filegeneric.extension": "ipartial", "filegeneric.extensionfile": "ipartial", "smartNumber": "exact", "tags.libelle": "exact", "tags.id": "exact", "deadline":"exact", "parentItem":"exact", "copy.user":"exact","action":"exact", "actionStatus":"exact", "commentProposition":"exact"})
 * @ApiFilter(BooleanFilter::class, properties={"isMettingMessage","isActionMessage","isQuickanswer", "isCommentActivated", "isMessageDisabled", "isRecipentRead", "isPrivate", "isMessageAnswered", "copy.isRead", "isReadAnswer", "isRecipientRead", "isProposal", "isTransfered", "isGeneral", "isThematic"})
 * @ApiFilter(DateFilter::class, properties={"dateCreated", "deadline"})
 * @ApiFilter(OrderFilter::class, properties={"action.deadline", "project.libelle", "author.fullName", "number", "recipient.fullName", "isPrivate", "type", "dateCreated", "motionAt", "comment.motionAt", "comment.smartNumber", "smartNumber", "deadline"}, arguments={"orderParameterName"="order"})
 * @ApiFilter(OrSearchFilter::class, properties={"text": {} })
 * @ApiFilter(OrSimpleFilter::class, properties={"answer":{"answer.isRecipientRead", "isMessageAnswered"}})
 * @ApiFilter(ActionFilter::class, properties={"action":{"recipient", "author"}})
 * @ApiFilter(messageValidatedFilter::class, properties={"actionStatus"})
 * @ORM\Entity(repositoryClass="App\Repository\MessageRepository")
 * @ORM\Table(indexes={@ORM\Index(name="message_Index", columns={"type"})})
 * @Assert\Expression(
 *     "this.getType() != 'QUESTION' || this.getRecipient() != NULL && this.getParentItem() == NULL && this.getQuestion() == NULL",
 *     message="message.question.post.logic_error"
 * )
 * @Assert\Expression(
 *     "this.getType() != 'ANSWER' || this.getParentItem() == NULL && this.getQuestion() != NULL && this.getQuestion().getType() == 'QUESTION'",
 *     message="message.answer.post.logic_error"
 * )
 * @Assert\Expression(
 *     "this.getType() != 'COMMENT' || (this.getRecipient() == NULL || this.getIsActionMessage() == true) && this.getParentItem() != NULL && this.getParentItem().getType() == 'QUESTION' && this.getQuestion() == NULL",
 *     message="message.comment.post.logic_error"
 * )
 * @Assert\Expression(
 *     "this.getType() != 'COMMENTRESPONSE' || (this.getRecipient() == NULL || this.getIsActionMessage() == true) && this.getParentItem() != NULL && this.getParentItem().getType() == 'COMMENT' && this.getQuestion() == NULL",
 *     message="message.commentresponse.post.logic_error"
 * )
 * @ORM\EntityListeners({"App\EntityListener\MessageListener"})
 */
class Message
{
    const TYPE_QESTION = 'QUESTION';
    const TYPE_ANSWER  = 'ANSWER';
    const TYPE_COMMENT = 'COMMENT';
    const TYPE_COMMENTRESPONSE = 'COMMENTRESPONSE';

    const STATUS_WAITING    = 'WAITING';
    const STATUS_DONE       = 'DONE';
    const STATUS_REFUSED    = 'REFUSED';
    const STATUS_TOVALIDATE = 'TO_VALIDATE';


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
     * @ORM\Column(type="string", length=50, nullable=false)
     * @Assert\Choice(callback="getAvailableTypes")
     * @Groups({"messageRead", "messageWrite", "messageMiniRead", "copyRead"})
     * @Assert\NotNull()
     * @ApiProperty(
     *     attributes={
     *         "swagger_context"={
     *             "type"="string",
     *             "enum"={"QUESTION", "ANSWER", "COMMENT", "COMMENTRESPONSE"},
     *             "example"="QUESTION"
     *         }
     *     }
     * )
     */
    private $type;

    /**
     * @var string|null the textual content of this CreativeWork
     *
     * @ORM\Column(type="text", nullable=false)
     * @ApiProperty(iri="http://schema.org/text")
     * @Groups({"messageRead", "messageWrite", "messageAdminUpdate", "messageAction", "messageExtraMiniRead"})
     */
    private $text;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"messageRead", "messageMiniRead"})
     */
    private $number;


    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"messageRead", "messageMiniRead"})
     */
    private $smartNumber;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"messageRead", "messageMiniRead"})
     */
    private $commentNumber;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"messageRead", "messageMiniRead"})
     */
    private $numberAction;


    /**
     * @ORM\Column(type="string", nullable=true)
     * @Groups({"commentWrite", "messageRead", "messageMiniRead"})
     */
    private $commentProposition;


    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"messageRead", "messageMiniRead"})
     */
    private $numberProposal;


    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"messageRead", "messageMiniRead"})
     */
    private $lastProposal;


    /**
     * @Assert\Choice(callback="getAvailableStatus")
     * @ORM\Column(type="string", length=50, nullable=true)
     * @Groups({"messageRead", "messageWrite", "messageUpdate", "messageMiniRead", "copyRead"})
     * @ApiProperty(
     *     attributes={
     *         "swagger_context"={
     *             "type"="string",
     *             "enum"={"WAITING", "DONE", "REFUSED"},
     *             "example"="WAITING"
     *         }
     *     }
     * )
     */
    private $actionStatus;

    /**
     * @ORM\Column(type="float", nullable=true)
     */
    private $size;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"messageRead", "messageMiniRead", "questionWrite", "questionUpdate", "messageAdminUpdate"})
     */
    private $deadline;

    /**
     * @ORM\Column(type="boolean", nullable=true, options={"default":0})
     * @Groups({"messageRead", "messageMiniRead", "messageWrite"})
     */
    private $isPrivate = false;

    /**
     * @ORM\Column(type="boolean", nullable=true, options={"default":0})
     * @Groups({"messageRead", "messageMiniRead"})
     */
    private $isDrive = false;

    /**
     * @ORM\Column(type="boolean", nullable=true, options={"default":0})
     * @Groups({"messageRead", "messageMiniRead", "messageWrite"})
     */
    private $isGeneral = false;

    /**
     * @ORM\Column(type="boolean", nullable=true, options={"default":0})
     * @Groups({"messageRead", "messageMiniRead", "messageWrite"})
     */
    private $isThematic = false;


    /**
     * @ORM\Column(type="boolean", nullable=true, options={"default":0})
     * @Groups({"messageRead", "messageMiniRead", "messageWrite", "messageWrite"})
     */
    private $isActionMessage = false;


    /**
     * @ORM\Column(type="boolean", nullable=true, options={"default":0})
     * @Groups({"messageRead", "messageMiniRead", "messageWrite", "messageWrite"})
     */
    private $isMettingMessage = false;

    /**
     * @ORM\Column(type="boolean", nullable=true, options={"default":0})
     * @Groups({"messageRead", "messageMiniRead", "messageWrite", "messageWrite"})
     */
    private $isProposal = false;

    /**
     * @ORM\Column(type="boolean", nullable=true, options={"default":0})
     * @Groups({"messageRead", "messageMiniRead", "messageWrite", "messageWrite"})
     */
    private $isTransfered = false;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"messageRead", "messageMiniRead", "messageWrite", "messageWrite"})
     */
    private $transfermsg;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"messageRead", "messageMiniRead", "messageWrite", "messageWrite"})
     */
    private $iddoc;

    /**
     * @ORM\Column(type="boolean", nullable=true, options={"default":0})
     * @Groups({"messageRead", "messageAdminUpdate"})
     */
    private $isQuickanswer = false;

    /**
     * @ORM\Column(type="boolean", nullable=true, options={"default":1})
     * @Groups({"messageRead", "questionWrite", "questionUpdate", "messageAdminUpdate"})
     */
    private $isCommentActivated = true;

    /**
     * @ORM\Column(type="boolean", nullable=true, options={"default":0})
     * @Groups({"messageMiniRead", "messageRead", "questionWrite", "questionUpdate", "messageAdminUpdate"})
     */
    private $isMessageDisabled = false;

    /**
     * @ORM\Column(type="boolean", nullable=true, options={"default":0})
     * @Groups({"messageMiniRead", "messageRead", "messageAdminUpdate", "answerWrite"})
     */
    private $isMessageAnswered = false;

    /**
     * @ORM\Column(type="boolean", nullable=true, options={"default":0})
     * @Groups({"messageRead", "messageAdminUpdate"})
     */
    private $isReadAnswer = false;

    /**
     * @ORM\Column(type="boolean", nullable=true, options={"default":0})
     * @Groups({"messageRead", "messageMiniRead", "messageWrite", "messageAdminUpdate", "answerWrite"})
     */
    private $isLangdetected = false;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"messageRead", "messageMiniRead", "messageWrite", "messageAdminUpdate", "messageWrite"})
     */
    private $langmsg;

    /**
     * @ORM\Column(type="boolean", nullable=true, options={"default":0})
     * @Groups({"messageRead", "messageAdminUpdate"})
     */
    private $isMailFace = false;

    /**
     * @ORM\Column(type="boolean", nullable=true, options={"default":0})
     * @Groups({"messageRead", "messageMiniRead", "messageUpdate"})
     */
    private $isRecipientRead = false;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"messageRead", "messageAdminUpdate"})
     */
    private $recipientReadAt;

    /**
     * @var int|null the number of upvotes this question, answer or comment has received from the community
     *
     * @ORM\Column(type="integer", nullable=true)
     * @ApiProperty(iri="http://schema.org/upvoteCount")
     * @Groups({"messageAdminRead", "messageAdminUpdate"})
     */
    private $upvoteCount = 0;

    /**
     * @var int|null the number of downvotes this question, answer or comment has received from the community
     *
     * @ORM\Column(type="integer", nullable=true)
     * @ApiProperty(iri="http://schema.org/downvoteCount")
     * @Groups({"messageAdminRead", "messageAdminUpdate"})
     */
    private $downvoteCount = 0;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"messageRead", "messageMiniRead", "messageWrite", "messageUpdate"})
     */
    private $relance1;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"messageRead", "messageMiniRead", "messageWrite", "messageUpdate"})
     */
    private $relance2;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"messageRead", "messageMiniRead", "messageWrite", "messageUpdate"})
     */
    private $relance3;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"messageRead", "messageMiniRead"})
     */
    private $motionAt;

    /**
     * @var \DateTimeInterface|null the date on which the CreativeWork was most recently modified or when the item's entry was modified within a DataFeed
     *
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"messageRead", "messageMiniRead"})
     * @ApiProperty(iri="http://schema.org/dateModified")
     * @Assert\Date
     */
    private $dateModified;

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
     * @ORM\OneToOne(targetEntity="App\Entity\Message", mappedBy="question", cascade={"remove"})
     * @Groups({"messageRead", "messageAction"})
     */
    private $answer;

    /**
     * @ORM\OneToOne(targetEntity="App\Entity\Message", inversedBy="answer")
     * @ORM\JoinColumn(nullable=true, name="question", referencedColumnName="id")
     * @Groups({"answerWrite", "messageAdminRead", "messageRead"})
     */
    private $question;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Message", mappedBy="parentItem", cascade={"remove"})
     * @ORM\OrderBy({"dateCreated" = "DESC"})
     * @Groups({"messageRead", "messageRead", "commentExtraRead"})
     * @ApiProperty(iri="http://schema.org/comment")
     */
    private $comment;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Message", inversedBy="comment")
     * @ORM\JoinColumn(nullable=true, name="parent", referencedColumnName="id")
     * @Groups({"messageRead", "commentWrite", "commentExtraRead"})
     */
    private $parentItem;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Project", inversedBy="message")
     * @ORM\JoinColumn(name="project_id", referencedColumnName="id", nullable=false)
     * @Assert\NotNull()
     * @Groups({"messageWrite", "messageAdminMiniRead", "messageAdminRead", "projectCaption", "messsageProject"})
     */
    private $project;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Filegeneric", mappedBy="message", cascade="all")
     * @Assert\Valid
     * @Groups({"messageRead", "messageMiniRead", "messageWrite", "fileAttach"})
     */
    private $filegeneric;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Recall", mappedBy="message", cascade="all")
     * @Groups({"messageRead"})
     */
    private $recall;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Copy", mappedBy="message", cascade="all")
     * @Groups({"messageRead", "messageWrite", "copyAttach", "messageCopy"})
     */
    private $copy;

    /**
     * @var Person|null The author of this content or rating. Please note that author is special in that HTML 5 provides a special mechanism for indicating authorship via the rel tag. That is equivalent to this and may be used interchangeably.
     *
     * @ORM\ManyToOne(targetEntity="App\Entity\User", inversedBy="messageSent")
     * @ORM\JoinColumn(name="sender", referencedColumnName="id", nullable=false)
     * @Groups({"questionWrite", "messageRead", "messageMiniRead", "messageAdminWrite", "messageAdminUpdate", "filegenericMiniRead"})
     * @ApiProperty(iri="http://schema.org/author")
     */
    private $author;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\User", inversedBy="messageReceived")
     * @ORM\JoinColumn(name="recipient", referencedColumnName="id")
     * @Groups({"messageRead", "questionWrite", "questionUpdate", "messageMiniRead"})
     */
    private $recipient;

    /**
     * @ORM\ManyToMany(targetEntity="App\Entity\Tag", inversedBy="message", cascade={"persist", "remove"})
     * @ORM\JoinTable(
     *     name="MessageTag",
     *     joinColumns={@ORM\JoinColumn(name="message_id", referencedColumnName="id", nullable=false)},
     *     inverseJoinColumns={@ORM\JoinColumn(name="tag_id", referencedColumnName="id", nullable=false)}
     * )
     * @Groups({"messageRead", "messageWrite", "messageUpdate", "tagAttach", "tagMiniRead", "extraMessageRead"})
     * @MaxDepth(1)
     */
    private $tags;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Action", inversedBy="messages")
     * @ORM\JoinColumn(name="action_id", referencedColumnName="id", onDelete="SET NULL")
     * @Groups({"messageRead", "questionWrite", "questionUpdate", "messageMiniRead", "answerWrite", "commentWrite", "messageActionRead"})
     */
    private $action;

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
        $this->motionAt = new \DateTime('now');
        $this->dateCreated = new \DateTime('now');
        $this->dateModified = new \DateTime('now');
        $this->comment = new \Doctrine\Common\Collections\ArrayCollection();
        $this->recall = new \Doctrine\Common\Collections\ArrayCollection();
        $this->copy = new \Doctrine\Common\Collections\ArrayCollection();
        $this->tags = new \Doctrine\Common\Collections\ArrayCollection();
        $this->filegeneric = new \Doctrine\Common\Collections\ArrayCollection();
    }

    // public function workaroundFilegenUser($user){
    //     foreach ($this->filegeneric as $key => $value) {
    //         $this->filegeneric[$key]->setUser($user);
    //     }
    // }


    public static function getAvailableStatus()
    {
        return [
            self::STATUS_DONE,
            self::STATUS_REFUSED,
            self::STATUS_TOVALIDATE,
            self::STATUS_WAITING
        ];
    }

    /**
     * Get array of available types.
     *
     * @return array
     */
    public static function getAvailableTypes()
    {
        return [
            self::TYPE_QESTION,
            self::TYPE_ANSWER,
            self::TYPE_COMMENT,
            self::TYPE_COMMENTRESPONSE,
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
     * @return Message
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

    public function setText(?string $text): void
    {
        $this->text = $text;
    }

    public function getText(): ?string
    {
        return $this->text;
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
     * Set smartNumber.
     *
     * @param int $smartNumber
     *
     * @return Message
     */
    public function setSmartNumber($smartNumber)
    {
        $this->smartNumber = $smartNumber;

        return $this;
    }

    /**
     * Get smartNumber.
     *
     * @return int
     */
    public function getSmartNumber()
    {
        return $this->smartNumber;
    }

    /**
     * Set size.
     *
     * @param float $size
     *
     * @return Message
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
     * Set deadline.
     *
     * @param \DateTime $deadline
     *
     * @return Message
     */
    public function setDeadline($deadline)
    {
        $this->deadline = $deadline;

        return $this;
    }

    /**
     * Get deadline.
     *
     * @return \DateTime
     */
    public function getDeadline()
    {
        return $this->deadline;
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
     * Set isThematic.
     *
     * @param bool $isThematic
     *
     * @return Message
     */
    public function setIsThematic($isThematic)
    {
        $this->isThematic = $isThematic;

        return $this;
    }

    /**
     * Get isThematic.
     *
     * @return bool
     */
    public function getIsThematic()
    {
        return $this->isThematic;
    }

    /**
     * Set isQuickanswer.
     *
     * @param bool $isQuickanswer
     *
     * @return Message
     */
    public function setIsQuickanswer($isQuickanswer)
    {
        $this->isQuickanswer = $isQuickanswer;

        return $this;
    }

    /**
     * Get isQuickanswer.
     *
     * @return bool
     */
    public function getIsQuickanswer()
    {
        return $this->isQuickanswer;
    }

    /**
     * Set isCommentActivated.
     *
     * @param bool $isCommentActivated
     *
     * @return Message
     */
    public function setIsCommentActivated($isCommentActivated)
    {
        $this->isCommentActivated = $isCommentActivated;

        return $this;
    }

    /**
     * Get isCommentActivated.
     *
     * @return bool
     */
    public function getIsCommentActivated()
    {
        return $this->isCommentActivated;
    }

    /**
     * Set isMessageDisabled.
     *
     * @param bool $isMessageDisabled
     *
     * @return Message
     */
    public function setIsMessageDisabled($isMessageDisabled)
    {
        $this->isMessageDisabled = $isMessageDisabled;

        return $this;
    }

    /**
     * Get isMessageDisabled.
     *
     * @return bool
     */
    public function getIsMessageDisabled()
    {
        return $this->isMessageDisabled;
    }

    /**
     * Set isMessageAnswered.
     *
     * @param bool $isMessageAnswered
     *
     * @return Message
     */
    public function setIsMessageAnswered($isMessageAnswered)
    {
        $this->isMessageAnswered = $isMessageAnswered;

        return $this;
    }

    /**
     * Get isMessageAnswered.
     *
     * @return bool
     */
    public function getIsMessageAnswered()
    {
        return $this->isMessageAnswered;
    }

    /**
     * Set isReadAnswer.
     *
     * @param bool $isReadAnswer
     *
     * @return Message
     */
    public function setIsReadAnswer($isReadAnswer)
    {
        $this->isReadAnswer = $isReadAnswer;

        return $this;
    }

    /**
     * Get isReadAnswer.
     *
     * @return bool
     */
    public function getIsReadAnswer()
    {
        return $this->isReadAnswer;
    }

    /**
     * Set isMailFace.
     *
     * @param bool $isMailFace
     *
     * @return Message
     */
    public function setIsMailFace($isMailFace)
    {
        $this->isMailFace = $isMailFace;

        return $this;
    }

    /**
     * Get isMailFace.
     *
     * @return bool
     */
    public function getIsMailFace()
    {
        return $this->isMailFace;
    }


    /**
     * Set recipientReadAt.
     *
     * @param \DateTime $recipientReadAt
     *
     * @return Message
     */
    public function setRecipientReadAt($recipientReadAt)
    {
        $this->recipientReadAt = $recipientReadAt;

        return $this;
    }

    /**
     * Get recipientReadAt.
     *
     * @return \DateTime
     */
    public function getRecipientReadAt()
    {
        return $this->recipientReadAt;
    }

    /**
     * Set motionAt.
     *
     * @param \DateTime $motionAt
     *
     * @return Message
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

    public function setDateModified(?\DateTimeInterface $dateModified): void
    {
        $this->dateModified = $dateModified;
    }

    public function getDateModified(): ?\DateTimeInterface
    {
        return $this->dateModified;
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
     * Set answer.
     *
     * @param \App\Entity\Message $answer
     *
     * @return Message
     */
    public function setAnswer(Message $answer = null)
    {
        $this->answer = $answer;

        return $this;
    }

    /**
     * Get answer.
     *
     * @return \App\Entity\Message
     */
    public function getAnswer()
    {
        return $this->answer;
    }

    /**
     * Set question.
     *
     * @param \App\Entity\Message $question
     *
     * @return Message
     */
    public function setQuestion(Message $question = null)
    {
        $this->question = $question;

        return $this;
    }

    /**
     * Get question.
     *
     * @return \App\Entity\Message
     */
    public function getQuestion()
    {
        return $this->question;
    }

    /**
     * Add comment.
     *
     * @param \App\Entity\Message $comment
     *
     * @return Comment
     */
    public function addComment(Message $comment)
    {
        $this->comment[] = $comment;

        return $this;
    }

    /**
     * Remove comment.
     *
     * @param \App\Entity\Message $comment
     */
    public function removeComment(Message $comment)
    {
        $this->comment->removeElement($comment);
    }

    /**
     * Get comment.
     *
     * @return \Doctrine\Common\Collections\Collection
     */
    public function getComment()
    {
        return $this->comment;
    }

    /**
     * Set parentItem.
     *
     * @param \App\Entity\Message $parentItem
     *
     * @return Question
     */
    public function setParentItem(Message $parentItem = null)
    {
        $this->parentItem = $parentItem;

        return $this;
    }

    /**
     * Get parentItem.
     *
     * @return \App\Entity\Message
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
    public function addFilegeneric(Filegeneric $filegeneric)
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
        $filegeneric->setUser($this->getAuthor());
        $filegeneric->setExtension($file->getMimeType());
        $filegeneric->setExtensionfile($file->getClientOriginalExtension());
        //$filegeneric->setExtensionfile($file->getExtensionfile());
        /*
        if (strcasecmp(pathinfo($file->getClientOriginalName(), PATHINFO_EXTENSION), 'heic') === 0) {
            $filegeneric->setExtension('heic');
        } else $filegeneric->setExtension($file->getMimeType());*/
        $filegeneric->setSize($file->getSize());
        $filegeneric->setOriginalName($file->getClientOriginalName());
        $this->filegeneric[] = $filegeneric;

        return $this;
    }


    /**
     * Add filegeneric.
     *
     * @param \App\Entity\Filegeneric $filegeneric
     *
     * @return Message
     */
    public function addFilegenericTransfer(Filegeneric $filegeneric)
    {
        $this->filegeneric[] = $filegeneric;
        $filegeneric->setMessage($this);

        return $this;
    }

    /**
     * Remove filegeneric.
     *
     * @param \App\Entity\Filegeneric $filegeneric
     */
    public function removeFilegeneric(Filegeneric $filegeneric)
    {
        $this->filegeneric->removeElement($filegeneric);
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
     * Add recall.
     *
     * @param \App\Entity\Recall $recall
     *
     * @return Message
     */
    public function addRecall(Recall $recall)
    {
        $recall->setMessage($this);
        $this->recall[] = $recall;

        return $this;
    }

    /**
     * Remove recall.
     *
     * @param \App\Entity\Recall $recall
     */
    public function removeRecall(Recall $recall)
    {
        $this->recall->removeElement($recall);
    }

    /**
     * Get recall.
     *
     * @return \Doctrine\Common\Collections\Collection
     */
    public function getRecall()
    {
        return $this->recall;
    }

    /**
     * Add copy.
     *
     * @param \App\Entity\Copy $copy
     *
     * @return Message
     */
    public function addCopy(Copy $copy)
    {
        if($this->getProject()){
            $copy->setProject($this->getProject());
        }
        $copy->setMessage($this);
        $copy->setIsRead(false);
        $copy->setCompany($this->getProject()->getCompany());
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
     * Get copy.
     *
     * @param \App\Entity\User $user
     *
     * @return \Doctrine\Common\Collections\Collection
     */
    public function getCopyByUser($user)
    {
        return $this->getCopy()->matching(
            CopyRepository::getCopyByUser($user)
        );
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

        if(count($this->copy)){
            foreach ($this->copy as $key => $copy) {
                $this->copy[$key]->setProject($this->project);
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
     * Set recipient.
     *
     * @param \App\Entity\User $recipient
     *
     * @return Message
     */
    public function setRecipient(User $recipient = null)
    {
        $this->recipient = $recipient;

        return $this;
    }

    /**
     * Get recipient.
     *
     * @return \App\Entity\User
     */
    public function getRecipient()
    {
        return $this->recipient;
    }

    /**
     * Add tag.
     *
     * @param \App\Entity\Tag $tag
     *
     * @return Message
     */
    public function addTag(Tag $tag)
    {
        if ($this->tags->contains($tag)) {
            return $this;
        }
        $tag->setProject($this->getProject());
        $this->tags[] = $tag;
        $tag->addMessage($this);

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
        $tag->removeMessage($this);
    }

    /**
     * Get tags.
     *
     * @return \Doctrine\Common\Collections\Collection
     */
    public function getTags()
    {
        return $this->tags;
    }

    /**
     * @return int|null
     */
    public function getUpvoteCount(): ?int
    {
        return $this->upvoteCount;
    }

    /**
     * @param int|null $upvoteCount
     */
    public function setUpvoteCount(?int $upvoteCount): void
    {
        $this->upvoteCount = $upvoteCount;
    }

    /**
     * @return int|null
     */
    public function getDownvoteCount(): ?int
    {
        return $this->downvoteCount;
    }

    /**
     * @param int|null $downvoteCount
     */
    public function setDownvoteCount(?int $downvoteCount): void
    {
        $this->downvoteCount = $downvoteCount;
    }

    /**
     * @return mixed
     */
    public function getisRecipientRead()
    {
        return $this->isRecipientRead;
    }

    /**
     * @param mixed $isRecipientRead
     */
    public function setIsRecipientRead($isRecipientRead): void
    {
        $this->isRecipientRead = $isRecipientRead;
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
    public function getActionStatus()
    {
        return $this->actionStatus;
    }

    /**
     * @param mixed $actionStatus
     */
    public function setActionStatus($actionStatus): void
    {
        $this->actionStatus = $actionStatus;
    }

    /**
     * @return mixed
     */
    public function getNumberAction()
    {
        return $this->numberAction;
    }

    /**
     * @param mixed $numberAction
     */
    public function setNumberAction($numberAction): void
    {
        $this->numberAction = $numberAction;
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

    /**
     * @return mixed
     */
    public function getNumberProposal()
    {
        return $this->numberProposal;
    }

    /**
     * @param mixed $numberProposal
     */
    public function setNumberProposal($numberProposal): void
    {
        $this->numberProposal = $numberProposal;
    }


    /**
     * @return bool
     */
    public function getIsProposal(): bool
    {
        return $this->isProposal;
    }

    /**
     * @param bool $isProposal
     */
    public function setIsProposal(bool $isProposal): void
    {
        $this->isProposal = $isProposal;
    }

    /**
     * @return bool
     */
    public function getIsActionMessage(): bool
    {
        return $this->isActionMessage;
    }

    /**
     * @param bool $isActionMessage
     */
    public function setIsActionMessage(bool $isActionMessage): void
    {
        $this->isActionMessage = $isActionMessage;
    }

    /**
     * @return mixed
     */
    public function getLastProposal()
    {
        return $this->lastProposal;
    }

    /**
     * @param mixed $lastProposal
     */
    public function setLastProposal($lastProposal): void
    {
        $this->lastProposal = $lastProposal;
    }

    /**
     * @return bool
     */
    public function getIsMettingMessage(): bool
    {
        return $this->isMettingMessage;
    }

    /**
     * @param bool $isMettingMessage
     */
    public function setIsMettingMessage(bool $isMettingMessage): void
    {
        $this->isMettingMessage = $isMettingMessage;
    }

    /**
     * @return mixed
     */
    public function getCommentProposition()
    {
        return $this->commentProposition;
    }

    /**
     * @param mixed $commentProposition
     */
    public function setCommentProposition($commentProposition): void
    {
        $this->commentProposition = "".$commentProposition;
    }


    /**
     * Get the value of commentNumber
     */ 
    public function getCommentNumber()
    {
        return $this->commentNumber;
    }

    /**
     * Set the value of commentNumber
     *
     * @return  self
     */ 
    public function setCommentNumber($commentNumber): void
    {
        $this->commentNumber = $commentNumber;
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
}
