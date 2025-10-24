<?php

namespace App\Repository;

use Doctrine\ORM\EntityRepository;
use ApiPlatform\Core\Bridge\Doctrine\Orm\Paginator;
use Doctrine\ORM\Tools\Pagination\Paginator as DoctrinePaginator;
use Doctrine\Common\Collections\Criteria;
use App\Entity\UserProject;
use App\Entity\Message;

class UserRepository extends EntityRepository
{
    
    public function findCompanyAndExternalUsers($companyId, $user)
    {
        $qb = $this->createQueryBuilder('u');

        // Sous-requête : Récupérer les projets auxquels l'utilisateur connecté participe
        $subQuery = $this->_em->createQueryBuilder()
            ->select('IDENTITY(up.project)')
            ->from('App:UserProject', 'up')
            ->where('up.user = :currentUser');

        // Sélectionner les utilisateurs qui sont :
        // - Soit dans l'entreprise en question
        // - Soit externes mais ayant un projet en commun avec l'utilisateur
        $qb->where('u.company = :companyId')
        ->orWhere($qb->expr()->in(
            'u.id',
            $this->_em->createQueryBuilder()
                ->select('IDENTITY(up2.user)')
                ->from('App:UserProject', 'up2')
                ->where($qb->expr()->in('up2.project', $subQuery->getDQL()))
                ->getDQL()
        ))
        ->setParameter('companyId', $companyId)
        ->setParameter('currentUser', $user);
        $qb->orderBy('u.familyName', 'ASC');

        return $qb->getQuery()->getResult();
    }



    public function searchUserMine($idUser, $firstResult, $itemPerPage, $keyword = '')
    {
        $qb2 = $this->_em->createQueryBuilder();
        $qb3 = $this->_em->createQueryBuilder();
        $qb = $this->createQueryBuilder('b');
        $qb->where(
                $qb->expr()->in(
                    'b.id',
                    $qb2->select('IDENTITY(up2.user)')->distinct()
                        ->from('App:UserProject', 'up2')
                        ->where(
                            $qb->expr()->in(
                                'up2.project',
                                $qb3->select('IDENTITY(up3.project)')->distinct()
                                    ->from('App:UserProject', 'up3')
                                    ->where('up3.user = :idUser')
                                    ->andwhere('up3.status = :status')
                                    ->getDQL()
                            )
                        )->getDQL()
                )
            );

        if ('' != $keyword) {
            $qb->andWhere('b.givenName LIKE :keyword or b.familyName LIKE :keyword or b.email LIKE :keyword')
                    ->setParameter('keyword', "%$keyword%");
        }
        $qb->orderBy('b.givenName', 'ASC');
        $qb->setParameter('idUser', $idUser);
        $qb->setParameter('status', 'ACCEPTED');

        $criteria = Criteria::create()
                ->setFirstResult($firstResult)
                ->setMaxResults($itemPerPage);
        $qb->addCriteria($criteria);

        return new Paginator(new DoctrinePaginator($qb));
    }

    public function getCountSameFullname($givenName, $familyName, $email)
    {
        $qb = $this->createQueryBuilder('b');
        $qb->select('MAX(b.position)')
            ->where('(b.givenName = :givenName and b.familyName = :familyName) and b.email != :email')
            ->setParameter('givenName', $givenName)
            ->setParameter('familyName', $familyName)
            ->setParameter('email', $email);
        $number = $qb->getQuery()->getSingleScalarResult();
        $number = ('' == $number) ? 0 : $number;

        return $number;
    }

    public function countBy(array $criteria)
    {
        $persister = $this->_em->getUnitOfWork()->getEntityPersister($this->_entityName);
        return $persister->count($criteria);
    }

    public function GetUserPorters($iduser, $project, $subject, $idmanager = NULL){
        $qb0 = $this->createQueryBuilder('usr');
        $qb = $this->_em->createQueryBuilder();
        $qb3 = $this->_em->createQueryBuilder();
            $qb3->select('IDENTITY(up3.project)')->distinct()
            ->from('App:UserProject', 'up3')
            ->where('up3.user = :idUser')
            ->andWhere('up3.status = :status');
        if (is_object($project)) {
            $qb3->andWhere('up3.project = :project');
            $qb0->setParameter('project', $project);
        }
        $subquery = $qb3->getDQL();
        $qb->select('IDENTITY(up2.user)')->distinct()
                    ->from('App:UserProject', 'up2')
                    ->innerJoin('App:Message', 'msg', 'WITH', 'up2.user = msg.recipient')
                    ->where(
                        $qb->expr()->in(
                            'msg.project',
                            $subquery
                        )
                        );
                    if($idmanager) {
                        $qb->andWhere('msg.author = :manager');
                    }
                    $qb->andWhere('up2.status = :status')
                    ->andWhere('msg.isActionMessage = true')
                    ->andWhere('msg.isProposal != true');
        $qb0->select()->where(
            $qb0->expr()->in(
                'usr.id',
                $qb->getDQL()
            ));
            
        $qb0->setParameter('idUser', $iduser);
        if($idmanager) {
            $qb0->setParameter('manager', $idmanager);
        }
        $qb0->setParameter('status', UserProject::STATUS_ACCEPTED);
        return $qb0->getQuery()->getResult();

        /*
        if ( is_object($project) ) {
            $qb->andWhere('msg.project = :project');
            $qb->setParameter('project', $project);
        }
        */
    }

