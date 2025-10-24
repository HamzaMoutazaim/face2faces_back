<?php

namespace App\EventSubscriber;

use App\Event\UserForgotPasswordEvent;
use App\Event\UserPasswordChangeEvent;
use App\Event\UserActivatedEvent;
use App\Event\UserSignupEvent;
use App\Event\UserAddedCompanyEvent;
use App\Event\CompanyCreatedEvent;
use App\Entity\User;
use App\Entity\UserStorages;
use App\Entity\CompanyStorage;
use App\Services\AppHelper;
use App\Exception\JWTExpiredTokenException;
use App\Exception\UserNotFoundException;
use App\Exception\UserAlreadyActivatedException;
use App\Exception\ResetPasswordAlreadyAskedException;
use App\Exception\RenewConfirmationAlreadyAskedException;
use ApiPlatform\Core\EventListener\EventPriorities;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\GetResponseForControllerResultEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Security\Core\Encoder\UserPasswordEncoderInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\DependencyInjection\ContainerInterface;
use App\Exception\PasswordNotValidException;
use App\Exception\OldAndNewPasswordSameException;
use Lexik\Bundle\JWTAuthenticationBundle\Events;
use Lexik\Bundle\JWTAuthenticationBundle\Event\AuthenticationSuccessEvent;
use App\Exception\UserNotActivatedException;
use App\Exception\UserBannedException;
use App\Services\UserService;
use Symfony\Component\HttpKernel\Event\GetResponseEvent;
use Symfony\Contracts\Translation\TranslatorInterface;



final class UserSubscriber implements EventSubscriberInterface
{
    private $em;
    private $dispatcher;
    private $apphelpers;
    private $passwordEncoder;
    private $container;
    private $userService;
    private $translator;

    public function __construct(EntityManagerInterface $em,
                                EventDispatcherInterface $dispatcher,
                                AppHelper $apphelpers,
                                UserPasswordEncoderInterface $passwordEncoder,
                                ContainerInterface $container,
                                UserService $userService,
                                TranslatorInterface $translator)
    {
        $this->em = $em;
        $this->dispatcher = $dispatcher;
        $this->apphelpers = $apphelpers;
        $this->passwordEncoder = $passwordEncoder;
        $this->container = $container;
        $this->userService = $userService;
        $this->translator = $translator;
    }

    public static function getSubscribedEvents()
    {
        return [
            KernelEvents::VIEW => [
                ['onForgotPasswordRequest',         EventPriorities::POST_VALIDATE],
                ['onResetPasswordConfirmation',     EventPriorities::POST_VALIDATE],
                ['onUserConfirmation',              EventPriorities::POST_VALIDATE],
                ['onRenewUserConfirmation',         EventPriorities::POST_VALIDATE],
                ['onRegistrationUser',              EventPriorities::PRE_WRITE],
                ['onRegistrationUserConfirmation',  EventPriorities::POST_WRITE],
                ['onUserUpdate',                    EventPriorities::PRE_WRITE],
                ['afterUserUpdateChangeMail',       EventPriorities::POST_WRITE],
            ],
            KernelEvents::REQUEST => ['getMyOwnContact', EventPriorities::PRE_READ],
            Events::AUTHENTICATION_SUCCESS => 'onAuthenticationSuccessResponse',
        ];
    }

    public function onForgotPasswordRequest(GetResponseForControllerResultEvent $event)
    {
        $request = $event->getRequest();

        if ('api_forgot_password_requests_post_collection' !== $request->attributes->get('_route')) {
            return;
        }

        $forgotPasswordRequest = $event->getControllerResult();
        $user = $this->em->getRepository('App:User')->findOneByEmail($forgotPasswordRequest->email);
        if ($user) {
            if (null != $user->getPasswordResetExpiresAt()) {
                $datelastreset = $this->apphelpers->retrieveMinuteToDate(
                                        $user->getPasswordResetExpiresAt(),
                                        $this->container->getParameter('app_pwd_reset_confirmation_ttl')
                                    );
                $dateresetreinit = $this->apphelpers->addMinuteToDate(
                                        $datelastreset,
                                        $this->container->getParameter('app_pwd_reset_renew_ask_ttl')
                                   );
                if ($this->apphelpers->isDateSup($dateresetreinit, 'now')) {
                    throw new ResetPasswordAlreadyAskedException(sprintf($this->translator->trans('user.resetpwd.already_requested', array(), 'validators')));
                }
            }

            $six_digit_random_number = random_int(100000, 999999);
            $user->setPasswordResetToken($six_digit_random_number);
            $user->setPasswordResetExpiresAt(new \DateTime('+ '.$this->container->getParameter('app_pwd_reset_confirmation_ttl').' minutes'));
            $this->em->flush();
            $this->dispatcher->dispatch(UserForgotPasswordEvent::NAME, new UserForgotPasswordEvent($user));
        } else throw new UserBannedException(sprintf('The user account does not exist, it is not registered.'));

        $event->setResponse(new JsonResponse(null, Response::HTTP_NO_CONTENT));
    }

