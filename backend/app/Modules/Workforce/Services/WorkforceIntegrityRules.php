<?php

namespace App\Modules\Workforce\Services;

use DateTimeImmutable;

final class WorkforceIntegrityRules
{
    public function validPeriod(
        string $from,
        ?string $until
    ): bool {
        if (!$this->validDate($from)) {
            return false;
        }

        return $until === null
            || (
                $this->validDate($until)
                && $until >= $from
            );
    }

    public function overlaps(
        string $firstFrom,
        ?string $firstUntil,
        string $secondFrom,
        ?string $secondUntil
    ): bool {
        if (
            !$this->validPeriod($firstFrom, $firstUntil)
            || !$this->validPeriod($secondFrom, $secondUntil)
        ) {
            throw new \InvalidArgumentException(
                'Invalid effective period.'
            );
        }

        return (
            $firstUntil === null
            || $secondFrom <= $firstUntil
        ) && (
            $secondUntil === null
            || $firstFrom <= $secondUntil
        );
    }

    public function validDate(string $value): bool
    {
        $date = DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $value
        );

        return $date !== false
            && $date->format('Y-m-d') === $value;
    }
}