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
 * @ApiFilter(SupportUnderscoreSearchFilter::class, properties={"user": "exact", "company": "exact"})
 * @ApiFilter(OrderFilter::class, properties={"dateCreated", "dateModified"}, arguments={"orderParameterName"="order"})
 * @ORM\Entity(repositoryClass="App\Repository\UserCompanyRepository")
 * @UniqueEntity(fields={"user", "email"}, ignoreNull=false, message="It looks like your already have an account!")
 * @Assert\Expression(
 *     "this.getUser() != '' || this.getEmail() != ''",
 *     message="userProject.post.logic_user_or_email"
 * )
 * @ORM\EntityListeners({"App\EntityListener\UserCompanyListener"})
 */
class UserCompany
{
    /**
     * @ORM\Column(type="guid")
     * @ORM\Id
     * @ORM\GeneratedValue(strategy="UUID")
     * @Groups({"userCompanyRead", "userCompanyMiniRead"})
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=100, nullable=true)
     * @Groups({"userCompanyRead", "userCompanyMiniRead", "userCompanyWrite", "userCompanyUpdate"})
     * @Assert\Email(
     *     message = "The email '{{ value }}' is not a valid email.",
     *     checkMX = true
     * )
     */
    private $email;

    /**
     * @ORM\Column(type="boolean", nullable=true)
     * @Groups({"userCompanyRead", "userCompanyMiniRead", "userCompanyWrite", "userCompanyUpdate"})
     */
    private $isProject;

    /**
     * @ORM\Column(type="boolean", nullable=true)
     * @Groups({"userCompanyRead", "userCompanyMiniRead", "userCompanyWrite", "userCompanyUpdate"})
     */
    private $isAdmin;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"userCompanyRead", "userCompanyMiniRead", "userCompanyUpdate"})
     */
    private $dateModified;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     * @Groups({"userCompanyRead", "userCompanyMiniRead", "userCompanyUpdate"})
     */
    private $dateCreated;

    /**
     * @ORM\JoinColumn(name="user_id", referencedColumnName="id", unique=true, nullable=true)
     * @ORM\ManyToOne(targetEntity="App\Entity\User", inversedBy="userCompanies")
     * @Assert\NotBlank(groups={"userCompanyWrite"})
     * @Groups({"userCompanyRead", "userCompanyMiniRead", "userCompanyWrite"})
     */
    private $user;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Company", inversedBy="userCompanies")
     * @ORM\JoinColumn(name="company_id", referencedColumnName="id", nullable=false, onDelete="CASCADE")
     * @Groups({"userCompanyRead", "userCompanyWrite"})
     */
    private $company;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\User", inversedBy="userCompaniesHote")
     * @ORM\JoinColumn(name="user_hote", referencedColumnName="id")
     * @Groups({"userCompanyRead", "userCompanyMiniRead", "userCompanyWrite"})
     */
    private $userHote;

    /**
     * Constructor.
     */
    public function __construct()
    {
        $this->dateCreated = new \DateTime('now');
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
    public function getEmail()
    {
        return $this->email;
    }

    /**
     * @param mixed $email
     */
    public function setEmail($email): void
    {
        $this->email = $email;
    }

    /**
     * @return mixed
     */
    public function getIsProject()
    {
        return $this->isProject;
    }

    /**
     * @param mixed $isProject
     */
    public function setIsProject($isProject): void
    {
        $this->isProject = $isProject;
    }

    /**
     * @return mixed
     */
    public function getIsAdmin()
    {
        return $this->isAdmin;
    }

    /**
     * @param mixed $isAdmin
     */
    public function setIsAdmin($isAdmin): void
    {
        $this->isAdmin = $isAdmin;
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
    public function getUser()
    {
        return $this->user;
    }

    /**
     * @param mixed $user
     */
    public function setUser($user): void
    {
        $this->user = $user;
    }

    /**
     * @return mixed
     */
    public function getCompany()
    {
        return $this->company;
    }

    /**
     * @param mixed $company
     */
    public function setCompany($company): void
    {
        $this->company = $company;
    }

    /**
     * @return mixed
     */
    public function getUserHote()
    {
        return $this->userHote;
    }

    /**
     * @param mixed $userHote
     */
    public function setUserHote($userHote): void
    {
        $this->userHote = $userHote;
    }

}
