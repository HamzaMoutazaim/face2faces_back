<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Serializer\Annotation\Groups;
use ApiPlatform\Core\Annotation\ApiProperty;
use ApiPlatform\Core\Annotation\ApiFilter;
use Symfony\Component\HttpFoundation\File\File;
use Vich\UploaderBundle\Mapping\Annotation as Vich;
use Symfony\Component\Security\Core\User\EquatableInterface;
use App\Filter\SupportUnderscoreSearchFilter;
use ApiPlatform\Core\Bridge\Doctrine\Orm\Filter\BooleanFilter;
use Symfony\Component\HttpFoundation\Request;
use ApiPlatform\Core\Bridge\Doctrine\Orm\Filter\OrderFilter;


/**
 * @ApiFilter(SupportUnderscoreSearchFilter::class, properties={"fullName": "ipartial", "fullnameminus": "ipartial", "email": "iexact", "gender": "exact", "givenName": "ipartial", "familyName": "ipartial", "jobTitle": "ipartial", "description": "ipartial", "userProject.project": "exact", "userProject.status": "exact", "company": "exact"})
 * @ApiFilter(BooleanFilter::class, properties={"isEnabled", "isBanned"})
 * @ApiFilter(OrderFilter::class, properties={"createdAt", "isBanned", "isEnabled", "email", "givenName", "familyName", "fullName"}, arguments={"orderParameterName"="order"})
 * @ORM\Entity(repositoryClass="App\Repository\UserRepository")
 * @ORM\Table(name="consumer")
 * @UniqueEntity(fields = {"email"}, message="user.post.already_registered", groups = {"userWrite"})
 * @Assert\Expression(
 *     "this.getNewemail() == this.getEmail() || this.getNewemail() == NULL || this.getNewemail() != this.getEmail() && this.getNewemail() != NULL && this.getOldPassword() != NULL",
 *      message = "user.put.oldpassword_change_email",
 *      groups = {"userUpdate"}
 * )
 * @Assert\Expression(
 *     "this.getPlainPassword() != NULL && this.getOldPassword() != NULL || this.getPlainPassword() == NULL",
 *      message = "user.put.oldpassword_change_password",
 *      groups = {"userUpdate"}
 * )
 * @Vich\Uploadable
 */
class User implements UserInterface, EquatableInterface
{
    /**
     * Identifiant d'un utilisateur.
     *
     * @ORM\Column(type="guid")
     * @ORM\Id
     * @ORM\GeneratedValue(strategy="UUID")
     * @Groups({"oneProjectRead", "userRead", "userMiniRead", "projectMessage", "userTagRead"})
     */
    protected $id;

    /**
     * @var string|null An image of the item. This can be a \[\[URL\]\] or a fully described \[\[ImageObject\]\].
     *
     * @ApiProperty(iri="http://schema.org/image")
     * @ORM\Column(name="image", type="string", length=255, nullable=true)
     * @Groups({"oneProjectRead", "userRead", "userWrite", "userMiniRead", "userUpdate", "userTagRead"})
     */
    protected $image;

    /**
     * @var string
     * @Groups({"oneProjectRead", "userRead", "userMiniRead", "projectMessage", "userTagRead"})
     */
    private $imageUrl;

    /**
     * NOTE: This is not a mapped field of entity metadata, just a simple property.
     *
     * @Groups({"imageAttach"})
     * @Vich\UploadableField(mapping="profils_media", fileNameProperty="image")
     * @Assert\File(
     * maxSize="10000k",
     * maxSizeMessage="Le fichier excède 1000Ko.",
     * mimeTypes={"image/png", "image/jpeg", "image/jpg", "image/svg+xml", "image/gif"},
     * mimeTypesMessage= "formats autorisés: png, jpeg, jpg, svg, gif"
     * )
     *
     * @var File
     */
    private $imageFile;

    /**
     * @var string email address
     * @ORM\Column(name="email", type="string", length=100, unique=true, nullable=true)
     * @ApiProperty(iri="http://schema.org/email")
     * @Assert\NotBlank(groups={"userWrite"})
     * @Assert\Email()
     * @Groups({"oneProjectRead", "userRead", "userWrite", "userMiniRead", "userTagRead", "login", "userAdminMiniRead", "userAdminRead", "userExtraRead", "projectMessage"})
     */
    protected $email;

    /**
     * @var string
     * @Assert\Email()
     * @Groups({"userUpdate"})
     */
    protected $newemail;

    /**
     * @var string|null Gender of the person. While http://schema.org/Male and http://schema.org/Female may be used, text strings are also acceptable for people who do not identify as a binary gender.
     *
     * @ApiProperty(iri="http://schema.org/gender")
     * @Assert\Choice({"Male", "Female"})
     * @ORM\Column(name="gender", type="string", length=20, nullable=true)
     * @Groups({"userRead", "userWrite", "userMiniRead", "userUpdate"})
     * @ApiProperty(
     *     attributes={
     *         "swagger_context"={
     *             "type"="string",
     *             "enum"={"Male", "Female"},
     *             "example"="Male"
     *         }
     *     }
     * )
     */
    protected $gender;

