<?php

namespace App\Repository\MailRelay;

use App\Entity\MailRelay\MailRelayTenantCredential;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<MailRelayTenantCredential>
 */
class MailRelayTenantCredentialRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, MailRelayTenantCredential::class);
    }

    public function findActiveByOdooDatabase(string $odooDatabase): ?MailRelayTenantCredential
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.odooDatabase = :db')
            ->andWhere('c.revokedAt IS NULL')
            ->setParameter('db', $odooDatabase)
            ->getQuery()
            ->getOneOrNullResult();
    }
}
