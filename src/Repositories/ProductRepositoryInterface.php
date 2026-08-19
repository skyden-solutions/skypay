<?php

declare(strict_types=1);

namespace Skyden\SkyPay\Repositories;

use Skyden\SkyPay\Entities\Product;

interface ProductRepositoryInterface
{
    public function findBySlug(string $slug): ?Product;
    public function findById(int $id): ?Product;
    public function save(Product $product): void;
    public function delete(string $slug): void;
    public function all(): array;
}