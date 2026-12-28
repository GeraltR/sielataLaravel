<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\FestivalEdition;
use App\Models\RegisteredModels;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class FestivalTermsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Polish wall-clock time, as entered in the admin panel.
        FestivalEdition::create([
            'edition' => 1,
            'title' => 'Test',
            'slug' => 'test',
            'city' => 'Test',
            'rok' => 2026,
            'registration_start' => '2026-05-01 00:00:00',
            'registration_end' => '2026-05-10 20:00:00',
            'edit_cutoff' => '2026-05-12 20:00:00',
            'festival_start' => '2026-05-20 00:00:00',
            'festival_end' => '2026-05-21 00:00:00',
            'results_at' => '2026-05-21 00:00:00',
            'active' => true,
        ]);
    }

    private function at(string $warsawTime): void
    {
        $this->travelTo(Carbon::parse($warsawTime, 'Europe/Warsaw'));
    }

    private function modelOf(User $owner, int $startNumber = 0): RegisteredModels
    {
        return RegisteredModels::create(['users_id' => $owner->id, 'categories_id' => 1, 'nazwa' => 'Old', 'konkurs' => $startNumber]);
    }

    private function data(User $owner): array
    {
        return ['nazwa' => 'New', 'users_id' => $owner->id, 'categories_id' => 1];
    }

    public function test_model_can_be_added_only_during_registration(): void
    {
        $user = User::factory()->create(['admin' => 0]);
        $this->actingAs($user);

        $this->at('2026-04-30 23:59:00');
        $this->postJson('/api/add_model', $this->data($user))->assertForbidden();

        $this->at('2026-05-10 19:59:00');
        $this->postJson('/api/add_model', $this->data($user))->assertSuccessful();

        $this->at('2026-05-10 20:01:00');
        $this->postJson('/api/add_model', $this->data($user))->assertForbidden();
    }

    public function test_model_can_be_changed_until_edit_cutoff(): void
    {
        $user = User::factory()->create(['admin' => 0]);
        $model = $this->modelOf($user);
        $this->actingAs($user);

        $this->at('2026-05-12 19:59:00');
        $this->postJson("/api/update_model/{$model->id}", $this->data($user))->assertOk();

        $this->at('2026-05-12 20:01:00');
        $this->postJson("/api/update_model/{$model->id}", $this->data($user))->assertForbidden();
        $this->deleteJson("/api/delete_model/{$model->id}")->assertForbidden();
        $this->assertDatabaseHas('registered_models', ['id' => $model->id]);
    }

    public function test_model_with_start_number_is_locked(): void
    {
        $user = User::factory()->create(['admin' => 0]);
        $model = $this->modelOf($user, 7);
        $this->at('2026-05-05 12:00:00');
        $this->actingAs($user);

        $this->postJson("/api/update_model/{$model->id}", $this->data($user))->assertForbidden();
        $this->deleteJson("/api/delete_model/{$model->id}")->assertForbidden();
    }

    public function test_admin_is_not_limited_by_terms(): void
    {
        $user = User::factory()->create(['admin' => 0]);
        $model = $this->modelOf($user, 7);
        $this->at('2026-06-01 12:00:00');
        $this->actingAs(User::factory()->create(['admin' => 4]));

        $this->postJson('/api/add_model', $this->data($user))->assertSuccessful();
        $this->postJson("/api/update_model/{$model->id}", $this->data($user))->assertOk();
        $this->deleteJson("/api/delete_model/{$model->id}")->assertNoContent();
    }
}
