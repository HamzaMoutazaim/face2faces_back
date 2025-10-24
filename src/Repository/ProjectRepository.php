<?php

namespace App\Repository;

use App\Entity\UserProject;
use Doctrine\ORM\EntityRepository;
use App\Entity\Message;

class ProjectRepository extends EntityRepository
{

	public function countBy(array $criteria)
    {
        $persister = $this->_em->getUnitOfWork()->getEntityPersister($this->_entityName);
        return $persister->count($criteria);
    }


    public function checkProjectExist($libelle, $company)
    {
        $libelle = trim($libelle);
        $libelle = strtoupper($libelle);
        $qb = $this->createQueryBuilder('c');
        $qb->select('count(c)');
        $qb->where('upper(c.libelle) like :libelle');
        $qb->setParameter('libelle', $libelle);
        //$qb->groupBy('c.project');
        $nbr = $qb->getQuery()->getSingleScalarResult();
        if($nbr > 0){
            return true;
        }
        return false;
    }

    public function affectProjectUserPrivate($user)
    {
        $qb = $this->createQueryBuilder('p');
        $query = $qb->update('App:Project', 'p')
                ->set('p.privateuser', '?1')
                ->set('p.libelle', '?2')
                ->set('p.privateemail', 'NULL')
                ->where('p.libelle = :email')
                ->andWhere('p.isPrivate = :isPrivate')
                ->andWhere('p.privateuser is NULL')
                ->setParameter(1, $user->getId())
                ->setParameter(2, $user->getFullName())
                ->setParameter('email', $user->getEmail())
                ->setParameter('isPrivate', 1)
                ->getQuery();
        $query->execute();
    }

    public function checkPrivateProject($email, $useremail)
    {
        // On trim l'email et on le met en majuscule pour la comparaison
        $email = trim($email);
        $email = strtoupper($email);
        $useremail = trim($useremail);
        $useremail = strtoupper($useremail);
        $qb = $this->createQueryBuilder('p');
        $qb->leftJoin('p.creator', 'c')
        ->leftJoin('p.privateuser', 'pu'); 
        $qb->select('p');
        $qb->where('(upper(c.email) = :email and upper(pu.email) = :useremail) OR (upper(c.email) = :useremail and upper(pu.email) = :email)');
        $qb->setParameter('email', $email);
        $qb->setParameter('useremail', $useremail);

        $result = $qb->getQuery()->getOneOrNullResult();
        if ($result) {
            return $result;
        }
        return false;
        /*$nbr = $qb->getQuery()->getSingleScalarResult();
        if ($nbr > 0) {
            return true;
        }
        return false;*/
    }


    
    public function GetFullProjectsPart($userId, $start = 0, $limit = 20){
        /*$conn = $this->getEntityManager()->getConnection();

        $sql = "
            SELECT p.*, up.id as iduserproject, up.lastmsg, up.is_creator, up.is_admin, up.face, up.number,up.lastface, up.lastinstant, up.lasttext
            FROM project p
            INNER JOIN user_project up ON up.project_id = p.id
            WHERE up.user_id = :USER
            AND up.status = :STATUS
            ORDER BY COALESCE(up.lastmsg, '1000-01-01') DESC
            LIMIT :limit OFFSET :start
        ";

        $stmt = $conn->prepare($sql);
        $stmt->execute([
            'USER' => $userId,
            'STATUS' => UserProject::STATUS_ACCEPTED,
            'limit' => $limit,
            'start' => $start,
        ]);

        return $stmt->fetchAll();
        */
        
        $qb = $this->createQueryBuilder('p');
        $qb->select('p');
        $qb->innerJoin('p.userProject', 'up');
        $qb->where('up.user = :USER and up.status = :STATUS');
        $qb->setParameter('USER', $userId)
            ->setParameter('STATUS', UserProject::STATUS_ACCEPTED)
            ->setFirstResult($start)
            ->setMaxResults($limit);
        $qb->orderBy('up.lastmsg', 'DESC');

        return $qb->getQuery()->getResult();
        
    }

