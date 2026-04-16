<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Conversation;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Conversation>
 */
class ConversationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Conversation::class);
    }

    public function save(Conversation $conversation, bool $flush = false): void
    {
        $this->getEntityManager()->persist($conversation);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(Conversation $conversation, bool $flush = false): void
    {
        $this->getEntityManager()->remove($conversation);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function findOneWithExchangeRequests(int $id): ?Conversation
    {
        $result = $this->createQueryBuilder('c')
            ->leftJoin('c.exchangeRequests', 'er')
            ->addSelect('er')
            ->leftJoin('er.annotations', 'a')
            ->addSelect('a')
            ->andWhere('c.id = :id')
            ->setParameter('id', $id)
            ->orderBy('er.createdAt', 'ASC')
            ->addOrderBy('a.createdAt', 'ASC')
            ->getQuery()
            ->getOneOrNullResult();

        if (null !== $result && !$result instanceof Conversation) {
            throw new \LogicException('Unsupported return type!');
        }

        return $result;
    }

    /**
     * @return array{
     *     items: list<Conversation>,
     *     total: int,
     *     page: int,
     *     perPage: int,
     *     pages: int
     * }
     */
    public function findPaginated(int $page, int $perPage = 50): array
    {
        $page = max(1, $page);
        $perPage = max(1, $perPage);

        $total = (int) $this->createQueryBuilder('c')
            ->select('COUNT(c.id)')
            ->getQuery()
            ->getSingleScalarResult();

        $pages = max(1, (int) ceil($total / $perPage));

        if ($page > $pages) {
            $page = $pages;
        }

        $query = $this->createQueryBuilder('c')
            ->orderBy('c.lastTalkAt', 'DESC')
            ->addOrderBy('c.createdAt', 'DESC')
            ->setFirstResult(($page - 1) * $perPage)
            ->setMaxResults($perPage)
            ->getQuery();

        /** @var list<Conversation> $items */
        $items = $query->getResult();

        return [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'perPage' => $perPage,
            'pages' => $pages,
        ];
    }
}
