<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

/**
 * @ORM\Entity(repositoryClass="App\Repository\MailregistrationRepository")
 */
class Mailregistration
{
    /**
     * Identifiant unique du message.
     *
     * @ORM\Column(type="guid")
     * @ORM\Id
     * @ORM\GeneratedValue(strategy="UUID")
     */
    private $id;

    /**
     * @ORM\Column(type="guid", length=255, nullable=true)
     */
    private $userTokenId;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     */
    private $provider;

    /**
     * @ORM\Column(type="integer", length=255, nullable=true)
     */
    private $host;

    /**
     * @ORM\Column(type="integer", length=11, nullable=true)
     */
    private $port;

    /**
     * @ORM\Column(type="boolean", nullable=true)
     */
    private $enableSsl;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     */
    private $username;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     */
    private $password;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     */
    private $created_ts;
}
