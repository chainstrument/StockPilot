<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\JetonRenouvellement;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<JetonRenouvellement>
 */
class JetonRenouvellementRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, JetonRenouvellement::class);
    }
}