    public function GetUserManagers($iduser, $project, $subject){
        $qb0 = $this->createQueryBuilder('usr');
        $qb = $this->_em->createQueryBuilder();
        $qb3 = $this->_em->createQueryBuilder();
            $qb3->select('IDENTITY(up3.project)')->distinct()
            ->from('App:UserProject', 'up3')
            ->where('up3.user = :idUser')
            ->andWhere('up3.status = :status');
        if (is_object($project)) {
            $qb3->andWhere('up3.project = :project');
            $qb0->setParameter('project', $project);
        }
        $subquery = $qb3->getDQL();
        $qb0->select()->where(
            $qb0->expr()->in(
                'usr.id',
                $qb->select('IDENTITY(up2.user)')->distinct()
                    ->from('App:UserProject', 'up2')
                    ->innerJoin('App:Message', 'msg', 'WITH', 'up2.user = msg.author')
                    ->where(
                        $qb->expr()->in(
                            'msg.project',
                            $subquery
                        )
                    )
                    ->andWhere('up2.status = :status')
                    ->andWhere('msg.type = :type')
                    ->andWhere('msg.isActionMessage = true')->getDQL()
            ));
        $qb0->setParameter('idUser', $iduser);
        $qb0->setParameter('type', Message::TYPE_QESTION);
        $qb0->setParameter('status', UserProject::STATUS_ACCEPTED);
        return $qb0->getQuery()->getResult();

        /*
        if ( is_object($project) ) {
            $qb->andWhere('msg.project = :project');
            $qb->setParameter('project', $project);
        }
        */
    }

    //---------
    public function GetUserTransmitters($iduser, $project, $idtag, $isThematic = null, $isGeneral = null)
    {
        $qb0 = $this->createQueryBuilder('usr'); // On sélectionne des utilisateurs
        $qb = $this->_em->createQueryBuilder();  // Sous-requête sur les messages
        $qb3 = $this->_em->createQueryBuilder(); // Sous-requête pour les projets de l'utilisateur

        // Sous-requête pour obtenir les projets de l'utilisateur connecté
        $qb3->select('IDENTITY(up3.project)')
            ->distinct()
            ->from('App:UserProject', 'up3')
            ->where('up3.user = :idUser')
            ->andWhere('up3.status = :status');

        if (is_object($project)) {
            $qb3->andWhere('up3.project = :project');
            $qb0->setParameter('project', $project);
        }

        $subquery = $qb3->getDQL();

        // Sous-requête pour obtenir les IDs des auteurs de messages valides
        $qb->select('IDENTITY(up2.user)')
            ->distinct()
            ->from('App:UserProject', 'up2')
            ->innerJoin('App:Message', 'msg', 'WITH', 'up2.user = msg.author')
            ->innerJoin('msg.tags', 't', 'WITH', $idtag !== null ? 't.id = :idtag' : '1=1')
            ->where(
                $qb->expr()->in('msg.project', $subquery)
            )
            ->andWhere('up2.status = :status')
            ->andWhere('msg.type = :type')
            ->andWhere('msg.isMettingMessage = false')
            ->andWhere('msg.isMessageDisabled = false')
            ->andWhere('msg.isActionMessage = false');

        if ($isGeneral !== null) {
            $qb->andWhere('msg.isGeneral = :isGeneral');
            $qb0->setParameter('isGeneral', $isGeneral);
        }

        if ($isThematic !== null) {
            $qb->andWhere('msg.isThematic = :isThematic');
            $qb0->setParameter('isThematic', $isThematic);
        }

        if ($idtag !== null) {
            $qb0->setParameter('idtag', $idtag);
        }

        // On termine le QueryBuilder principal qui filtre les utilisateurs
        $qb0->select('usr')
            ->where(
                $qb0->expr()->in('usr.id', $qb->getDQL())
            )
            ->setParameter('idUser', $iduser)
            ->setParameter('type', Message::TYPE_QESTION)
            ->setParameter('status', UserProject::STATUS_ACCEPTED);

        return $qb0->getQuery()->getResult();
    }

