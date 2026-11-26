<?php

namespace Database\Seeders;

use App\Models\Insect;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

class InsectSeeder extends Seeder
{
    /** Safe to re-run: entries are matched by label, so their ids never change. */
    public function run(): void
    {
        foreach (File::json(config('dex.data_path'), JSON_THROW_ON_ERROR) as $insect) {
            Insect::updateOrCreate(['label' => $insect['label']], $insect);
        }
    }
}
