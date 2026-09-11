<?php

namespace App\Services;

use Illuminate\Http\Request;

final class SiteHistoryFilters
{
    public function __construct(
        public readonly ?string $from = null,
        public readonly ?string $to = null,
        public readonly ?string $q = null,
        public readonly string $sort = 'desc',
    ) {}

    public static function make(
        ?string $from = null,
        ?string $to = null,
        ?string $q = null,
        string $sort = 'desc',
    ): self {
        return new self(
            from: self::dateOrNull($from),
            to: self::dateOrNull($to),
            q: filled($q) ? trim($q) : null,
            sort: $sort === 'asc' ? 'asc' : 'desc',
        );
    }

    public static function fromRequest(Request $request): self
    {
        return self::make(
            from: $request->query('from'),
            to: $request->query('to'),
            q: $request->query('q'),
            sort: (string) $request->query('sort', 'desc'),
        );
    }

    /**
     * @return array{site_id?: int, from?: string, to?: string, q?: string, sort?: string}
     */
    public function queryParams(?int $siteId = null): array
    {
        return array_filter([
            'site_id' => $siteId,
            'from' => $this->from,
            'to' => $this->to,
            'q' => $this->q,
            'sort' => $this->sort !== 'desc' ? $this->sort : null,
        ], fn ($value) => $value !== null && $value !== '');
    }

    private static function dateOrNull(?string $value): ?string
    {
        if (! filled($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        return $value;
    }
}