    //---------
    public function GetUserTransmittersDoc($iduser, $project, $idtag, $isThematic = null, $isGeneral = null)
    {
        $qb0 = $this->createQueryBuilder('usr'); // On sélectionne des utilisateurs
        $qb = $this->_em->createQueryBuilder();  // Sous-requête sur les messages
        $qb3 = $this->_em->createQueryBuilder(); // Sous-requête pour les projets de l'utilisateur

        // Sous-requête pour obtenir les projets de l'utilisateur connecté
        $qb3->select('IDENTITY(up3.project)')
            ->distinct()
            ->from('App:UserProject', 'up3')
            ->where('up3.user = :idUser')
            ->andWhere('up3.status = :status');

        if (is_object($project)) {
            $qb3->andWhere('up3.project = :project');
            $qb0->setParameter('project', $project);
        }

        $subquery = $qb3->getDQL();

        // Sous-requête pour obtenir les IDs des auteurs de messages valides
        $qb->select('IDENTITY(up2.user)')
            ->distinct()
            ->from('App:UserProject', 'up2')
            ->innerJoin('App:Message', 'msg', 'WITH', 'up2.user = msg.author')
            ->innerJoin('msg.filegeneric', 'f')
            ->innerJoin('msg.tags', 't', 'WITH', $idtag !== null ? 't.id = :idtag' : '1=1')
            ->where(
                $qb->expr()->in('msg.project', $subquery)
            )
            ->andWhere('up2.status = :status')
            ->andWhere('msg.type = :type')
            ->andWhere('msg.isMettingMessage = false')
            ->andWhere('msg.isMessageDisabled = false')
            ->andWhere('msg.isActionMessage = false');

        if ($isGeneral !== null) {
            $qb->andWhere('msg.isGeneral = :isGeneral');
            $qb0->setParameter('isGeneral', $isGeneral);
        }

        if ($isThematic !== null) {
            $qb->andWhere('msg.isThematic = :isThematic');
            $qb0->setParameter('isThematic', $isThematic);
        }

        if ($idtag !== null) {
            $qb0->setParameter('idtag', $idtag);
        }

        // On termine le QueryBuilder principal qui filtre les utilisateurs
        $qb0->select('usr')
            ->where(
                $qb0->expr()->in('usr.id', $qb->getDQL())
            )
            ->setParameter('idUser', $iduser)
            ->setParameter('type', Message::TYPE_QESTION)
            ->setParameter('status', UserProject::STATUS_ACCEPTED);

        return $qb0->getQuery()->getResult();
    }
    /*
    public function GetUserTransmitters($iduser, $project, $idtag, $isThematic = null, $isGeneral = null){
        $qb0 = $this->createQueryBuilder('usr');
        $qb = $this->_em->createQueryBuilder();
        $qb3 = $this->_em->createQueryBuilder();
            $qb3->select('IDENTITY(up3.project)')->distinct()
            ->from('App:UserProject', 'up3')
            ->where('up3.user = :idUser')
            ->andWhere('up3.status = :status');
        if (is_object($project)) {
            $qb3->andWhere('up3.project = :project');
            $qb0->setParameter('project', $project);
        }
        $subquery = $qb3->getDQL();
        $qb0->select()->where(
            $qb0->expr()->in(
                'usr.id',
                $qb->select('IDENTITY(up2.user)')->distinct()
                    ->from('App:UserProject', 'up2')
                    ->innerJoin('App:Message', 'msg', 'WITH', 'up2.user = msg.author')
                    ->innerJoin('msg.tags', 't', 'WITH', $idtag !== null ? 't.id = :idtag' : '1=1')
                    ->where(
                        $qb->expr()->in(
                            'msg.project',
                            $subquery
                        )
                    )
                    ->andWhere('up2.status = :status')
                    ->andWhere('msg.type = :type')
                    ->andWhere('msg.isMettingMessage = false')
                    ->andWhere('msg.isMessageDisabled = false')
                    ->andWhere('msg.isActionMessage = false')->getDQL()
            ));
        if ($idtag !== null) {
            $qb0->setParameter('idtag', $idtag);
        }
        if($isGeneral){
            $qb->andWhere('msg.isGeneral = :isGeneral')
            ->setParameter('isGeneral', $isGeneral);
        }
        if($isThematic){
            $qb->andWhere('msg.isThematic = :isThematic')
            ->setParameter('isThematic', $isThematic);
        }
        $qb0->setParameter('idUser', $iduser);
        $qb0->setParameter('type', Message::TYPE_QESTION);
        $qb0->setParameter('status', UserProject::STATUS_ACCEPTED);
        return $qb0->getQuery()->getResult();
    }*/

    public function GetUserTransmittersIns($iduser, $project){
        $qb0 = $this->createQueryBuilder('usr');
        $qb = $this->_em->createQueryBuilder();
        $qb3 = $this->_em->createQueryBuilder();
            $qb3->select('IDENTITY(up3.project)')->distinct()
            ->from('App:UserProject', 'up3')
            ->where('up3.user = :idUser')
            ->andWhere('up3.status = :status');
        if (is_object($project)) {
            $qb3->andWhere('up3.project = :project');
            $qb0->setParameter('project', $project);
        }
        $subquery = $qb3->getDQL();
        $qb0->select()->where(
            $qb0->expr()->in(
                'usr.id',
                $qb->select('IDENTITY(up2.user)')->distinct()
                    ->from('App:UserProject', 'up2')
                    ->innerJoin('App:MessageInstant', 'msg', 'WITH', 'up2.user = msg.author')
                    ->where(
                        $qb->expr()->in(
                            'msg.project',
                            $subquery
                        )
                    )
                    ->andWhere('up2.status = :status')->getDQL()
            ));
        $qb0->setParameter('idUser', $iduser);
        $qb0->setParameter('status', UserProject::STATUS_ACCEPTED);
        return $qb0->getQuery()->getResult();
    }

    private function applyIdtagCondition($qb, $idtag)
    {
        if ($idtag !== null) {
            // Ajoute la jointure avec les tags
            $qb->innerJoin('msg.tags', 't')
                ->andWhere('t.id = :idtag');  // Assurez-vous que idtag est bien un UUID valide
        }
        return $qb;
    }

