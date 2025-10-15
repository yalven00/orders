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

    public function findOrdersGroupedByPeriod(string $groupBy, int $page, int $perPage): array
    {
        $offset = ($page - 1) * $perPage;

        $format = match($groupBy) {
            'year' => '%Y',
            'month' => '%Y-%m',
            'day' => '%Y-%m-%d',
            default => '%Y-%m'
        };

        $conn = $this->getEntityManager()->getConnection();

        // Get total count
        $totalCountSql = "SELECT COUNT(DISTINCT DATE_FORMAT(o.ordered_at, ?)) as total 
                         FROM orders o";
        $totalCount = $conn->fetchOne($totalCountSql, [$format]);

        // Get grouped data
        $sql = "SELECT 
                    DATE_FORMAT(o.ordered_at, ?) as period,
                    COUNT(o.id) as count
                FROM orders o
                GROUP BY period
                ORDER BY period DESC
                LIMIT ? OFFSET ?";

        $data = $conn->fetchAllAssociative($sql, [
            $format,
            $perPage,
            $offset
        ]);

        return [
            'data' => $data,
            'total_count' => (int) $totalCount,
            'total_pages' => ceil($totalCount / $perPage),
        ];
    }

    public function save(Order $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(Order $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }
}