    public function onResetPasswordConfirmation(GetResponseForControllerResultEvent $event)
    {
        $request = $event->getRequest();
        if ('api_reset_password_confirmations_post_collection' !== $request->attributes->get('_route')) {
            return;
        }
        $data = $event->getControllerResult();
        $user = $this->em->getRepository('App:User')->findOneByPasswordResetToken($data->passwordResetToken);

        if ($user) {
            if ($this->apphelpers->isDateInf($user->getPasswordResetExpiresAt(), 'now')) {
                throw new JWTExpiredTokenException(sprintf($this->translator->trans('user.resetpwd.token_expired', array(), 'validators')));
            }

            $password = $this->passwordEncoder->encodePassword($user, $data->plainPassword);
            $user->setPassword($password);
            $user->setPasswordResetToken(null);
            $user->setPasswordResetExpiresAt(null);
            $this->em->flush();
            $this->dispatcher->dispatch(UserPasswordChangeEvent::NAME, new UserPasswordChangeEvent($user));
        } else {
            throw new UserNotFoundException(sprintf($this->translator->trans('user.confirmation.user_token_not_found', array(), 'validators')));
        }
        $event->setResponse(new JsonResponse(null, Response::HTTP_NO_CONTENT));
    }

    public function onUserConfirmation(GetResponseForControllerResultEvent $event)
    {
        $request = $event->getRequest();
        if ('api_user_confirmations_post_collection' !== $request->attributes->get('_route')) {
            return;
        }

        $data = $event->getControllerResult();
        $user = $this->em->getRepository('App:User')->findOneByConfirmationToken($data->confirmationToken);
        if ($user) {
            if ($user->getIsEnabled()) {
                throw new UserAlreadyActivatedException(sprintf($this->translator->trans('user.confirmation.user_already_activated', array(), 'validators')));
            }

            $user->setIsEnabled(true);
            $this->em->flush();
            $this->dispatcher->dispatch(UserActivatedEvent::NAME, new UserActivatedEvent($user));
        } else {
            throw new UserNotFoundException(sprintf($this->translator->trans('user.confirmation.user_token_not_found', array(), 'validators')));
        }
        $event->setResponse(new JsonResponse(null, Response::HTTP_NO_CONTENT));
    }

    public function onRenewUserConfirmation(GetResponseForControllerResultEvent $event)
    {
        $request = $event->getRequest();
        if ('api_renew_user_confirmations_post_collection' !== $request->attributes->get('_route')) {
            return;
        }

        $data = $event->getControllerResult();
        $user = $this->em->getRepository('App:User')->findOneByEmail($data->email);
        if ($user) {
            if ($user->getIsEnabled()) {
                throw new UserAlreadyActivatedException(sprintf($this->translator->trans('user.activation.already_activated', array(), 'validators')));
            }

            if (null != $user->getConfirmationRequestEmail()) {
                $dateresetreinit = $this->apphelpers->addMinuteToDate(
                                            $user->getConfirmationRequestEmail(),
                                            $this->container->getParameter('app_confirmation_request_ttl')
                                       );

                if ($this->apphelpers->isDateSup($dateresetreinit, 'now')) {
                    throw new RenewConfirmationAlreadyAskedException($this->translator->trans('user.resetpwd.already_requested_pwd', array(), 'validators'));
                }
            }

            $user->setConfirmationRequestEmail(new \DateTime('now'));
            $this->em->flush();

            $this->dispatcher->dispatch(UserSignupEvent::NAME, new UserSignupEvent($user));
        } else {
            throw new UserNotFoundException(sprintf($this->translator->trans('user.email.user_email_not_found', array(), 'validators')));
        }
        $event->setResponse(new JsonResponse(null, Response::HTTP_NO_CONTENT));
    }

