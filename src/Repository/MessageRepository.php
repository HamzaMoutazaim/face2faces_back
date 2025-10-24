<?php

namespace App\Repository;

use Doctrine\ORM\EntityRepository;
use App\Entity\UserProject;
use App\Entity\Message;

class MessageRepository extends EntityRepository
{
    public function getNextCompteur($idproject)
    {
        $qb = $this->createQueryBuilder('b');
        $qb->select('(MAX(b.number) + 1) as maxcompteur')
            ->where('b.project = :idproject and b.action is NULL and b.numberAction is NULL')
            ->setParameter('idproject', $idproject);
        $number = $qb->getQuery()->getSingleScalarResult();
        $number = ('' == $number) ? 1 : $number;

        return $number;
    }

    public function getNextCompteurFace($idproject)
    {
        $qb = $this->createQueryBuilder('b');
        $qb->select('(MAX(b.face) + 1) as maxcompteur')
            ->where('b.project = :idproject')
            ->setParameter('idproject', $idproject);
        $number = $qb->getQuery()->getSingleScalarResult();
        $number = ('' == $number) ? 1 : $number;

        return $number;
    }


    public function getNextCompteurAction($idaction)
    {
        $qb = $this->createQueryBuilder('b');
        $qb->select('(MAX(b.numberAction) + 1) as maxcompteur')
            ->where('b.action = :IDACTION and b.type = :question')
            ->setParameter('question', Message::TYPE_QESTION)
            ->setParameter('IDACTION', $idaction);

        $number = $qb->getQuery()->getSingleScalarResult();
        $number = ('' == $number) ? 1 : $number;

        return $number;
    }


    public function getNextCompteurQuestion($idproject, $action=false, $meeting=false)
    {
        $qb = $this->createQueryBuilder('b');
        $qb->select('(MAX(b.smartNumber) + 1) as maxcompteur')
            ->where('b.project = :idproject and b.type = :question');

        if($action){
            $qb->andWhere('b.isActionMessage = true');
        }else if($meeting){
            $qb->andWhere('b.isMettingMessage = true');
        }else{
            $qb->andWhere('b.isActionMessage = false');
        }

        $qb->setParameter('idproject', $idproject)
            ->setParameter('question', Message::TYPE_QESTION);
        $number = $qb->getQuery()->getSingleScalarResult();
        $number = ('' == $number) ? 1 : $number;

        return $number;
    }


    public function getNextCompteurComment($idproject, $idquestion, $action=false, $meeting=false)
    {
        $qb = $this->createQueryBuilder('b');
        $qb->select('(MAX(b.smartNumber) + 1) as maxcompteur')
            ->where('b.project = :idproject and b.parentItem = :idquestion and b.type = :comment');

        if($action){
            $qb->andWhere('b.isActionMessage = true');
        }else if($meeting){
            $qb->andWhere('b.isMettingMessage = true');
        }else{
            $qb->andWhere('b.action is NULL and b.numberAction is NULL');
        }

        $qb->setParameter('idproject', $idproject)
            ->setParameter('idquestion', $idquestion)
            ->setParameter('comment', Message::TYPE_COMMENT);

        $number = $qb->getQuery()->getSingleScalarResult();
        $number = ('' == $number) ? 1 : $number;
        return $number;
    }

    public function getNextCompteurCommentTask($idproject, $idquestion, $commentproposition)
    {
        $qb = $this->createQueryBuilder('b');
        $qb->select('(MAX(b.commentNumber) + 1) as maxcompteur')
            ->where('b.project = :idproject and b.parentItem = :idquestion and b.isActionMessage = true and b.type = :comment and b.isProposal = false and b.commentProposition = :commentproposition');

        $qb->setParameter('idproject', $idproject)
            ->setParameter('idquestion', $idquestion)
            ->setParameter('comment', Message::TYPE_COMMENT)
            ->setParameter('commentproposition', "".$commentproposition);
        $number = $qb->getQuery()->getSingleScalarResult();
        $number = ('' == $number) ? 1 : $number;
        
        return $number;
    }


    public function getNextCompteurProposal($idproject, $idquestion)
    {
        $qb = $this->createQueryBuilder('b');
        $qb->select('(MAX(b.numberProposal) + 1) as maxcompteur')
            ->where('b.project = :idproject and b.parentItem = :idquestion and b.type = :comment');

        $qb->andWhere('b.isActionMessage=:status and b.isProposal=:status');


        $qb->setParameter('idproject', $idproject)
            ->setParameter('idquestion', $idquestion)
            ->setParameter('status', true)
            ->setParameter('comment', Message::TYPE_COMMENT);

        $number = $qb->getQuery()->getSingleScalarResult();
        $number = ('' == $number) ? 2 : $number;
        return $number;
    }


    public function getNextCompteurCommentAction($idproject, $idquestion, $idaction){
        $qb = $this->createQueryBuilder('b');
        $qb->select('(MAX(b.numberAction) + 1) as maxcompteur')
            ->where('b.project = :idproject and b.parentItem = :idquestion and b.type = :comment and b.action = :IDACTION')
            ->setParameter('IDACTION', $idaction)
            ->setParameter('idproject', $idproject)
            ->setParameter('idquestion', $idquestion)
            ->setParameter('comment', Message::TYPE_COMMENT);

        $number = $qb->getQuery()->getSingleScalarResult();
        $number = ('' == $number) ? 1 : $number;
        return $number;
    }

