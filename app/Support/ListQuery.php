<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Menerapkan pencarian, pengurutan, dan pagination di sisi server.
 *
 * Semua daftar panjang (booking & audit log) diproses lewat helper ini agar
 * tidak memuat seluruh data sekaligus (LIMIT dijalankan di database).
 *
 * Kolom milik tabel terkait (mis. lapangan.nama) dicari melalui LEFT JOIN,
 * karena eager loading with() tidak menggabungkan tabel pada query utama.
 */
class ListQuery
{
    /**
     * Terapkan pencarian (search), pengurutan (sort), lalu kembalikan builder
     * yang siap dipaginasi.
     *
     * @param  array<string, array<int, string>>  $searchable  kunci parameter search_by => kolom yang dicari
     * @param  array<string, string>  $sortable  parameter sort => kolom database
     * @param  array<int, array{table: string, first: string, second: string}>  $joins  join untuk kolom tabel terkait
     */
    public static function apply(Request $request, Builder $query, array $searchable, array $sortable, string $defaultSort, string $defaultDirection = 'desc', array $joins = []): Builder
    {
        foreach ($joins as $join) {
            $query->leftJoin($join['table'], $join['first'], '=', $join['second']);
        }

        if ($request->filled('search') && $searchable !== []) {
            $search = trim((string) $request->input('search'));
            $columns = $searchable[$request->input('search_by', '')] ?? reset($searchable);

            if ($columns !== []) {
                $query->where(function (Builder $group) use ($columns, $search) {
                    foreach ($columns as $column) {
                        $group->orWhere($column, 'like', "%{$search}%");
                    }
                });
            }
        }

        $sort = $sortable[$request->input('sort', '')] ?? $defaultSort;
        $direction = strtolower((string) $request->input('direction', $defaultDirection)) === 'asc' ? 'asc' : 'desc';

        return $query->orderBy($sort, $direction);
    }
}
