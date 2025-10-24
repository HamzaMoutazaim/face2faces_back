<?php

namespace App\Security;

use App\Entity\Message;
use App\Entity\User;
use App\Entity\UserProject;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;
use Symfony\Component\Security\Core\Security;

class MessageVoter extends Voter
{
    // these strings are just invented: you can use anything

    private $security;
    const ACL_METHODS = [
        'GET_ONE' => 'GET_ONE',
        'UPDATE' => 'UPDATE',
        'CREATE' => 'CREATE',
        'DELETE' => 'DELETE',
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
        if (!$subject instanceof Message) {
            return false;
        }

        return true;
    }

    protected function voteOnAttribute($attribute, $message, TokenInterface $token)
    {
        if ($this->security->isGranted('ROLE_ADMIN')) {
            $user = $message->getAuthor();
        } else {
            $user = $token->getUser();
        }

        if (!$user instanceof User) {
            return false;
        }

        switch ($attribute) {
            case self::ACL_METHODS['GET_ONE']:
                return $this->canView($message, $user);
            case self::ACL_METHODS['UPDATE']:
                return $this->canEdit($message, $user);
            case self::ACL_METHODS['CREATE']:
                return $this->canCreate($message, $user);
            case self::ACL_METHODS['DELETE']:
                return $this->canDelete($message, $user);
        }

        throw new \LogicException('This code should not be reached!');
    }

    private function canView(Message $message, User $user)
    {
        $listUsers = $message->getProject()->getUserProjectByUser($user);
        foreach ($listUsers as $value) {
            if ($value->getUser() == $user && UserProject::STATUS_ACCEPTED == $value->getStatus()) {
                return true;
            }
        }

        return false;
    }

    private function canEdit(Message $message, User $user)
    {
        $listUsers = $message->getProject()->getUserProjectByUser($user);
        foreach ($listUsers as $value) {
            if (
                ($value->getUser() == $user) && (UserProject::STATUS_ACCEPTED == $value->getStatus()) &&
                (
                    $user === $message->getAuthor() ||
                    $user === $message->getRecipient() ||
                    $value->getIsAdmin() ||
                    $value->getIsCreator() ||
                    $message->getIsActionMessage() && $message->getType() == Message::TYPE_ANSWER && $message->getQuestion()->getAuthor() == $user ||
                    $message->getIsActionMessage() && $message->getType() == Message::TYPE_COMMENT && $message->getParentItem()->getAuthor() == $user
                )
            ) {
                return true;
            }
        }

        return false;
    }

    private function canCreate(Message $message, User $user)
    {
        $listUsers = $message->getProject()->getUserProjectByUser($user);
        foreach ($listUsers as $value) {
            if (
                ($value->getUser() == $user) && (UserProject::STATUS_ACCEPTED == $value->getStatus()) &&
                (
                    Message::TYPE_QESTION == $message->getType() ||
                    (
                        Message::TYPE_ANSWER == $message->getType() and
                        null != $message->getQuestion() and
                        Message::TYPE_QESTION == $message->getQuestion()->getType() and
                        false == $message->getQuestion()->getIsMessageAnswered() and
                        $message->getQuestion()->getRecipient() == $user and
                        false == $message->getQuestion()->getIsMessageDisabled()
                    ) ||
                    (
                        Message::TYPE_COMMENT == $message->getType() and
                        null != $message->getParentItem() and
                        Message::TYPE_QESTION == $message->getParentItem()->getType() and
                        true == $message->getParentItem()->getIsCommentActivated()
                    ) ||
                    (
                        Message::TYPE_COMMENTRESPONSE == $message->getType() and
                        null != $message->getParentItem() and
                        Message::TYPE_COMMENT == $message->getParentItem()->getType()
                    )
                )
            ) {
                return true;
            }
        }
    }

    private function canDelete(Message $message, User $user)
    {
        $listUsers = $message->getProject()->getUserProjectByUser($user);
        foreach ($listUsers as $value) {
            if (
                ($value->getUser() == $user) && (UserProject::STATUS_ACCEPTED == $value->getStatus()) &&
                ($value->getIsAdmin() || $value->getIsCreator())
            ) {
                return true;
            }
        }

        return false;
    }
}
