<?php

namespace App\Repository;

use App\Entity\Favorite;
use App\Entity\Offer;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Favorite>
 */
class FavoriteRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Favorite::class);
    }

    /**
     * Check if user has favorited an offer
     */
    public function isFavorited(User $candidate, Offer $offer): bool
    {
        $favorite = $this->findOneBy([
            'candidate' => $candidate,
            'offer' => $offer
        ]);

        return $favorite !== null;
    }

    /**
     * Find favorite by candidate and offer
     */
    public function findFavorite(User $candidate, Offer $offer): ?Favorite
    {
        return $this->findOneBy([
            'candidate' => $candidate,
            'offer' => $offer
        ]);
    }
}
