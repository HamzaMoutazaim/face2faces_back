<?php

namespace App\Security;

use App\Entity\Filegeneric;
use App\Entity\Message;
use App\Entity\User;
use App\Entity\UserProject;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;
use Symfony\Component\Security\Core\Security;

class FilegenericVoter extends Voter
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
        if (!$subject instanceof Filegeneric) {
            return false;
        }

        return true;
    }

    protected function voteOnAttribute($attribute, $filegeneric, TokenInterface $token)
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
                return $this->canView($filegeneric, $user);
            case self::ACL_METHODS['UPDATE']:
                return $this->canEdit($filegeneric, $user);
            case self::ACL_METHODS['CREATE']:
                return $this->canCreate($filegeneric, $user);
            case self::ACL_METHODS['DELETE']:
                return $this->canDelete($filegeneric, $user);
        }

        throw new \LogicException('This code should not be reached!');
    }

    private function canView(Filegeneric $filegeneric, User $user)
    {
        $message = $filegeneric->getMessage();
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

    private function canEdit(Filegeneric $filegeneric, User $user)
    {
        return $this->canDelete($filegeneric, $user);
    }

    private function canCreate(Filegeneric $filegeneric, User $user)
    {
        $message = $filegeneric->getMessage();
        $listUsers = $message->getProject()->getUserProjectByUser($user);
        $isMember = $message->getProject()->getUserProjectByUser($filegeneric->getUser());

        if (!count($isMember)) {
            return false;
        }

        foreach ($listUsers as $value) {
            if (
                ($value->getUser() == $user) && (UserProject::STATUS_ACCEPTED == $value->getStatus()) &&
                ($user === $message->getAuthor() || $value->getIsAdmin() || $value->getIsCreator())
            ) {
                return true;
            }
        }

        return false;
    }

    private function canDelete(Filegeneric $filegeneric, User $user)
    {
        $message = $filegeneric->getMessage();
        $listUsers = $message->getProject()->getUserProjectByUser($user);

        if (!$this->checkPrivateMessage($message, $user)) {
            return false;
        }

        foreach ($listUsers as $value) {
            if (
                ($value->getUser() == $user) && (UserProject::STATUS_ACCEPTED == $value->getStatus()) &&
                ($user === $message->getAuthor() || $value->getIsAdmin() || $value->getIsCreator())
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
