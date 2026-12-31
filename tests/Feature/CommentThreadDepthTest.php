<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\PostComment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CommentThreadDepthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware();
    }

    // the migrations use a MySQL collation that SQLite does not know
    protected function beforeRefreshingDatabase()
    {
        if (DB::getDriverName() === 'sqlite') {
            DB::getPdo()->sqliteCreateCollation('utf8mb4_bin', 'strcmp');
        }
    }

    public function test_a_very_deep_reply_chain_can_be_loaded(): void
    {
        $user = $this->makeUser('one');
        $post = $this->makePost($user);

        $topId = $parentId = $this->comment($post, $user, 'reply 0');
        for ($i = 1; $i < 300; $i++) {
            $parentId = $this->comment($post, $user, "reply $i", $parentId);
        }

        $response = $this->actingAs($user)->getJson("/posts/{$post->id}/comments?limit=10");

        $response->assertOk()->assertJsonCount(1, 'comments')->assertJsonCount(299, 'comments.0.replies');
        $this->assertSame($topId, $response->json('comments.0.id'));
        $this->assertSame('reply 1', $response->json('comments.0.replies.0.content'));
        $this->assertSame('reply 299', $response->json('comments.0.replies.298.content'));

        $this->getJson("/comments/{$topId}/replies")->assertOk()->assertJsonCount(299, 'comments');
    }

    public function test_replies_keep_thread_order_and_hidden_branches_stay_hidden(): void
    {
        $user = $this->makeUser('one');
        $banned = $this->makeUser('two', true);
        $post = $this->makePost($user);

        $top = $this->comment($post, $user, 'top');
        $a = $this->comment($post, $user, 'a', $top);
        $b = $this->comment($post, $user, 'b', $top);
        $a1 = $this->comment($post, $user, 'a1', $a);
        $this->comment($post, $user, 'b1', $b);
        $this->comment($post, $user, 'a1x', $a1);
        $hidden = $this->comment($post, $banned, 'hidden', $top);
        $this->comment($post, $user, 'under hidden', $hidden);
        $other = $this->comment($post, $user, 'other top');

        $response = $this->actingAs($user)->getJson("/posts/{$post->id}/comments")->assertOk();

        $this->assertSame([$other, $top], array_column($response->json('comments'), 'id'));
        $this->assertSame([], $response->json('comments.0.replies'));
        $this->assertSame(
            ['a', 'a1', 'a1x', 'b', 'b1'],
            array_column($response->json('comments.1.replies'), 'content')
        );
    }

    private function makeUser(string $name, bool $banned = false): User
    {
        $user = new User;
        $user->forceFill([
            'name' => $name,
            'email' => "$name@example.test",
            'username' => $name,
            'password' => 'secret-password',
            'is_banned' => $banned,
        ])->save();

        return $user;
    }

    private function makePost(User $user): Post
    {
        $id = DB::table('posts')->insertGetId(['user_id' => $user->id, 'caption' => 'post', 'privacy' => 'public']);

        return Post::findOrFail($id);
    }

    private function comment(Post $post, User $user, string $content, ?int $parentId = null): int
    {
        return (int) PostComment::create([
            'post_id' => $post->id,
            'user_id' => $user->id,
            'parent_id' => $parentId,
            'content' => $content,
        ])->id;
    }
}