    /**
     * @var string|null Given name. In the U.S., the first name of a Person. This can be used along with familyName instead of the name property.
     *
     * @ORM\Column(name="givenName", type="string", length=255, nullable=true)
     * @ApiProperty(iri="http://schema.org/givenName")
     * @Groups({"oneProjectRead", "userRead", "userWrite", "userMiniRead", "userTagRead", "userUpdate", "filegenericMiniRead"})
     */
    private $givenName;

    /**
     * @var string|null Family name. In the U.S., the last name of an Person. This can be used along with givenName instead of the name property.
     *
     * @ORM\Column(name="lastname", type="string", length=255, nullable=true)
     * @ApiProperty(iri="http://schema.org/familyName")
     * @Groups({"oneProjectRead", "userRead", "userWrite", "userMiniRead", "userTagRead", "userUpdate", "filegenericMiniRead"})
     */
    private $familyName;

    /**
     * @ORM\Column(name="fullname", type="string", length=255, nullable=true)
     * @Groups({"oneProjectRead", "userRead", "userMiniRead", "userTagRead", "filegenericMiniRead", "projectMessage"})
     */
    private $fullName;

    /**
     * @ORM\Column(name="fullnameminus", type="string", length=255, nullable=true)
     * @Groups({"oneProjectRead", "userRead", "userMiniRead", "filegenericMiniRead", "projectMessage"})
     */
    private $fullnameminus;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Groups({"userRead", "userMiniRead"})
     */
    private $position;

    /**
     * @var \DateTimeInterface|null date of birth
     *
     * @ORM\Column(type="date", nullable=true)
     * @ApiProperty(iri="http://schema.org/birthDate")
     * @Assert\Date
     * @Groups({"userRead", "userWrite", "userUpdate", "userExtraRead"})
     */
    private $birthDate;

    /**
     * @var string|null the job title of the person (for example, Financial Manager)
     *
     * @ORM\Column(type="text", nullable=true)
     * @ApiProperty(iri="http://schema.org/jobTitle")
     * @Groups({"oneProjectRead", "userRead", "userMiniRead", "userTagRead", "userWrite", "userUpdate"})
     */
    private $jobTitle;


    /**
     * @var string|null the job title of the person (for example, Financial Manager)
     *
     * @ORM\Column(type="text", nullable=true)
     * @ApiProperty(iri="http://schema.org/langapp")
     * @Groups({"userRead", "userWrite", "userMiniRead", "userUpdate", "filegenericMiniRead"})
     */
    private $langapp;

    /**
     * @var string|null the job title of the person (for example, Financial Manager)
     *
     * @ORM\Column(type="text", nullable=true)
     * @ApiProperty(iri="http://schema.org/langmsg")
     * @Groups({"userRead", "userWrite", "userMiniRead", "userUpdate", "filegenericMiniRead"})
     */
    private $langmsg;

    /**
     * @ORM\Column(name="translate", type="boolean", nullable=true, options={"default" = true})
     * @Groups({"userRead", "userWrite", "userMiniRead", "userUpdate", "filegenericMiniRead"})
     */
    private $translate;

    /**
     * @var string|null a description of the item
     *
     * @ORM\Column(type="text", nullable=true)
     * @ApiProperty(iri="http://schema.org/description")
     * @Groups({"userRead", "userWrite", "userUpdate", "userAdminRead"})
     */
    private $description;

    /**
     * @var string|null the telephone number
     *
     * @ORM\Column(type="text", nullable=true)
     * @ApiProperty(iri="http://schema.org/telephone")
     * @Groups({"userRead", "userMiniRead", "userWrite", "userUpdate", "userAdminMiniRead", "userAdminRead", "userExtraRead"})
     */
    private $telephone;

    /**
     * @var
     * @Assert\Choice(callback="getAvailableCountries")
     * @ORM\Column(name="country", type="string", length=255, nullable=true)
     * @Groups({"userRead", "userWrite", "userUpdate", "userAdminRead"})
     */
    protected $country;

    /**
     * @ORM\Column(type="json_array", nullable=true)
     * @Groups({"userAdminUpdate", "userExtraRead"})
     */
    private $roles = [];

    /**
     * @ORM\Column(type="string", length=64)
     */
    private $password;

    /**
     * @var string
     * @Groups({"userWrite", "login", "userUpdate"})
     * @Assert\Length(max=4096, groups={"userWrite"})
     * @Assert\NotBlank(groups={"userWrite"})
     * @Assert\Length(
     *      min = 6,
     *      max = 25,
     *      minMessage = "Votre mot de passe doit contenir au moins {{ limit }} caractères",
     *      maxMessage = "Votre mot de passe ne peut pas dépasser plus de {{ limit }} caractères"
     * )
     */
    private $plainPassword;

