<?php

declare(strict_types=1);

namespace App\Cart\Infrastructure\Persistence;

use App\Cart\Application\Contracts\CatalogRepository;
use App\Cart\Domain\Model\Catalog;
use App\Cart\Domain\Model\Category;
use App\Cart\Domain\Model\Discount;
use App\Cart\Domain\Model\Product;
use RuntimeException;

final readonly class JsonCatalogRepository implements CatalogRepository
{
    public function __construct(private string $path)
    {
    }

    public function get(): Catalog
    {
        $contents = file_get_contents($this->path);
        if ($contents === false) {
            throw new RuntimeException('Cannot read cart catalog.');
        }

        $data = json_decode($contents, true, flags: JSON_THROW_ON_ERROR);
        $products = [];
        foreach ($data['products'] as $id => $product) {
            $products[$id] = new Product($id, $product['name'], $product['price'], $product['seller'], $product['categories']);
        }

        $categories = [];
        foreach ($data['categories'] as $id => $category) {
            $categories[$id] = new Category(
                $category['parent'] ?? null,
                $category['visible'],
                isset($category['promotion']) ? $this->discount($category['promotion']) : null,
            );
        }

        return new Catalog(
            $products,
            $categories,
            array_map($this->discount(...), $data['promo_codes']),
            $data['sellers'],
            $data['delivery']['seller'],
            $data['delivery']['standard'],
            $data['delivery']['express'],
            $data['reward']['threshold'],
            $data['reward']['gift'],
        );
    }

    private function discount(array $data): Discount
    {
        return new Discount($data['percent'], $data['from'], $data['through'], $data['minimum_subtotal'] ?? 0);
    }
}