    /*
     * Get the number of non read notification for the sender and
     * the recipient
     */
    public function getNotifByUser($user)
    {
        $qb = $this->createQueryBuilder('m');
        $qb->select('count(m) as total, IDENTITY(m.project) as id');
        $qb->innerJoin('m.project', 'p');
        $qb->innerJoin('p.userProject', 'up');
        $qb->where('up.user = :USER and up.status = :STATUS and m.action is NULL and m.numberAction is NULL');
        $qb->andWhere('((m.type = :QUESTION OR m.type = :ANSWER) and (m.recipient = :USER and m.isRecipientRead = false))');
        $qb->setParameter('USER', $user)
            ->setParameter('STATUS', UserProject::STATUS_ACCEPTED)
            ->setParameter('QUESTION', Message::TYPE_QESTION)
            ->setParameter('ANSWER', Message::TYPE_ANSWER);
        $qb->groupBy('m.project');

        return $qb->getQuery()->getResult();
    }


    public function getNotifNotAnswer($user)
    {
        $qb = $this->createQueryBuilder('m');
        $qb->select('count(m) as total');
        $qb->innerJoin('m.project', 'p');
        $qb->innerJoin('p.userProject', 'up');
        $qb->where('up.user = :USER and up.status = :STATUS');
        $qb->andWhere('m.type = :QUESTION and m.recipient = :USER and m.isMessageAnswered = false and m.isMessageDisabled = false and m.action is NULL and m.numberAction is NULL');
        $qb->setParameter('USER', $user)
            ->setParameter('STATUS', UserProject::STATUS_ACCEPTED)
            ->setParameter('QUESTION', Message::TYPE_QESTION);

        return $qb->getQuery()->getResult();
    }


    public function getNotifSent($user)
    {
        $qb = $this->createQueryBuilder('m');
        $qb->select('count(m) as total');
        $qb->innerJoin('m.project', 'p');
        $qb->innerJoin('p.userProject', 'up');
        $qb->where('up.user = :USER and up.status = :STATUS');
        $qb->andWhere('m.type = :QUESTION and m.author = :USER and m.isMessageAnswered = false and m.isMessageDisabled = false and m.action is NULL and m.numberAction is NULL');
        $qb->setParameter('USER', $user)
            ->setParameter('STATUS', UserProject::STATUS_ACCEPTED)
            ->setParameter('QUESTION', Message::TYPE_QESTION);

        return $qb->getQuery()->getResult();
    }