    /**
     * @var string
     * @Groups({"userUpdate"})
     */
    private $oldPassword;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"userAdminRead"})
     */
    private $passwordResetToken;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"userAdminRead"})
     */
    private $passwordResetExpiresAt;

    /**
     * @ORM\Column(type="datetime", nullable=true, nullable=true)
     * @Groups({"userAdminRead"})
     */
    private $confirmationRequestEmail;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"userAdminRead"})
     */
    private $confirmationToken;


    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"userAdminRead", "userAdminUpdate", "userUpdate", "userExtraRead"})
     */
    private $pushToken;


    /**
     * @ORM\Column(type="string", length=30, nullable=true)
     * @Groups({"userAdminRead", "userAdminUpdate", "userUpdate", "userExtraRead"})
     */
    private $platform;

    
    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"userAdminRead", "userAdminUpdate", "userUpdate", "userExtraRead"})
     */
    private $stripeCustomerId;

    
    
    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"userAdminRead", "userAdminUpdate", "userUpdate", "userExtraRead"})
     */
    private $StripeSubscriptionItemId;

    /**
     * @ORM\Column(name="is_enabled", type="boolean", nullable=true)
     * @Groups({"userAdminMiniRead", "userAdminRead", "userAdminUpdate", "userExtraRead"})
     */
    private $isEnabled;

    /**
     * @ORM\Column(name="first_connection", type="boolean", nullable=true)
     * @Groups({"userAdminMiniRead", "userAdminRead", "userUpdate", "userAdminUpdate", "userExtraRead"})
     */
    private $firstConnection;

    /**
     * @ORM\Column(name="sound", type="boolean", nullable=true)
     * @Groups({"userRead", "userWrite", "userMiniRead", "login", "userAdminMiniRead", "userAdminRead", "userExtraRead"})
     */
    private $sound;

    /**
     * @ORM\Column(name="is_banned", type="boolean", nullable=true)
     * @Groups({"userRead", "userAdminMiniRead", "userAdminUpdate", "userExtraRead"})
     */
    private $isBanned = false;

    /**
     * @ORM\OneToMany(targetEntity="Message", mappedBy="author")
     */
    private $messageSent;

    /**
     * @ORM\OneToMany(targetEntity="MessageInstant", mappedBy="author")
     */
    private $messageSentInstant;

    /**
     * @ORM\OneToMany(targetEntity="Message", mappedBy="recipient")
     */
    private $messageReceived;

    /**
     * @ORM\OneToMany(targetEntity="Filegeneric", mappedBy="user")
     */
    private $filegeneric;

    /**
     * @ORM\OneToMany(targetEntity="Quickanswer", mappedBy="user")
     */
    private $quickanswer;

    /**
     * @ORM\OneToMany(targetEntity="ContactMailFace", mappedBy="user")
     */
    private $contactMailFace;

    /**
     * @ORM\OneToMany(targetEntity="ContactMailFace", mappedBy="userLinked")
     */
    private $contactMailFaceLinked;

    /**
     * @ORM\OneToMany(targetEntity="Cache", mappedBy="user")
     */
    private $cache;

    /**
     * @ORM\OneToMany(targetEntity="Configuration", mappedBy="user")
     */
    private $configuration;

    /**
     * @ORM\OneToMany(targetEntity="Recall", mappedBy="user")
     */
    private $recall;

    /**
     * @ORM\OneToMany(targetEntity="Subscription", mappedBy="user")
     */
    private $subscription;

    /**
     * @ORM\OneToMany(targetEntity="Copy", mappedBy="user")
     */
    private $copy;

    /**
     * @ORM\OneToMany(targetEntity="UserProject", mappedBy="user")
     */
    private $userProject;

    /**
     * @ORM\OneToMany(targetEntity="UserTag", mappedBy="user")
     */
    private $userTag;

    /**
     * @ORM\OneToMany(targetEntity="UserFile", mappedBy="user")
     */
    private $userFile;

    /**
     * @ORM\OneToMany(targetEntity="UserProject", mappedBy="userhote")
     */
    private $userProjectHote;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"userAdminMiniRead", "userAdminRead", "userMiniRead", "userAdminUpdate", "userExtraRead"})
     */
    private $updatedAt;

    /**
     * @ORM\Column(type="datetime", nullable=false)
     * @Groups({"oneProjectRead", "userAdminMiniRead", "userAdminRead", "userExtraRead"})
     */
    private $createdAt;


    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Board", mappedBy="creator")
     */
    private $boardsCreator;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Action", mappedBy="manager")
     */
    private $actionsManager;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Action", mappedBy="resource")
     */
    private $actionsResource;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Action", mappedBy="creator")
     */
    private $actionsCreator;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\Task", mappedBy="creator")
     */
    private $tasksCreator;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\UserCompany", mappedBy="user")
     * @Groups({"userMiniRead"})
     */
    private $userCompanies;

    

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\UserCompany", mappedBy="userHote")
     */
    private $userCompaniesHote;

    /**
     * @ORM\OneToOne(targetEntity="App\Entity\UserStorages", mappedBy="user")
     */
    private $userStorage;

    /**
     * @ORM\ManyToOne(targetEntity="Company", inversedBy="userComp")
     * @ORM\JoinColumn(name="company_id", referencedColumnName="id", nullable=true)
     * @Groups({"userCompanyWrite", "userWrite", "userMiniRead"})
     */
    private $company;

    /**
     * Get array of available types.
     *
     * @return array
     */
    public static function getAvailableCountries()
    {
        return [
            'AF','AX','AL','DZ','AS','AD','AO','AI','AQ','AG','AR','AM','AW','AU','AT','AZ','BS','BH','BD',
            'BB','BY','BE','BZ','BJ','BM','BT','BO','BA','BW','BV','BR','IO','BN','BG','BF','BI','KH','CM',
            'CA','CV','KY','CF','TD','CL','CN','CX','CC','CO','KM','CG','CD','CK','CR','CI','HR','CU','CY',
            'CZ','DK','DJ','DM','DO','EC','EG','SV','GQ','ER','EE','ET','FK','FO','FJ','FI','FR','GF','PF',
            'TF','GA','GM','GE','DE','GH','GI','GR','GL','GD','GP','GU','GT','GG','GN','GW','GY','HT','HM',
            'VA','HN','HK','HU','IS','IN','ID','IR','IQ','IE','IM','IL','IT','JM','JP','JE','JO','KZ','KE',
            'KI','KR','KW','KG','LA','LV','LB','LS','LR','LY','LI','LT','LU','MO','MK','MG','MW','MY','MV',
            'ML','MT','MH','MQ','MR','MU','YT','MX','FM','MD','MC','MN','ME','MS','MA','MZ','MM','NA','NR',
            'NP','NL','AN','NC','NZ','NI','NE','NG','NU','NF','MP','NO','OM','PK','PW','PS','PA','PG','PY',
            'PE','PH','PN','PL','PT','PR','QA','RE','RO','RU','RW','BL','SH','KN','LC','MF','PM','VC','WS',
            'SM','ST','SA','SN','RS','SC','SL','SG','SK','SI','SB','SO','ZA','GS','ES','LK','SD','SR','SJ',
            'SZ','SE','CH','SY','TW','TJ','TZ','TH','TL','TG','TK','TO','TT','TN','TR','TM','TC','TV','UG',
            'UA','AE','GB','US','UM','UY','UZ','VU','VE','VN','VG','VI','WF','EH','YE','ZM','ZW'
        ];
    }

    public function __construct()
    {
        $this->roles = ['ROLE_USER'];
        $this->createdAt = new \DateTime('now');
        $this->sound = true;
        $this->translate = true;

        $request = Request::createFromGlobals();
        if (null !== $request->files->get('imageFile')) {
            $this->setImageFile($request->files->get('imageFile'));
        }
    }

    public function getImageUrl()
    {
        // return $this->image ? "/media/cache/resolve/thumbnail/media/profil/".$this->image : $this->image;
        return $this->image ? "/media/profil/".$this->image : $this->image;
    }

    public function __toString()
    {
        return $this->givenName.' '.$this->familyName;
    }

    public function isEqualTo(UserInterface $user)
    {
        if (!$user instanceof WebserviceUser) {
            return false;
        }

        if ($this->password !== $user->getPassword()) {
            return false;
        }

        if ($this->salt !== $user->getSalt()) {
            return false;
        }

        if ($this->email !== $user->getUsername()) {
            return false;
        }

        return true;
    }

    public function setImageFile(?File $image = null): void
    {
        $this->imageFile = $image;

        if (null !== $image) {
            // It is required that at least one field changes if you are using doctrine
            // otherwise the event listeners won't be called and the file is lost
            $this->updatedAt = new \DateTimeImmutable();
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
        return $this->image; //? "/media/facedoc/".$this->image : $this->image;
    }

    public function getPlainPassword()
    {
        return $this->plainPassword;
    }

    public function setPlainPassword($password)
    {
        $this->plainPassword = $password;
    }

    public function getOldPassword()
    {
        return $this->oldPassword;
    }

    public function setOldPassword($oldPassword)
    {
        $this->oldPassword = $oldPassword;
    }

    public function getId()
    {
        return $this->id;
    }

    public function getSalt()
    {
        // you *may* need a real salt depending on your encoder
        // see section on salt below
        return null;
    }

    public function getPassword()
    {
        return $this->password;
    }

    public function setPassword($password)
    {
        $this->password = $password;

        return $this;
    }

    public function getRoles(): array
    {
        $roles = $this->roles;
        if (empty($roles)) {
            $roles[] = 'ROLE_USER';
        }

        return array_unique($roles);
    }

    public function setRoles(array $roles): void
    {
        $this->roles = $roles;
    }

    public function getUsername()
    {
        return $this->email;
    }

    public function eraseCredentials()
    {
    }

    /** @see \Serializable::serialize() */
    public function serialize()
    {
        return serialize([
            $this->id,
            $this->email,
            $this->password,
            // see section on salt below
            // $this->salt,
        ]);
    }

    /** @see \Serializable::unserialize() */
    public function unserialize($serialized)
    {
        list(
            $this->id,
            $this->email,
            $this->password,
            // see section on salt below
            // $this->salt
        ) = unserialize($serialized);
    }

    /**
     * Set Email.
     *
     * @return string
     */
    public function setEmail($email)
    {
        return $this->email = strtolower($email);

        return $this;
    }

    /**
     * Set Email.
     *
     * @return string
     */
    public function getEmail()
    {
        return $this->email;
    }

    /**
     * Set Newemail.
     *
     * @return string
     */
    public function setNewemail($newemail)
    {
        return $this->newemail = strtolower($newemail);

        return $this;
    }

    /**
     * Set Newemail.
     *
     * @return string
     */
    public function getNewemail()
    {
        return $this->newemail;
    }

    /**
     * Set gender.
     *
     * @param string $gender
     *
     * @return User
     */
    public function setGender($gender)
    {
        $this->gender = $gender;

        return $this;
    }

    /**
     * Get gender.
     *
     * @return string
     */
    public function getGender()
    {
        return $this->gender;
    }

    public function setGivenName(?string $givenName): void
    {
        $this->givenName = $givenName;
    }

    public function getGivenName(): ?string
    {
        return $this->givenName;
    }

    public function setFamilyName(?string $familyName): void
    {
        $this->familyName = $familyName;
    }

    public function getFamilyName(): ?string
    {
        return $this->familyName;
    }

    public function setFullName(?string $fullName): void
    {
        $this->fullName = $fullName;
        $this->setFullnameminus($fullName);
    }

    public function getFullnameminus(): ?string
    {
        return $this->fullnameminus;
    }

    public function setFullnameminus(?string $fullnameminus): self
    {
        // Utilisation de iconv pour supprimer les accents
        $this->fullnameminus = iconv('UTF-8', 'ASCII//TRANSLIT', $fullnameminus);
        return $this;
    }

    public function getFullName(): ?string
    {
        return $this->fullName;
    }

    public function setPosition($position)
    {
        $this->position = $position;

        return $this;
    }

    public function getPosition()
    {
        return $this->position;
    }

    public function setBirthDate(?\DateTimeInterface $birthDate): void
    {
        $this->birthDate = $birthDate;
    }

    public function getBirthDate(): ?\DateTimeInterface
    {
        return $this->birthDate;
    }

    public function setJobTitle(?string $jobTitle): void
    {
        $this->jobTitle = $jobTitle;
    }

    public function getJobTitle(): ?string
    {
        return $this->jobTitle;
    }

    public function setDescription(?string $description): void
    {
        $this->description = $description;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setTelephone(?string $telephone): void
    {
        $this->telephone = $telephone;
    }

    public function getTelephone(): ?string
    {
        return $this->telephone;
    }

    /**
     * Set country.
     *
     * @param string $country
     *
     * @return User
     */
    public function setCountry($country)
    {
        $this->country = $country;

        return $this;
    }

    /**
     * Get country.
     *
     * @return string
     */
    public function getCountry()
    {
        return $this->country;
    }

    /**
     * Set tokenId.
     *
     * @param string $tokenId
     *
     * @return User
     */
    public function setTokenId($tokenId)
    {
        $this->token_id = $tokenId;

        return $this;
    }

    /**
     * Get tokenId.
     *
     * @return string
     */
    public function getTokenId()
    {
        return $this->token_id;
    }

    /**
     * Add messageSent.
     *
     * @param App\Entity\Message $messageSent
     *
     * @return User
     */
    public function addMessageSent(Message $messageSent)
    {
        $this->messageSent[] = $messageSent;

        return $this;
    }

    /**
     * Remove messageSent.
     *
     * @param App\Entity\Message $messageSent
     */
    public function removeMessageSent(Message $messageSent)
    {
        $this->messageSent->removeElement($messageSent);
    }

    /**
     * Get messageSent.
     *
     * @return \Doctrine\Common\Collections\Collection
     */
    public function getMessageSent()
    {
        return $this->messageSent;
    }

    /**
     * Add messageSentInstant.
     *
     * @param App\Entity\Message $messageSentInstant
     *
     * @return User
     */
    public function addMessageSentInstant(MessageInstant $messageSentInstant)
    {
        $this->messageSentInstant[] = $messageSentInstant;

        return $this;
    }

    /**
     * Remove messageSentInstant.
     *
     * @param App\Entity\Message $messageSentInstant
     */
    public function removeMessageSentIntsant(Message $messageSentInstant)
    {
        $this->messageSentInstant->removeElement($messageSentInstant);
    }

    /**
     * Get messageSentInstant.
     *
     * @return \Doctrine\Common\Collections\Collection
     */
    public function getMessageSentInstant()
    {
        return $this->messageSentInstant;
    }

    /**
     * Add messageReceived.
     *
     * @param App\Entity\Message $messageReceived
     *
     * @return User
     */
    public function addMessageReceived(Message $messageReceived)
    {
        $this->messageReceived[] = $messageReceived;

        return $this;
    }

    /**
     * Remove messageReceived.
     *
     * @param App\Entity\Message $messageReceived
     */
    public function removeMessageReceived(Message $messageReceived)
    {
        $this->messageReceived->removeElement($messageReceived);
    }

    /**
     * Get messageReceived.
     *
     * @return \Doctrine\Common\Collections\Collection
     */
    public function getMessageReceived()
    {
        return $this->messageReceived;
    }

    /**
     * Add filegeneric.
     *
     * @param App\Entity\Filegeneric $filegeneric
     *
     * @return User
     */
    public function addFilegeneric(Filegeneric $filegeneric)
    {
        $this->filegeneric[] = $filegeneric;

        return $this;
    }

    /**
     * Remove filegeneric.
     *
     * @param App\Entity\Filegeneric $filegeneric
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
     * Add quickanswer.
     *
     * @param App\Entity\Quickanswer $quickanswer
     *
     * @return User
     */
    public function addQuickanswer(Quickanswer $quickanswer)
    {
        $this->quickanswer[] = $quickanswer;

        return $this;
    }

    /**
     * Remove quickanswer.
     *
     * @param App\Entity\Quickanswer $quickanswer
     */
    public function removeQuickanswer(Quickanswer $quickanswer)
    {
        $this->quickanswer->removeElement($quickanswer);
    }

    /**
     * Get quickanswer.
     *
     * @return \Doctrine\Common\Collections\Collection
     */
    public function getQuickanswer()
    {
        return $this->quickanswer;
    }

    /**
     * Add contactMailFace.
     *
     * @param App\Entity\ContactMailFace $contactMailFace
     *
     * @return User
     */
    public function addContactMailFace(ContactMailFace $contactMailFace)
    {
        $this->contactMailFace[] = $contactMailFace;

        return $this;
    }

    /**
     * Remove contactMailFace.
     *
     * @param App\Entity\ContactMailFace $contactMailFace
     */
    public function removeContactMailFace(ContactMailFace $contactMailFace)
    {
        $this->contactMailFace->removeElement($contactMailFace);
    }

    /**
     * Get contactMailFace.
     *
     * @return \Doctrine\Common\Collections\Collection
     */
    public function getContactMailFace()
    {
        return $this->contactMailFace;
    }

    /**
     * Add contactMailFaceLinked.
     *
     * @param App\Entity\ContactMailFace $contactMailFaceLinked
     *
     * @return User
     */
    public function addContactMailFaceLinked(ContactMailFace $contactMailFaceLinked)
    {
        $this->contactMailFaceLinked[] = $contactMailFaceLinked;

        return $this;
    }

    /**
     * Remove contactMailFaceLinked.
     *
     * @param App\Entity\ContactMailFace $contactMailFaceLinked
     */
    public function removeContactMailFaceLinked(ContactMailFace $contactMailFaceLinked)
    {
        $this->contactMailFaceLinked->removeElement($contactMailFaceLinked);
    }

    /**
     * Get contactMailFaceLinked.
     *
     * @return \Doctrine\Common\Collections\Collection
     */
    public function getContactMailFaceLinked()
    {
        return $this->contactMailFaceLinked;
    }

    /**
     * Add cache.
     *
     * @param App\Entity\Cache $cache
     *
     * @return User
     */
    public function addCache(Cache $cache)
    {
        $this->cache[] = $cache;

        return $this;
    }

    /**
     * Remove cache.
     *
     * @param App\Entity\Cache $cache
     */
    public function removeCache(Cache $cache)
    {
        $this->cache->removeElement($cache);
    }

    /**
     * Get cache.
     *
     * @return \Doctrine\Common\Collections\Collection
     */
    public function getCache()
    {
        return $this->cache;
    }

    /**
     * Add configuration.
     *
     * @param App\Entity\Configuration $configuration
     *
     * @return User
     */
    public function addConfiguration(Configuration $configuration)
    {
        $this->configuration[] = $configuration;

        return $this;
    }

    /**
     * Remove configuration.
     *
     * @param App\Entity\Configuration $configuration
     */
    public function removeConfiguration(Configuration $configuration)
    {
        $this->configuration->removeElement($configuration);
    }

    /**
     * Get configuration.
     *
     * @return \Doctrine\Common\Collections\Collection
     */
    public function getConfiguration()
    {
        return $this->configuration;
    }

    /**
     * Add recall.
     *
     * @param App\Entity\Recall $recall
     *
     * @return User
     */
    public function addRecall(Recall $recall)
    {
        $this->recall[] = $recall;

        return $this;
    }

    /**
     * Remove recall.
     *
     * @param App\Entity\Recall $recall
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
     * Add subscription.
     *
     * @param App\Entity\Subscription $subscription
     *
     * @return User
     */
    public function addSubscription(Subscription $subscription)
    {
        $this->subscription[] = $subscription;

        return $this;
    }

    /**
     * Remove subscription.
     *
     * @param App\Entity\Subscription $subscription
     */
    public function removeSubscription(Subscription $subscription)
    {
        $this->subscription->removeElement($subscription);
    }

    /**
     * Get subscription.
     *
     * @return \Doctrine\Common\Collections\Collection
     */
    public function getSubscription()
    {
        return $this->subscription;
    }

    /**
     * Add copy.
     *
     * @param App\Entity\Copy $copy
     *
     * @return User
     */
    public function addCopy(Copy $copy)
    {
        $this->copy[] = $copy;

        return $this;
    }

    /**
     * Remove copy.
     *
     * @param App\Entity\Copy $copy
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
     * Add userProject.
     *
     * @param App\Entity\UserProject $userProject
     *
     * @return User
     */
    public function addUserProject(UserProject $userProject)
    {
        $this->userProject[] = $userProject;

        return $this;
    }

    /**
     * Remove userProject.
     *
     * @param App\Entity\UserProject $userProject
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
     * Add userTag.
     *
     * @param App\Entity\UserTag $userTag
     *
     * @return User
     */
    public function addUserTag(UserTag $userTag)
    {
        $this->userTag[] = $userTag;

        return $this;
    }

    /**
     * Remove userTag.
     *
     * @param App\Entity\UserTag $userTag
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

    //-----------user file
    /**
     * Add userFile.
     *
     * @param App\Entity\UserFile $userFile
     *
     * @return User
     */
    public function addUserFile(UserFile $userFile)
    {
        $this->userFile[] = $userFile;

        return $this;
    }

    /**
     * Remove userFile.
     *
     * @param App\Entity\UserFile $userFile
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
    
    //-----------end user file

    /**
     * Add userProjectHote.
     *
     * @param App\Entity\UserProject $userProjectHote
     *
     * @return User
     */
    public function addUserProjectHote(UserProject $userProjectHote)
    {
        $this->userProjectHote[] = $userProjectHote;

        return $this;
    }

    /**
     * Remove userProjectHote.
     *
     * @param App\Entity\UserProject $userProjectHote
     */
    public function removeUserProjectHote(UserProject $userProjectHote)
    {
        $this->userProjectHote->removeElement($userProjectHote);
    }

    /**
     * Get userProjectHote.
     *
     * @return \Doctrine\Common\Collections\Collection
     */
    public function getUserProjectHote()
    {
        return $this->userProjectHote;
    }

    /**
     * Set updatedAt.
     *
     * @param \DateTime $updatedAt
     *
     * @return User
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
     * @return User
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
     * @return mixed
     */
    public function getPasswordResetToken()
    {
        return $this->passwordResetToken;
    }

    /**
     * @param mixed $passwordResetToken
     */
    public function setPasswordResetToken($passwordResetToken)
    {
        $this->passwordResetToken = $passwordResetToken;
    }

    /**
     * @return mixed
     */
    public function getPasswordResetExpiresAt()
    {
        return $this->passwordResetExpiresAt;
    }

    /**
     * @param mixed $passwordResetExpiresAt
     */
    public function setPasswordResetExpiresAt($passwordResetExpiresAt)
    {
        $this->passwordResetExpiresAt = $passwordResetExpiresAt;
    }

    /**
     * @return mixed
     */
    public function getConfirmationRequestEmail()
    {
        return $this->confirmationRequestEmail;
    }

    /**
     * @param mixed $confirmationRequestEmail
     */
    public function setConfirmationRequestEmail($confirmationRequestEmail)
    {
        $this->confirmationRequestEmail = $confirmationRequestEmail;
    }

    /**
     * @return mixed
     */
    public function getConfirmationToken()
    {
        return $this->confirmationToken;
    }

    /**
     * @param mixed $confirmationToken
     */
    public function setConfirmationToken($confirmationToken)
    {
        $this->confirmationToken = $confirmationToken;
    }


    /**
     * @return mixed
     */
    public function getPushToken()
    {
        return $this->pushToken;
    }

    /**
     * @param mixed $pushToken
     */
    public function setPushToken($pushToken)
    {
        $this->pushToken = $pushToken;
    }


    /**
     * @return mixed
     */
    public function getPlatform()
    {
        return $this->platform;
    }

    /**
     * @param mixed $platform
     */
    public function setPlatform($platform)
    {
        $this->platform = $platform;
    }

    /**
     * @return mixed
     */
    public function getIsBanned()
    {
        return $this->isBanned;
    }

    /**
     * @param mixed $isBanned
     */
    public function setIsBanned($isBanned)
    {
        $this->isBanned = $isBanned;
    }

    /**
     * @return mixed
     */
    public function getIsEnabled()
    {
        return $this->isEnabled;
    }

    /**
     * @param mixed $isEnabled
     */
    public function setIsEnabled($isEnabled)
    {
        $this->isEnabled = $isEnabled;
    }

    /**
     * @return mixed
     */
    public function getBoardsCreator()
    {
        return $this->boardsCreator;
    }

    /**
     * @param mixed $boardsCreator
     */
    public function setBoardsCreator($boardsCreator): void
    {
        $this->boardsCreator = $boardsCreator;
    }

    /**
     * @return mixed
     */
    public function getActionsManager()
    {
        return $this->actionsManager;
    }

    /**
     * @param mixed $actionsManager
     */
    public function setActionsManager($actionsManager): void
    {
        $this->actionsManager = $actionsManager;
    }

    /**
     * @return mixed
     */
    public function getActionsResource()
    {
        return $this->actionsResource;
    }

    /**
     * @param mixed $actionsResource
     */
    public function setActionsResource($actionsResource): void
    {
        $this->actionsResource = $actionsResource;
    }

    /**
     * @return mixed
     */
    public function getActionsCreator()
    {
        return $this->actionsCreator;
    }

    /**
     * @param mixed $actionsCreator
     */
    public function setActionsCreator($actionsCreator): void
    {
        $this->actionsCreator = $actionsCreator;
    }

    /**
     * @return mixed
     */
    public function getTasksCreator()
    {
        return $this->tasksCreator;
    }

    /**
     * @param mixed $tasksCreator
     */
    public function setTasksCreator($tasksCreator): void
    {
        $this->tasksCreator = $tasksCreator;
    }

    /**
     * @return mixed
     */
    public function getUserCompanies()
    {
        return $this->userCompanies;
    }

    /**
     * @param mixed $userCompanies
     */
    public function setUserCompanies($userCompanies): void
    {
        $this->userCompanies = $userCompanies;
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
    public function getCompanies()
    {
        return $this->companies;
    }

    /**
     * @param mixed $companies
     */
    public function setCompanies($companies): void
    {
        $this->companies = $companies;
    }

    /**
     * @return mixed
     */
    public function getUserCompaniesHote()
    {
        return $this->userCompaniesHote;
    }

    /**
     * @param mixed $userCompaniesHote
     */
    public function setUserCompaniesHote($userCompaniesHote): void
    {
        $this->userCompaniesHote = $userCompaniesHote;
    }

    /**
     * Get the value of sound
     */ 
    public function getSound()
    {
        return $this->sound;
    }

    /**
     * Set the value of sound
     *
     * @return  self
     */ 
    public function setSound($sound)
    {
        $this->sound = $sound;

        return $this;
    }

    /**
     * Get the value of firstConnection
     */ 
    public function getFirstConnection()
    {
        return $this->firstConnection;
    }

    /**
     * Set the value of firstConnection
     *
     * @return  self
     */ 
    public function setFirstConnection($firstConnection)
    {
        $this->firstConnection = $firstConnection;

        return $this;
    }

    /**
     * Get the job title of the person (for example, Financial Manager)
     *
     * @return  string|null
     */ 
    public function getLangapp()
    {
        return $this->langapp;
    }

    /**
     * Set the job title of the person (for example, Financial Manager)
     *
     * @param  string|null  $langapp  the job title of the person (for example, Financial Manager)
     *
     * @return  self
     */ 
    public function setLangapp($langapp)
    {
        $this->langapp = $langapp;

        return $this;
    }

    /**
     * Get the job title of the person (for example, Financial Manager)
     *
     * @return  string|null
     */ 
    public function getLangmsg()
    {
        return $this->langmsg;
    }

    /**
     * Set the job title of the person (for example, Financial Manager)
     *
     * @param  string|null  $langmsg  the job title of the person (for example, Financial Manager)
     *
     * @return  self
     */ 
    public function setLangmsg($langmsg)
    {
        $this->langmsg = $langmsg;

        return $this;
    }

    /**
     * Get the value of translate
     */ 
    public function getTranslate()
    {
        return $this->translate;
    }

    /**
     * Set the value of translate
     *
     * @return  self
     */ 
    public function setTranslate($translate)
    {
        $this->translate = $translate;

        return $this;
    }

    /**
     * Get the value of userStorage
     */ 
    public function getUserStorage()
    {
        return $this->userStorage;
    }

    /**
     * Set the value of userStorage
     *
     * @return  self
     */ 
    public function setUserStorage($userStorage)
    {
        $this->userStorage = $userStorage;

        return $this;
    }

    
    public function getStripeCustomerId()
    {
        return $this->stripeCustomerId;
    }

    public function setStripeCustomerId($stripeCustomerId)
    {
        $this->stripeCustomerId = $stripeCustomerId;
    }

    public function getStripeSubscriptionItemId()
    {
        return $this->StripeSubscriptionItemId;
    }

    public function setStripeSubscriptionItemId($StripeSubscriptionItemId)
    {
        $this->StripeSubscriptionItemId = $StripeSubscriptionItemId;
    }
}
