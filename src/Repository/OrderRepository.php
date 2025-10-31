<?php

namespace App\Repository;

use App\Entity\Order;
use App\Enum\PaymentStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Serializer\SerializerInterface;

/**
 * @extends ServiceEntityRepository<Order>
 *
 * @method Order|null find($id, $lockMode = null, $lockVersion = null)
 * @method Order|null findOneBy(array $criteria, array $orderBy = null)
 * @method Order[]    findAll()
 * @method Order[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class OrderRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry, private SerializerInterface $serializerInterface)
    {
        parent::__construct($registry, Order::class);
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

    public function getTodayTotalPrice(): float
    {
        $today = new \DateTime('today');
        return $this->getTotalPriceByDate($today);
    }

    private function getTotalPriceByDate(\DateTimeInterface $date): float
    {
        $queryBuilder = $this->createQueryBuilder('o');
        $queryBuilder->select('SUM(o.totalPrice) as total')
            ->where($queryBuilder->expr()->eq('o.createdAt', ':date'))
            ->setParameter('date', $date);

        $result = $queryBuilder->getQuery()->getSingleScalarResult();

        return (float) $result;
    }


    private function getTotalPriceByDateRange(\DateTimeInterface $startDate, \DateTimeInterface $endDate): float
    {
        $queryBuilder = $this->createQueryBuilder('o');
        $queryBuilder->select('SUM(o.totalPrice) as total')
            ->where($queryBuilder->expr()->between('o.createdAt', ':start_date', ':end_date'))
            ->setParameter('start_date', $startDate)
            ->setParameter('end_date', $endDate);

        $result = $queryBuilder->getQuery()->getSingleScalarResult();

        return (float) $result;
    }

    public function getMonthlyTotalPrice(): float
    {
        $today = new \DateTime('today');
        $firstDayOfMonth = (clone $today)->modify('first day of this month');
        $lastDayOfMonth = (clone $today)->modify('last day of this month');

        return $this->getTotalPriceByDateRange($firstDayOfMonth, $lastDayOfMonth);
    }


    public function getAnnualTotalPrice(): float
    {
        $today = new \DateTime('today');
        $firstDayOfYear = (clone $today)->modify('first day of January');

        return $this->getTotalPriceByDateRange($firstDayOfYear, $today);
    }

    private function getTotalOrdersByDate(\DateTimeInterface $date): float
    {
        $queryBuilder = $this->createQueryBuilder('o');
        $queryBuilder->select('COUNT(o.id) as total')
            ->where($queryBuilder->expr()->eq('o.createdAt', ':date'))
            ->setParameter('date', $date);

        $result = $queryBuilder->getQuery()->getSingleScalarResult();

        return (int) $result;
    }


    public function getTotalOrdersToday(): float
    {
        $today = new \DateTime('today');
        return $this->getTotalOrdersByDate($today);
    }


    private function getTotalProductsSoldByDate(\DateTimeInterface $date): float
    {
        $queryBuilder = $this->createQueryBuilder('o');
        $queryBuilder->select('SUM(oi.quantity) as total')
            ->join('o.orderItems', 'oi')
            ->where($queryBuilder->expr()->eq('o.createdAt', ':date'))
            ->setParameter('date', $date);

        $result = $queryBuilder->getQuery()->getSingleScalarResult();

        return (float) $result;
    }

    public function getTotalProductsSoldToday(): float
    {
        $today = new \DateTime('today');
        return $this->getTotalProductsSoldByDate($today);
    }

    public function getTotalPriceByMonth(): array
    {
        $queryBuilder = $this->createQueryBuilder('o');
        $queryBuilder->select('o.createdAt as createdAt, SUM(o.totalPrice) as total')
            ->groupBy('o.createdAt')
            ->orderBy('o.createdAt');

        $result = $queryBuilder->getQuery()->getResult();

        $totalsByMonth = array_fill_keys(range(1, 12), 0);

        foreach ($result as $row) {
            $date = $row['createdAt'];
            $year = $date->format('Y');
            $month = $date->format('n');
            $total = (float) $row['total'];

            $totalsByMonth[$month] = $total;
        }

        return $totalsByMonth;
    }


    public function updatePaymentStatus(string $reference): bool
    // public function updatePaymentStatus(string $reference, PaymentStatus $newPaymentStatus): bool
    {
        $queryBuilder = $this->createQueryBuilder('o')
            ->update()
            ->set('o.comment', ':comment')
            // ->set('o.paymentStatus', ':newPaymentStatus')
            ->where('o.reference = :reference')
            ->setParameter('newPaymentStatus', 'comment')
            // ->setParameter('newPaymentStatus', $newPaymentStatus)
            ->setParameter('reference', $reference);

        try {
            $affectedRows = $queryBuilder->getQuery()->execute();
            return $affectedRows > 0;
        } catch (\Exception $e) {
            return false;
        }
    }

    //    /**
    //     * @return Order[] Returns an array of Order objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('o')
    //            ->andWhere('o.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('o.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    public function findOneByRef($value): ?Order
    {
        return $this->createQueryBuilder('o')
            ->andWhere('o.reference = :val')
            ->setParameter('val', $value)
            ->getQuery()
            ->getOneOrNullResult();
    }
}
