<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExecutorContentOwnershipTest extends TestCase
{
    use RefreshDatabase;

    public function test_executor_cannot_update_another_executors_portfolio_item(): void
    {
        $owner = User::factory()->create(['role' => 'executor']);
        $other = User::factory()->create(['role' => 'executor']);
        $portfolioId = \DB::table('portfolio')->insertGetId([
            'executor_id' => $owner->id,
            'title' => 'Чужая работа',
            'moderation_status' => 'approved',
            'created_at' => now(),
        ]);

        $this->actingAs($other)->post(route('executor.portfolio.update', $portfolioId), [
            'title' => 'Подмена владельца',
        ])->assertNotFound();

        $this->assertDatabaseHas('portfolio', [
            'id' => $portfolioId, 'executor_id' => $owner->id, 'title' => 'Чужая работа',
        ]);
    }

    public function test_executor_cannot_delete_another_executors_service(): void
    {
        $owner = User::factory()->create(['role' => 'executor']);
        $other = User::factory()->create(['role' => 'executor']);
        $categoryId = \DB::table('categories')->insertGetId([
            'name' => 'Электрика', 'description' => 'Электрика', 'is_active' => true,
        ]);
        $subcategoryId = \DB::table('subcategories')->insertGetId([
            'category_id' => $categoryId, 'name' => 'Проводка', 'is_active' => true,
        ]);
        $serviceId = \DB::table('services')->insertGetId([
            'subcategory_id' => $subcategoryId, 'name' => 'Замена проводки', 'is_active' => true,
        ]);
        $executorServiceId = \DB::table('executor_services')->insertGetId([
            'executor_id' => $owner->id, 'service_id' => $serviceId,
            'min_price' => 500, 'unit' => 'м²', 'is_deleted' => false,
            'moderation_status' => 'approved', 'created_at' => now(),
        ]);

        $this->actingAs($other)->post(route('executor.services.delete', $executorServiceId))
            ->assertNotFound();

        $this->assertDatabaseHas('executor_services', [
            'id' => $executorServiceId, 'executor_id' => $owner->id, 'is_deleted' => false,
        ]);
    }
}
