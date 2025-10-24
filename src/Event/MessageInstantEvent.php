<?php

namespace App\Event;

use Symfony\Component\EventDispatcher\Event;
use App\Entity\MessageInstant;

/**
 * Class MessageInstantEvent.
 */
class MessageInstantEvent extends Event
{
    const NAME = 'user.message_instant';
    protected $message;

    public function __construct(MessageInstant $message)
    {
        $this->message = $message;
    }

    public function getMessage()
    {
        return $this->message;
    }
}
