<?php

namespace App\Modules\Inventory\Services;

use DateTimeImmutable;
use InvalidArgumentException;
use DomainException;

final class FefoAllocationPolicy
{
    public function allocate(
        array $batches,
        int $requested,
        string $today
    ): array {
        if ($requested <= 0 || !$this->validDate($today)) {
            throw new InvalidArgumentException(
                'Invalid allocation request.'
            );
        }

        $eligible = [];
        $seen = [];

        foreach ($batches as $batch) {
            $id = $batch['id'] ?? null;
            $quantity = $batch['quantity_milli'] ?? null;
            $expiry = $batch['expires_at'] ?? null;

            if (
                !is_int($id)
                || $id <= 0
                || isset($seen[$id])
                || !is_int($quantity)
                || $quantity < 0
                || (
                    $expiry !== null
                    && (
                        !is_string($expiry)
                        || !$this->validDate($expiry)
                    )
                )
            ) {
                throw new InvalidArgumentException(
                    'Invalid batch data.'
                );
            }

            $seen[$id] = true;

            if (
                $quantity === 0
                || ($batch['status'] ?? null) !== 'available'
                || ($expiry !== null && $expiry < $today)
            ) {
                continue;
            }

            $eligible[] = $batch;
        }

        usort($eligible, static function ($a, $b): int {
            $first = $a['expires_at'] ?? null;
            $second = $b['expires_at'] ?? null;

            if ($first === $second) {
                return $a['id'] <=> $b['id'];
            }

            if ($first === null) {
                return 1;
            }

            if ($second === null) {
                return -1;
            }

            return strcmp($first, $second);
        });

        $remaining = $requested;
        $allocations = [];

        foreach ($eligible as $batch) {
            $quantity = min(
                $remaining,
                $batch['quantity_milli']
            );

            $allocations[] = [
                'batch_id' => $batch['id'],
                'quantity_milli' => $quantity,
            ];

            $remaining -= $quantity;

            if ($remaining === 0) {
                return $allocations;
            }
        }

        throw new DomainException(
            'Insufficient eligible batch quantity.'
        );
    }

    private function validDate(string $value): bool
    {
        $date = DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $value
        );

        return $date !== false
            && $date->format('Y-m-d') === $value;
    }
}