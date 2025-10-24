<?php

namespace App\Services;

use Doctrine\ORM\EntityManagerInterface;
use App\Entity\Configuration;

class ConfigurationService
{
    private $em;

    public function __construct(EntityManagerInterface $entityManager)
    {
        $this->em = $entityManager;
    }

    public function isTypeNotifEnabled($user, $typenotif)
    {
        $configuration = $this->em->getRepository('App:Configuration')->findOneBy(['user' => $user, 'propertyID' => $typenotif]);
        $notdisturb = $this->em->getRepository('App:Configuration')->findOneBy(['user' => $user, 'propertyID' => Configuration::NOTIF_ALL_ENABLE]);
        if ((null == $configuration || '1' == $configuration->getValue()) && (null == $notdisturb || '1' == $notdisturb->getValue())) {
            return true;
        }

        return false;
    }

    public function getValueByKey($user, $key){
        $conf = $this->em->getRepository('App:Configuration')->findOneBy(['user' => $user, 'propertyID' => $key]);
        if($conf){
            return $conf->getValue();
        }
        return null;
    }

    public function getUserLang($user){
        $lang = $this->getValueByKey($user, Configuration::PREFERRED_LANGUAGE);
        if($lang && in_array($lang, ['fr', 'en'])) return $lang;
        return null;
    }
}