    //---------Discussion
    public function GetInstantTransmitters($iduser, $project){
        $qb0 = $this->createQueryBuilder('usr');
        $qb = $this->_em->createQueryBuilder();
        $qb3 = $this->_em->createQueryBuilder();
            $qb3->select('IDENTITY(up3.project)')->distinct()
            ->from('App:UserProject', 'up3')
            ->where('up3.user = :idUser')
            ->andWhere('up3.status = :status');
        if (is_object($project)) {
            $qb3->andWhere('up3.project = :project');
            $qb0->setParameter('project', $project);
        }
        $subquery = $qb3->getDQL();
        $qb0->select()->where(
            $qb0->expr()->in(
                'usr.id',
                $qb->select('IDENTITY(up2.user)')->distinct()
                    ->from('App:UserProject', 'up2')
                    ->innerJoin('App:MessageInstant', 'msg', 'WITH', 'up2.user = msg.author')
                    ->where(
                        $qb->expr()->in(
                            'msg.project',
                            $subquery
                        )
                    )
                    ->andWhere('up2.status = :status')->getDQL()
            ));
        $qb0->setParameter('idUser', $iduser);
        $qb0->setParameter('status', UserProject::STATUS_ACCEPTED);
        return $qb0->getQuery()->getResult();
    }

    public function GetInstantTransmittersDoc($iduser, $project){
        $qb0 = $this->createQueryBuilder('usr');
        $qb = $this->_em->createQueryBuilder();
        $qb3 = $this->_em->createQueryBuilder();
            $qb3->select('IDENTITY(up3.project)')->distinct()
            ->from('App:UserProject', 'up3')
            ->where('up3.user = :idUser')
            ->andWhere('up3.status = :status');
        if (is_object($project)) {
            $qb3->andWhere('up3.project = :project');
            $qb0->setParameter('project', $project);
        }
        $subquery = $qb3->getDQL();
        $qb0->select()->where(
            $qb0->expr()->in(
                'usr.id',
                $qb->select('IDENTITY(up2.user)')->distinct()
                    ->from('App:UserProject', 'up2')
                    ->innerJoin('App:MessageInstant', 'msg', 'WITH', 'up2.user = msg.author')
                    ->innerJoin('msg.filegeneric', 'f')
                    ->where(
                        $qb->expr()->in(
                            'msg.project',
                            $subquery
                        )
                    )
                    ->andWhere('up2.status = :status')->getDQL()
            ));
        $qb0->setParameter('idUser', $iduser);
        $qb0->setParameter('status', UserProject::STATUS_ACCEPTED);
        return $qb0->getQuery()->getResult();
    }

    public function GetDocumentsExp($iduser, $project) {
        $qb0 = $this->createQueryBuilder('usr');
        $qb = $this->_em->createQueryBuilder();
        $qb3 = $this->_em->createQueryBuilder();

        // Sous-requête pour récupérer les projets auxquels l'utilisateur appartient
        $qb3->select('IDENTITY(up3.project)')->distinct()
            ->from('App:UserProject', 'up3')
            ->where('up3.user = :idUser')
            ->andWhere('up3.status = :status');
        
        if (is_object($project)) {
            $qb3->andWhere('up3.project = :project');
            $qb0->setParameter('project', $project);
        }
        $subquery = $qb3->getDQL();

        // Requête principale pour récupérer les utilisateurs ayant envoyé des fichiers
        $qb0->select()
            ->where(
                $qb0->expr()->in(
                    'usr.id',
                    $qb->select('IDENTITY(fg.user)')->distinct()
                        ->from('App:Filegenericinstant', 'fg')  // Jointure avec FileGeneric pour les fichiers envoyés
                        ->where(
                            $qb->expr()->in(
                                'fg.project',
                                $subquery
                            )
                        )
                        ->getDQL()
                ));
        
        // Paramètres
        $qb0->setParameter('idUser', $iduser);
        $qb0->setParameter('status', UserProject::STATUS_ACCEPTED);

        return $qb0->getQuery()->getResult();
    }

