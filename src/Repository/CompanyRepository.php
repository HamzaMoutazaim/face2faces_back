<?php

namespace App\Repository;

use Doctrine\ORM\EntityRepository;

class CompanyRepository extends EntityRepository
{
    public function countUniqueUsersForCompany($companyId)
    {
        $entityManager = $this->getEntityManager();
        $conn = $entityManager->getConnection();

        // Récupérer les emails des users de la table User
        $sqlUsers = "
            SELECT u.email FROM consumer u WHERE u.company_id = :companyId
        ";
        
        // Récupérer les emails des users invités de la table Configuration
        $sqlConfig = "
            SELECT c.value as email FROM configuration c 
            WHERE c.company_id = :companyId 
            AND c.property_id = 'USER_INVITED'
        ";

        // Exécuter les requêtes
        $stmtUsers = $conn->prepare($sqlUsers);
        $stmtUsers->execute(['companyId' => $companyId]);
        //$usersEmails = $stmtUsers->fetchFirstColumn();
        $usersEmails = $stmtUsers->fetchAll(\PDO::FETCH_COLUMN, 0);

        $stmtConfig = $conn->prepare($sqlConfig);
        $stmtConfig->execute(['companyId' => $companyId]);
        //$configEmails = $stmtConfig->fetchFirstColumn();
        $configEmails = $stmtConfig->fetchAll(\PDO::FETCH_COLUMN, 0);

        // Fusionner les emails et supprimer les doublons
        $uniqueEmails = array_unique(array_merge($usersEmails, $configEmails));

        // Retourner le nombre d'emails uniques
        return count($uniqueEmails);
    }

    public function getTotalSize($companyId): int
    {
        $conn = $this->getEntityManager()->getConnection();

        $sql = "
            SELECT (
                SELECT COALESCE(SUM(size), 0) FROM filegeneric WHERE company_id = :companyId
            ) + (
                SELECT COALESCE(SUM(size), 0) FROM filegenericinstant WHERE company_id = :companyId
            ) AS total
        ";

        $stmt = $conn->prepare($sql);
        $stmt->execute(['companyId' => $companyId]);

        return (int) $stmt->fetchColumn();
    }


    public function getFilSize($companyId): int
    {
        $conn = $this->getEntityManager()->getConnection();

        $sql = "SELECT COALESCE(SUM(size), 0) FROM filegenericinstant WHERE company_id = :companyId";

        $stmt = $conn->prepare($sql);
        $stmt->execute(['companyId' => $companyId]);

        return (int) $stmt->fetchColumn();
    }


    public function getBlocSize($companyId): int
    {
        $conn = $this->getEntityManager()->getConnection();

        $sql = "SELECT COALESCE(SUM(size), 0) FROM filegeneric WHERE company_id = :companyId";

        $stmt = $conn->prepare($sql);
        $stmt->execute(['companyId' => $companyId]);

        return (int) $stmt->fetchColumn();
    }
}
