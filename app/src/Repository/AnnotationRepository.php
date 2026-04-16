<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Annotation;
use App\Entity\ExchangeRequest;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Annotation>
 */
class AnnotationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Annotation::class);
    }

    public function save(Annotation $annotation, bool $flush = false): void
    {
        $this->getEntityManager()->persist($annotation);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(Annotation $annotation, bool $flush = false): void
    {
        $this->getEntityManager()->remove($annotation);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * @return list<Annotation>
     */
    public function findByExchangeRequest(ExchangeRequest $exchangeRequest): array
    {
        $result = $this->createQueryBuilder('a')
            ->andWhere('a.exchangeRequest = :exchangeRequest')
            ->setParameter('exchangeRequest', $exchangeRequest)
            ->orderBy('a.createdAt', 'ASC')
            ->getQuery()
            ->getResult();

        /** @var list<Annotation> $result */
        return $result;
    }
}
