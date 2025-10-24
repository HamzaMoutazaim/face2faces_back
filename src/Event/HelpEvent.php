<?php

namespace App\Event;

use Symfony\Component\EventDispatcher\Event;
use App\Entity\Help;

/**
 * Class HelpEvent.
 */
class HelpEvent extends Event
{
    const NAME = 'user.hel_sent';
    protected $help;

    public function __construct(Help $help)
    {
        $this->help = $help;
    }

    public function getHelp()
    {
        return $this->help;
    }
}
