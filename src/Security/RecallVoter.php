<?php

namespace App\Security;

use App\Entity\Action;
use App\Entity\Recall;
use App\Entity\Message;
use App\Entity\User;
use App\Entity\UserProject;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;
use Symfony\Component\Security\Core\Security;

class RecallVoter extends Voter
{
    // these strings are just invented: you can use anything

    private $security;
    const ACL_METHODS = [
        'GET_ONE' => 'GET_ONE',
        'CREATE' => 'CREATE',
    ];

    public function __construct(Security $security)
    {
        $this->security = $security;
    }

    protected function supports($attribute, $subject)
    {
        // if the attribute isn't one we support, return false
        if (!in_array($attribute, self::ACL_METHODS)) {
            return false;
        }

        // only vote on Message objects inside this voter
        if (!$subject instanceof Recall) {
            return false;
        }

        return true;
    }

    protected function voteOnAttribute($attribute, $recall, TokenInterface $token)
    {
        if ($this->security->isGranted('ROLE_ADMIN')) {
            return true;
        }

        $user = $token->getUser();
        if (!$user instanceof User) {
            return false;
        }

        switch ($attribute) {
            case self::ACL_METHODS['GET_ONE']:
                return $this->canView($recall, $user);
            case self::ACL_METHODS['CREATE']:
                return $this->canCreate($recall, $user);
        }

        throw new \LogicException('This code should not be reached!');
    }

    private function canView(Recall $recall, User $user)
    {
        $message = $recall->getMessage();
        $listUsers = $message->getProject()->getUserProjectByUser($user);

        if (!$this->checkPrivateMessage($message, $user)) {
            return false;
        }

        foreach ($listUsers as $value) {
            if ($value->getUser() == $user && UserProject::STATUS_ACCEPTED == $value->getStatus()) {
                return true;
            }
        }

        return false;
    }

    private function canCreate(Recall $recall, User $user)
    {
        $message = $recall->getMessage();
        $listUsers = null;

        if($message){
            if ($message->getType() != $message::TYPE_QESTION) {
                return false;
            }
            $listUsers = $message->getProject()->getUserProjectByUser($user);
            $isMember = $message->getProject()->getUserProjectByUser($message->getRecipient());

            if (!$this->checkPrivateMessage($message, $user)) {
                return false;
            }
            if (!count($isMember)) {
                return false;
            }
        }else{
            $action = $recall->getAction();
            $listUsers = $action->getProject()->getUserProjectByUser($user);
            if(in_array($action->getStatus(), [Action::STATUS_DONE, Action::STATUS_VALIDATED])){
                return false;
            }
        }

        foreach ($listUsers as $value) {
            if (
                ($value->getUser() == $user) && (UserProject::STATUS_ACCEPTED == $value->getStatus())
            ) {
                return true;
            }
        }

        return false;
    }

    private function checkPrivateMessage(Message $message, User $user)
    {
        if (false == $message->getIsPrivate() ||
            (true == $message->getIsPrivate() &&
                (
                    $message->getAuthor() == $user ||
                    (Message::TYPE_QESTION == $message->getType() && $message->getRecipient() == $user) ||
                    count($message->getCopyByUser($user))
                )
            )
        ) {
            return true;
        }

        return false;
    }
}
