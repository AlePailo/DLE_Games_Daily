<?php declare(strict_types = 1);

namespace App\Model\Repository;

use App\Model\Entity\Franchise;

interface IFranchiseRepository {
    public function exists(int $id) : bool;
    public function findAll() : array;
    public function findAllActive() : array;
    public function findBySlugWithAttributes(string $slug) : ?Franchise;
    public function findAllFavouritesByUser(int $userId) : array;

    public function getAttributeDefinitionMapByFranchiseId(int $id) : array;
}