<?php

namespace App\Support;

use App\Models\SalesAlias;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class CanonicalSales
{
    /**
     * @return list<string>
     */
    public static function all(): array
    {
        $names = collect(config('excel_mapping.canonical_sales', []))
            ->map(static fn (string $name): string => self::normalize($name));

        if (Schema::hasTable('sales_aliases')) {
            $databaseNames = SalesAlias::query()
                ->where('aktif', true)
                ->whereColumn('alias', 'nama_kanonis')
                ->pluck('nama_kanonis')
                ->map(static fn (string $name): string => self::normalize($name));

            if ($databaseNames->isNotEmpty()) {
                $names = $databaseNames;
            }
        }

        return $names
            ->filter(static fn (string $name): bool => $name !== '')
            ->unique()
            ->sort()
            ->values()
            ->all();
    }

    public static function normalize(string $name): string
    {
        $collapsed = preg_replace('/\s+/u', ' ', trim($name)) ?? trim($name);

        return Str::upper($collapsed);
    }
}
