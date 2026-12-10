<?php

namespace App\Services;

use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * Every change to a product's quantity goes through this class, so the number
 * shown on the product and its stock-movement history can never disagree.
 */
class StockService
{
    private const PREFIX = ['in' => 'SI', 'out' => 'SO', 'adjustment' => 'SA'];

    /** Add units to stock (restock, trade-in, customer return, initial stock). */
    public function stockIn(Product|int $product, int $quantity, ?string $reason = null, ?int $userId = null, ?Carbon $at = null, bool $allowTrashed = false): StockMovement
    {
        return $this->record($product, 'in', $quantity, $reason, $userId, $at, $allowTrashed);
    }

    /** Remove units from stock (defective, lost, returned to supplier). Sales will use this too. */
    public function stockOut(Product|int $product, int $quantity, ?string $reason = null, ?int $userId = null, ?Carbon $at = null): StockMovement
    {
        return $this->record($product, 'out', $quantity, $reason, $userId, $at);
    }

    /** Set stock to the quantity actually counted on the shelf. The difference is logged. */
    public function adjust(Product|int $product, int $countedQuantity, ?string $reason = null, ?int $userId = null, ?Carbon $at = null): StockMovement
    {
        return $this->record($product, 'adjustment', $countedQuantity, $reason, $userId, $at);
    }

    private function record(Product|int $product, string $type, int $quantity, ?string $reason, ?int $userId, ?Carbon $at, bool $allowTrashed = false): StockMovement
    {
        if ($quantity < 0) {
            throw new InvalidArgumentException('Quantity cannot be negative.');
        }

        $at ??= now();
        $productId = $product instanceof Product ? $product->getKey() : $product;

        return DB::transaction(function () use ($product, $productId, $type, $quantity, $reason, $userId, $at, $allowTrashed) {
            // Lock the row so two people recording stock at the same time cannot overwrite each other.
            $query = $allowTrashed ? Product::withTrashed() : Product::query();
            $locked = $query->whereKey($productId)->lockForUpdate()->firstOrFail();
            $before = (int) $locked->quantity;

            [$after, $moved] = match ($type) {
                'in'         => [$before + $quantity, $quantity],
                'out'        => [$before - $quantity, $quantity],
                'adjustment' => [$quantity, abs($quantity - $before)],
            };

            if ($after < 0) {
                throw ValidationException::withMessages([
                    'quantity' => "Only {$before} unit(s) on hand, so {$quantity} cannot be removed.",
                ]);
            }

            $movement = new StockMovement([
                'product_id'     => $locked->id,
                'user_id'        => $userId,
                'type'           => $type,
                'quantity'       => $moved,
                'balance_before' => $before,
                'balance_after'  => $after,
                'reason'         => $reason === null ? null : Str::limit($reason, 255, ''),
                'reference'      => $this->newReference($type, $at),
            ]);
            $movement->created_at = $at;
            $movement->updated_at = $at;
            $movement->save();

            $locked->forceFill(['quantity' => $after])->save();

            // Keep the caller's copy of the product current.
            if ($product instanceof Product) {
                $product->setAttribute('quantity', $after)->syncOriginalAttribute('quantity');
            }

            return $movement;
        });
    }

    private function newReference(string $type, Carbon $at): string
    {
        do {
            $reference = self::PREFIX[$type] . '-' . $at->format('Ymd') . '-' . Str::upper(Str::random(6));
        } while (StockMovement::where('reference', $reference)->exists());

        return $reference;
    }
}
