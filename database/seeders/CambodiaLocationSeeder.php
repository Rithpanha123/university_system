<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Fills cities, districts, communes and villages from
 * database/data/locations.csv (sokhai-cambodia/cambodia-provincial-municipal).
 *
 * Only runs on EMPTY tables, so existing IDs used by staff records are never changed.
 * The official NCDD code is used as the ID.
 */
class CambodiaLocationSeeder extends Seeder
{
    public function run(): void
    {
        // CSV level => [table, id column, name column, parent column]
        $levels = [
            1 => ['cities', 'city_id', 'city_name', null],
            2 => ['districts', 'district_id', 'district_name', 'city_id'],
            3 => ['communes', 'commune_id', 'commune_name', 'district_id'],
            4 => ['villages', 'village_id', 'village_name', 'commune_id'],
        ];

        foreach ($levels as [$table]) {
            if (DB::table($table)->exists()) {
                throw new RuntimeException("Table '$table' already has data. Nothing was imported.");
            }
        }

        $file = fopen(database_path('data/locations.csv'), 'r')
            ?: throw new RuntimeException('database/data/locations.csv not found.');

        $header = fgetcsv($file, null, ',', '"', '');
        $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);

        $rows = [];

        while (($line = fgetcsv($file, null, ',', '"', '')) !== false) {
            $row = array_combine($header, $line);
            [, $id, $name, $parent] = $levels[(int) $row['level']];

            $data = [
                $id   => (int) $row['code'],
                $name => $row['name_en'] ?: $row['name_km'], // use name_km for Khmer names
            ];

            if ($parent) {
                $data[$parent] = (int) $row['parent_code'];
            }

            $rows[(int) $row['level']][] = $data;
        }

        fclose($file);

        DB::transaction(function () use ($levels, $rows) {
            foreach ($levels as $level => [$table]) {
                foreach (array_chunk($rows[$level], 500) as $chunk) {
                    DB::table($table)->insert($chunk);
                }
            }
        });
    }
}