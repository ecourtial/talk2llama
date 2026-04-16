<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\OllamaModel;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<OllamaModel>
 */
class OllamaModelRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, OllamaModel::class);
    }

    public function save(OllamaModel $ollamaModel, bool $flush = false): void
    {
        $this->getEntityManager()->persist($ollamaModel);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(OllamaModel $ollamaModel, bool $flush = false): void
    {
        $this->getEntityManager()->remove($ollamaModel);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }
}
