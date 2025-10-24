<?php
use Behat\Behat\Context\Context;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\HttpKernel\Profiler\Profiler;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Process\Process;
use App\Entity\User;
use Behat\MinkExtension\Context\MinkContext;
use Behat\Behat\Hook\Scope\BeforeScenarioScope;
use Behat\Behat\Hook\Scope\AfterScenarioScope;
use Symfony\Component\Cache\Adapter\FilesystemAdapter;

/**
 * This context class contains the definitions of the steps used by the demo 
 * feature file. Learn how to get started with Behat and BDD on Behat's website.
 * 
 * @see http://behat.org/en/latest/quick_start.html
 */
class UserContext implements Context
{
    /**
     * @var KernelInterface
     */
    private $kernel;
    /**
     * @var Response|null
     */
    private $response;
     /**
     * @var EntityManagerInterface
     */
    protected $em;


    protected $jwtManager;


    public function __construct(KernelInterface $kernel, EntityManagerInterface $em)
    {
        $this->kernel       = $kernel;
        $this->em           = $em;
    }

    /**
     * @Then the user with email :email should be activated
     */
    public function theUserWithEmailShouldBeActivated($email)
    {
        $qb = $this->em->createQueryBuilder();
        $query = $qb->update('App:User', 'u')
                ->set('u.isEnabled', 'true')
                ->where('u.email = :email')
                ->setParameters([
                    'email' => $email,
                ])
                ->getQuery();
            $query->execute();
            $this->em->flush();
    }



   

    /**
     * Add a key/value in the cacheStorage
     *
     * @param String $key
     * @param String $value
     */
    private function addVariable($key, $value){
        $cache = new FilesystemAdapter();
        $params    = $cache->getItem('behat.params');
        $copyparam = $params->get();
        $copyparam[':'.$key] = $value;
        $params->set($copyparam);
        $cache->save($params);
    }



    /**
     * @BeforeSuite
     */
    public static function truncateDatabase()
    {
        $cache = new FilesystemAdapter();
        $cache->deleteItem('behat.params');
        exec("bin/console doctrine:fixtures:load --no-interaction");
    }




}