<?php
use Behat\Gherkin\Node\PyStringNode;
use Behatch\Context\RestContext as BaseRestContext;
use Symfony\Component\Cache\Adapter\FilesystemAdapter;
use Doctrine\ORM\EntityManagerInterface;
use Behatch\HttpCall\Request;
use GuzzleHttp\ClientInterface;
use Symfony\Component\HttpKernel\KernelInterface;
use GuzzleHttp\Post\PostFile;
use Behat\Gherkin\Node\TableNode;
use PHPUnit\Framework\Assert as Assertions;
use App\Tests\ApiClient;
use Symfony\Component\Dotenv\Dotenv;

class RestContext extends BaseRestContext
{

    private   $cache;
    protected $em;
    protected $clientGuzzle;
    private   $responseGuzzle;
    private   $dummyDataPath;
    private   $token;
    protected $kernel;


    public function __construct(KernelInterface $kernel, Request $request, EntityManagerInterface $em, ClientInterface $client, $dummyDataPath = null)
    {
        $this->kernel = $kernel;
        $this->em               = $em;
        $this->clientGuzzle     = $client;
        $this->dummyDataPath    = dirname(__FILE__)."/../dummyMedias/";
        parent::__construct($request);
        $dotenv = new Dotenv();
        $dotenv->load(__DIR__.'/../../.env');
    }

    public function iSendARequestTo($method, $url, PyStringNode $body = null, $files = [])
    {

        $url     = $this->prepareUrl($url);

        if($body != null) 
        $body = $this->replacePyStringArgumentTokens($body);

        // if($url == "/api/copies"){
        //     throw new \Exception(
        //         sprintf("The node '%s' is not defined in the json response",  $body->getRaw())
        //     );
        // }

        $response = $this->request->send(
            $method,
            $this->locatePath($url),
            [],
            $files,
            $body !== null ? $body->getRaw() : null
        );

        return $response;
    }


    /**
     * Checks, that given JSON node is equal to given value
     *
     * @Then the JSON node :node should be saved in :variable
     */
    public function theJsonNodeShouldBeSavedIn($node, $variable)
    {

        $json = json_decode($this->request->getContent());
        
        if(!isset($json->$node)){
            throw new \Exception(
                sprintf("The node '%s' is not defined in the json response",  var_dump($this->node))
            );
        }
        $this->addVariable($variable,  $json->$node);
    }


    /**
     * Checks, that given JSON node is equal to given value
     *
     * @Then the Guzzle JSON node :node should be saved in :variable
     */
    public function theGuzzleJsonNodeShouldBeSavedIn($node, $variable)
    {

        $json = json_decode($this->responseGuzzle->getBody());

        if(!isset($json->$node)){
            throw new \Exception(
                sprintf("The node '%s' is not defined in the json response",  var_dump($this->node))
            );
        }
        $this->addVariable($variable,  $json->$node);
    }



    /**
     * Checks, that given JSON node is equal to given value
     *
     * @Then the Guzzle JSON node parent :nodeParent :number :nodeChild should be saved in :variable
     */
    public function theGuzzleJsonNodeParentShouldBeSavedIn($nodeParent, $number, $nodeChild, $variable)
    {

        $json = json_decode($this->responseGuzzle->getBody());

        if(!isset($json->$nodeParent[$number]->$nodeChild)){
            throw new \Exception(
                sprintf("The node '%s' is not defined in the json response",  var_dump($this->node))
            );
        }
        $this->addVariable($variable,  $json->$nodeParent[$number]->$nodeChild);
    }


     /**
     * Replaces tokens in PyString with row values.
     *
     * @param PyStringNode $argument
     *
     * @return PyStringNode
     */
    private function replacePyStringArgumentTokens(PyStringNode $argument)
    {
        $strings = $argument->getStrings();
        foreach ($strings as $line => $string) {
                $strings[$line] = $this->prepareUrl($strings[$line]);
        }
        return new PyStringNode($strings, $argument->getLine());
    }


