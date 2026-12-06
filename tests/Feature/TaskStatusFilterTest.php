<?php

namespace Tests\Feature;

use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TaskStatusFilterTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('statusFilters')]
    public function test_the_task_list_matches_the_requested_status(string $url, array $visible, array $hidden): void
    {
        Task::create(['title' => 'Siapkan proyek', 'is_completed' => true]);
        Task::create(['title' => 'Periksa hasil CI', 'is_completed' => false]);

        $response = $this->get($url)->assertOk();

        foreach ($visible as $title) {
            $response->assertSeeText($title);
        }

        foreach ($hidden as $title) {
            $response->assertDontSeeText($title);
        }
    }

    public static function statusFilters(): array
    {
        return [
            'all tasks' => ['/', ['Siapkan proyek', 'Periksa hasil CI'], []],
            'completed tasks' => ['/?status=completed', ['Siapkan proyek'], ['Periksa hasil CI']],
            'pending tasks' => ['/?status=pending', ['Periksa hasil CI'], ['Siapkan proyek']],
            'unknown status' => ['/?status=unknown', ['Siapkan proyek', 'Periksa hasil CI'], []],
            'array status' => ['/?status%5B%5D=completed', ['Siapkan proyek', 'Periksa hasil CI'], []],
        ];
    }

    public function test_a_filter_without_matching_tasks_shows_an_empty_state(): void
    {
        Task::create(['title' => 'Periksa hasil CI', 'is_completed' => false]);

        $this->get('/?status=completed')
            ->assertOk()
            ->assertSeeText('Tidak ada tugas dengan status ini.')
            ->assertDontSeeText('Periksa hasil CI');
    }
}