    public function onRegistrationUser(GetResponseForControllerResultEvent $event)
    {
        $user = $event->getControllerResult();
        $request = $event->getRequest();
        if (
            'api_users_post_collection' !== $request->attributes->get('_route') &&
            'api_users_register_collection' !== $request->attributes->get('_route')
        ) {
            return;
        }
        if ($user->getCompany() !== NULL){
            $count_user = $this->em->getRepository('App:User')->countBy(["company"=>$user->getCompany()]);
            if ($count_user == 0){
                $currentDate = new \DateTime();
                $user->getCompany()->setSubscriptionEndDate($currentDate->modify('+1 month'));
                $user->getCompany()->setSubscriptionPack('free');
                $roles = $user->getRoles();
                $roles[] = "ROLE_MANAGER";
                $user->setRoles($roles);
                $companyStorage = $this->em->getRepository('App:CompanyStorage')->findOneBy(['company' => $user->getCompany()]);
                if (!$companyStorage) {
                    // Créer un enregistrement UserStorage avec 3Go par défaut (3Go = 3 * 1024 * 1024 * 1024 octets)
                    $companyStorage = new CompanyStorage();
                    $companyStorage->setCompany($user->getCompany());
                    $companyStorage->setStorageUsed(0);
                    $companyStorage->setStorageFree(5 * 1024 * 1024 * 1024); // 3 Go de stockage par défaut
                    $companyStorage->setTotalStorage(5 * 1024 * 1024 * 1024); // 3 Go de stockage total
                    $companyStorage->setDateCreated(new \DateTime());
                    $companyStorage->setDateModified(new \DateTime());
                    // Persister l'objet UserStorage dans la base de données
                    $this->em->persist($companyStorage);
                    $this->em->flush();
                    
                }
            }
            /*
            if ($count_user == 0){
                throw new PasswordNotValidException("Vous n'avez pas le droit");
            }
            $roles = $user->getRoles();
            $roles[] = "ROLE_MANAGER";
            $user->setRoles($roles);
            */
        }
        $this->userService->setCompanyUser($user);
        /*
        if ($user->getCompany() === NULL) {
            throw new PasswordNotValidException("Vous n'avez pas d'invitation");
        }*/
        $password = $this->passwordEncoder->encodePassword($user, $user->getPlainPassword());
        $posInfo = $this->userService->fetchPosUser($user->getGivenName(), $user->getFamilyName(), $user->getEmail());
        $fullname = $user->getGivenName().' '.$user->getFamilyName();

        $fullnamemin = strtolower($user->getGivenName() . ' ' . $user->getFamilyName());

        $user->setFullName($fullname);
        $user->setFullnameminus($fullnamemin);
        $user->setPosition($posInfo['position']);
        $user->setPassword($password);
        $user->setConfirmationToken(bin2hex(random_bytes(20)));
    }

    public function onRegistrationUserConfirmation(GetResponseForControllerResultEvent $event)
    {
        $user = $event->getControllerResult();
        $request = $event->getRequest();
        if (
            'api_users_post_collection' !== $request->attributes->get('_route') &&
            'api_users_register_collection' !== $request->attributes->get('_route')
        ) {
            return;
        }
        $this->em->getRepository('App:UserProject')->affectProjectUser($user);
        $this->em->getRepository('App:UserProject')->affectTagUser($user);
        $this->em->getRepository('App:Project')->affectProjectUserPrivate($user);
        $existingStorage = $this->em->getRepository('App:UserStorages')->findOneBy(['user' => $user]);

        if (!$existingStorage) {
            // Créer un enregistrement UserStorage avec 3Go par défaut (3Go = 3 * 1024 * 1024 * 1024 octets)
            /*$userStorage = new UserStorages();
            $userStorage->setUser($user);
            $userStorage->setStorageUsed(0);
            $userStorage->setStorageFree(3 * 1024 * 1024 * 1024); // 3 Go de stockage par défaut
            $userStorage->setTotalStorage(3 * 1024 * 1024 * 1024); // 3 Go de stockage total
            $userStorage->setDateCreated(new \DateTime());
            $userStorage->setDateModified(new \DateTime());
            die('id'.$userStorage->getId());
            // Persister l'objet UserStorage dans la base de données
            $this->em->persist($userStorage);
            $this->em->flush();
            */
        }

        // $this->em->getRepository('App:UserCompany')->affectCompanyUser($user);
        $count_user = $this->em->getRepository('App:User')->countBy(["company"=>$user->getCompany()]);
        if ($count_user === 1){
            $this->dispatcher->dispatch(CompanyCreatedEvent::NAME, new CompanyCreatedEvent($user));
        } else {
            /*
            $userProject = $this->em->getRepository('App:UserProject')->findOneBy(["company"=>$user->getCompany(), "user"=>$user]);
            $this->dispatcher->dispatch(UserAddedCompanyEvent::NAME, new UserAddedCompanyEvent($userProject, $user));*/
            $this->dispatcher->dispatch(UserSignupEvent::NAME, new UserSignupEvent($user));
        }
    }

    public function afterUserUpdateChangeMail(GetResponseForControllerResultEvent $event)
    {
        $user = $event->getControllerResult();
        $request = $event->getRequest();
        if ('api_users_put_item' !== $request->attributes->get('_route')) {
            return;
        }

        if ($user->getEmail() != $user->getNewemail() && $user->getNewemail() != null && $user->getEmail() != null) {
            $this->dispatcher->dispatch(UserSignupEvent::NAME, new UserSignupEvent($user));
        }
    }