    /**
     * Replaces param in url with values.
     *
     * @param String $url
     * @return String
     */
    private function prepareUrl($url){
        if($url == NULL) return $url;
        return strtr($url, $this->getVariable());
    }

    /**
     * get array of variable from the cacheStorage
     */
    private function getVariable(){
        if($this->cache == NULL){
            $this->cache = new FilesystemAdapter();
        }
        $params = $this->cache->getItem('behat.params');
        if (!$params->isHit()){
            return [];
        }
        return $params->get();
    }


    /**
     * Add a key/value in the cacheStorage
     *
     * @param String $key
     * @param String $value
     */
    private function addVariable($key, $value){
        $params    = $this->cache->getItem('behat.params');
        $copyparam = $params->get();
        $copyparam[':'.$key] = $value;
        $params->set($copyparam);
        $this->cache->save($params);
    }


    /**
     * @Then the token of user :email should be saved in :param
     */
    public function theTokenOfUserShouldBeSavedIn($email, $param)
    {
        $user = $this->em->getRepository("App:User")->findOneByEmail($email);
        if(null !== $user->getPasswordResetToken()){
            $this->addVariable($param, $user->getPasswordResetToken());
        }
    }


    /**
     * @Then on entity :entity the field :fieldselect where :field eq :value should be saved in :param
     */
    public function fetchTheFieldThenSaveIt($entity, $fieldselect, $field, $value, $param)
    {
        $selectmethod = "findOneBy".$field;
        $getmethod    = "get".$fieldselect;
        $user = $this->em->getRepository("App:".$entity)->{$selectmethod}($value);

        if(null !== $user->{$getmethod}()){
            $this->addVariable($param, $user->{$getmethod}());
        }
    }


    /**
     * Authenticate and obtain JWT token
     *
     * @param string $username
     * @param string $password
     *
     * @Given /^I am authenticated as a REST user: "([^"]*)" with password: "([^"]*)"$/
     */
    public function iAmSuccessfullyAuthenticatedAsRestUserWithPassword($username, $password)
    {
        $method = 'POST';
        $url    = '/api/pub/login';
        $data   = ['email' => $username, 'plainPassword' => $password];

        $headers                 = [];
        $headers['CONTENT_TYPE'] = 'application/json';
        $client   = new ApiClient($this->kernel);
        $response = $client->request(
                        $method,
                        $url,
                        [],
                        [],
                        $headers,
                        $data ? json_encode($data) : null
                    );

        $code     = 200;
        $expected = (int)$code;
        $actual   = (int)$response->getStatusCode();
        Assertions::assertSame($expected, $actual);

        $responseBody = json_decode($response->getContent(), true);
        $token        = $responseBody['token'];
        $this->iAddHeaderEqualTo('Authorization', "Bearer ".$token);
        $this->token  = $token;
    }

     /**
     * @When /^(?:I )?send a multipart "([A-Z]+)" request to "([^"]+)" with form data:$/
     * @param           $method
     * @param           $url
     * @param TableNode $post
     *
     * @throws \GuzzleHttp\Exception\GuzzleException
     * @throws \DomainException
     */
    public function iSendAMultipartRequestToWithFormData($method, $url, TableNode $post)
    {
        $url      = $this->prepareUrl($url);
        $fileData = $post->getColumnsHash()[0];
        $output   = [];
       
        foreach ($fileData as $key => $value) {
            if(strpos($key,"[file]") > 0 || $key == "imageFile"){
                $filePath = $this->dummyDataPath . $value;
                $output[] = [
                  'name'     => $key,
                  'contents' => fopen( $filePath, 'r' )
                ];
            }else{
                $output [] = [
                 'name'     => $key,
                 'contents' => $this->prepareUrl($value)
                ];
            }
            
        }

        $apiUrl = isset($_ENV['API_URL']) ? $_ENV['API_URL'] : "http://api";

        $response = $this->clientGuzzle->request( $method, $apiUrl.$url, [
                        'headers' => [
                           'Authorization' => 'Bearer '.$this->token
                        ],
                        'multipart' => $output
                        ] 
                    );
        $this->responseGuzzle = $response;
    }
    
}