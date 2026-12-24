<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderStageWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function orderFixture(string $stageStatus = 'planned'): array
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $executor = User::factory()->create(['role' => 'executor']);
        $categoryId = \DB::table('categories')->insertGetId([
            'name' => 'Ремонт', 'description' => 'Ремонт', 'is_active' => true,
        ]);
        $requestId = \DB::table('requests')->insertGetId([
            'customer_id' => $customer->id, 'title' => 'Ремонт кухни',
            'category_id' => $categoryId, 'description' => 'Тестовый заказ',
            'city' => 'Москва', 'address' => 'ул. Тестовая, 1',
            'date_start' => now()->addDay()->toDateString(),
            'status' => 'in_progress', 'is_blocked' => false, 'created_at' => now(),
        ]);
        \DB::table('offers')->insert([
            'request_id' => $requestId, 'executor_id' => $executor->id,
            'price' => 1000, 'days' => 5, 'description' => 'Работы по ремонту',
            'status' => 'accepted', 'created_at' => now(),
        ]);
        $stageId = \DB::table('order_stages')->insertGetId([
            'request_id' => $requestId, 'title' => 'Подготовка',
            'description' => 'Подготовительные работы',
            'planned_date' => now()->addDay()->toDateString(),
            'price' => 1000, 'status' => $stageStatus,
        ]);

        return [$customer, $executor, $requestId, $stageId];
    }

    public function test_executor_must_upload_result_photo_before_submitting_stage(): void
    {
        [, $executor, , $stageId] = $this->orderFixture();

        $this->actingAs($executor)->post(route('stages.update', $stageId), [
            'planned_date' => now()->addDay()->toDateString(),
            'status' => 'submitted',
        ])->assertSessionHasErrors('result_photo');

        $this->assertDatabaseHas('order_stages', ['id' => $stageId, 'status' => 'planned']);
    }

    public function test_executor_cannot_edit_stage_after_submission(): void
    {
        [, $executor, , $stageId] = $this->orderFixture('submitted');

        $this->actingAs($executor)->post(route('stages.update', $stageId), [
            'planned_date' => now()->addDays(2)->toDateString(),
            'status' => 'planned',
            'title' => 'Изменённый этап',
        ])->assertNotFound();

        $this->assertDatabaseHas('order_stages', ['id' => $stageId, 'status' => 'submitted', 'title' => 'Подготовка']);
    }

    public function test_customer_must_explain_stage_return(): void
    {
        [$customer, , , $stageId] = $this->orderFixture('submitted');

        $this->actingAs($customer)->post(route('stages.decision', $stageId), [
            'decision' => 'planned',
        ])->assertSessionHasErrors('return_reason');

        $this->assertDatabaseHas('order_stages', ['id' => $stageId, 'status' => 'submitted']);
    }
}