    public function GetProjectsTransfertAction($iduser, $start = 0, $limit = 1000)
    {
        $qb = $this->_em->createQueryBuilder();

        // Requête principale pour obtenir les projets où l'utilisateur est membre ET est impliqué dans des messages
        $qb->select('p.id, p.libelle, p.isPrivate, p.image, p.color, creator.id as creator_id, creator.fullName as creator_fullName, creator.image as creator_image, privateuser.id as privateuser_id, privateuser.fullName as privateuser_fullName, privateuser.image as privateuser_image')
            ->from('App:Project', 'p')  // Table des projets
            ->join('App:UserProject', 'upr', 'WITH', 'upr.project = p.id AND upr.user = :iduser AND upr.status = :status')
            ->leftJoin('p.creator', 'creator')
            ->leftJoin('p.privateuser', 'privateuser')
            ->setParameter('iduser', $iduser)
            ->setParameter('status', 'ACCEPTED')
            ->orderBy('p.libelle', 'ASC')
            ->setFirstResult($start)
            ->setMaxResults($limit); // L'utilisateur doit avoir ce statut dans UserProject
        
        // Exécution de la requête et retour des résultats
        return $qb->getQuery()->getResult();
    }

    public function GetProjectsMessageAction($iduser)
    {
        $qb = $this->_em->createQueryBuilder();
        
        // Sous-requête pour obtenir les projets où l'utilisateur est membre (UserProject avec statut 'ACCEPTED')
        $qb1 = $this->_em->createQueryBuilder();
        $qb1->select('IDENTITY(up.project)')
            ->from('App:UserProject', 'up')
            ->where('up.user = :iduser')
            ->andWhere('up.status = :status');
        
        // Sous-requête pour les projets où l'utilisateur est impliqué dans des messages (comme auteur ou récepteur)
        $qb2 = $this->_em->createQueryBuilder();
        $qb2->select('IDENTITY(m.project)')
            ->from('App:Message', 'm')
            ->where('m.author = :iduser')
            ->orWhere('m.recipient = :iduser');
        
        // Sous-requête pour les projets où l'utilisateur est en copie (table Copy)
        $qb3 = $this->_em->createQueryBuilder();
        $qb3->select('IDENTITY(c.project)')
            ->from('App:Copy', 'c')
            ->where('c.user = :iduser');

        // Requête principale pour obtenir les projets où l'utilisateur est membre ET est impliqué dans des messages
        $qb->select('p.id, p.libelle, p.isPrivate, p.image, p.color, creator.id as creator_id, creator.fullName as creator_fullName, creator.image as creator_image, privateuser.id as privateuser_id, privateuser.fullName as privateuser_fullName, privateuser.image as privateuser_image, upr.lastmsg, upr.lastface, upr.lastinstant')
            ->from('App:Project', 'p')  // Table des projets
            ->join('App:UserProject', 'upr', 'WITH', 'upr.project = p.id AND upr.user = :iduser AND upr.status = :status')
            ->leftJoin('p.creator', 'creator')
            ->leftJoin('p.privateuser', 'privateuser')
            /*->where(
                $qb->expr()->in('p.id', $qb1->getDQL())  // Projets où l'utilisateur est membre
            )*/
            ->where(
                $qb->expr()->in('p.id', $qb2->getDQL())  // Projets où l'utilisateur est impliqué dans des messages (comme auteur ou récepteur)
            )
            ->orWhere(
                $qb->expr()->in('p.id', $qb3->getDQL())  // Projets où l'utilisateur est en copie d'un message
            )
            ->setParameter('iduser', $iduser)
            ->setParameter('status', 'ACCEPTED')
            ->orderBy('p.libelle', 'ASC'); // L'utilisateur doit avoir ce statut dans UserProject
        
        // Exécution de la requête et retour des résultats
        return $qb->getQuery()->getResult();
    }

