<?php

namespace App\Entity;

use App\Repository\ConfigurationRepository;
use Doctrine\ORM\Mapping as ORM;
use App\Annotation\UserAware;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use ApiPlatform\Core\Annotation\ApiProperty;
use Symfony\Component\Validator\Constraints as Assert;
use ApiPlatform\Core\Annotation\ApiFilter;
use App\Filter\SupportUnderscoreSearchFilter;
use ApiPlatform\Core\Bridge\Doctrine\Orm\Filter\OrderFilter;

/**
 * @ApiFilter(SupportUnderscoreSearchFilter::class, properties={"user": "exact", "propertyID": "ipartial", "value": "exact"})
 * @ApiFilter(OrderFilter::class, properties={"value", "propertyID", "user.fullName", "dateCreated", "dateModified"}, arguments={"orderParameterName"="order"})
 * @ORM\Entity(repositoryClass="App\Repository\ConfigurationRepository")
 * @UserAware(userFieldName="user_id")
 * @UniqueEntity(fields = {"user", "propertyID"}, message="configuration.post.exist")
 */
class Configuration
{
    const NOTIF_NOT_DISTURB = 'NOTIF_NOT_DISTURB';
    const NOTIF_ACTOR_ANSWER = 'NOTIF_ACTOR_ANSWER';
    const NOTIF_ACTOR_QUESTION = 'NOTIF_ACTOR_QUESTION';
    const NOTIF_ACTOR_COMMENT = 'NOTIF_ACTOR_COMMENT';
    const NOTIF_COPY_ANSWER = 'NOTIF_COPY_ANSWER';
    const NOTIF_COPY_QUESTION = 'NOTIF_COPY_QUESTION';
    const NOTIF_COPY_COMMENT = 'NOTIF_COPY_COMMENT';
    const NOTIF_PROJECT_INVITED = 'NOTIF_PROJECT_INVITED';

    const NOTIF_PROJECT_ALERT = 'NOTIF_PROJECT_ALERT';

    const MAIL_NOT_DISTURB = 'MAIL_NOT_DISTURB';
    const MAIL_ACTOR_ANSWER = 'MAIL_ACTOR_ANSWER';
    const MAIL_ACTOR_QUESTION = 'MAIL_ACTOR_QUESTION';
    const MAIL_ACTOR_COMMENT = 'MAIL_ACTOR_COMMENT';
    const MAIL_COPY_ANSWER = 'MAIL_COPY_ANSWER';
    const MAIL_COPY_QUESTION = 'MAIL_COPY_QUESTION';
    const MAIL_COPY_COMMENT = 'MAIL_COPY_COMMENT';
    const MAIL_PROJECT_INVITED = 'MAIL_PROJECT_INVITED';


    const NOTIF_COPY_ENABLE   = 'NOTIF_COPY_ENABLE';
    const MAIL_COPY_ENABLE    = 'MAIL_COPY_ENABLE';
    const APP_COPY_ENABLE     = 'APP_COPY_ENABLE';

    const PREFERRED_LANGUAGE = 'PREFERRED_LANGUAGE';

    // start notif

    const NOTIF_ALL_ENABLE   = 'NOTIF_ALL_ENABLE';

    const NOTIF_INV_EMAIL   = 'NOTIF_INV_EMAIL';
    const NOTIF_INV_PUSH   = 'NOTIF_INV_PUSH';
    const NOTIF_INV_SON   = 'NOTIF_INV_SON';

    const NOTIF_INSTANT_EMAIL   = 'NOTIF_INSTANT_EMAIL';
    const NOTIF_INSTANT_PUSH   = 'NOTIF_INSTANT_PUSH';
    const NOTIF_INSTANT_SON   = 'NOTIF_INSTANT_SON';

    const NOTIF_STRUCT_REC_EMAIL   = 'NOTIF_STRUCT_REC_EMAIL';
    const NOTIF_STRUCT_REC_PUSH   = 'NOTIF_STRUCT_REC_PUSH';
    const NOTIF_STRUCT_REC_SON   = 'NOTIF_STRUCT_REC_SON';

    const NOTIF_STRUCT_COPY_EMAIL   = 'NOTIF_STRUCT_COPY_EMAIL';
    const NOTIF_STRUCT_COPY_PUSH   = 'NOTIF_STRUCT_COPY_PUSH';
    const NOTIF_STRUCT_COPY_SON   = 'NOTIF_STRUCT_COPY_SON';

    const NOTIF_STRUCT_COM_EMAIL   = 'NOTIF_STRUCT_COM_EMAIL';
    const NOTIF_STRUCT_COM_PUSH   = 'NOTIF_STRUCT_COM_PUSH';
    const NOTIF_STRUCT_COM_SON   = 'NOTIF_STRUCT_COM_SON';

    // end notif

    /**
     * @ORM\Column(type="guid")
     * @ORM\Id
     * @ORM\GeneratedValue(strategy="UUID")
     * @Groups({"configurationRead", "configurationMiniRead"})
     */
    private $id;

