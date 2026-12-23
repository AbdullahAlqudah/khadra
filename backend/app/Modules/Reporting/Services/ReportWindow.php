<?php

namespace App\Modules\Reporting\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class ReportWindow
{
    public const SCOPES = ['all', 'commerce', 'supply', 'services', 'after_sales', 'digital'];

    public function __construct(
        public readonly CarbonImmutable $from,
        public readonly CarbonImmutable $through,
        public readonly CarbonImmutable $until,
        public readonly CarbonImmutable $previousFrom,
        public readonly string $scope,
        public readonly int $days,
    ) {}

    public static function fromInput(array $input): self
    {
        $data = Validator::make($input, [
            'from' => 'required|date_format:Y-m-d|after_or_equal:2000-01-01',
            'to' => 'required|date_format:Y-m-d|after_or_equal:from|before_or_equal:today',
            'scope' => 'nullable|in:all,commerce,supply,services,after_sales,digital',
        ])->validate();

        $from = CarbonImmutable::parse($data['from'], 'UTC')->startOfDay();
        $through = CarbonImmutable::parse($data['to'], 'UTC')->startOfDay();
        $days = (int) $from->diffInDays($through) + 1;
        if ($days > 92) {
            throw ValidationException::withMessages(['to' => 'Select at most 92 calendar days.']);
        }

        return new self($from, $through, $through->addDay(), $from->subDays($days), $data['scope'] ?? 'all', $days);
    }

    private function dates(CarbonImmutable $start): array
    {
        $dates = [];
        for ($i = 0; $i < $this->days; $i++) {
            $dates[] = $start->addDays($i)->toDateString();
        }
        return $dates;
    }

    public function describe(): array
    {
        return [
            'scope' => $this->scope,
            'from' => $this->from->toDateString(),
            'to' => $this->through->toDateString(),
            'previous_from' => $this->previousFrom->toDateString(),
            'previous_to' => $this->from->subDay()->toDateString(),
            'days' => $this->days,
            'timezone' => 'UTC',
            'includes_today' => $this->through->isSameDay(CarbonImmutable::now('UTC')),
            'dates' => $this->dates($this->from),
            'previous_dates' => $this->dates($this->previousFrom),
        ];
    }
}