    /*
    public function GetUserReceivers($iduser, $project, $idtag, $idmanager = NULL){
        $qb0 = $this->createQueryBuilder('usr');
        $qb = $this->_em->createQueryBuilder();
        $qb3 = $this->_em->createQueryBuilder();
            $qb3->select('IDENTITY(up3.project)')->distinct()
            ->from('App:UserProject', 'up3')
            ->where('up3.user = :idUser')
            ->andWhere('up3.status = :status');
        if (is_object($project)) {
            $qb3->andWhere('up3.project = :project');
            $qb0->setParameter('project', $project);
        }
        $subquery = $qb3->getDQL();
        $qb->select('IDENTITY(up2.user)')->distinct()
                    ->from('App:UserProject', 'up2')
                    ->innerJoin('App:Message', 'msg', 'WITH', 'up2.user = msg.recipient')
                    ->innerJoin('msg.tags', 't', 'WITH', $idtag !== null ? 't.id = :idtag' : '1=1')
                    ->where(
                        $qb->expr()->in(
                            'msg.project',
                            $subquery
                        )
                        );
                    if($idmanager) {
                        $qb->andWhere('msg.author = :manager');
                    }
                    $qb->andWhere('up2.status = :status')
                    ->andWhere('msg.isMettingMessage = false')
                    ->andWhere('msg.isMessageDisabled = false')
                    ->andWhere('msg.type = :type')
                    ->andWhere('msg.isActionMessage = false');
        $qb0->select()->where(
            $qb0->expr()->in(
                'usr.id',
                $qb->getDQL()
            ));
        if ($idtag !== null) {
                $qb0->setParameter('idtag', $idtag);
        }  
        $qb0->setParameter('idUser', $iduser);
        if($idmanager) {
            $qb0->setParameter('manager', $idmanager);
        }
        $qb0->setParameter('type', Message::TYPE_QESTION);
        $qb0->setParameter('status', UserProject::STATUS_ACCEPTED);
        return $qb0->getQuery()->getResult();
    }*/
    public function GetUserReceivers($iduser, $project, $idtag, $idmanager = null, $isThematic = null, $isGeneral = null)
    {
        $qb0 = $this->createQueryBuilder('usr');
        $qb = $this->_em->createQueryBuilder();
        $qb3 = $this->_em->createQueryBuilder();

        // Sous-requête pour trouver les projets liés à l'utilisateur
        $qb3->select('IDENTITY(up3.project)')->distinct()
            ->from('App:UserProject', 'up3')
            ->where('up3.user = :idUser')
            ->andWhere('up3.status = :status');

        if (is_object($project)) {
            $qb3->andWhere('up3.project = :project');
            $qb0->setParameter('project', $project);
        }

        $subquery = $qb3->getDQL();

        // Sous-requête pour trouver les destinataires valides
        $qb->select('IDENTITY(up2.user)')
            ->distinct()
            ->from('App:UserProject', 'up2')
            ->innerJoin('App:Message', 'msg', 'WITH', 'up2.user = msg.recipient')
            ->innerJoin('msg.tags', 't', 'WITH', $idtag !== null ? 't.id = :idtag' : '1=1')
            ->where(
                $qb->expr()->in('msg.project', $subquery)
            )
            ->andWhere('up2.status = :status')
            ->andWhere('msg.isMettingMessage = false')
            ->andWhere('msg.isMessageDisabled = false')
            ->andWhere('msg.type = :type')
            ->andWhere('msg.isActionMessage = false');

        // Ajout des filtres optionnels
        if ($idmanager !== null) {
            $qb->andWhere('msg.author = :manager');
            $qb0->setParameter('manager', $idmanager);
        }

        if ($isGeneral !== null) {
            $qb->andWhere('msg.isGeneral = :isGeneral');
            $qb0->setParameter('isGeneral', $isGeneral);
        }

        if ($isThematic !== null) {
            $qb->andWhere('msg.isThematic = :isThematic');
            $qb0->setParameter('isThematic', $isThematic);
        }

        if ($idtag !== null) {
            $qb0->setParameter('idtag', $idtag);
        }

        $qb0->select('usr')
            ->where(
                $qb0->expr()->in('usr.id', $qb->getDQL())
            )
            ->setParameter('idUser', $iduser)
            ->setParameter('type', Message::TYPE_QESTION)
            ->setParameter('status', UserProject::STATUS_ACCEPTED);

        return $qb0->getQuery()->getResult();
    }

    
    public function GetUserReceiversDoc($iduser, $project, $idtag, $idmanager = null, $isThematic = null, $isGeneral = null)
    {
        $qb0 = $this->createQueryBuilder('usr');
        $qb = $this->_em->createQueryBuilder();
        $qb3 = $this->_em->createQueryBuilder();

        // Sous-requête pour trouver les projets liés à l'utilisateur
        $qb3->select('IDENTITY(up3.project)')->distinct()
            ->from('App:UserProject', 'up3')
            ->where('up3.user = :idUser')
            ->andWhere('up3.status = :status');

        if (is_object($project)) {
            $qb3->andWhere('up3.project = :project');
            $qb0->setParameter('project', $project);
        }

        $subquery = $qb3->getDQL();

        // Sous-requête pour trouver les destinataires valides
        $qb->select('IDENTITY(up2.user)')
            ->distinct()
            ->from('App:UserProject', 'up2')
            ->innerJoin('App:Message', 'msg', 'WITH', 'up2.user = msg.recipient')
            ->innerJoin('msg.filegeneric', 'f')
            ->innerJoin('msg.tags', 't', 'WITH', $idtag !== null ? 't.id = :idtag' : '1=1')
            ->where(
                $qb->expr()->in('msg.project', $subquery)
            )
            ->andWhere('up2.status = :status')
            ->andWhere('msg.isMettingMessage = false')
            ->andWhere('msg.isMessageDisabled = false')
            ->andWhere('msg.type = :type')
            ->andWhere('msg.isActionMessage = false');

        // Ajout des filtres optionnels
        if ($idmanager !== null) {
            $qb->andWhere('msg.author = :manager');
            $qb0->setParameter('manager', $idmanager);
        }

        if ($isGeneral !== null) {
            $qb->andWhere('msg.isGeneral = :isGeneral');
            $qb0->setParameter('isGeneral', $isGeneral);
        }

        if ($isThematic !== null) {
            $qb->andWhere('msg.isThematic = :isThematic');
            $qb0->setParameter('isThematic', $isThematic);
        }

        if ($idtag !== null) {
            $qb0->setParameter('idtag', $idtag);
        }

        $qb0->select('usr')
            ->where(
                $qb0->expr()->in('usr.id', $qb->getDQL())
            )
            ->setParameter('idUser', $iduser)
            ->setParameter('type', Message::TYPE_QESTION)
            ->setParameter('status', UserProject::STATUS_ACCEPTED);

        return $qb0->getQuery()->getResult();
    }

