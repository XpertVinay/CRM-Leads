<?php

namespace App\Support\Queries;

use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class PaginationHelper
{
    public static function perPage(Request $request, int $default = 25, int $max = 100): int
    {
        $raw = $request->query('per_page', $request->query('limit'));
        if (is_int($raw)) {
            $value = $raw;
        } elseif (is_string($raw) && ctype_digit($raw)) {
            $value = (int) $raw;
        } else {
            return $default;
        }

        return min(max($value, 1), $max);
    }

    public static function page(Request $request): int
    {
        $raw = $request->query('page');
        if (is_int($raw)) {
            return max($raw, 1);
        }
        if (is_string($raw) && ctype_digit($raw)) {
            return max((int) $raw, 1);
        }

        return 1;
    }

    /**
     * @return array{current_page: int, last_page: int, per_page: int, total: int}
     */
    public static function meta(LengthAwarePaginator $paginator): array
    {
        return [
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
        ];
    }

    public static function paginateCollection(Collection $items, int $perPage, ?int $page = null): LengthAwarePaginator
    {
        $currentPage = $page !== null ? max($page, 1) : LengthAwarePaginator::resolveCurrentPage();

        return new LengthAwarePaginator(
            $items->forPage($currentPage, $perPage)->values(),
            $items->count(),
            $perPage,
            $currentPage,
        );
    }

    public static function applyDateRange(Builder $query, Request $request, string $column = 'created_at'): void
    {
        $from = $request->query('date_from');
        if (is_string($from) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) === 1) {
            $query->whereDate($column, '>=', $from);
        }

        $to = $request->query('date_to');
        if (is_string($to) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $to) === 1) {
            $query->whereDate($column, '<=', $to);
        }
    }
}
