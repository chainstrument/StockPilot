<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\PropositionReassort;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<PropositionReassort>
 */
class PropositionReassortRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PropositionReassort::class);
    }
}
