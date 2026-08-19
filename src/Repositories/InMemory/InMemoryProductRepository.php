<?php

declare(strict_types=1);

namespace Skyden\SkyPay\Repositories\InMemory;

use Skyden\SkyPay\Entities\Product;
use Skyden\SkyPay\Repositories\ProductRepositoryInterface;

final class InMemoryProductRepository implements ProductRepositoryInterface
{
    private array $products = [];

    public function __construct(array $products = [])
    {
        foreach ($products as $product) {
            $this->save($product);
        }
    }

    public function findBySlug(string $slug): ?Product
    {
        foreach ($this->products as $product) {
            if ($product->getSlug() === $slug) {
                return $product;
            }
        }
        return null;
    }

    public function findById(int $id): ?Product
    {
        foreach ($this->products as $product) {
            if ($product->getId() === $id) {
                return $product;
            }
        }
        return null;
    }

    public function save(Product $product): void
    {
        $this->products[$product->getId()] = $product;
    }

    public function delete(string $slug): void
    {
        foreach ($this->products as $key => $product) {
            if ($product->getSlug() === $slug) {
                unset($this->products[$key]);
                return;
            }
        }
    }

    public function all(): array
    {
        return array_values($this->products);
    }
}