    public function GetProjectsDocsAction($iduser)
    {
        $qb = $this->_em->createQueryBuilder();
        
        // Sous-requête pour obtenir les projets où l'utilisateur est membre (UserProject avec statut 'ACCEPTED')
        $qb1 = $this->_em->createQueryBuilder();
        $qb1->select('IDENTITY(up.project)')
            ->from('App:UserProject', 'up')
            ->where('up.user = :iduser')
            ->andWhere('up.status = :status');
        
        // Sous-requête pour les projets où l'utilisateur est impliqué dans des messages (comme auteur ou récepteur)
        $qb2 = $this->_em->createQueryBuilder();
        $qb2->select('IDENTITY(m.project)')
            ->from('App:Message', 'm')
            ->where('m.author = :iduser')
            ->orWhere('m.recipient = :iduser');
        
        // Sous-requête pour les projets où l'utilisateur est en copie (table Copy)
        $qb3 = $this->_em->createQueryBuilder();
        $qb3->select('IDENTITY(c.project)')
            ->from('App:Copy', 'c')
            ->where('c.user = :iduser');

        // Requête principale pour obtenir les projets où l'utilisateur est membre ET est impliqué dans des messages
        $qb->select('p.id, p.libelle, p.isPrivate, p.image, p.color, creator.id as creator_id, creator.fullName as creator_fullName, creator.image as creator_image, privateuser.id as privateuser_id, privateuser.fullName as privateuser_fullName, privateuser.image as privateuser_image, upr.lastmsg, upr.lastface, upr.lastinstant')
            ->from('App:Project', 'p')  // Table des projets
            ->join('App:UserProject', 'upr', 'WITH', 'upr.project = p.id AND upr.user = :iduser AND upr.status = :status')
            ->leftJoin('p.creator', 'creator')
            ->leftJoin('p.privateuser', 'privateuser')
            /*->where(
                $qb->expr()->in('p.id', $qb1->getDQL())  // Projets où l'utilisateur est membre
            )*/
            ->where(
                $qb->expr()->in('p.id', $qb2->getDQL())  // Projets où l'utilisateur est impliqué dans des messages (comme auteur ou récepteur)
            )
            ->orWhere(
                $qb->expr()->in('p.id', $qb3->getDQL())  // Projets où l'utilisateur est en copie d'un message
            )
            ->setParameter('iduser', $iduser)
            ->setParameter('status', 'ACCEPTED')
            ->orderBy('p.libelle', 'ASC'); // L'utilisateur doit avoir ce statut dans UserProject
        
        // Exécution de la requête et retour des résultats
        return $qb->getQuery()->getResult();
    }

