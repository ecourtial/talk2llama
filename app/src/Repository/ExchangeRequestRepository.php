<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Conversation;
use App\Entity\ExchangeRequest;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ExchangeRequest>
 */
class ExchangeRequestRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ExchangeRequest::class);
    }

    public function save(ExchangeRequest $exchangeRequest, bool $flush = false): void
    {
        $this->getEntityManager()->persist($exchangeRequest);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(ExchangeRequest $exchangeRequest, bool $flush = false): void
    {
        $this->getEntityManager()->remove($exchangeRequest);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * @return list<ExchangeRequest>
     */
    public function findByConversation(Conversation $conversation): array
    {
        $query = $this->createQueryBuilder('er')
            ->andWhere('er.conversation = :conversation')
            ->setParameter('conversation', $conversation)
            ->orderBy('er.createdAt', 'ASC')
            ->getQuery();

        $result = $query->getResult();

        /** @var list<ExchangeRequest> $result */
        return $result;
    }

    public function findLastByConversation(Conversation $conversation): ?ExchangeRequest
    {
        $result = $this->createQueryBuilder('er')
            ->andWhere('er.conversation = :conversation')
            ->setParameter('conversation', $conversation)
            ->orderBy('er.createdAt', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();

        if (null !== $result && !$result instanceof ExchangeRequest) {
            throw new \LogicException('Unsupported return type!');
        }

        return $result;
    }
}