    public function GetUserCopy($iduser, $project = null, $idtag = null, $manager = null, $recipient = null)
    {
        $qb0 = $this->createQueryBuilder('usr');
        $qb = $this->_em->createQueryBuilder();
        $qb3 = $this->_em->createQueryBuilder();

        // Sous-requête pour récupérer les projets où l'utilisateur est membre (status = 'ACCEPTED')
        $qb3->select('IDENTITY(up3.project)')->distinct()
            ->from('App:UserProject', 'up3')
            ->where('up3.user = :idUser')
            ->andWhere('up3.status = :status');
        
        // Si un projet est spécifié, ajouter la condition dans la sous-requête
        if (is_object($project)) {
            $qb3->andWhere('up3.project = :project');
            $qb3->setParameter('project', $project);  // Le paramètre 'project' doit être ajouté ici
        }

        // Sous-requête pour récupérer les utilisateurs en copie
        $qb->select('IDENTITY(copy.user)')->distinct()
            ->from('App:Message', 'msg')
            ->innerJoin('msg.copy', 'copy')  // Jointure avec la table Copy pour récupérer les utilisateurs en copie
            ->innerJoin('msg.project', 'p')  // Jointure avec le projet
            ->innerJoin('msg.tags', 't', 'WITH', $idtag !== null ? 't.id = :idtag' : '1=1')  // Condition sur le tag si spécifié
            ->where($qb->expr()->in('msg.project', $qb3->getDQL()))  // Utilisation de la sous-requête pour les projets
            //->andWhere('copy.user != :idUser')  // Ne pas inclure l'utilisateur lui-même
            ->andWhere('msg.isMettingMessage = false')
            ->andWhere('msg.isActionMessage = false');

        // Si un émetteur (manager) est spécifié, filtrer aussi sur l'auteur du message
        if (is_object($manager)) {
            //die("ok : ".$manager->getId());
            //die($qb->getDQL());
            $qb->andWhere('msg.author = :manager');
            $qb->setParameter('manager', $manager->getId());
        }

        if (is_object($recipient)) {
            //die("ok : ".$manager->getId());
            //die($qb->getDQL());
            $qb->andWhere('msg.recipient = :recipient');
            $qb->setParameter('recipient', $recipient->getId());
        }
        // Si un tag est spécifié, l'ajouter aux paramètres
        if ($idtag !== null) {
            $qb0->setParameter('idtag', $idtag);
        }

        // Définir les paramètres communs dans la requête principale
        $qb0->setParameter('idUser', $iduser);
        $qb0->setParameter('status', UserProject::STATUS_ACCEPTED);
        
        // Ajouter le paramètre 'project' à la requête principale si un projet est spécifié
        if (is_object($project)) {
            $qb0->setParameter('project', $project);
        }
        if (is_object($manager)) {
            //die("ok : ".$manager->getId());
            //die($qb->getDQL());
            $qb0->setParameter('manager', $manager->getId());
        }
        if (is_object($recipient)) {
            //die("ok : ".$manager->getId());
            //die($qb->getDQL());
            $qb0->setParameter('recipient', $recipient->getId());
        }

        // Sélectionner uniquement les utilisateurs en copie
        $qb0->select('usr')
            ->where(
                $qb0->expr()->in(
                    'usr.id',
                    $qb->getDQL()  // Appliquer les conditions de filtrage sur projet, récepteur, émetteur, tag
                )
            );
        
        // Exécuter la requête et retourner les résultats
        return $qb0->getQuery()->getResult();
    }