    public function GetProjectsWithFiles($iduser)
    {
        $qb = $this->_em->createQueryBuilder();

        // Sous-requête pour les projets où l'utilisateur est membre ACCEPTED
        $qbUserProjects = $this->_em->createQueryBuilder();
        $qbUserProjects->select('IDENTITY(up.project)')
            ->from('App:UserProject', 'up')
            ->where('up.user = :iduser')
            ->andWhere('up.status = :status');

        // Sous-requête pour les projets où l'utilisateur a échangé des messages avec fichiers
        $qbMessages = $this->_em->createQueryBuilder();
        $qbMessages->select('DISTINCT IDENTITY(m.project)')
            ->from('App:Message', 'm')
            ->innerJoin('m.filegeneric', 'f') // seulement les messages avec fichiers
            ->leftJoin('m.copy', 'c')        // inclure les utilisateurs en copie
            ->where('m.author = :iduser OR m.recipient = :iduser OR c.user = :iduser');

        // Requête principale pour récupérer les projets
        $qb->select('p.id, p.libelle, p.isPrivate, p.image, p.color,
                    creator.id AS creator_id, creator.fullName AS creator_fullName, creator.image AS creator_image,
                    privateuser.id AS privateuser_id, privateuser.fullName AS privateuser_fullName, privateuser.image AS privateuser_image,
                    upr.lastmsg, upr.lastface, upr.lastinstant')
            ->from('App:Project', 'p')
            ->join('App:UserProject', 'upr', 'WITH', 'upr.project = p.id AND upr.user = :iduser AND upr.status = :status')
            ->leftJoin('p.creator', 'creator')
            ->leftJoin('p.privateuser', 'privateuser')
            ->where(
                $qb->expr()->andX(
                    $qb->expr()->in('p.id', $qbUserProjects->getDQL()), // ✅ membre du projet
                    $qb->expr()->in('p.id', $qbMessages->getDQL())     // ✅ messages avec fichiers
                )
            )
            ->setParameter('iduser', $iduser)
            ->setParameter('status', 'ACCEPTED')
            ->orderBy('p.libelle', 'ASC');

        return $qb->getQuery()->getResult();
    }

    public function GetProjectsInstantAction($iduser)
    {
        $qb = $this->_em->createQueryBuilder();
        
        // Sous-requête pour obtenir les projets où l'utilisateur est membre (UserProject avec statut 'ACCEPTED')
        $qb1 = $this->_em->createQueryBuilder();
        $qb1->select('IDENTITY(up.project)')
            ->from('App:UserProject', 'up')
            ->where('up.user = :iduser')
            ->andWhere('up.status = :status');
        
        // Sous-requête pour les projets où l'utilisateur est impliqué dans des messages (comme auteur ou récepteur)
        $qb2 = $this->_em->createQueryBuilder();
        $qb2->select('IDENTITY(m.project)')
            ->from('App:MessageInstant', 'm');
            //->where('m.author = :iduser');
            //->orWhere('m.recipient = :iduser');
        
        // Sous-requête pour les projets où l'utilisateur est en copie (table Copy)
        /*$qb3 = $this->_em->createQueryBuilder();
        $qb3->select('IDENTITY(c.project)')
            ->from('App:Copy', 'c')
            ->where('c.user = :iduser');*/

        // Requête principale pour obtenir les projets où l'utilisateur est membre ET est impliqué dans des messages
        /*$qb->select('DISTINCT p')
            ->from('App:Project', 'p')  // Table des projets
            ->where(
                $qb->expr()->in('p.id', $qb1->getDQL())  // Projets où l'utilisateur est membre
            )*/
        $qb->select('p.id, p.libelle, p.isPrivate, p.image, p.color, creator.id as creator_id, creator.fullName as creator_fullName, creator.image as creator_image, privateuser.id as privateuser_id, privateuser.fullName as privateuser_fullName, privateuser.image as privateuser_image, upr.lastmsg, upr.lastface, upr.lastinstant')
            ->from('App:Project', 'p')  // Table des projets
            ->join('App:UserProject', 'upr', 'WITH', 'upr.project = p.id AND upr.user = :iduser AND upr.status = :status AND upr.lastinstant is not null')
            ->leftJoin('p.creator', 'creator')
            ->leftJoin('p.privateuser', 'privateuser')
            ->where(
                $qb->expr()->in('p.id', $qb2->getDQL())  // Projets où l'utilisateur est impliqué dans des messages (comme auteur ou récepteur)
            )
            ->setParameter('iduser', $iduser)
            ->setParameter('status', 'ACCEPTED')
            ->orderBy('p.libelle', 'ASC'); // L'utilisateur doit avoir ce statut dans UserProject
        
        // Exécution de la requête et retour des résultats
        return $qb->getQuery()->getResult();
    }

    public function GetProjectsInstantWithFiles($iduser)
    {
        $qb = $this->_em->createQueryBuilder();

        // Sous-requête : projets où il y a des messages AVEC fichiers
        $qbFiles = $this->_em->createQueryBuilder();
        $qbFiles->select('DISTINCT IDENTITY(m.project)')
            ->from('App:MessageInstant', 'm')
            ->join('m.filegeneric', 'f') // jointure obligatoire pour ne garder que ceux avec fichiers
            ->where('f.id IS NOT NULL');

        // Requête principale
        $qb->select('p.id, p.libelle, p.isPrivate, p.image, p.color,
                    creator.id AS creator_id, creator.fullName AS creator_fullName, creator.image AS creator_image,
                    privateuser.id AS privateuser_id, privateuser.fullName AS privateuser_fullName, privateuser.image AS privateuser_image,
                    upr.lastmsg, upr.lastface, upr.lastinstant')
            ->from('App:Project', 'p')
            ->join('App:UserProject', 'upr', 'WITH', 'upr.project = p.id AND upr.user = :iduser AND upr.status = :status AND upr.lastinstant IS NOT NULL')
            ->leftJoin('p.creator', 'creator')
            ->leftJoin('p.privateuser', 'privateuser')
            ->where($qb->expr()->in('p.id', $qbFiles->getDQL())) // projets qui ont des messages avec fichiers
            ->setParameter('iduser', $iduser)
            ->setParameter('status', 'ACCEPTED')
            ->orderBy('upr.lastinstant', 'DESC'); // trier par dernier message ou fichier

        return $qb->getQuery()->getResult();
    }

    public function GetProjectsNotifiedAction($userId, $start = 0){
        $qb = $this->createQueryBuilder('p');
        $qb->select('p');
        $qb->innerJoin('p.userProject', 'up');
        $qb->where('up.user = :USER and up.status = :STATUS and ( up.number > 0 or up.face > 0 )');
        $qb->setParameter('USER', $userId)
            ->setParameter('STATUS', UserProject::STATUS_ACCEPTED)
            ->setFirstResult($start)
            ->setMaxResults(100);
        $qb->orderBy('up.lastmsg', 'DESC');

        return $qb->getQuery()->getResult();
    }

    public function GetNotifiedStructuredProjects($userId, $start = 0){
        $qb = $this->createQueryBuilder('p');
        $qb->select('p');
        $qb->innerJoin('p.userProject', 'up');
        $qb->where('up.user = :USER and up.status = :STATUS and up.face > 0 ');
        $qb->setParameter('USER', $userId)
            ->setParameter('STATUS', UserProject::STATUS_ACCEPTED)
            ->setFirstResult($start)
            ->setMaxResults(100);
        $qb->orderBy('up.lastface', 'DESC');

        return $qb->getQuery()->getResult();
    }

    public function GetNotifiedInstantProjects($userId, $start = 0){
        $qb = $this->createQueryBuilder('p');
        $qb->select('p');
        $qb->innerJoin('p.userProject', 'up');
        $qb->where('up.user = :USER and up.status = :STATUS and up.number > 0');
        $qb->setParameter('USER', $userId)
            ->setParameter('STATUS', UserProject::STATUS_ACCEPTED)
            ->setFirstResult($start)
            ->setMaxResults(100);
        $qb->orderBy('up.lastinstant', 'DESC');

        return $qb->getQuery()->getResult();
    }

    public function GetProjectsPrivateAction($userId, $start = 0){
        $qb = $this->createQueryBuilder('p');
        $qb->select('p');
        $qb->innerJoin('p.userProject', 'up');
        //$qb->where('up.user = :USER and up.status = :STATUS and ( up.number > 0 or up.face > 0 )');
        $qb->where('up.user = :USER and up.status = :STATUS and p.isPrivate = true');
        $qb->setParameter('USER', $userId)
            ->setParameter('STATUS', UserProject::STATUS_ACCEPTED)
            ->setFirstResult($start)
            ->setMaxResults(100);
        $qb->orderBy('up.lastmsg', 'DESC');

        return $qb->getQuery()->getResult();
    }

    public function GetProjectsNotAnsweredAction($iduser)
    {
        $qb = $this->_em->createQueryBuilder();
        
        // Sous-requête pour obtenir les projets où l'utilisateur est membre (UserProject avec statut 'ACCEPTED')
        $qb1 = $this->_em->createQueryBuilder();
        $qb1->select('IDENTITY(up.project)')
            ->from('App:UserProject', 'up')
            ->where('up.user = :iduser')
            ->andWhere('up.status = :status');
        
        // Sous-requête pour les projets où l'utilisateur est impliqué dans des messages (comme auteur ou récepteur)
        $qb2 = $this->_em->createQueryBuilder();
        $qb2->select('IDENTITY(m.project)')
            ->from('App:Message', 'm')
            ->where('m.author = :iduser and m.isMessageAnswered = false and m.isMessageDisabled = false and m.type = :question')
            ->orWhere('m.recipient = :iduser and m.isMessageAnswered = false and m.isMessageDisabled = false and m.type = :question');

        // Requête principale pour obtenir les projets où l'utilisateur est membre ET est impliqué dans des messages
        $qb->select('DISTINCT p')
            ->from('App:Project', 'p')  // Table des projets
            ->where(
                $qb->expr()->in('p.id', $qb1->getDQL())  // Projets où l'utilisateur est membre
            )
            ->andWhere(
                $qb->expr()->in('p.id', $qb2->getDQL())  // Projets où l'utilisateur est impliqué dans des messages (comme auteur ou récepteur)
            )
            ->setParameter('iduser', $iduser)
            ->setParameter('status', 'ACCEPTED')
            ->setParameter('question', Message::TYPE_QESTION)
            ->orderBy('p.libelle', 'ASC'); // L'utilisateur doit avoir ce statut dans UserProject
        
        // Exécution de la requête et retour des résultats
        return $qb->getQuery()->getResult();
    }

    public function GetProjectsIdsAction($userId)
    {
        $qb = $this->createQueryBuilder('p');
        $qb->select('p.id');
        $qb->innerJoin('p.userProject', 'up');
        $qb->where('up.user = :USER and up.status = :STATUS');
        $qb->setParameter('USER', $userId)
            ->setParameter('STATUS', UserProject::STATUS_ACCEPTED);

        return $qb->getQuery()->getResult();
    }

    public function GetProjectsByPositionAction($userId, $offset = 0, $limit = 0)
    {
        $qb = $this->createQueryBuilder('p');
        //$qb->select('p');
        //$qb->select('p.id', 'p.libelle', 'p.dateCreated.format(\'Y-m-d\TH:i:sP\') as dateCreated', 'p.motionAt.format(\'Y-m-d\TH:i:sP\') as motionAt', 'up.id', 'up.number', 'up.face', 'up.lasttext', 'up.lastface', 'up.lastinstant', 'up.lastmsg', 'cr.image');
        $qb->innerJoin('p.userProject', 'up');
        //$qb->innerJoin('up.user', 'u');
        //$qb->innerJoin('p.creator', 'cr');
        $qb->where('up.user = :USER and up.status = :STATUS');
        $qb->setParameter('USER', $userId)
            ->setParameter('STATUS', UserProject::STATUS_ACCEPTED);/*
        $countQueryBuilder = clone $qb;
        $countQueryBuilder->select('COUNT(p.id)');
        
        // Obtenir le nombre total d'éléments sans tenir compte de la pagination
        $totalCount = (int)$countQueryBuilder->getQuery()->getSingleScalarResult();*/
        if($offset > 0){
            $qb->setFirstResult($offset);
        }
        if($limit > 0){
            $qb->setMaxResults($limit);
        }
        $qb->orderBy('p.motionAt', 'DESC');
        

        $result = $qb->getQuery()->getResult();
        return $result;
        /*return [
            'totalItems' => $totalCount,
            'member' => $result,
        ];*/
    }

    public function GetProjectsABC($userId, $offset = 0, $limit = 0)
    {
        $qb = $this->createQueryBuilder('p');
        //$qb->select('p');
        //$qb->select('p.id', 'p.libelle', 'p.dateCreated.format(\'Y-m-d\TH:i:sP\') as dateCreated', 'p.motionAt.format(\'Y-m-d\TH:i:sP\') as motionAt', 'up.id', 'up.number', 'up.face', 'up.lasttext', 'up.lastface', 'up.lastinstant', 'up.lastmsg', 'cr.image');
        $qb->innerJoin('p.userProject', 'up');
        //$qb->innerJoin('up.user', 'u');
        //$qb->innerJoin('p.creator', 'cr');
        $qb->where('up.user = :USER and up.status = :STATUS');
        $qb->setParameter('USER', $userId)
            ->setParameter('STATUS', UserProject::STATUS_ACCEPTED);/*
        $countQueryBuilder = clone $qb;
        $countQueryBuilder->select('COUNT(p.id)');
        
        // Obtenir le nombre total d'éléments sans tenir compte de la pagination
        $totalCount = (int)$countQueryBuilder->getQuery()->getSingleScalarResult();*/
        if($offset > 0){
            $qb->setFirstResult($offset);
        }
        if($limit > 0){
            $qb->setMaxResults($limit);
        }
        $qb->orderBy('p.libelle', 'ASC');
        

        $result = $qb->getQuery()->getResult();
        return $result;
        /*return [
            'totalItems' => $totalCount,
            'member' => $result,
        ];*/
    }

    public function CountAllProjectsAction($userId)
    {
        $qb = $this->createQueryBuilder('p');
        $qb->select('count(p)');
        $qb->innerJoin('p.userProject', 'up');
        $qb->where('up.user = :USER and up.status = :STATUS');
        $qb->setParameter('USER', $userId)
            ->setParameter('STATUS', UserProject::STATUS_ACCEPTED);
        return $qb->getQuery()->getSingleScalarResult();
    }

    
}
