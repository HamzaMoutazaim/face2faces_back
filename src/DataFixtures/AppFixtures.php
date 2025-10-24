<?php

namespace App\DataFixtures;

use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\DependencyInjection\ContainerAwareInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

class AppFixtures extends Fixture implements ContainerAwareInterface
{
    public function load(ObjectManager $manager)
    {
       $this->loadUsers($manager);
    }

    private function loadUsers(ObjectManager $manager)
    {
        $passwordEncoder = $this->container->get('security.password_encoder');
        $userAdmin = new User();
        $userAdmin->setGivenName('Mamadou');
        $userAdmin->setFamilyName('Diagne');
        $userAdmin->setFullName('Mamadou Diagne');
        $userAdmin->setGender('Male');
        $userAdmin->setJobTitle('Ingenieur en informatique');
        $userAdmin->setIsEnabled(true);
        $userAdmin->setEmail('fordiagne@gmail.com');
        $userAdmin->setRoles(['ROLE_ADMIN']);
        $encodedPassword = $passwordEncoder->encodePassword($userAdmin, 'Password86$');
        $userAdmin->setPassword($encodedPassword);
        $userAdmin->setConfirmationToken(bin2hex(random_bytes(20)));
        $manager->persist($userAdmin);

        $userAdmin = new User();
        $userAdmin->setGivenName('Marc');
        $userAdmin->setFamilyName('Goffaux');
        $userAdmin->setFullName('Marc Goffaux');
        $userAdmin->setGender('Male');
        $userAdmin->setJobTitle('Manager Sogeti');
        $userAdmin->setIsEnabled(false);
        $userAdmin->setEmail('test2@test.com');
        $userAdmin->setRoles(['ROLE_USER']);
        $encodedPassword = $passwordEncoder->encodePassword($userAdmin, 'Password86');
        $userAdmin->setPassword($encodedPassword);
        $userAdmin->setConfirmationToken(bin2hex(random_bytes(20)));
        $manager->persist($userAdmin);

        $userAdmin = new User();
        $userAdmin->setGivenName('David');
        $userAdmin->setFamilyName('Andrieux');
        $userAdmin->setFullName('David Andrieux');
        $userAdmin->setGender('Male');
        $userAdmin->setJobTitle('PDG Eden Factory');
        $userAdmin->setIsEnabled(true);
        $userAdmin->setEmail('test3@test.com');
        $userAdmin->setRoles(['ROLE_USER']);
        $encodedPassword = $passwordEncoder->encodePassword($userAdmin, 'Password86');
        $userAdmin->setPassword($encodedPassword);
        $userAdmin->setConfirmationToken(bin2hex(random_bytes(20)));
        $manager->persist($userAdmin);

        $userAdmin = new User();
        $userAdmin->setGivenName('Thomas');
        $userAdmin->setFamilyName('Lancelot');
        $userAdmin->setFullName('Thomas Lancelot');
        $userAdmin->setGender('Male');
        $userAdmin->setJobTitle('Responsable CRM Channel');
        $userAdmin->setIsEnabled(true);
        $userAdmin->setEmail('test4@test.com');
        $userAdmin->setRoles(['ROLE_USER']);
        $encodedPassword = $passwordEncoder->encodePassword($userAdmin, 'Password86');
        $userAdmin->setPassword($encodedPassword);
        $userAdmin->setConfirmationToken(bin2hex(random_bytes(20)));
        $manager->persist($userAdmin);

        $userAdmin = new User();
        $userAdmin->setGivenName('Pascal');
        $userAdmin->setFamilyName('Roussel');
        $userAdmin->setFullName('Pascal Roussel');
        $userAdmin->setGender('Male');
        $userAdmin->setJobTitle('Responsable Tresor');
        $userAdmin->setIsEnabled(true);
        $userAdmin->setEmail('test5@test.com');
        $userAdmin->setRoles(['ROLE_USER']);
        $encodedPassword = $passwordEncoder->encodePassword($userAdmin, 'Password86');
        $userAdmin->setPassword($encodedPassword);
        $userAdmin->setConfirmationToken(bin2hex(random_bytes(20)));
        $manager->persist($userAdmin);

        $userAdmin = new User();
        $userAdmin->setGivenName('Nicolas');
        $userAdmin->setFamilyName('Sarkozy');
        $userAdmin->setFullName('Nicolas Sarkozy');
        $userAdmin->setGender('Male');
        $userAdmin->setJobTitle('President de la republique (Former)');
        $userAdmin->setIsEnabled(true);
        $userAdmin->setEmail('test30@test.com');
        $userAdmin->setRoles(['ROLE_USER']);
        $encodedPassword = $passwordEncoder->encodePassword($userAdmin, 'Password86');
        $userAdmin->setPassword($encodedPassword);
        $userAdmin->setConfirmationToken(bin2hex(random_bytes(20)));
        $manager->persist($userAdmin);

        $userAdmin = new User();
        $userAdmin->setGivenName('Emmanuel');
        $userAdmin->setFamilyName('Macron');
        $userAdmin->setFullName('Emmanuel Macron');
        $userAdmin->setGender('Male');
        $userAdmin->setJobTitle('President de la republique');
        $userAdmin->setIsEnabled(true);
        $userAdmin->setEmail('test31@test.com');
        $userAdmin->setRoles(['ROLE_USER']);
        $encodedPassword = $passwordEncoder->encodePassword($userAdmin, 'Password86');
        $userAdmin->setPassword($encodedPassword);
        $userAdmin->setConfirmationToken(bin2hex(random_bytes(20)));
        $manager->persist($userAdmin);

        $userAdmin = new User();
        $userAdmin->setGivenName('François');
        $userAdmin->setFamilyName('Hollande');
        $userAdmin->setFullName('François Hollande');
        $userAdmin->setGender('Male');
        $userAdmin->setJobTitle('President de la republique');
        $userAdmin->setIsEnabled(true);
        $userAdmin->setEmail('test32@test.com');
        $userAdmin->setRoles(['ROLE_USER']);
        $encodedPassword = $passwordEncoder->encodePassword($userAdmin, 'Password86');
        $userAdmin->setPassword($encodedPassword);
        $userAdmin->setConfirmationToken(bin2hex(random_bytes(20)));
        $manager->persist($userAdmin);

        $manager->flush();
    }

    public function setContainer(ContainerInterface $container = null): void
    {
        $this->container = $container;
    }
}
