<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminTaskImageUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_admin_can_upload_and_remove_a_task_featured_image(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => UserRole::ADMIN]);
        $task = $this->makeTask($admin);

        $response = $this->actingAs($admin, 'sanctum')->post('/api/admin/tasks/'.$task->id.'/image', [
            'image' => UploadedFile::fake()->image('featured.png', 1200, 800),
        ])->assertOk()->assertJsonPath('data.id', $task->id);

        $imageUrl = $task->fresh()->image_path;
        $this->assertIsString($imageUrl);
        $this->assertMatchesRegularExpression('#^https?://.*/api/task-images/uploads/[A-Za-z0-9._-]+$#', $imageUrl);

        $filename = basename((string) parse_url($imageUrl, PHP_URL_PATH));
        $storedPath = 'task-images/uploads/'.$filename;
        Storage::disk('public')->assertExists($storedPath);
        $this->get($imageUrl)->assertOk();
        $this->get('/api/task-images/uploads/'.$filename)->assertOk();
        $response->assertJsonPath('data.image', $imageUrl);

        $this->actingAs($admin, 'sanctum')->patchJson('/api/admin/tasks/'.$task->id, [
            'image_path' => null,
        ])->assertOk()->assertJsonPath('data.image', null);

        Storage::disk('public')->assertMissing($storedPath);
    }

    public function test_task_featured_image_upload_rejects_unsupported_files(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => UserRole::ADMIN]);
        $task = $this->makeTask($admin);

        $this->actingAs($admin, 'sanctum')->post('/api/admin/tasks/'.$task->id.'/image', [
            'image' => UploadedFile::fake()->create('featured.svg', 1, 'image/svg+xml'),
        ])->assertUnprocessable()->assertJsonValidationErrors('image');
    }

    private function makeTask(User $admin): Task
    {
        return Task::create([
            'title' => 'Featured image test task',
            'slug' => 'featured-image-test-'.uniqid(),
            'description' => 'A task used to verify featured image storage.',
            'category' => 'Testing',
            'external_checkout_url' => 'https://example.com/checkout',
            'reimbursement_amount' => 20,
            'incentive_amount' => 5,
            'expected_payout' => 25,
            'available_slots' => 10,
            'instructions' => [],
            'proof_requirements' => [],
            'content' => [],
            'status' => 'available',
            'created_by' => $admin->id,
        ]);
    }
}
