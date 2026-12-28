<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Category;
use App\Models\GrandPrixes;
use App\Models\Grands;
use App\Models\PastGrands;
use App\Models\RegisteredModels;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BirthYearPrivacyTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, int> */
    private function award(): array
    {
        $user = User::factory()->create(['rokur' => 1970]);
        $category = Category::create(['symbol' => 'K1', 'nazwa' => 'Test', 'klasa' => 'K', 'rok' => 2026, 'grupa' => 1]);
        $model = RegisteredModels::create(['users_id' => $user->id, 'categories_id' => $category->idkat, 'nazwa' => 'Model']);
        $prix = GrandPrixes::forceCreate(['prix_name' => 'Puchar', 'information' => '', 'isActiv' => true]);

        return [
            'users_id' => $user->id,
            'categories_id' => $category->idkat,
            'model_id' => $model->id,
            'prixes_id' => $prix->id,
        ];
    }

    public function test_public_results_show_age_category_without_birth_year(): void
    {
        Grands::create($this->award());

        $this->getJson('/api/resultgrandprixes/0')
            ->assertOk()
            ->assertJsonPath('grandprixes.0.kategoriaWiek', 'Senior')
            ->assertJsonMissingPath('grandprixes.0.rokur');
    }

    public function test_public_past_results_show_age_category_without_birth_year(): void
    {
        PastGrands::forceCreate([...$this->award(), 'year' => 2025]);

        $this->getJson('/api/pastresultgrandprixes/0/2025')
            ->assertOk()
            ->assertJsonPath('grandprixes.0.kategoriaWiek', 'Senior')
            ->assertJsonMissingPath('grandprixes.0.rokur');
    }

    public function test_model_list_shows_age_category_without_birth_year(): void
    {
        $this->award();

        $this->actingAs(User::factory()->create(['admin' => 4]))
            ->getJson('/api/listModels/classfilter/0/category/0/age/0/name/&')
            ->assertOk()
            ->assertJsonPath('models.0.kategoriaWiek', 'Senior')
            ->assertJsonMissingPath('models.0.rokur');
    }
}
