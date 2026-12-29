<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Comment;
use App\Models\Complaint;
use App\Models\ComplaintImage;
use App\Models\Department;
use App\Models\Like;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAndLocationTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_cannot_access_admin_endpoints(): void
    {
        $citizen = User::factory()->create(['role' => 'citizen']);
        $category = Category::create(['category_name' => 'Broken Streetlight']);
        $department = Department::create(['department_name' => 'Electricity Department']);
        $complaint = Complaint::create([
            'user_id' => $citizen->id,
            'category_id' => $category->category_id,
            'title' => 'Dark street',
            'description' => 'Light out for days',
            'status' => 'pending',
        ]);

        $this->getJson('/api/admin/complaints')->assertStatus(401);

        $this->actingAs($citizen, 'sanctum')
            ->getJson('/api/admin/complaints')
            ->assertStatus(403);

        $this->actingAs($citizen, 'sanctum')
            ->getJson('/api/admin/stats')
            ->assertStatus(403);

        $this->actingAs($citizen, 'sanctum')
            ->patchJson("/api/admin/complaints/{$complaint->complaint_id}/assign", [
                'department_id' => $department->department_id,
            ])
            ->assertStatus(403);

        $this->actingAs($citizen, 'sanctum')
            ->patchJson("/api/admin/complaints/{$complaint->complaint_id}/status", [
                'status' => 'resolved',
            ])
            ->assertStatus(403);

        $this->actingAs($citizen, 'sanctum')
            ->deleteJson("/api/admin/complaints/{$complaint->complaint_id}")
            ->assertStatus(403);
    }

    public function test_admin_can_assign_update_status_view_stats_and_delete_complaint(): void
    {
        $admin = User::factory()->admin()->create();
        $citizen = User::factory()->create();
        $category = Category::create(['category_name' => 'Pothole']);
        $department = Department::create(['department_name' => 'Roads & Infrastructure']);

        $complaint = Complaint::create([
            'user_id' => $citizen->id,
            'category_id' => $category->category_id,
            'title' => 'Road cave-in',
            'description' => 'Large crater',
            'status' => 'pending',
        ]);

        ComplaintImage::create([
            'complaint_id' => $complaint->complaint_id,
            'image_url' => 'https://example.com/road.jpg',
        ]);
        Comment::create([
            'complaint_id' => $complaint->complaint_id,
            'user_id' => $citizen->id,
            'comment_text' => 'Dangerous at night',
        ]);
        Like::create([
            'complaint_id' => $complaint->complaint_id,
            'user_id' => $citizen->id,
        ]);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/admin/complaints/{$complaint->complaint_id}/assign", [
                'department_id' => $department->department_id,
            ])
            ->assertStatus(200)
            ->assertJsonPath('complaint.department_id', $department->department_id)
            ->assertJsonPath('complaint.status', 'in_progress');

        $this->assertDatabaseHas('complaint_status_history', [
            'complaint_id' => $complaint->complaint_id,
            'old_status' => 'pending',
            'new_status' => 'in_progress',
        ]);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/admin/complaints/{$complaint->complaint_id}/status", [
                'status' => 'resolved',
                'notes' => 'Repaired and inspected',
            ])
            ->assertStatus(200)
            ->assertJsonPath('complaint.status', 'resolved');

        $this->assertDatabaseHas('complaint_status_history', [
            'complaint_id' => $complaint->complaint_id,
            'old_status' => 'in_progress',
            'new_status' => 'resolved',
            'notes' => 'Repaired and inspected',
        ]);

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/admin/stats')
            ->assertStatus(200)
            ->assertJson([
                'total' => 1,
                'pending' => 0,
                'in_progress' => 0,
                'resolved' => 1,
            ]);

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/admin/complaints/{$complaint->complaint_id}")
            ->assertStatus(200)
            ->assertJson(['message' => 'Complaint deleted successfully']);

        $this->assertDatabaseMissing('complaints', [
            'complaint_id' => $complaint->complaint_id,
        ]);
        $this->assertDatabaseCount('complaint_images', 0);
        $this->assertDatabaseCount('comments', 0);
        $this->assertDatabaseCount('likes', 0);
        $this->assertDatabaseCount('complaint_status_history', 0);
    }

    public function test_location_endpoint_validates_coordinates_and_creates_location(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/locations', [
                'latitude' => 999,
                'longitude' => 'invalid',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['latitude', 'longitude']);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/locations', [
                'latitude' => 19.4609,
                'longitude' => 72.8160,
                'area_name' => 'Virar West',
                'pincode' => '401303',
            ])
            ->assertStatus(200)
            ->assertJsonPath('area_name', 'Virar West')
            ->assertJsonPath('pincode', '401303');
    }
}
