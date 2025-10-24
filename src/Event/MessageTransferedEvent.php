<?php

namespace App\Event;

use Symfony\Component\EventDispatcher\Event;
use App\Entity\Message;
use App\Entity\User;

/**
 * Class MessageReceivedEvent.
 */
class MessageTransferedEvent extends Event
{
    const NAME = 'user.message_transfered';
    protected $message;
    protected $sender;
    protected $recipient;
    protected $copies;
    protected $messageSender;

    public function __construct(Message $message, User $sender, $recipient, $copies, $messageSender)
    {
        $this->message = $message;
        $this->sender = $sender;
        $this->recipient = $recipient;
        $this->copies = $copies;
        $this->messageSender = $messageSender;
    }

    public function getMessage()
    {
        return $this->message;
    }

    public function getSender()
    {
        return $this->sender;
    }

    public function getRecipient()
    {
        return $this->recipient;
    }

    public function getCopies()
    {
        return $this->copies;
    }

    public function getMessageSender()
    {
        return $this->messageSender;
    }
}
