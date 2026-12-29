<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Complaint;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommentAndLikeTest extends TestCase
{
    use RefreshDatabase;

    private function createComplaint(User $owner): Complaint
    {
        $category = Category::create(['category_name' => 'Water Leakage']);

        return Complaint::create([
            'user_id' => $owner->id,
            'category_id' => $category->category_id,
            'title' => 'Burst water main',
            'description' => 'Water flooding street',
            'status' => 'pending',
        ]);
    }

    public function test_unauthenticated_user_cannot_post_comment_or_like(): void
    {
        $owner = User::factory()->create();
        $complaint = $this->createComplaint($owner);

        $this->postJson("/api/complaints/{$complaint->complaint_id}/comments", [
            'comment_text' => 'Needs urgent fix',
        ])->assertStatus(401);

        $this->postJson("/api/complaints/{$complaint->complaint_id}/like")
            ->assertStatus(401);
    }

    public function test_authenticated_user_can_create_and_list_comments(): void
    {
        $user = User::factory()->create();
        $complaint = $this->createComplaint($user);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/complaints/{$complaint->complaint_id}/comments", [
                'comment_text' => 'Same issue on my lane too.',
            ])
            ->assertStatus(201)
            ->assertJsonPath('message', 'Comment added successfully')
            ->assertJsonPath('comment.comment_text', 'Same issue on my lane too.');

        $this->getJson("/api/complaints/{$complaint->complaint_id}/comments")
            ->assertStatus(200)
            ->assertJsonCount(1)
            ->assertJsonPath('0.comment_text', 'Same issue on my lane too.');
    }

    public function test_authenticated_user_can_like_and_unlike_complaint(): void
    {
        $user = User::factory()->create();
        $complaint = $this->createComplaint($user);
        $token = $user->createToken('test_token')->plainTextToken;

        $this->withToken($token)
            ->postJson("/api/complaints/{$complaint->complaint_id}/like")
            ->assertStatus(200)
            ->assertJson([
                'message' => 'Liked',
                'liked' => true,
                'count' => 1,
            ]);

        $this->withToken($token)
            ->getJson("/api/complaints/{$complaint->complaint_id}/likes")
            ->assertStatus(200)
            ->assertJson([
                'count' => 1,
                'liked' => true,
            ]);

        $this->withToken($token)
            ->postJson("/api/complaints/{$complaint->complaint_id}/like")
            ->assertStatus(200)
            ->assertJson([
                'message' => 'Unliked',
                'liked' => false,
                'count' => 0,
            ]);
    }
}
