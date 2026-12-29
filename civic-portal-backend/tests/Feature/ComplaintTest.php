<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Complaint;
use App\Models\Like;
use App\Models\Location;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ComplaintTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_create_and_retrieve_own_complaints(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $category = Category::create(['category_name' => 'Pothole']);
        $location = Location::create([
            'area_name' => 'MG Road',
            'pincode' => '400001',
            'latitude' => 19.0760,
            'longitude' => 72.8777,
        ]);

        $createResponse = $this->actingAs($user, 'sanctum')
            ->postJson('/api/complaints', [
                'title' => 'Deep pothole near signal',
                'description' => 'Blocking left lane traffic',
                'category_id' => $category->category_id,
                'location_id' => $location->location_id,
                'image_url' => 'https://example.com/pothole.jpg',
            ]);

        $createResponse->assertStatus(201)
            ->assertJsonPath('message', 'Complaint submitted successfully')
            ->assertJsonPath('complaint.title', 'Deep pothole near signal')
            ->assertJsonPath('complaint.status', 'pending');

        $complaintId = $createResponse->json('complaint.complaint_id');

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/complaints')
            ->assertStatus(200)
            ->assertJsonCount(1)
            ->assertJsonPath('0.complaint_id', $complaintId);

        $this->actingAs($user, 'sanctum')
            ->getJson("/api/complaints/{$complaintId}")
            ->assertStatus(200)
            ->assertJsonPath('complaint_id', $complaintId);

        $this->actingAs($otherUser, 'sanctum')
            ->getJson("/api/complaints/{$complaintId}")
            ->assertStatus(404);
    }

    public function test_public_feed_identifies_liked_by_me_when_bearer_token_is_supplied(): void
    {
        $user = User::factory()->create();
        $category = Category::create(['category_name' => 'Garbage']);
        $complaint = Complaint::create([
            'user_id' => $user->id,
            'category_id' => $category->category_id,
            'title' => 'Uncollected garbage',
            'description' => 'Needs pickup',
            'status' => 'pending',
        ]);

        Like::create([
            'complaint_id' => $complaint->complaint_id,
            'user_id' => $user->id,
        ]);

        $this->getJson('/api/feed')
            ->assertStatus(200)
            ->assertJsonPath('0.liked_by_me', false)
            ->assertJsonPath('0.likes_count', 1);

        $token = $user->createToken('test_token')->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/feed')
            ->assertStatus(200)
            ->assertJsonPath('0.liked_by_me', true)
            ->assertJsonPath('0.likes_count', 1);
    }
}
