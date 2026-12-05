<?php

namespace Tests\Feature;

use App\Models\CommunityPost;
use App\Models\Complaint;
use App\Models\ComplaintCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommunityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBase();
    }

    protected function createPost(array $overrides = []): CommunityPost
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post(route('admin.community.store'), array_merge([
            'title' => 'Esgoto a céu aberto na Rua B',
            'description' => 'Moradores relatam esgoto escorrendo pela rua há meses.',
            'complaint_category_id' => ComplaintCategory::where('is_sensitive', false)->value('id'),
            'region' => 'Vila Nova',
            'latitude' => '-10.1234567',
            'longitude' => '-48.7654321',
            'status' => 'forwarded',
            'is_published' => '1',
            'moderation_checked' => '1',
        ], $overrides))->assertRedirect();
        $this->post(route('logout'));

        return CommunityPost::latest('id')->firstOrFail();
    }

    public function test_publication_requires_moderation_and_uses_approximate_location(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post(route('admin.community.store'), [
            'title' => 'Teste', 'description' => 'Descrição suficiente para o teste.', 'region' => 'Centro',
            'complaint_category_id' => ComplaintCategory::value('id'), 'status' => 'received', 'is_published' => '1',
        ])->assertSessionHasErrors('moderation_checked');
        $this->post(route('logout'));

        $post = $this->createPost();
        $this->assertEquals(-10.123, (float) $post->latitude);
        $this->assertEquals(-48.765, (float) $post->longitude);
        $this->get(route('community.show', $post))->assertOk()->assertSee('Esgoto a céu aberto');
        // No mural, o destaque mostra só o que a equipe selecionou
        $this->get(route('community.index'))->assertOk()->assertDontSee('Esgoto a céu aberto');
        $post->forceFill(['is_featured' => true])->save();
        $this->get(route('community.index'))->assertSee('Esgoto a céu aberto');
    }

    public function test_unpublished_posts_are_not_public(): void
    {
        $post = $this->createPost(['is_published' => '0', 'moderation_checked' => null]);
        $this->get(route('community.show', $post))->assertNotFound();
        $this->get(route('community.index'))->assertDontSee('Esgoto a céu aberto');
    }

    public function test_resident_supports_once_and_can_remove_support(): void
    {
        $post = $this->createPost();
        $user = $this->resident();

        $this->post(route('community.support', $post))->assertNotFound();

        $this->actingAs($user)->post(route('community.support', $post))->assertRedirect();
        $this->actingAs($user)->post(route('community.support', $post))->assertRedirect();
        $this->assertSame(1, $post->fresh()->supports_count);
        $this->assertDatabaseCount('community_post_supports', 1);

        $this->actingAs($user)->delete(route('community.unsupport', $post))->assertRedirect();
        $this->assertSame(0, $post->fresh()->supports_count);
    }

}
