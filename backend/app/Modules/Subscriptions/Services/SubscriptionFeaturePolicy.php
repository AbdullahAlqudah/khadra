<?php

namespace App\Modules\Subscriptions\Services;

final class SubscriptionFeaturePolicy
{
    public function features(string $snapshot): array
    {
        try {
            $rows = json_decode(
                $snapshot,
                true,
                512,
                JSON_THROW_ON_ERROR
            );
        } catch (\JsonException) {
            return [];
        }

        if (!is_array($rows) || !array_is_list($rows)) {
            return [];
        }

        $features = [];

        foreach ($rows as $row) {
            if (!is_array($row)) {
                return [];
            }

            $code = $row['feature_code'] ?? null;

            if (
                !is_string($code)
                || !preg_match('/^[a-zA-Z0-9_-]{1,80}$/D', $code)
                || !array_key_exists('feature_limit', $row)
                || array_key_exists($code, $features)
            ) {
                return [];
            }

            $limit = $row['feature_limit'];

            if (
                $limit !== null
                && (
                    !is_int($limit)
                    || $limit < 0
                    || $limit > 1000000
                )
            ) {
                return [];
            }

            $features[$code] = $limit;
        }

        return $features;
    }

    public function permits(
        array $features,
        string $code,
        int $used = 0,
        int $requested = 1
    ): bool {
        if (
            $used < 0
            || $requested <= 0
            || !array_key_exists($code, $features)
        ) {
            return false;
        }

        $limit = $features[$code];

        if ($limit === null) {
            return true;
        }

        return is_int($limit)
            && $limit >= $used
            && $requested <= $limit - $used;
    }
}