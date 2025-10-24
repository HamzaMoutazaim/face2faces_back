<?php

namespace App\Event;

use Symfony\Component\EventDispatcher\Event;
use App\Entity\Message;

/**
 * Class MessageReceivedEvent.
 */
class MessageCommentedEvent extends Event
{
    const NAME = 'user.message_commented';
    protected $message;

    public function __construct(Message $message)
    {
        $this->message = $message;
    }

    public function getMessage()
    {
        return $this->message;
    }
}