    public function getNotified($idproj, $page = 1, $perPage = 30, $userId)
    {
        $queryBuilder = $this->createQueryBuilder('m')
            ->leftJoin('m.copy', 'c')
            ->leftJoin('m.comment', 'co')
            ->leftJoin('m.answer', 'an')
            ->leftJoin('an.copy', 'anc')
            ->leftJoin('co.copy', 'coc')
            ->where('m.project = :proj and m.type = :typequestion and m.isMessageDisabled= false and m.isActionMessage = false and m.isMettingMessage = false 
            and (
                    (m.author = :userId and m.type =:typequestion and m.isReadAnswer = false and m.isMessageAnswered = :answered2
                    )
                    or
                    (
                        m.recipient = :userId and m.type = :typequestion and  m.isMessageAnswered = false  and m.isGeneral = false
                    )
                    or
                    (
                        c.user = :userId and c.isRead = false 
                    )
                    or
                    (
                        anc.user = :userId and anc.isRead = false 
                    ) 
                    or
                    (
                        coc.user = :userId and coc.isRead = false and co.type = :typecomment
                    ) 
                )
                ')
            ->setParameter('proj', $idproj)
            ->setParameter('userId', $userId)
            ->setParameter('typequestion', 'QUESTION')
            ->setParameter('typecomment', 'COMMENT')
            ->setParameter('userId', $userId)
            //->setParameter('answered', 0)
            ->setParameter('answered2', 1);
            $queryBuilder->orderBy('m.motionAt', 'DESC');
            /*$queryBuilder->addOrderBy('co.motionAt', 'ASC');
            
            ->setFirstResult(($page - 1) * $perPage)
            ->setMaxResults($perPage);
            */

        $query = $queryBuilder->getQuery();

        return $query->getResult();
    }

    public function getNotAnsweredMessages($idproj, $page = 1, $perPage = 30, $userId)
    {
        $queryBuilder = $this->createQueryBuilder('m')
            ->where('m.project = :proj and m.isMessageAnswered = :answered and m.type = :typequestion and m.isMessageDisabled= false and m.isActionMessage = false and m.isMettingMessage = false 
            and ( m.author = :userId or m.recipient = :userId )
                ')
            ->setParameter('proj', $idproj)
            ->setParameter('userId', $userId)
            ->setParameter('typequestion', 'QUESTION')
            ->setParameter('answered', 0);
            $queryBuilder->orderBy('m.motionAt', 'DESC');
            /*$queryBuilder->addOrderBy('co.motionAt', 'ASC');
            
            ->setFirstResult(($page - 1) * $perPage)
            ->setMaxResults($perPage);
            */

        $query = $queryBuilder->getQuery();

        return $query->getResult();
    }

    public function getNotifReceiveNotReceive($user)
    {
        $qb = $this->createQueryBuilder('m');
        $qb->select('count(m) as total');
        $qb->innerJoin('m.project', 'p');
        $qb->innerJoin('p.userProject', 'up');
        $qb->where('up.user = :USER and up.status = :STATUS');
        $qb->andWhere('m.type = :QUESTION and m.recipient = :USER and m.isRecipientRead = false and m.isMessageDisabled = false and m.action is NULL and m.numberAction is NULL');
        $qb->setParameter('USER', $user)
            ->setParameter('STATUS', UserProject::STATUS_ACCEPTED)
            ->setParameter('QUESTION', Message::TYPE_ANSWER);

        return $qb->getQuery()->getResult();
    }

    public function countBy(array $criteria)
    {
        $persister = $this->_em->getUnitOfWork()->getEntityPersister($this->_entityName);
        return $persister->count($criteria);
    }

    public function getTagsByProject($idUser, $project, $isThematic = null, $isGeneral = null)
    {
        // Créer le QueryBuilder pour la table Message (msg)
        $qb = $this->createQueryBuilder('msg');
        $qb1 = $this->createQueryBuilder('cp0');
        $qb->innerJoin('msg.tags', 't')
        ->andWhere('msg.project = :project')
        // Ajouter la condition pour l'auteur, le récepteur ou l'utilisateur en copie
        ->andWhere('(msg.author = :idUser or msg.recipient = :idUser or '.
                $qb->expr()->in(
                    ':idUser',
                    $qb1->select('IDENTITY(cp.user)')->distinct()
                        ->from('App:Copy', 'cp')
                        ->andWhere('cp.message = msg.id')->getDQL().')'
                )
            )
        ->setParameter('idUser', $idUser)
        ->setParameter('idUser', $idUser)
        ->setParameter('project', $project);
        if($isGeneral){
            $qb->andWhere('msg.isGeneral = :isGeneral')
            ->setParameter('isGeneral', $isGeneral);
        }
        if($isThematic){
            $qb->andWhere('msg.isThematic = :isThematic')
            ->setParameter('isThematic', $isThematic);
        }

        // Joindre la table des tags
        $qb->select('DISTINCT t.id, t.libelle, t.createdAt, t.updatedAt')
        ->addSelect("LOWER(t.libelle) AS lowerLibelle") // Appliquer LOWER() pour insensibilité à la casse
        ->orderBy('t.updatedAt', 'DESC');

        // Filtrer par projet spécifié
        
        

        // Exécuter la requête et retourner le résultat
        $result = $qb->getQuery()->getResult();

        // Retourner les tags trouvés
        return $result;
    }

    public function getTagsByProjectDoc($idUser, $project, $isThematic = null, $isGeneral = null)
    {
        // Créer le QueryBuilder pour la table Message (msg)
        $qb = $this->createQueryBuilder('msg');
        $qb1 = $this->createQueryBuilder('cp0');
        $qb->innerJoin('msg.tags', 't')
        ->innerJoin('msg.filegeneric', 'f')
        ->andWhere('msg.project = :project')
        // Ajouter la condition pour l'auteur, le récepteur ou l'utilisateur en copie
        ->andWhere('(msg.author = :idUser or msg.recipient = :idUser or '.
                $qb->expr()->in(
                    ':idUser',
                    $qb1->select('IDENTITY(cp.user)')->distinct()
                        ->from('App:Copy', 'cp')
                        ->andWhere('cp.message = msg.id')->getDQL().')'
                )
            )
        ->setParameter('idUser', $idUser)
        ->setParameter('idUser', $idUser)
        ->setParameter('project', $project);
        if($isGeneral){
            $qb->andWhere('msg.isGeneral = :isGeneral')
            ->setParameter('isGeneral', $isGeneral);
        }
        if($isThematic){
            $qb->andWhere('msg.isThematic = :isThematic')
            ->setParameter('isThematic', $isThematic);
        }

        // Joindre la table des tags
        $qb->select('DISTINCT t.id, t.libelle, t.createdAt, t.updatedAt')
        ->addSelect("LOWER(t.libelle) AS lowerLibelle") // Appliquer LOWER() pour insensibilité à la casse
        ->orderBy('t.updatedAt', 'DESC');

        // Filtrer par projet spécifié
        
        

        // Exécuter la requête et retourner le résultat
        $result = $qb->getQuery()->getResult();

        // Retourner les tags trouvés
        return $result;
    }



    public function GetDocumentTypesForMessages($idUser, $project = null, $idtag = null, $author = null, $recipient = null, $copyUser = null, $isAnswered = null)
    {
        // Créer le QueryBuilder
        $qb = $this->createQueryBuilder('msg');
        $qb1 = $this->createQueryBuilder('cp0');

        // Joindre la table UserProject pour vérifier que l'utilisateur est membre du projet
        $qb->innerJoin('App:UserProject', 'up', 'WITH', 'up.project = msg.project')
        ->andWhere('up.user = :idUser')
        ->andWhere('up.status = :status')
        ->andWhere('msg.isMessageDisabled = false')
        ->andWhere('(msg.author = :idUser or msg.recipient = :idUser or '.
                $qb->expr()->in(
                    ':idUser',
                    $qb1->select('IDENTITY(cp.user)')->distinct()
                        ->from('App:Copy', 'cp')
                        ->andWhere('cp.message = msg.id')->getDQL().')'
                )
            )
        ->setParameter('idUser', $idUser)
        ->setParameter('status', UserProject::STATUS_ACCEPTED);

        // Si un projet est spécifié, ajouter la condition dans la sous-requête
        if (is_object($project)) {
            $qb->andWhere('msg.project = :project')
            ->setParameter('project', $project);
        }

        // Si un auteur est spécifié, ajouter la condition
        if (is_object($author)) {
            $qb->andWhere('msg.author = :author')
            ->setParameter('author', $author);
        }

        // Si un récepteur est spécifié, ajouter la condition
        if (is_object($recipient)) {
            $qb->andWhere('msg.recipient = :recipient')
            ->setParameter('recipient', $recipient);
        }

        // Si un tag est spécifié, ajouter la condition
        if ($idtag !== null) {
            $qb->innerJoin('msg.tags', 't')
            ->andWhere('t.id = :idtag')
            ->setParameter('idtag', $idtag);
        }

        // Si un utilisateur en copie est spécifié, joindre la table Copy et filtrer par l'utilisateur
        if (is_object($copyUser)) {
            $qb->innerJoin('msg.copy', 'copy')
            ->andWhere('copy.user = :copyUser')
            ->setParameter('copyUser', $copyUser);
        }

        // Filtrer par statut de réponse (répondu ou non répondu)
        /*
        if ($isAnswered !== null) {
            $qb->andWhere('msg.isMessageAnswered = :isAnswered')
            ->setParameter('isAnswered', $isAnswered);
        }*/

        
        $qb->leftJoin('msg.filegeneric', 'fg')
        ->select('fg.extension', 'fg.extensionfile', 'msg.text');  
        //->addGroupBy('fg.extension');

        
        $result = $qb->getQuery()->getResult();

        
        $documentTypes = [];
        $existed = false;
        foreach ($result as $message) {
            //$documentTypes[] = $message['extension'];
            if ($this->containsLink($message['text'])) {
                if($existed == false){
                    $documentTypes[] = 'http';  // Ajouter "link" si un lien est trouvé
                    $existed = true;
                }
            }
            if(substr($message['extension'], 0, strlen('video')) === 'video'){
                $documentTypes[] = "video";
            } else if(substr($message['extension'], 0, strlen('image')) === 'image' || substr($message['extension'], 0, strlen('heic')) === 'heic'){
                $documentTypes[] = "image";
            } else if(substr($message['extension'], 0, strlen('audio')) === 'audio'){
                $documentTypes[] = "audio";
            } else if(strpos($message['extension'], 'pdf') !== false){
                $documentTypes[] = "pdf";
            } else if(substr($message['extensionfile'], 0, strlen('zip')) === 'zip' || substr($message['extensionfile'], 0, strlen('rar')) === 'rar'){
                $documentTypes[] = "rar";
            } else if(substr($message['extensionfile'], 0, strlen('doc')) === 'doc' || substr($message['extensionfile'], 0, strlen('odt')) === 'odt' || strpos($message['extensionfile'], 'word') !== false){
                $documentTypes[] = "word";
            } else if(substr($message['extensionfile'], 0, strlen('xl')) === 'xl' || substr($message['extensionfile'], 0, strlen('csv')) === 'csv'){
                $documentTypes[] = "excel";
            } else if(substr($message['extensionfile'], 0, strlen('ppt')) === 'ppt'){
                $documentTypes[] = "presentation";
            } else if(substr($message['extension'], 0, strlen('text')) === 'text'){
                $documentTypes[] = "text";
            } else if($message['extensionfile'] != null){
                $documentTypes[] = $message['extension'];
            }
        }

        $documentTypes = array_unique($documentTypes);

        
        return $documentTypes;
    }

    // Fonction pour détecter si un texte contient un lien
    private function containsLink($text) {
        // Expression régulière pour détecter les URLs
        $pattern = '/https?:\/\/[a-zA-Z0-9\-\.]+\.[a-zA-Z]{2,6}([\/\w\-\?\=\&\%\#]*)?/';
        
        // Tester si le texte contient une URL
        return preg_match($pattern, $text) === 1;
    }


    public function GetMessageStatus($idUser, $project = null, $idtag, $author = null, $recipient = null, $copyUser = null)
    {
        // Créer le QueryBuilder
        $qb = $this->createQueryBuilder('msg');

        // Joindre la table UserProject pour vérifier que l'utilisateur est membre du projet
        $qb->innerJoin('App:UserProject', 'up', 'WITH', 'up.project = msg.project')
        ->andWhere('up.user = :idUser')
        ->andWhere('up.status = :status')
        ->andWhere('msg.isMettingMessage = false')
        ->andWhere('msg.isActionMessage = false')
        ->andWhere('msg.isMessageDisabled = false')
        ->andWhere('msg.type = :type')
        ->setParameter('type', 'QUESTION')
        ->setParameter('idUser', $idUser)
        ->setParameter('status', UserProject::STATUS_ACCEPTED);

        // Si un projet est spécifié, ajouter la condition dans la sous-requête
        if (is_object($project)) {
            $qb->andWhere('msg.project = :project')
            ->setParameter('project', $project);
        }

        // Si un auteur est spécifié, ajouter la condition
        if (is_object($author)) {
            $qb->andWhere('msg.author = :author')
            ->setParameter('author', $author);
        }

        if ($idtag !== null) {
            $qb->innerJoin('msg.tags', 't')
               ->andWhere('t.id = :idtag')
               ->setParameter('idtag', $idtag);
        }

        // Si un membre en copie est spécifié, joindre la table Copy et filtrer par l'utilisateur
        if (is_object($copyUser)) {
            $qb->innerJoin('msg.copy', 'copy')
            ->andWhere('copy.user = :copyUser')
            ->setParameter('copyUser', $copyUser);
        }

        // Sélectionner distinctement les statuts de réponse (ismessageanswered)
        $qb->select('DISTINCT msg.isMessageAnswered')
        ->addGroupBy('msg.isMessageAnswered');
        
        // Exécuter la requête
        $result = $qb->getQuery()->getResult();

        // Vérifier les résultats et déterminer le statut global
        $answered = false;
        $unanswered = false;
        
        foreach ($result as $status) {
            if ($status['isMessageAnswered'] == 1) {
                $answered = true;
            } elseif ($status['isMessageAnswered'] == 0) {
                $unanswered = true;
            }
        }

        // Retourner le statut global
        if ($answered && $unanswered) {
            return 'Mixte'; // Certains sont répondus, d'autres non répondus
        } elseif ($answered) {
            return 'Répondu'; // Tous les messages sont répondus
        } else {
            return 'Non répondu'; // Tous les messages ne sont pas répondus
        }
    }

    public function GetBlocsTypesForMessages($idUser, $project = null, $isMessageAnswered, $isMessageDisabled = false, $typemessage = null)
    {
        // Créer le QueryBuilder
        $qb = $this->createQueryBuilder('msg')
        ->select('DISTINCT msg.isGeneral, msg.isThematic')
        ->innerJoin('App:UserProject', 'up', 'WITH', 'up.project = msg.project')
        ->andWhere('up.user = :idUser')
        ->andWhere('up.status = :status')
        ->andWhere('msg.isMettingMessage = false')
        ->andWhere('msg.isActionMessage = false')
        ->andWhere('msg.isMessageDisabled = :isMessageDisabled')
        ->setParameter('isMessageDisabled', $isMessageDisabled)
        ->setParameter('idUser', $idUser)
        ->setParameter('status', UserProject::STATUS_ACCEPTED);

        // Si un projet est spécifié, ajouter la condition dans la sous-requête
        if (is_object($project)) {
            $qb->andWhere('msg.project = :project')
            ->setParameter('project', $project);
        }

        if ($isMessageAnswered !== null) {
            $qb->andWhere('msg.isMessageAnswered = :isMessageAnswered')
            ->setParameter('isMessageAnswered', $isMessageAnswered);
        }

        if ($typemessage !== null) {
            $qb->andWhere('msg.type = :typemessage')
            ->setParameter('typemessage', $typemessage);
        }
        
        // Exécuter la requête
        $results = $qb->getQuery()->getArrayResult();

        // Mapping logique vers des labels lisibles
        $types = [];

        foreach ($results as $res) {
            if ($res['isGeneral'] && $res['isThematic']) {
                $types[] = 'team';
            } elseif ($res['isGeneral'] && !$res['isThematic']) {
                $types[] = 'general';
            } elseif (!$res['isGeneral'] && !$res['isThematic']) {
                $types[] = 'face';
            }
        }

        return array_unique($types); // éviter les doublons
        /*
        // Vérifier les résultats et déterminer le statut global
        $answered = false;
        $unanswered = false;
        
        foreach ($result as $status) {
            if ($status['isMessageAnswered'] == 1) {
                $answered = true;
            } elseif ($status['isMessageAnswered'] == 0) {
                $unanswered = true;
            }
        }

        // Retourner le statut global
        if ($answered && $unanswered) {
            return 'Mixte'; // Certains sont répondus, d'autres non répondus
        } elseif ($answered) {
            return 'Répondu'; // Tous les messages sont répondus
        } else {
            return 'Non répondu'; // Tous les messages ne sont pas répondus
        }*/
    }


    public function getMessageToNotify($action = false){
        $qb = $this->createQueryBuilder('m');
        $qb->where('m.relance1 = CURRENT_DATE() or m.relance2 = CURRENT_DATE() or m.relance3 = CURRENT_DATE()');
        $qb->andWhere('m.type = :QUESTION');
        $qb->andWhere('m.isMessageAnswered = :UNANSWERED');
        /*
        if($action){
            $qb->andWhere('m.isActionMessage = :ACTION');
            $qb->andWhere('m.actionStatus not in :STATUS_ACTION');
            $qb->setParameter('ACTION', true);
            $qb->setParameter('STATUS_ACTION', [Message::STATUS_DONE, Message::STATUS_TOVALIDATE]);
        }*/
        $qb->setParameter('QUESTION', Message::TYPE_QESTION);
        $qb->setParameter('UNANSWERED', false);
        return $qb->getQuery()->getResult();
    }

    public function getMessageDeadlineToNotify($action = false){
        $qb = $this->createQueryBuilder('m');
        $qb->where('m.deadline = CURRENT_DATE()');
        $qb->andWhere('m.type = :QUESTION');
        $qb->andWhere('m.isMessageAnswered = :UNANSWERED');
        /*
        if($action){
            $qb->andWhere('m.isActionMessage = :ACTION');
            $qb->andWhere('m.actionStatus not in :STATUS_ACTION');
            $qb->setParameter('ACTION', true);
            $qb->setParameter('STATUS_ACTION', [Message::STATUS_DONE, Message::STATUS_TOVALIDATE]);
        }*/
        $qb->setParameter('QUESTION', Message::TYPE_QESTION);
        $qb->setParameter('UNANSWERED', false);
        return $qb->getQuery()->getResult();
    }

    public function getLastProposition($idquestion)
    {
        $qb = $this->createQueryBuilder('b');
        $qb->where('b.question = :idquestion or (b.parentItem = :idquestion and b.isProposal = true)')
            ->setParameter('idquestion', $idquestion)
            ->orderBy('b.numberProposal', 'DESC')
            ->setMaxResults(1);
        $number = $qb->getQuery()->getResult();

        return $number;
    }

    /*
    public function getMessagesSent($idproj, $page = 1, $perPage = 30, $userId)
    {
        $queryBuilder = $this->createQueryBuilder('m')
            ->leftJoin('App\Entity\Message', 'r', 'WITH', 'm.id = r.parentItem AND r.type = :answerType')
            ->where('m.isMessageDisabled= :disabled and m.isActionMessage = :actionmsg and m.isMettingMessage = :ismeeting and m.project = :proj and m.author = :userId and m.type =:type and (( m.isMessageAnswered = :answered) or (m.isMessageAnswered = :answered2 and r.isRecipientRead = :read))')
            ->setParameter('userId', $userId)
            ->setParameter('disabled', 0)
            ->setParameter('actionmsg', 0)
            ->setParameter('ismeeting', 0)
            ->setParameter('proj', $idproj)
            ->setParameter('userId', $userId)
            ->setParameter('answered', 0)
            ->setParameter('answered2', 1)
            ->setParameter('type', 'QUESTION')
            ->setParameter('answerType', 'ANSWER')
            ->setParameter('read', 0)
            ->setFirstResult(($page - 1) * $perPage)
            ->setMaxResults($perPage);

        $query = $queryBuilder->getQuery();
        $sql = $query->getSQL();
        dump($sql);

        return $query->getResult();
    }*/

    public function getNbrNotAnswered($idproj, $page = 1, $perPage = 30, $userId)
    {
        $queryBuilder = $this->createQueryBuilder('m')
            ->where('m.isMessageDisabled= :disabled and m.isActionMessage = :actionmsg and m.isMettingMessage = :ismeeting and m.project = :proj and m.type = :type and m.isMessageAnswered = :answered and ( m.author = :userId or m.recipient = :userId)')
            ->setParameter('userId', $userId)
            ->setParameter('disabled', 0)
            ->setParameter('actionmsg', 0)
            ->setParameter('ismeeting', 0)
            ->setParameter('proj', $idproj)
            ->setParameter('answered', 0)
            ->setParameter('type', 'QUESTION');/*
            ->setFirstResult(($page - 1) * $perPage)
            ->setMaxResults($perPage);
            */

        $query = $queryBuilder->getQuery();

        return $query->getResult();
    }

    public function getMessagesSent($idproj, $page = 1, $perPage = 30, $userId)
    {
        $queryBuilder = $this->createQueryBuilder('m')
            ->where('m.isMessageDisabled= :disabled and m.isActionMessage = :actionmsg and m.isMettingMessage = :ismeeting and m.project = :proj and m.author = :userId and m.type =:type and (m.isReadAnswer = :read and m.isMessageAnswered = :answered2)')
            ->setParameter('userId', $userId)
            ->setParameter('disabled', 0)
            ->setParameter('actionmsg', 0)
            ->setParameter('ismeeting', 0)
            ->setParameter('proj', $idproj)
            ->setParameter('userId', $userId)
            //->setParameter('answered', 0)
            ->setParameter('answered2', 1)
            ->setParameter('type', 'QUESTION')
            ->setParameter('read', 0);/*
            ->setFirstResult(($page - 1) * $perPage)
            ->setMaxResults($perPage);
            */

        $query = $queryBuilder->getQuery();

        return $query->getResult();
    }

    public function getMessagesRecUnread($idproj, $page = 1, $perPage = 30, $userId)
    {
        $queryBuilder = $this->createQueryBuilder('m')
            ->where('m.isActionMessage = :actionmsg and m.isMettingMessage = :ismeeting and m.project = :proj and m.recipient = :userId and m.isMessageDisabled= :disbaled and m.isMessageAnswered = :answered and m.type =:type and m.isThematic = :isthematic and m.isGeneral = :isgeneral')
            ->setParameter('actionmsg', 0)
            ->setParameter('ismeeting', 0)
            ->setParameter('proj', $idproj)
            ->setParameter('userId', $userId)
            ->setParameter('disbaled', 0)
            ->setParameter('answered', 0)
            ->setParameter('isthematic', 0)
            ->setParameter('isgeneral', 0)
            ->setParameter('type', 'QUESTION');/*
            ->setFirstResult(($page - 1) * $perPage)
            ->setMaxResults($perPage);*/

        $query = $queryBuilder->getQuery();

        return $query->getResult();
    }

    public function getMessagesReceive($idproj, $page = 1, $perPage = 30, $userId)
    {
        $queryBuilder = $this->createQueryBuilder('m')
            ->where('m.isActionMessage = :actionmsg and m.isMettingMessage = :ismeeting and m.project = :proj and m.recipient = :userId and m.isMessageDisabled= :disbaled and m.isRecipientRead = :read and m.type =:type')
            ->setParameter('actionmsg', 0)
            ->setParameter('ismeeting', 0)
            ->setParameter('proj', $idproj)
            ->setParameter('userId', $userId)
            ->setParameter('disbaled', 0)
            ->setParameter('read', 0)
            ->setParameter('type', 'ANSWER');/*
            ->setFirstResult(($page - 1) * $perPage)
            ->setMaxResults($perPage);*/

        $query = $queryBuilder->getQuery();

        return $query->getResult();
    }

    public function getMessagesCopy($idproj, $page = 1, $perPage = 30, $userId)
    {
        $queryBuilder = $this->createQueryBuilder('m')
           ->leftJoin('m.copy', 'c')
           ->andWhere('c.user = :userId and m.isMessageDisabled= :disabled and m.project = :proj and (m.type =:type or m.type =:type2) and c.isRead = :read and m.isActionMessage = :actionmsg and m.isMettingMessage = :ismeeting')
           ->setParameter('userId', $userId)
           ->setParameter('type', 'ANSWER')
           ->setParameter('type2', 'QUESTION')
           ->setParameter('read', 0)
           ->setParameter('proj', $idproj)
           ->setParameter('disabled', 0)
           ->setParameter('actionmsg', 0)
           ->setParameter('ismeeting', 0);/*
           ->setFirstResult(($page - 1) * $perPage)
           ->setMaxResults($perPage);*/

        $query = $queryBuilder->getQuery();

        return $query->getResult();
    }

    public function getMessagesComment($idproj, $page = 1, $perPage = 30, $userId)
    {
        $queryBuilder = $this->createQueryBuilder('m')
            ->leftJoin('m.copy', 'c')
            ->where('c.user = :userId and m.isMessageDisabled= :disabled and m.project = :proj and m.type =:type and c.isRead = :read and m.isActionMessage = :actionmsg and m.isMettingMessage = :ismeeting')
            ->setParameter('userId', $userId)
            ->setParameter('type', 'COMMENT')
            ->setParameter('proj', $idproj)
            ->setParameter('disabled', 0)
            ->setParameter('actionmsg', 0)
            ->setParameter('ismeeting', 0)
            ->setParameter('read', 0);/*
            ->setFirstResult(($page - 1) * $perPage)
            ->setMaxResults($perPage);*/

        $query = $queryBuilder->getQuery();

        return $query->getResult();
    }

    public function getMessagesSentGl($page = 1, $perPage = 30, $userId)
    {
        $queryBuilder = $this->createQueryBuilder('m')
            ->where('m.isActionMessage = :actionmsg and m.isMettingMessage = :ismeeting and m.author = :userId and m.isMessageDisabled= :disbaled and m.isMessageAnswered = :answered and m.type =:type and m.isThematic = :isthematic and m.isGeneral = :isgeneral')
            ->setParameter('actionmsg', 0)
            ->setParameter('ismeeting', 0)
            ->setParameter('isthematic', 0)
            ->setParameter('isgeneral', 0)
            ->setParameter('userId', $userId)
            ->setParameter('disbaled', 0)
            ->setParameter('answered', 0)
            ->setParameter('type', 'QUESTION');/*
            ->setFirstResult(($page - 1) * $perPage)
            ->setMaxResults($perPage);*/

        $query = $queryBuilder->getQuery();

        return $query->getResult();
    }

    public function getMessagesReceivedGl($page = 1, $perPage = 30, $userId)
    {
        $queryBuilder = $this->createQueryBuilder('m')
            ->innerJoin('m.project', 'p')
            ->innerJoin('p.userProject', 'up')
            ->andWhere('up.user = :userId')  // L'utilisateur doit être dans un projet
            ->andWhere('up.status = :status')
            ->andWhere('m.isActionMessage = :actionmsg and m.isMettingMessage = :ismeeting and m.recipient = :userId and m.isMessageDisabled= :disbaled and m.isMessageAnswered = :answered and m.type =:type and m.isThematic = :isthematic and m.isGeneral = :isgeneral')
            ->setParameter('actionmsg', 0)
            ->setParameter('ismeeting', 0)
            ->setParameter('userId', $userId)
            ->setParameter('disbaled', 0)
            ->setParameter('answered', 0)
            ->setParameter('isthematic', 0)
            ->setParameter('isgeneral', 0)
            ->setParameter('status', 'ACCEPTED')
            ->setParameter('type', 'QUESTION');/*
            ->setFirstResult(($page - 1) * $perPage)
            ->setMaxResults($perPage);*/

        $query = $queryBuilder->getQuery();

        return $query->getResult();
    }

    public function getMessagesCopyGl($page = 1, $perPage = 30, $userId)
    {
        $queryBuilder = $this->createQueryBuilder('m')
           ->innerJoin('m.copy', 'c')
           ->innerJoin('m.project', 'p')
           ->innerJoin('p.userProject', 'up')
           ->andWhere('up.user = :userId')  // L'utilisateur doit être dans un projet
           ->andWhere('up.status = :status') 
           ->andWhere('c.user = :userId and m.isMessageDisabled= :disabled and (m.type =:type2) and c.isRead = :read and m.isActionMessage = :actionmsg and m.isMettingMessage = :ismeeting')
           ->setParameter('userId', $userId)
           ->setParameter('type2', 'QUESTION')
           ->setParameter('read', 0)
           ->setParameter('disabled', 0)
           ->setParameter('actionmsg', 0)
           ->setParameter('status', 'ACCEPTED')
           ->setParameter('ismeeting', 0);/*
           ->setFirstResult(($page - 1) * $perPage)
           ->setMaxResults($perPage);*/

        $query = $queryBuilder->getQuery();

        return $query->getResult();
    }

    public function getMessagesCommentGl($page = 1, $perPage = 30, $userId)
    {
        $queryBuilder = $this->createQueryBuilder('m')
            ->leftJoin('m.copy', 'c')
            ->innerJoin('m.project', 'p')
            ->innerJoin('p.userProject', 'up')
            ->andWhere('up.user = :userId')  // L'utilisateur doit être dans un projet
            ->andWhere('up.status = :status') 
            ->andWhere('c.user = :userId and m.isMessageDisabled= :disabled and m.type =:type and c.isRead = :read and m.isActionMessage = :actionmsg and m.isMettingMessage = :ismeeting')
            ->setParameter('userId', $userId)
            ->setParameter('type', 'COMMENT')
            ->setParameter('disabled', 0)
            ->setParameter('actionmsg', 0)
            ->setParameter('ismeeting', 0)
            ->setParameter('status', 'ACCEPTED')
            ->setParameter('read', 0);/*
            ->setFirstResult(($page - 1) * $perPage)
            ->setMaxResults($perPage);*/

        $query = $queryBuilder->getQuery();

        return $query->getResult();
    }

    public function getAllMessagesSent($page = 1, $perPage = 30, $userId)
    {
        $queryBuilder = $this->createQueryBuilder('m')
            ->where('m.isMessageDisabled= :disabled and m.isActionMessage = :actionmsg and m.isMettingMessage = :ismeeting and m.author = :userId and m.type =:type and (( m.isMessageAnswered = :answered  ) or (m.isReadAnswer = :read and m.isMessageAnswered = :answered2))')
            ->setParameter('userId', $userId)
            ->setParameter('disabled', 0)
            ->setParameter('actionmsg', 0)
            ->setParameter('ismeeting', 0)
            ->setParameter('userId', $userId)
            ->setParameter('answered', 0)
            ->setParameter('answered2', 1)
            ->setParameter('type', 'QUESTION')
            ->setParameter('read', 0);/*
            ->setFirstResult(($page - 1) * $perPage)
            ->setMaxResults($perPage);
            */

        $query = $queryBuilder->getQuery();

        return $query->getResult();
    }

    public function getAllMessagesReceive($page = 1, $perPage = 30, $userId)
    {
        $queryBuilder = $this->createQueryBuilder('m')
            ->where('m.isActionMessage = :actionmsg and m.isMettingMessage = :ismeeting and m.recipient = :userId and m.isMessageDisabled= :disbaled and m.isMessageAnswered = :answered and m.type =:type')
            ->setParameter('actionmsg', 0)
            ->setParameter('ismeeting', 0)
            ->setParameter('userId', $userId)
            ->setParameter('disbaled', 0)
            ->setParameter('answered', 0)
            ->setParameter('type', 'QUESTION');/*
            ->setFirstResult(($page - 1) * $perPage)
            ->setMaxResults($perPage);*/

        $query = $queryBuilder->getQuery();

        return $query->getResult();
    }

    public function getAllMessagesCopy($page = 1, $perPage = 30, $userId)
    {
        $queryBuilder = $this->createQueryBuilder('m')
           ->leftJoin('m.copy', 'c')
           ->andWhere('c.user = :userId and m.isMessageDisabled= :disabled and (m.type =:type or m.type =:type2) and c.isRead = :read and m.isActionMessage = :actionmsg and m.isMettingMessage = :ismeeting')
           ->setParameter('userId', $userId)
           ->setParameter('type', 'ANSWER')
           ->setParameter('type2', 'QUESTION')
           ->setParameter('read', 0)
           ->setParameter('disabled', 0)
           ->setParameter('actionmsg', 0)
           ->setParameter('ismeeting', 0);/*
           ->setFirstResult(($page - 1) * $perPage)
           ->setMaxResults($perPage);*/

        $query = $queryBuilder->getQuery();

        return $query->getResult();
    }

    public function getAllMessagesComment($page = 1, $perPage = 30, $userId)
    {
        $queryBuilder = $this->createQueryBuilder('m')
            ->leftJoin('m.copy', 'c')
            ->where('c.user = :userId and m.isMessageDisabled= :disabled and m.type =:type and c.isRead = :read and m.isActionMessage = :actionmsg and m.isMettingMessage = :ismeeting')
            ->setParameter('userId', $userId)
            ->setParameter('type', 'COMMENT')
            ->setParameter('disabled', 0)
            ->setParameter('actionmsg', 0)
            ->setParameter('ismeeting', 0)
            ->setParameter('read', 0);/*
            ->setFirstResult(($page - 1) * $perPage)
            ->setMaxResults($perPage);*/

        $query = $queryBuilder->getQuery();

        return $query->getResult();
    }

    

}