    /**
     * @var string|null A commonly used identifier for the characteristic represented by the property, e.g. a manufacturer or a standard code for a property. propertyID can be (1) a prefixed string, mainly meant to be used with standards for product properties; (2) a site-specific, non-prefixed string (e.g. the primary key of the property or the vendor-specific id of the property), or (3) a URL indicating the type of the property, either pointing to an external vocabulary, or a Web resource that describes the property (e.g. a glossary entry). Standards bodies should promote a standard prefix for the identifiers of properties from their standards.
     *
     * @ORM\Column(type="string", length=255, nullable=false)
     * @Assert\Choice(callback="getAvailableTypes")
     * @Groups({"configurationRead", "configurationMiniRead", "configurationWrite", "configurationUpdate"})
     * @ApiProperty(
     *     iri="http://schema.org/propertyID",
     *     attributes={
     *          "swagger_context"={
     *              "type"="string",
     *              "enum"={"NOTIF_RECEIVED_ANSWER", "NOTIF_COMMENTED_MESSAGE", "NOTIF_COPY_ANSWER", "NOTIF_COPY_QUESTION", "NOTIF_INVITED_PROJECT", "NOTIF_RECEIVED_QUESTION"},
     *              "example"="NOTIF_RECEIVED_ANSWER"
     *           }
     *     }
     * )
     */
    private $propertyID;

    /**
     * @var float|null The value of the quantitative value or property value node.\\n\\n\* For \[\[QuantitativeValue\]\] and \[\[MonetaryAmount\]\], the recommended type for values is 'Number'.\\n\* For \[\[PropertyValue\]\], it can be 'Text;', 'Number', 'Boolean', or 'StructuredValue'.
     *
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"configurationRead", "configurationMiniRead", "configurationWrite", "configurationUpdate"})
     * @ApiProperty(iri="http://schema.org/value")
     */
    private $value;

    /**
     * @var \DateTimeInterface|null the date on which the CreativeWork was most recently modified or when the item's entry was modified within a DataFeed
     *
     * @ORM\Column(type="date", nullable=true)
     * @ApiProperty(iri="http://schema.org/dateModified")
     * @Groups({"configurationRead", "configurationMiniRead"})
     * @Assert\Date
     */
    private $dateModified;

    /**
     * @var \DateTimeInterface|null the date on which the CreativeWork was created or the item was added to a DataFeed
     *
     * @ORM\Column(type="date", nullable=false)
     * @ApiProperty(iri="http://schema.org/dateCreated")
     * @Groups({"configurationRead", "configurationMiniRead"})
     * @Assert\Date
     */
    private $dateCreated;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\User", inversedBy="configuration")
     * @ORM\JoinColumn(name="user_id", referencedColumnName="id")
     * @Groups({"configurationRead", "configurationAdminMiniRead", "configurationAdminWrite", "configurationAdminUpdate"})
     */
    private $user;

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
    }

    /**
     * Get array of available types.
     *
     * @return array
     */
    public static function getAvailableTypes()
    {
        return [
            self::NOTIF_NOT_DISTURB,
            self::NOTIF_ACTOR_ANSWER,
            self::NOTIF_ACTOR_QUESTION,
            self::NOTIF_ACTOR_COMMENT,
            self::NOTIF_COPY_ANSWER,
            self::NOTIF_COPY_QUESTION,
            self::NOTIF_COPY_COMMENT,
            self::NOTIF_PROJECT_INVITED,
            self::NOTIF_PROJECT_ALERT,
            self::MAIL_NOT_DISTURB,
            self::MAIL_ACTOR_ANSWER,
            self::MAIL_ACTOR_QUESTION,
            self::MAIL_ACTOR_COMMENT,
            self::MAIL_COPY_ANSWER,
            self::MAIL_COPY_QUESTION,
            self::MAIL_COPY_COMMENT,
            self::MAIL_PROJECT_INVITED,
            self::PREFERRED_LANGUAGE,
            self::MAIL_COPY_ENABLE,
            self::NOTIF_COPY_ENABLE,
            self::APP_COPY_ENABLE, // rajoutés récemment
            self::NOTIF_ALL_ENABLE,
            self::NOTIF_INV_EMAIL,
            self::NOTIF_INV_PUSH,
            self::NOTIF_INV_SON,
            self::NOTIF_INSTANT_EMAIL,
            self::NOTIF_INSTANT_PUSH,
            self::NOTIF_INSTANT_SON,
            self::NOTIF_STRUCT_REC_EMAIL,
            self::NOTIF_STRUCT_REC_PUSH,
            self::NOTIF_STRUCT_REC_SON,
            self::NOTIF_STRUCT_COPY_EMAIL,
            self::NOTIF_STRUCT_COPY_PUSH,
            self::NOTIF_STRUCT_COPY_SON,
            self::NOTIF_STRUCT_COM_EMAIL,
            self::NOTIF_STRUCT_COM_PUSH,
            self::NOTIF_STRUCT_COM_SON,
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
     * Set propertyID.
     *
     * @param string $propertyID
     *
     * @return Configuration
     */
    public function setPropertyID($propertyID)
    {
        $this->propertyID = $propertyID;

        return $this;
    }

    /**
     * Get propertyID.
     *
     * @return string
     */
    public function getPropertyID()
    {
        return $this->propertyID;
    }

    /**
     * Set value.
     *
     * @param string $value
     *
     * @return Configuration
     */
    public function setValue($value)
    {
        $this->value = $value;

        return $this;
    }

    /**
     * Get value.
     *
     * @return string
     */
    public function getValue()
    {
        return $this->value;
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
     * Set user.
     *
     * @param \App\Entity\User $user
     *
     * @return Configuration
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
     * Get userProject.
     *
     * @param \App\Entity\User $user
     *
     * @return \Doctrine\Common\Collections\Collection
     */
    public function getConfigurationByType($type)
    {
        return $this->getUserProject()->matching(
            ConfigurationRepository::getConfigurationByType($type)
        );
    }

}
