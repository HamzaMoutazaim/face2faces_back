<?php

namespace App\Validator\Constraints;

use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use App\Entity\Copy;
use App\Entity\Question;
use App\Entity\Message;

class MessageConstraintValidator extends ConstraintValidator
{
    public function validate($message, Constraint $constraint)
    {
        //Verifier que les copies font bien partie du projet
        $listusers_id = $this->getUserProjectArray($message, $constraint);
        if ($listusers_id && !$this->validateCopy($message, $constraint, $listusers_id)) {
            $this->context->buildViolation($constraint->message)->addViolation();
        }

        //Verifier que le destinataire fait bien partie du projet
        if ($message instanceof Question &&
            !$this->validateRecipient($message, $constraint, $listusers_id)
        ) {
            $this->context->buildViolation($constraint->message)->addViolation();
        }

        //l'expediteur et le destinataire d'une Question, L'expediteur d'un message ou l'expediteur d'un commentaire
        //Ne peut pas etre en copie de son propre message
        //Dedoublonnage
        $this->cleanCopy($message, $constraint);

        //Ajouter l'expediteur et le destinataire et les copies de la question par defaut à a la soumission d'un commentaire
        if ($message->getType() == message::TYPE_COMMENT) {
            $listcopies_id = $this->getUserCopyArray($message, $constraint);
            $this->addCopy($message, $constraint, $listcopies_id);
        }

        //Ajouter copies de la question dans la réponse
        if ($message->getType() == message::TYPE_ANSWER) {
            $listcopies_id = $this->getUserCopyArray($message, $constraint);
            $this->addCopyToAnswer($message, $constraint, $listcopies_id);
        }

        //Marquer automatiquement comme lu les messages en copies
        $this->setCopyEnableStatus($message, $constraint);

        return true;
    }

    private function validateRecipient($message, Constraint $constraint, $listusers_id)
    {
        $recipientid = $message->getRecipient()->getId();
        if (!in_array($recipientid, $listusers_id)) {
            return false;
        }

        return true;
    }

    private function validateCopy($message, Constraint $constraint, $listusers_id)
    {
        $copy = $message->getCopy();
        if (null == $copy) {
            return true;
        }
        foreach ($copy as $value) {
            if (!in_array($value->getUser()->getId(), $listusers_id)) {
                return false;
            }
        }

        return true;
    }

    private function getUserProjectArray($message, Constraint $constraint)
    {
        $listusers = $message->getProject()->getUserproject();
        $listusers_id = [];
        foreach ($listusers as $value) {
            if (null != $value->getUser()) {
                $listusers_id[] = $value->getUser()->getId();
            }
        }

        return $listusers_id;
    }

    private function cleanCopy($message, Constraint $constraint)
    {
        $sender = $message->getAuthor();
        $recipient = $message->getRecipient();
        $listusers = $message->getCopy();
        foreach ($listusers as $value) {
            if ($sender->getId() == $value->getUser()->getId()) {
                $message->removeCopy($value);
            } elseif ($recipient && $recipient->getId() == $value->getUser()->getId()) {
                $message->removeCopy($value);
            }
        }

        foreach ($listusers as $value) {
            $nbdoublon = 0;
            foreach ($listusers as $curcopy) {
                if ($value->getUser()->getId() == $curcopy->getUser()->getId()) {
                    $nbdoublon++;
                }
                if (2 == $nbdoublon) {
                    $message->removeCopy($curcopy);
                    --$nbdoublon;
                }
            }
        }
    }

    private function addCopyToAnswer($message, Constraint $constraint, $listcopies_id)
    {
        $senderAnswer      = $message->getAuthor();
        $senderQuestion    = $message->getQuestion()->getAuthor();
        $copiesQuestion    = $message->getQuestion()->getCopy();


        foreach ($copiesQuestion as $item) {
            if( !in_array($item->getUser()->getId(), $listcopies_id) &&
                $senderAnswer != $item->getUser() &&
                $senderQuestion != $item->getUser()
            ){
                $copy = new Copy();
                $copy->setUser($item->getUser());
                $message->addCopy($copy);
            }
        }
    }

    private function addCopy($message, Constraint $constraint, $listcopies_id)
    {
        $sendercomment     = $message->getAuthor();
        $senderQuestion    = $message->getParentItem()->getAuthor();
        $recipientQuestion = $message->getParentItem()->getRecipient();
        $copiesQuestion    = $message->getParentItem()->getCopy();

        if ($sendercomment->getId() != $senderQuestion->getid() &&
            !in_array($senderQuestion->getid(), $listcopies_id)
        ) {
            $copy = new Copy();
            $copy->setUser($senderQuestion);
            $message->addCopy($copy);
        }

        if ($recipientQuestion && $sendercomment->getId() != $recipientQuestion->getid() &&
            !in_array($recipientQuestion->getid(), $listcopies_id) &&
            $senderQuestion != $recipientQuestion
        ) {
            $copy = new Copy();
            $copy->setUser($recipientQuestion);
            $message->addCopy($copy);
        }

        foreach ($copiesQuestion as $item) {
            if( !in_array($item->getUser()->getId(), $listcopies_id) &&
                $sendercomment != $item->getUser()
            ){
                $copy = new Copy();
                $copy->setUser($item->getUser());
                $message->addCopy($copy);
            }
        }
    }

    private function getUserCopyArray($message, Constraint $constraint)
    {
        $listusers = $message->getCopy();
        $listcopy = [];
        foreach ($listusers as $value) {
            $listcopy[] = $value->getUser()->getId();
        }

        return $listcopy;
    }

    public function setCopyEnableStatus($message, $constraint){
        $listUsers = $message->getCopy();
        foreach ($listUsers as $key=>$value) {
            $configurations = $value->getUser()->getConfiguration();
            $appCopyEnable  = $this->getConfCopy($configurations, 'APP_COPY_ENABLE');
            if (!(null == $appCopyEnable || '1' === $appCopyEnable->getValue())) {
                $message->getCopy()[$key]->setIsRead(false);
                if(true == $message->getIsPrivate()){
                    $message->getCopy()[$key]->setIsRead(true);
                }
                $message->getCopy()[$key]->setReadAt(new \DateTime('now'));
            }
        }
    }

    public function getConfCopy($configurations, $type){
        $item = null;
        foreach ($configurations as $conf) {
            if($conf->getPropertyID() == $type){
                $item = $conf;
                break;
            }
        }
        return $item;
    }

}
