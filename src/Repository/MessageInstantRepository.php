<?php

namespace App\Repository;

use Doctrine\ORM\EntityRepository;
use App\Entity\UserProject;
use App\Entity\MessageInstant;
use Imagick;
use ImagickPixel;

class MessageInstantRepository extends EntityRepository
{
    public function getNextCompteur($idproject)
    {
        $qb = $this->createQueryBuilder('b');
        $qb->select('(MAX(b.number) + 1) as maxcompteur')
            ->where('b.project = :idproject')
            ->setParameter('idproject', $idproject);
        $number = $qb->getQuery()->getSingleScalarResult();
        $number = ('' == $number) ? 1 : $number;

        return $number;
    }

    public function countBy(array $criteria)
    {
        $persister = $this->_em->getUnitOfWork()->getEntityPersister($this->_entityName);
        return $persister->count($criteria);
    }

    public function generateThumbnailFromPDF($pdfPath, $thumbnailPath)
    {
        try {
            //$imagick = new Imagick();
            $imagick = new \Imagick($pdfPath . '[0]');
            $imagick->setImageFormat('jpg');
            // $imagick->setResolution(300, 300); // Définir la résolution (en DPI)
            //$imagick->readImage($pdfPath . '[0]'); // Lire la première page du PDF
            //$imagick->thumbnailImage(200, 200, true); // Générer la miniature (200x200)
            if ($imagick->getImageAlphaChannel()) {
                // Créer une nouvelle image de fond blanc
                $background = new \Imagick();
                $background->newImage($imagick->getImageWidth(), $imagick->getImageHeight(), new \ImagickPixel('white'));
                $background->compositeImage($imagick, \Imagick::COMPOSITE_OVER, 0, 0);
                $background->setImageFormat('jpg');
                $background->writeImage($thumbnailPath);
                $background->clear();
                $background->destroy();
            } else {
                // Sauvegarder la miniature
                $imagick->writeImage($thumbnailPath);
            }

            //$imagick->writeImage($thumbnailPath); // Sauvegarder la miniature

            $imagick->clear();
            $imagick->destroy();
        } catch (\Exception $e) {
            // Gérer les erreurs Imagick ici
            echo 'Erreur Imagick : ' . $e->getMessage();
        }
    }

    public function generateThumbnailFromImage($imagePath, $thumbnailPath)
    {
        try {
            $imagick = new \Imagick();
            $imagick->readImage($imagePath);
            
            // Resize the image to generate a thumbnail (adjust the dimensions as needed)
            $imagick->thumbnailImage(800, 800, true);

            if (strtolower($imagick->getImageFormat()) == 'png') {
                $background = new \Imagick();
                $background->newImage($imagick->getImageWidth(), $imagick->getImageHeight(), new \ImagickPixel('white'));
                $background->compositeImage($imagick, \Imagick::COMPOSITE_OVER, 0, 0);
                $background->setImageFormat('jpeg');
                $background->writeImage($thumbnailPath);
                $background->clear();
                $background->destroy();
            } else {
                // Save the thumbnail
                $imagick->writeImage($thumbnailPath);
            }
            
            // Save the thumbnail
            //$imagick->writeImage($thumbnailPath);
            
            $imagick->clear();
            $imagick->destroy();
        } catch (\Exception $e) {
            // Handle Imagick errors here
            echo 'Imagick Error: ' . $e->getMessage();
        }
    }

    public function updateThumbnailPath($id, $filename)
    {
        //var_dump($filename, $id);
        try {
        $qb = $this->_em->createQueryBuilder();
        //$qb = $this->createQueryBuilder('up');
        $query = $qb->update('App:FilegenericInstant', 'up')
                ->set('up.thumbnailPath', ':libelle')
                ->where('up.id = :id')
                //->andWhere('up.company = :company')
                ->setParameter('libelle', $filename)
                ->setParameter('id', $id)
                ->getQuery();
                $query->execute();
                $this->_em->flush();
                $sql = $query->getSQL();
                var_dump($id, $filename, $sql);
        } catch (\Exception $e) {
            echo 'Erreur lors de l\'exécution de la requête : ' . $e->getMessage();
        }
    }

    public function getMessagesSent($idproj, $offset = 0, $limit = 0)
    {
        $queryBuilder = $this->createQueryBuilder('m')
            ->where('m.project = :proj')
            ->setParameter('proj', $idproj);
        if($offset > 0){
            $queryBuilder->setFirstResult($offset);
        }
        if($limit > 0){
            $queryBuilder->setMaxResults($limit);
        }
        $queryBuilder->orderBy('m.dateCreated', 'DESC');
        /*
            ->setFirstResult(($page - 1) * $perPage)
            ->setMaxResults($perPage);
            */

        $query = $queryBuilder->getQuery();

        return $query->getResult();
    }

    public function getLostInstantAction($idproj, $offset = 0, $limit = 0)
    {
        $queryBuilder = $this->createQueryBuilder('m')
            ->where('m.project = :proj')
            ->setParameter('proj', $idproj);
        if($offset > 0){
            $queryBuilder->setFirstResult($offset);
        }
        if($limit > 0){
            $queryBuilder->setMaxResults($limit);
        }
        $queryBuilder->orderBy('m.dateCreated', 'DESC');
        /*
            ->setFirstResult(($page - 1) * $perPage)
            ->setMaxResults($perPage);
            */

        $query = $queryBuilder->getQuery();

        return $query->getResult();
    }

    public function GetDocumentTypesForMessages($idUser, $project = null, $author = null)
    {
        // Créer le QueryBuilder
        $qb = $this->createQueryBuilder('msg');

        // Joindre la table UserProject pour vérifier que l'utilisateur est membre du projet
        $qb->innerJoin('App:UserProject', 'up', 'WITH', 'up.project = msg.project')
        ->andWhere('up.user = :idUser')
        ->andWhere('up.status = :status')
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

    

}
