<?php

namespace App\Repository;

use App\Entity\Application;
use App\Entity\Offer;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Application>
 */
class ApplicationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Application::class);
    }

    /**
     * Check if a candidate has already applied to an offer
     */
    public function hasApplied(User $candidate, Offer $offer): bool
    {
        $application = $this->findOneBy([
            'candidate' => $candidate,
            'offer' => $offer
        ]);

        return $application !== null;
    }

    /**
     * Find application by candidate and offer
     */
    public function findApplication(User $candidate, Offer $offer): ?Application
    {
        return $this->findOneBy([
            'candidate' => $candidate,
            'offer' => $offer
        ]);
    }

    /**
     * Get all applications for a specific offer
     */
    public function findByOffer(Offer $offer): array
    {
        return $this->createQueryBuilder('a')
            ->andWhere('a.offer = :offer')
            ->setParameter('offer', $offer)
            ->orderBy('a.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Get all applications for offers belonging to a recruiter
     */
    public function findByRecruiter(User $recruiter): array
    {
        return $this->createQueryBuilder('a')
            ->join('a.offer', 'o')
            ->andWhere('o.recruiter = :recruiter')
            ->setParameter('recruiter', $recruiter)
            ->orderBy('a.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Count applications for a specific offer
     */
    public function countByOffer(Offer $offer): int
    {
        return $this->createQueryBuilder('a')
            ->select('count(a.id)')
            ->andWhere('a.offer = :offer')
            ->setParameter('offer', $offer)
            ->getQuery()
            ->getSingleScalarResult();
    }
}
