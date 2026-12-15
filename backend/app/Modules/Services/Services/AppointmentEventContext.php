<?php

namespace App\Modules\Services\Services;

use Closure;

final class AppointmentEventContext
{
    private ?string $type = null;

    public function current(): ?string
    {
        return $this->type;
    }

    public function run(
        string $type,
        Closure $operation
    ): mixed {
        $previous = $this->type;

        $this->type = $type;

        try {
            return $operation();
        } finally {
            $this->type = $previous;
        }
    }
}