    public function onUserUpdate(GetResponseForControllerResultEvent $event)
    {
        $user = $event->getControllerResult();
        //die('okkk '.$user->getJobTitle().($user->getUpdatedAt())->format('Y-m-d H:i:s').''.$user->getGivenName().' '.$user->getFamilyName());
        $request = $event->getRequest();
        if ('api_users_put_item' !== $request->attributes->get('_route')) {
            return;
        }
        if (null != $user->getPlainPassword() || null != $user->getOldPassword()) {
            if (null != $user->getOldPassword() &&
                !$this->passwordEncoder->isPasswordValid($user, $user->getOldPassword())) {

                throw new PasswordNotValidException($this->translator->trans('user.login.old_password_not_valid', array(), 'validators'));
            }

            if (null != $user->getOldPassword() && $user->getPlainPassword() &&
                $this->passwordEncoder->isPasswordValid($user, $user->getPlainPassword())) {

                throw new OldAndNewPasswordSameException($this->translator->trans('user.login.old_password_not_ok', array(), 'validators'));
            }

            //Change password
            if (null != $user->getPlainPassword() && null != $user->getOldPassword()) {
                $password = $this->passwordEncoder->encodePassword($user, $user->getPlainPassword());
                $user->setPassword($password);
            }

            //Change Email adress
            if (null != $user->getNewemail() && $user->getNewemail() != $user->getEmail()) {
                $user->setEmail($user->getNewemail());
                $user->setIsEnabled(false);
            } else {
                $user->setNewemail(null);
            }
        }

        //Change GivenName or FamilyName
        $fullname = $user->getGivenName().' '.$user->getFamilyName();
        /*
        $fullnamepos = (1 == $user->getPosition()) ? $fullname : $fullname.' '.$user->getPosition();

        if ($fullnamepos != $user->getFullName()) {
            $posInfo = $this->userService->fetchPosUser($user->getGivenName(), $user->getFamilyName(), $user->getEmail());

            $user->setFullName($posInfo['fullNamePos']);
            $user->setPosition($posInfo['position']);
        }
        */
        $fullnamemin = strtolower($user->getGivenName().' '.$user->getFamilyName());
        $user->setFullnameminus($fullnamemin);
        $user->setFullName($fullname);
        $user->setUpdatedAt(new \DateTime('now'));
        //return $user;
        //die($user->getGivenName());
    }

    /**
     * Add public data to the authentication response.
     *
     * @param AuthenticationSuccessEvent $event
     */
    public function onAuthenticationSuccessResponse(AuthenticationSuccessEvent $event)
    {
        $data = $event->getData();
        $user = $event->getUser();
        if (!$user instanceof User) {
            return;
        }

        if (!$user->getIsEnabled()) {
            throw new UserNotActivatedException(sprintf($this->translator->trans('user.login.account_not_enabled', array(), 'validators')));
        }

        if ($user->getIsBanned()) {
            throw new UserBannedException(sprintf('The account user is disabled.'));
        }

        $data['id'] = $user->getId();
        $data['image'] = $user->getImage();
        $data['imageUrl'] = $user->getImageUrl();
        $data['email'] = $user->getEmail();
        $data['gender'] = $user->getGender();
        $data['givenName'] = $user->getGivenName();
        $data['familyName'] = $user->getFamilyName();
        $data['fullName'] = $user->getFullName();
        $data['sound'] = $user->getSound();
        $data['birthDate'] = $user->getBirthDate();
        $data['jobTitle'] = $user->getJobTitle();
        $data['description'] = $user->getDescription();
        $data['telephone'] = $user->getTelephone();
        $data['langapp'] = $user->getLangapp();
        $data['langmsg'] = $user->getLangmsg();
        $data['translate'] = $user->getTranslate();
        $data['isActive'] = $user->getIsEnabled();
        $data['firstConnection'] = $user->getFirstConnection();
        $data['roles'] = $user->getRoles();

        $userCompany = $user->getUserCompanies();
        //$idCompany = count($userCompany) ? $userCompany[0]->getCompany()->getId() : null;
        //$data['company'] = $idCompany;
        //$data['companyName'] = count($userCompany) ? $userCompany[0]->getCompany()->getName() : null;
        $data['compId'] = $user->getCompany()->getId();
        $data['comName'] = $user->getCompany()->getName();
        $data['comImage'] = $user->getCompany()->getLogo();

        $isAdminCompany = count($userCompany) ? $userCompany[0]->getIsAdmin() : null;
        $data['isAdminCompany'] = $isAdminCompany;

        //$isProjectCompany = count($userCompany) ? $userCompany[0]->getIsProject() : null;
        //$data['isProjectCompany'] = $isProjectCompany;
        $event->setData($data);
    }

    public function getMyOwnContact(GetResponseEvent $event)
    {
        $request = $event->getRequest();
        if ('api_users_get_collection' !== $request->attributes->get('_route')) {
            return;
        }
    }
}
