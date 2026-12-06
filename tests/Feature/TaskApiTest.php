<?php

namespace Tests\Feature;

use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TaskApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_api_returns_tasks_from_the_database(): void
    {
        $completed = Task::create(['title' => 'Siapkan proyek', 'is_completed' => true]);
        $pending = Task::create(['title' => 'Periksa hasil CI', 'is_completed' => false]);

        $this->getJson('/api/tugas')
            ->assertOk()
            ->assertExactJson([
                ['id' => $completed->id, 'title' => 'Siapkan proyek', 'is_completed' => true],
                ['id' => $pending->id, 'title' => 'Periksa hasil CI', 'is_completed' => false],
            ]);
    }

    public function test_the_api_returns_an_empty_array_when_there_are_no_tasks(): void
    {
        $this->getJson('/api/tugas')->assertOk()->assertExactJson([]);
    }

    #[DataProvider('frontendOrigins')]
    public function test_the_api_allows_the_local_frontend_origin(string $origin): void
    {
        $this->getJson('/api/tugas', ['Origin' => $origin])
            ->assertOk()
            ->assertHeader('Access-Control-Allow-Origin', $origin)
            ->assertHeaderMissing('Access-Control-Allow-Credentials');
    }

    public static function frontendOrigins(): array
    {
        return [
            'localhost' => ['http://localhost:5173'],
            'loopback IP' => ['http://127.0.0.1:5173'],
        ];
    }

    public function test_cors_preflight_allows_a_get_request(): void
    {
        $this->options('/api/tugas', [], [
            'Origin' => 'http://localhost:5173',
            'Access-Control-Request-Method' => 'GET',
            'Access-Control-Request-Headers' => 'Accept',
        ])
            ->assertNoContent()
            ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:5173')
            ->assertHeader('Access-Control-Allow-Methods', 'GET');
    }

    public function test_an_unlisted_origin_does_not_receive_cors_permission(): void
    {
        $this->getJson('/api/tugas', ['Origin' => 'https://example.com'])
            ->assertOk()
            ->assertHeaderMissing('Access-Control-Allow-Origin');
    }
}
