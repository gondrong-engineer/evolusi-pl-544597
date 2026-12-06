<?php

namespace Database\Seeders;

use App\Models\Task;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $tasks = [
            'Siapkan proyek Laravel' => true,
            'Buat halaman daftar tugas' => true,
            'Periksa workflow GitHub Actions' => false,
            'Kumpulkan bukti praktikum' => false,
        ];

        foreach ($tasks as $title => $completed) {
            Task::firstOrCreate(['title' => $title], ['is_completed' => $completed]);
        }
    }
}
