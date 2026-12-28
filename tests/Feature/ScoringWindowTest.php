<?php

namespace Tests\Feature;

use App\Models\FestivalEdition;
use App\Models\RegisteredModels;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ScoringWindowTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(int $admin): User
    {
        return User::create([
            'imie' => 'Test',
            'nazwisko' => 'User',
            'email' => 'test-' . uniqid() . '@example.test',
            'password' => bcrypt('password'),
            'admin' => $admin,
            'data' => now(),
            'status' => 1,
            'miasto' => 'Test',
            'rokur' => 1970,
            'klub' => 'Test',
        ]);
    }

    private function makeFestival(?string $scoreUp): FestivalEdition
    {
        return FestivalEdition::create([
            'edition' => 1,
            'title' => 'Test Edition',
            'slug' => 'test-edition-' . uniqid(),
            'city' => 'Test City',
            'rok' => 2026,
            'registration_start' => now()->subMonth(),
            'registration_end' => now()->subDays(10),
            'festival_start' => now()->subDay(),
            'festival_end' => now(),
            'results_at' => now(),
            'score_up' => $scoreUp === null ? null : Carbon::parse($scoreUp)->setTimezone('Europe/Warsaw')->toDateTimeString(),
            'active' => true,
        ]);
    }

    public function test_judge_is_blocked_from_saving_points_after_score_up_deadline(): void
    {
        $this->makeFestival(now()->subHour()->toDateTimeString());
        $judge = $this->makeUser(1);

        $response = $this->actingAs($judge)->postJson('/api/set_points/1', [
            'model_id' => 1,
            'points' => 5,
            'flaga' => 0,
        ]);

        $response->assertStatus(403);
    }

    public function test_judge_can_save_points_before_score_up_deadline(): void
    {
        $this->makeFestival(now()->addHour()->toDateTimeString());
        $judge = $this->makeUser(1);

        $response = $this->actingAs($judge)->postJson('/api/set_points/1', [
            'model_id' => 1,
            'points' => 5,
            'flaga' => 0,
        ]);

        $response->assertStatus(200);
    }

    public function test_admin_bypasses_score_up_deadline_for_saving_points(): void
    {
        $this->makeFestival(now()->subHour()->toDateTimeString());
        $admin = $this->makeUser(4);

        $response = $this->actingAs($admin)->postJson('/api/set_points/1', [
            'model_id' => 1,
            'points' => 5,
            'flaga' => 0,
        ]);

        $response->assertStatus(200);
    }

    public function test_judge_is_blocked_from_saving_rating_after_score_up_deadline(): void
    {
        $this->makeFestival(now()->subHour()->toDateTimeString());
        $judge = $this->makeUser(1);
        $model = RegisteredModels::create([
            'users_id' => $judge->id,
            'categories_id' => 1,
            'nazwa' => 'Test model',
        ]);

        $response = $this->actingAs($judge)->postJson('/api/saverating', [
            'model_id' => $model->id,
            'wynik' => 1,
        ]);

        $response->assertStatus(403);
    }

    public static function seasons(): array
    {
        return ['winter time' => ['2026-01-15'], 'summer time' => ['2026-07-15']];
    }

    #[DataProvider('seasons')]
    public function test_score_up_is_read_as_polish_time(string $day): void
    {
        $this->travelTo(Carbon::parse("$day 17:59:00", 'Europe/Warsaw'));
        $this->makeFestival(null)->update(['score_up' => "$day 18:00:00"]);
        $this->actingAs($this->makeUser(1));
        $points = ['model_id' => 1, 'points' => 5, 'flaga' => 0];

        $this->postJson('/api/set_points/1', $points)->assertOk();

        $this->travelTo(Carbon::parse("$day 18:01:00", 'Europe/Warsaw'));
        $this->postJson('/api/set_points/1', $points)->assertForbidden();
    }

    public function test_missing_score_up_does_not_block_saving(): void
    {
        $this->makeFestival(null);
        $judge = $this->makeUser(1);

        $response = $this->actingAs($judge)->postJson('/api/set_points/1', [
            'model_id' => 1,
            'points' => 5,
            'flaga' => 0,
        ]);

        $response->assertStatus(200);
    }
}
