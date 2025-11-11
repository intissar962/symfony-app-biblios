<?php

namespace App\Repository;

use App\Entity\Book;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Book>
 */
class BookRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Book::class);
    }

    //    /**
    //     * @return Book[] Returns an array of Book objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('b')
    //            ->andWhere('b.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('b.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?Book
    //    {
    //        return $this->createQueryBuilder('b')
    //            ->andWhere('b.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
    public function findAllBooks(): QueryBuilder
    {
        return $this->createQueryBuilder('a');
    }

    public function sortBooks($sort): QueryBuilder
    {
        return $this->createQueryBuilder('a')->orderBy('a.' . $sort='title');
    }

    public function searchBooks(?string $query, string $sort = 'title'): QueryBuilder
    {
        $qb = $this->createQueryBuilder('b');

        if ($query) {
            $qb->andWhere('b.title LIKE :query OR b.isbn LIKE :query')
                ->setParameter('query', '%' . $query . '%');
        }

        $qb->orderBy('b.' . $sort);

        return $qb;
    }

    public function findByCategories(array $categoryIds): QueryBuilder
    {
        $qb = $this->createQueryBuilder('b')
            ->leftJoin('b.categories', 'c');

        if (!empty($categoryIds)) {
            $qb->andWhere('c.id IN (:categoryIds)')
                ->setParameter('categoryIds', $categoryIds);
        }

        return $qb->getQuery()->getResult();
    }
}
