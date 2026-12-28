<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\RegisteredModels;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private function user(int $admin = 0, array $attributes = []): User
    {
        return User::factory()->create(['admin' => $admin, ...$attributes]);
    }

    private function learnerOf(User $guardian, array $attributes = []): User
    {
        return $this->user(0, ['idopiekuna' => $guardian->id, 'password' => '', ...$attributes]);
    }

    private function modelOf(User $owner): RegisteredModels
    {
        return RegisteredModels::create(['users_id' => $owner->id, 'categories_id' => 1, 'nazwa' => 'Model']);
    }

    private function payload(User $user, array $overrides = []): array
    {
        return [
            'imie' => $user->imie,
            'nazwisko' => $user->nazwisko,
            'email' => $user->email,
            'miasto' => 'Jaworzno',
            'rokur' => 1990,
            'klub' => null,
            'admin' => $user->admin,
            ...$overrides,
        ];
    }

    public static function adminOnlyRoutes(): array
    {
        return [
            ['getJson', '/api/finduser/a'],
            ['getJson', '/api/statistics'],
            ['getJson', '/api/listregisteredteenager'],
            ['getJson', '/api/listModels/classfilter/0/category/0/age/0/name/x'],
            ['getJson', '/api/ratingmodels/1'],
            ['getJson', '/api/twocategories/1/2'],
            ['getJson', '/api/listgrandprixes/0'],
            ['postJson', '/api/connectcategories/1/2'],
            ['postJson', '/api/saverating'],
            ['postJson', '/api/removeabsent/1'],
            ['postJson', '/api/add_grand'],
            ['postJson', '/api/grandprixes'],
            ['deleteJson', '/api/grandprixes/1'],
            ['deleteJson', '/api/delete_result_grand_prix/1'],
        ];
    }

    #[DataProvider('adminOnlyRoutes')]
    public function test_judge_cannot_use_admin_routes(string $method, string $uri): void
    {
        $this->actingAs($this->user(1))->{$method}($uri)->assertForbidden();
    }

    public function test_competitor_cannot_use_judge_routes(): void
    {
        $this->actingAs($this->user());

        $this->getJson('/api/printmodels/1')->assertForbidden();
        $this->getJson('/api/printmodels/byuser/1')->assertForbidden();
        $this->getJson('/api/list2points/1/0')->assertForbidden();
        $this->postJson('/api/set_points/1', ['model_id' => 1, 'points' => 6, 'flaga' => 0])->assertForbidden();
    }

    public function test_user_cannot_make_himself_admin(): void
    {
        $user = $this->user();

        $this->actingAs($user)
            ->postJson("/api/shortupdate_user/{$user->id}", $this->payload($user, ['admin' => 15]))
            ->assertForbidden();

        // The session is only started for requests coming from a stateful frontend.
        $this->actingAs($user)
            ->withHeader('Referer', 'http://localhost')
            ->postJson("/api/update_user/{$user->id}", $this->payload($user, [
                'admin' => 15,
                'password' => 'new-password-123',
                'password_confirmation' => 'new-password-123',
            ]))
            ->assertNoContent();

        $this->assertSame(0, (int) $user->fresh()->admin);
    }

    public function test_admin_can_assign_judge_but_not_admin_role(): void
    {
        $admin = $this->user(4);
        $user = $this->user();

        $this->actingAs($admin)
            ->postJson("/api/shortupdate_user/{$user->id}", $this->payload($user, ['admin' => 2]))
            ->assertOk();

        $this->actingAs($admin)
            ->postJson("/api/shortupdate_user/{$user->id}", $this->payload($user, ['admin' => 15]))
            ->assertJsonValidationErrors('admin');

        $this->assertSame(2, (int) $user->fresh()->admin);
    }

    public function test_admin_cannot_edit_super_admin(): void
    {
        $super = $this->user(15);

        $this->actingAs($this->user(4))
            ->postJson("/api/shortupdate_user/{$super->id}", $this->payload($super, ['email' => 'x@example.test']))
            ->assertForbidden();
    }

    public function test_stranger_cannot_touch_somebody_elses_data(): void
    {
        $owner = $this->user();
        $model = $this->modelOf($owner);
        $this->actingAs($this->user());

        $this->getJson("/api/learners/{$owner->id}")->assertForbidden();
        $this->getJson("/api/models/{$owner->id}")->assertForbidden();
        $this->deleteJson("/api/delete_model/{$model->id}")->assertForbidden();
        $this->postJson("/api/update_model/{$model->id}", [])->assertForbidden();
        $this->postJson('/api/add_model', ['nazwa' => 'X', 'users_id' => $owner->id, 'categories_id' => 1])->assertForbidden();
        $this->deleteJson("/api/delete_learner/{$owner->id}")->assertForbidden();
        $this->postJson("/api/update_learner/{$owner->id}", $this->payload($owner))->assertForbidden();
        $this->postJson("/api/change_teacher/{$owner->id}", ['isteacher' => true])->assertForbidden();
        $this->postJson("/api/add_learner/{$owner->id}", [])->assertForbidden();
    }

    public function test_guardian_manages_passwordless_learner(): void
    {
        $guardian = $this->user();
        $learner = $this->learnerOf($guardian);
        $this->actingAs($guardian);

        $this->getJson("/api/models/{$learner->id}")->assertOk();
        $this->postJson("/api/update_learner/{$learner->id}", $this->payload($learner, ['status' => 0]))->assertOk();
        $this->deleteJson("/api/delete_learner/{$learner->id}")->assertNoContent();
        $this->assertDatabaseMissing('users', ['id' => $learner->id]);
    }

    public function test_guardian_cannot_change_learner_with_own_password(): void
    {
        $guardian = $this->user();
        $learner = $this->user(0, ['idopiekuna' => $guardian->id]);

        $this->actingAs($guardian)
            ->postJson("/api/update_learner/{$learner->id}", $this->payload($learner, ['email' => 'x@example.test']))
            ->assertForbidden();
    }

    public function test_account_with_password_cannot_be_claimed_as_learner(): void
    {
        $guardian = $this->user();
        $victim = $this->user();

        $this->actingAs($guardian)
            ->postJson("/api/add_learner/{$guardian->id}", $this->payload($victim, ['rokur' => $victim->rokur]))
            ->assertJsonValidationErrors('email');

        $this->assertNull($victim->fresh()->idopiekuna);
    }

    public function test_finduser_treats_input_as_text(): void
    {
        $this->user(0, ['nazwisko' => 'Kowalski']);
        $this->actingAs($this->user(4));

        $this->getJson('/api/finduser/Kowal')->assertOk()->assertJsonCount(1, 'users');
        $this->getJson('/api/finduser/' . rawurlencode('" OR 1=1 -- '))->assertOk()->assertJsonCount(0, 'users');
        $this->getJson('/api/finduser/' . rawurlencode('%'))->assertOk()->assertJsonCount(0, 'users');
    }

    public function test_debug_pages_are_gone(): void
    {
        $this->get('/phpinfo')->assertNotFound();
        $this->get('/xdebug')->assertNotFound();
    }
}
