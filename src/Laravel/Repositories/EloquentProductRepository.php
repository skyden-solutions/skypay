<?php

declare(strict_types=1);

namespace Skyden\SkyPay\Laravel\Repositories;

use Skyden\SkyPay\Entities\Product;
use Skyden\SkyPay\Repositories\ProductRepositoryInterface;
use Skyden\SkyPay\Laravel\Models\Product as ProductModel;

final class EloquentProductRepository implements ProductRepositoryInterface
{
    public function findBySlug(string $slug): ?Product
    {
        $model = ProductModel::where('slug', $slug)
            ->where('active', true)
            ->first();

        if ($model === null) {
            return null;
        }

        return $this->toEntity($model);
    }

    public function findById(int $id): ?Product
    {
        $model = ProductModel::find($id);

        if ($model === null) {
            return null;
        }

        return $this->toEntity($model);
    }

    public function save(Product $product): void
    {
        ProductModel::updateOrCreate(
            ['slug' => $product->getSlug()],
            [
                'name' => $product->getName(),
                'chariow_product_id' => $product->getChariowProductId(),
                'active' => $product->isActive(),
            ]
        );
    }

    public function delete(string $slug): void
    {
        ProductModel::where('slug', $slug)->delete();
    }

    public function all(): array
    {
        return ProductModel::all()
            ->map(fn($model) => $this->toEntity($model))
            ->toArray();
    }

    private function toEntity(ProductModel $model): Product
    {
        return new Product(
            id: $model->id,
            slug: $model->slug,
            name: $model->name,
            chariowProductId: $model->chariow_product_id,
            active: $model->active,
            createdAt: $model->created_at?->toDateTimeImmutable(),
            updatedAt: $model->updated_at?->toDateTimeImmutable(),
        );
    }
}