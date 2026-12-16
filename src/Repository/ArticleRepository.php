<?php

namespace App\Repository;

use App\Entity\Article;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Article>
 */
class ArticleRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Article::class);
    }

//    /**
//     * @return Article[] Returns an array of Article objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('a')
//            ->andWhere('a.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('a.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?Article
//    {
//        return $this->createQueryBuilder('a')
//            ->andWhere('a.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
      /**
      * Recherche les articles publiés contenant le mot-clé dans le titre ou le texte.
      *
      * @return Article[]
      */
      public function rechercherParMotCle(string $terme): array
      {

        return $this->createQueryBuilder('a')
            ->andWhere('a.publie = :estPublie')
            ->andWhere('LOWER(a.titre) LIKE LOWER(:motif) OR LOWER(a.texte) LIKE LOWER(:motif)')
            ->setParameter('estPublie', true)
            ->setParameter('motif', '%' . trim($terme) . '%')
            ->orderBy('a.date', 'DESC')
            ->getQuery()
            ->getResult();
       }

}
