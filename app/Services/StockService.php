<?php

namespace App\Services;

use App\Models\StockBatch;
use App\Models\StockMovement;
use RuntimeException;

class StockService
{
    /**
     * Deduct a quantity from a medicine's batches using FEFO
     * (first-expiry-first-out). Non-expired batches are consumed first.
     *
     * @return array{cost: float, allocations: array<int,int>, batch_id: int|null}
     *   cost = total cost of goods sold, allocations = [batch_id => qty]
     */
    public function deductFefo(int $medicineId, int $quantity, ?string $reference = null, ?int $userId = null): array
    {
        if ($quantity <= 0) {
            throw new RuntimeException('Quantity must be positive.');
        }

        // Prefer non-expired, earliest expiry first; expired batches last.
        $batches = StockBatch::where('medicine_id', $medicineId)
            ->where('quantity', '>', 0)
            ->orderByRaw('CASE WHEN expiry_date IS NULL OR expiry_date >= CURDATE() THEN 0 ELSE 1 END')
            ->orderByRaw('expiry_date IS NULL')  // dated batches before undated
            ->orderBy('expiry_date')
            ->lockForUpdate()
            ->get();

        $available = $batches->sum('quantity');
        if ($available < $quantity) {
            throw new RuntimeException("Insufficient stock for medicine #{$medicineId}: need {$quantity}, have {$available}.");
        }

        $remaining = $quantity;
        $cost = 0.0;
        $allocations = [];
        $firstBatchId = null;

        foreach ($batches as $batch) {
            if ($remaining <= 0) {
                break;
            }
            $take = min($batch->quantity, $remaining);
            $batch->decrement('quantity', $take);
            $cost += $take * (float) $batch->purchase_price;
            $allocations[$batch->id] = $take;
            $firstBatchId ??= $batch->id;
            $remaining -= $take;

            StockMovement::create([
                'medicine_id' => $medicineId,
                'stock_batch_id' => $batch->id,
                'type' => 'sale',
                'quantity' => -$take,
                'reference' => $reference,
                'user_id' => $userId,
            ]);
        }

        return [
            'cost' => round($cost, 2),
            'allocations' => $allocations,
            'batch_id' => $firstBatchId,
        ];
    }

    /** Restore stock to batches (e.g. when voiding a sale). */
    public function restore(int $medicineId, array $allocations, ?string $reference = null, ?int $userId = null): void
    {
        foreach ($allocations as $batchId => $qty) {
            $batch = StockBatch::find($batchId);
            if ($batch) {
                $batch->increment('quantity', $qty);
                StockMovement::create([
                    'medicine_id' => $medicineId,
                    'stock_batch_id' => $batchId,
                    'type' => 'return',
                    'quantity' => $qty,
                    'reference' => $reference,
                    'user_id' => $userId,
                ]);
            }
        }
    }
}
