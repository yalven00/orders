<?php

namespace App\Repository;

use App\Entity\Order;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Order>
 */
class OrderRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Order::class);
    }

    public function getOrderStatistics(string $groupBy, int $limit, int $offset): array
    {
        $format = match($groupBy) {
            'day' => '%Y-%m-%d',
            'month' => '%Y-%m',
            'year' => '%Y',
            default => '%Y-%m'
        };

        $query = $this->createQueryBuilder('o')
            ->select("DATE_FORMAT(o.createdAt, '$format') as period, COUNT(o.id) as count")
            ->groupBy('period')
            ->orderBy('period', 'DESC')
            ->setMaxResults($limit)
            ->setFirstResult($offset)
            ->getQuery();

        return $query->getResult();
    }

    public function getStatisticsCount(string $groupBy): int
    {
        $format = match($groupBy) {
            'day' => '%Y-%m-%d',
            'month' => '%Y-%m',
            'year' => '%Y',
            default => '%Y-%m'
        };

        $query = $this->createQueryBuilder('o')
            ->select("COUNT(DISTINCT DATE_FORMAT(o.createdAt, '$format'))")
            ->getQuery();

        return (int) $query->getSingleScalarResult();
    }

    public function search(string $query, int $page, int $limit): array
    {
        // For Manticore integration, you would use Manticore's PHP client
        // This is a simplified version using MySQL full-text search
        
        $offset = ($page - 1) * $limit;

        $qb = $this->createQueryBuilder('o')
            ->where('MATCH_AGAINST(o.customerName, o.customerEmail, :query) > 0')
            ->setParameter('query', $query)
            ->setFirstResult($offset)
            ->setMaxResults($limit);

        return [
            'results' => $qb->getQuery()->getResult(),
            'total' => $this->countSearchResults($query),
            'page' => $page,
            'limit' => $limit
        ];
    }

    private function countSearchResults(string $query): int
    {
        $qb = $this->createQueryBuilder('o')
            ->select('COUNT(o.id)')
            ->where('MATCH_AGAINST(o.customerName, o.customerEmail, :query) > 0')
            ->setParameter('query', $query);

        return (int) $qb->getQuery()->getSingleScalarResult();
    }
}