    public function GetUserCopyDoc($iduser, $project = null, $idtag = null, $manager = null, $recipient = null)
    {
        $qb0 = $this->createQueryBuilder('usr');
        $qb = $this->_em->createQueryBuilder();
        $qb3 = $this->_em->createQueryBuilder();

        // Sous-requête pour récupérer les projets où l'utilisateur est membre (status = 'ACCEPTED')
        $qb3->select('IDENTITY(up3.project)')->distinct()
            ->from('App:UserProject', 'up3')
            ->where('up3.user = :idUser')
            ->andWhere('up3.status = :status');
        
        // Si un projet est spécifié, ajouter la condition dans la sous-requête
        if (is_object($project)) {
            $qb3->andWhere('up3.project = :project');
            $qb3->setParameter('project', $project);  // Le paramètre 'project' doit être ajouté ici
        }

        // Sous-requête pour récupérer les utilisateurs en copie
        $qb->select('IDENTITY(copy.user)')->distinct()
            ->from('App:Message', 'msg')
            ->innerJoin('msg.copy', 'copy')  // Jointure avec la table Copy pour récupérer les utilisateurs en copie
            ->innerJoin('msg.project', 'p')  // Jointure avec le projet
            ->innerJoin('msg.filegeneric', 'f')
            ->innerJoin('msg.tags', 't', 'WITH', $idtag !== null ? 't.id = :idtag' : '1=1')  // Condition sur le tag si spécifié
            ->where($qb->expr()->in('msg.project', $qb3->getDQL()))  // Utilisation de la sous-requête pour les projets
            //->andWhere('copy.user != :idUser')  // Ne pas inclure l'utilisateur lui-même
            ->andWhere('msg.isMettingMessage = false')
            ->andWhere('msg.isActionMessage = false');

        // Si un émetteur (manager) est spécifié, filtrer aussi sur l'auteur du message
        if (is_object($manager)) {
            //die("ok : ".$manager->getId());
            //die($qb->getDQL());
            $qb->andWhere('msg.author = :manager');
            $qb->setParameter('manager', $manager->getId());
        }

        if (is_object($recipient)) {
            //die("ok : ".$manager->getId());
            //die($qb->getDQL());
            $qb->andWhere('msg.recipient = :recipient');
            $qb->setParameter('recipient', $recipient->getId());
        }
        // Si un tag est spécifié, l'ajouter aux paramètres
        if ($idtag !== null) {
            $qb0->setParameter('idtag', $idtag);
        }

        // Définir les paramètres communs dans la requête principale
        $qb0->setParameter('idUser', $iduser);
        $qb0->setParameter('status', UserProject::STATUS_ACCEPTED);
        
        // Ajouter le paramètre 'project' à la requête principale si un projet est spécifié
        if (is_object($project)) {
            $qb0->setParameter('project', $project);
        }
        if (is_object($manager)) {
            //die("ok : ".$manager->getId());
            //die($qb->getDQL());
            $qb0->setParameter('manager', $manager->getId());
        }
        if (is_object($recipient)) {
            //die("ok : ".$manager->getId());
            //die($qb->getDQL());
            $qb0->setParameter('recipient', $recipient->getId());
        }

        // Sélectionner uniquement les utilisateurs en copie
        $qb0->select('usr')
            ->where(
                $qb0->expr()->in(
                    'usr.id',
                    $qb->getDQL()  // Appliquer les conditions de filtrage sur projet, récepteur, émetteur, tag
                )
            );
        
        // Exécuter la requête et retourner les résultats
        return $qb0->getQuery()->getResult();
    }



    public function getCountLastDayUsers()
    {
        //$datecreated = date('Y-m-d', strtotime("-1 week"));
        $datecreated = date('Y-m-d', strtotime("-1 day"));
        $qb = $this->createQueryBuilder('c');
        $qb->select('count(c) as total');
        $qb->where('c.createdAt > :datecreated');
       // $qb->andWhere('c.status = :STATUS');
        $qb->setParameter('datecreated', $datecreated);
        //$qb->setParameter('STATUS', Action::STATUS_WAITING);
        //$qb->groupBy('c.board');
        //-----------------
        /*
        $qb->select('MAX(b.position)')
            ->where('(b.givenName = :givenName and b.familyName = :familyName) and b.email != :email')
            ->setParameter('givenName', $givenName)
            ->setParameter('familyName', $familyName)
            ->setParameter('email', $email);*/
        $number = $qb->getQuery()->getSingleScalarResult();
        //$number = ('' == $number) ? 0 : $number;

        return $number;
    }

    public function getCountLastWeekUsers()
    {
        $datecreated = date('Y-m-d', strtotime("-1 week"));
        //$datecreated = date('Y-m-d', strtotime("-1 month"));
        $qb = $this->createQueryBuilder('c');
        $qb->select('count(c) as total');
        $qb->where('c.createdAt > :datecreated');
       // $qb->andWhere('c.status = :STATUS');
        $qb->setParameter('datecreated', $datecreated);
        //$qb->setParameter('STATUS', Action::STATUS_WAITING);
        //$qb->groupBy('c.board');
        //-----------------
        /*
        $qb->select('MAX(b.position)')
            ->where('(b.givenName = :givenName and b.familyName = :familyName) and b.email != :email')
            ->setParameter('givenName', $givenName)
            ->setParameter('familyName', $familyName)
            ->setParameter('email', $email);*/
        $number = $qb->getQuery()->getSingleScalarResult();
        //$number = ('' == $number) ? 0 : $number;

        return $number;
    }

    public function getCountCurrentMonthUsers()
    {
        //$datecreated = date('Y-m-d', strtotime("-1 week"));
        $datecreated        = date('Y-m-d', strtotime("first day of this month"));
        $qb = $this->createQueryBuilder('c');
        $qb->select('count(c) as total');
        $qb->where('c.createdAt > :datecreated');
        $qb->setParameter('datecreated', $datecreated);
        $number = $qb->getQuery()->getSingleScalarResult();
        //$number = ('' == $number) ? 0 : $number;

        return $number;
    }

