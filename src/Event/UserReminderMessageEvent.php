<?php

namespace App\Event;

use Symfony\Component\EventDispatcher\Event;
use App\Entity\Recall;

/**
 * Class UserReminderMessageEvent.
 */
class UserReminderMessageEvent extends Event
{
    const NAME = 'user.reminder_message';
    protected $recall;

    public function __construct(Recall $recall)
    {
        $this->recall = $recall;
    }

    public function getRecall()
    {
        return $this->recall;
    }
}
