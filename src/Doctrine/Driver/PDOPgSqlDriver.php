<?php
namespace App\Doctrine\Driver;
 
use Doctrine\DBAL\Driver;
use Doctrine\DBAL\Driver\PDOPgSql\Driver as ParentDriver;
use App\Doctrine\Driver\Postgre10SqlSchemaManager;
use App\Doctrine\PostgreSQL100Platform;
class PDOPgSqlDriver extends ParentDriver implements Driver
{
    public function createDatabasePlatformForVersion($version)
    {
        return new PostgreSQL100Platform();
    }
 
    public function getSchemaManager(\Doctrine\DBAL\Connection $conn)
    {
        return new Postgre10SqlSchemaManager($conn);
    }
}