    public function getCountLastMonthUsers()
    {
        //$datecreated = date('Y-m-d', strtotime("-1 week"));
        $startLastMonth        = date('Y-m-d', strtotime("first day of last month"));
        $endLastMonth        = date('Y-m-d', strtotime("last day of last month"));
        $qb = $this->createQueryBuilder('c');
        $qb->select('count(c) as total');
        $qb->where('c.createdAt >= :datecreated');
        $qb->andWhere('c.createdAt <= :datend');
        $qb->setParameter('datecreated', $startLastMonth);
        $qb->setParameter('datend', $endLastMonth);
        //$qb->setParameter('STATUS', Action::STATUS_WAITING);
        //$qb->groupBy('c.board');
        //-----------------
        /*
        $qb->select('MAX(b.position)')
            ->where('(b.givenName = :givenName and b.familyName = :familyName) and b.email != :email')
            ->setParameter('givenName', $givenName)
            ->setParameter('familyName', $familyName)
            ->setParameter('email', $email);*/
        $number = $qb->getQuery()->getSingleScalarResult();
        //$number = ('' == $number) ? 0 : $number;

        return $number;
    }

    public function getCountLast30days()
    {
        //$datecreated = date('Y-m-d', strtotime("-1 week"));
        $datecreated = date('Y-m-d', strtotime("-1 month"));
        $qb = $this->createQueryBuilder('c');
        $qb->select('count(c) as total');
        $qb->where('c.createdAt > :datecreated');
       // $qb->andWhere('c.status = :STATUS');
        $qb->setParameter('datecreated', $datecreated);
        //$qb->setParameter('STATUS', Action::STATUS_WAITING);
        //$qb->groupBy('c.board');
        //-----------------
        /*
        $qb->select('MAX(b.position)')
            ->where('(b.givenName = :givenName and b.familyName = :familyName) and b.email != :email')
            ->setParameter('givenName', $givenName)
            ->setParameter('familyName', $familyName)
            ->setParameter('email', $email);*/
        $number = $qb->getQuery()->getSingleScalarResult();
        //$number = ('' == $number) ? 0 : $number;

        return $number;
    }

    public function getCountTodayUsers()
    {
        //$datecreated = date('Y-m-d', strtotime("-1 week"));
        $datecreated = date('Y-m-d', strtotime("today"));
        $qb = $this->createQueryBuilder('c');
        $qb->select('count(c) as total');
        $qb->where('c.createdAt > :datecreated');
       // $qb->andWhere('c.status = :STATUS');
        $qb->setParameter('datecreated', $datecreated);
        //$qb->setParameter('STATUS', Action::STATUS_WAITING);
        //$qb->groupBy('c.board');
        //-----------------
        /*
        $qb->select('MAX(b.position)')
            ->where('(b.givenName = :givenName and b.familyName = :familyName) and b.email != :email')
            ->setParameter('givenName', $givenName)
            ->setParameter('familyName', $familyName)
            ->setParameter('email', $email);*/
        $number = $qb->getQuery()->getSingleScalarResult();
        //$number = ('' == $number) ? 0 : $number;

        return $number;
    }

    public function getCountYesterdayUsers()
    {
        //$datecreated = date('Y-m-d', strtotime("-1 week"));
        $today = date('Y-m-d', strtotime("today"));
        $yesterday = date('Y-m-d', strtotime("yesterday"));
        $qb = $this->createQueryBuilder('c');
        $qb->select('count(c) as total');
        $qb->where('c.createdAt > :yesterday');
        $qb->andWhere('c.createdAt < :today');
        $qb->setParameter('yesterday', $yesterday);
        $qb->setParameter('today', $today);
        //$qb->setParameter('STATUS', Action::STATUS_WAITING);
        //$qb->groupBy('c.board');
        //-----------------
        /*
        $qb->select('MAX(b.position)')
            ->where('(b.givenName = :givenName and b.familyName = :familyName) and b.email != :email')
            ->setParameter('givenName', $givenName)
            ->setParameter('familyName', $familyName)
            ->setParameter('email', $email);*/
        $number = $qb->getQuery()->getSingleScalarResult();
        //$number = ('' == $number) ? 0 : $number;

        return $number;
    }

    public function getCountBeforeYesterdayUsers()
    {
        $beforeYesterday = date('Y-m-d', strtotime("-2 days"));
        $yesterday = date('Y-m-d', strtotime("-1 day"));
        //$yesterday = date('Y-m-d', strtotime("yesterday"));
        $qb = $this->createQueryBuilder('c');
        $qb->select('count(c) as total');
        $qb->where('c.createdAt > :beforeYesterday');
        $qb->andWhere('c.createdAt < :yesterday');
        $qb->setParameter('beforeYesterday', $beforeYesterday);
        $qb->setParameter('yesterday', $yesterday);
        //$qb->setParameter('STATUS', Action::STATUS_WAITING);
        //$qb->groupBy('c.board');
        //-----------------
        /*
        $qb->select('MAX(b.position)')
            ->where('(b.givenName = :givenName and b.familyName = :familyName) and b.email != :email')
            ->setParameter('givenName', $givenName)
            ->setParameter('familyName', $familyName)
            ->setParameter('email', $email);*/
        $number = $qb->getQuery()->getSingleScalarResult();
        //$number = ('' == $number) ? 0 : $number;

        return $number;
    }
}
