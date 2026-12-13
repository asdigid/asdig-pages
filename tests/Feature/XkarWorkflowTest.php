<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\XkarEditorialActivity;
use App\Support\XkarLayoutDraft;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class XkarWorkflowTest extends TestCase
{
    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (glob(database_path('migrations/*.php')) as $migration) {
            if (str_ends_with($migration, '_add_xkar_editorial_roles.php')) {
                $this->owner = User::factory()->create();
                DB::table('xkar_cms_settings')->insert(['key' => 'admin_user_id', 'value' => (string) $this->owner->id]);
            }

            (require $migration)->up();
        }

        $this->actingAs($this->owner);
        $this->travelTo(now()->startOfMinute());
    }

    private function entry(array $data = []): int
    {
        return DB::table('xkar_cms_entries')->insertGetId($data + [
            'kind' => 'stories', 'slug' => 'first', 'title' => 'First Story', 'body' => 'Draft content',
            'published' => false, 'created_by' => $this->owner->id, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function storyForm(string $slug, bool $published = true): array
    {
        return [
            'slug' => $slug, 'title' => 'First Story', 'body' => 'Updated content',
            'published' => (int) $published, 'body_format' => 'plain', 'featured' => 0,
        ];
    }

    public function test_queue_schedules_and_publishes_only_once(): void
    {
        $id = $this->entry(['review_state' => 'in_review']);
        $this->get('/admin/dashboard')->assertOk()->assertSee('Awaiting review (1)');
        $this->get('/admin/publishing/queue')->assertOk()->assertSee('First Story');
        $at = now()->addMinutes(2);
        $this->post("/admin/publishing/stories/$id/schedule", ['scheduled_at' => $at->format('Y-m-d\TH:i')])
            ->assertSessionHas('saved', 'Publication scheduled.');
        $this->get('/admin/publishing/queue?tab=scheduled')->assertOk()->assertSee('First Story');
        $this->get('/stories/first')->assertNotFound();
        $this->artisan('xkar:publish-due')->expectsOutput('Published 0 scheduled entries.')->assertExitCode(0);
        $this->travelTo($at);
        $this->artisan('xkar:publish-due')->expectsOutput('Published 1 scheduled entries.')->assertExitCode(0);
        $this->artisan('xkar:publish-due')->expectsOutput('Published 0 scheduled entries.')->assertExitCode(0);
        $this->assertDatabaseHas('xkar_cms_entries', ['id' => $id, 'published' => 1, 'scheduled_at' => null]);
        $this->get('/stories/first')->assertOk();
        $this->get('/admin/publishing/queue?tab=recent')->assertOk()->assertSee('First Story');
    }

    public function test_author_cannot_schedule_or_trash_and_edit_cancels_existing_schedule(): void
    {
        $author = User::factory()->create();
        $role = DB::table('xkar_cms_roles')->where('system_key', 'author')->value('id');
        DB::table('xkar_cms_user_roles')->insert(['user_id' => $author->id, 'role_id' => $role]);
        $id = $this->entry([
            'created_by' => $author->id, 'scheduled_at' => now()->addMinutes(2), 'scheduled_by' => $this->owner->id,
        ]);
        $this->entry(['slug' => 'private-draft', 'title' => 'Other author draft', 'review_state' => 'in_review']);
        $this->actingAs($author)->get('/admin/publishing/queue')->assertOk()->assertDontSee('Other author draft');
        $this->get('/admin/publishing/trash')->assertForbidden();
        $this->post("/admin/publishing/stories/$id/trash")->assertForbidden();
        $this->post("/admin/publishing/stories/$id/schedule")->assertForbidden();
        $this->post("/admin/stories/$id", $this->storyForm('first', false))->assertRedirect("/admin/stories/$id");
        $this->assertDatabaseHas('xkar_cms_entries', ['id' => $id, 'published' => 0, 'scheduled_at' => null]);
    }

    public function test_trash_hides_content_and_restores_it_as_a_draft(): void
    {
        $id = $this->entry(['published' => true]);
        $this->post("/admin/publishing/stories/$id/trash")->assertRedirect('/admin/stories');
        $this->get('/stories/first')->assertNotFound();
        $this->get("/admin/stories/$id")->assertNotFound();
        $this->get('/admin/publishing/trash')->assertOk()->assertSee('First Story');
        $this->post("/admin/publishing/stories/$id/restore")->assertRedirect("/admin/stories/$id");
        $this->assertDatabaseHas('xkar_cms_entries', ['id' => $id, 'published' => 0, 'deleted_at' => null]);
        $this->get('/stories/first')->assertNotFound();
    }

    public function test_live_renames_and_page_moves_keep_old_urls(): void
    {
        $id = $this->entry(['published' => true]);
        $this->post("/admin/stories/$id", $this->storyForm('second'))->assertRedirect();
        $this->post("/admin/stories/$id", $this->storyForm('third'))->assertRedirect();
        $this->get('/stories/first')->assertStatus(301)->assertRedirect('/stories/third');
        $this->get('/stories/second')->assertStatus(301)->assertRedirect('/stories/third');

        $parent = $this->entry(['kind' => 'pages', 'slug' => 'parent', 'published' => true]);
        $target = $this->entry(['kind' => 'pages', 'slug' => 'target', 'published' => true]);
        $child = $this->entry(['kind' => 'pages', 'slug' => 'child', 'parent_id' => $parent, 'published' => true]);
        $this->post('/admin/pages/reorder', ['id' => $child, 'target' => $target, 'position' => 'inside'])->assertOk();
        $this->get('/pages/parent/child')->assertStatus(301)->assertRedirect('/pages/target/child');
        $this->get('/admin/publishing/redirects')->assertOk()->assertSee('/pages/parent/child');
        $this->post("/admin/publishing/pages/$target/trash")->assertSessionHasErrors('trash');
    }

    public function test_media_filter_usage_archive_and_restore(): void
    {
        $path = 'aaaaaaaa-bbbb-cccc-dddd-eeeeeeeeeeee.png';
        Storage::fake('local');
        Storage::disk('local')->put("xkar-cms-media/$path", 'placeholder');
        $asset = DB::table('xkar_cms_media')->insertGetId(['path' => $path, 'name' => 'Featured asset', 'alt' => '']);
        $id = $this->entry(['story_images' => json_encode([['path' => $path]], JSON_THROW_ON_ERROR)]);
        $this->get('/admin/publishing/media?filter=missing-alt')->assertOk()
            ->assertSee('Featured asset')->assertSee('Where used (1)')->assertSee('First Story');
        $this->post("/admin/publishing/media/$asset/archive")->assertSessionHasErrors('media');
        DB::table('xkar_cms_entries')->where('id', $id)->update(['story_images' => null]);
        $this->post("/admin/publishing/media/$asset/archive")->assertSessionHas('saved');
        $this->get('/admin/publishing/media')->assertOk()->assertDontSee('Featured asset');
        $this->get('/admin/publishing/media?filter=archived')->assertOk()->assertSee('Featured asset');
        $this->get("/site-media/$path")->assertOk();
        $this->post("/admin/publishing/media/$asset/restore")->assertSessionHas('saved');
        $this->get('/admin/publishing/media')->assertOk()->assertSee('Featured asset');
    }

    public function test_comparison_is_scoped_and_can_copy_revision_to_draft(): void
    {
        $id = $this->entry();
        $this->post("/admin/stories/$id", $this->storyForm('second', false))->assertRedirect();
        $revision = DB::table('xkar_cms_revisions')->where('entry_id', $id)->value('id');
        $this->post("/admin/stories/$id", $this->storyForm('third', false))->assertRedirect();
        $second = DB::table('xkar_cms_revisions')->where('entry_id', $id)->max('id');
        $this->get("/admin/publishing/history/$id")->assertOk()->assertSee('Compare version');
        $this->get("/admin/publishing/history/$id/compare?from=$revision&to=$second")
            ->assertOk()->assertSee('Draft content')->assertSee('Updated content');
        $other = $this->entry(['slug' => 'unrelated']);
        $this->get("/admin/publishing/history/$other/compare?from=$revision&to=0")->assertNotFound();
        $this->post("/admin/publishing/history/$revision/restore")->assertRedirect();
        $this->assertDatabaseCount('xkar_cms_entries', 3);
        $this->assertDatabaseHas('xkar_cms_entries', ['body' => 'Draft content', 'published' => 0, 'created_by' => $this->owner->id]);
    }

    public function test_author_receives_editor_feedback_and_can_resubmit(): void
    {
        $author = User::factory()->create();
        $editor = User::factory()->create();
        $roles = DB::table('xkar_cms_roles')->pluck('id', 'system_key');
        DB::table('xkar_cms_user_roles')->insert([
            ['user_id' => $author->id, 'role_id' => $roles['author']],
            ['user_id' => $editor->id, 'role_id' => $roles['editor']],
        ]);
        $id = $this->entry(['created_by' => $author->id]);
        $endpoint = "/admin/stories/$id";
        $feedback = "/admin/publishing/stories/$id/request-changes";
        $this->actingAs($author)->post($endpoint, $this->storyForm('first', false) + ['intent' => 'review'])->assertRedirect();
        $this->post($feedback, ['review_note' => 'Update the headline'])->assertForbidden();
        $this->actingAs($editor)->post($feedback, ['review_note' => 'Update the headline'])->assertRedirect($endpoint);
        $this->actingAs($author)->get($endpoint)->assertOk()->assertSee('Update the headline');
        $this->post($endpoint, $this->storyForm('first', false))->assertRedirect();
        $this->assertDatabaseHas('xkar_cms_entries', ['id' => $id, 'review_state' => 'changes_requested']);
        $this->get('/admin/publishing/activity')->assertForbidden();
        $this->actingAs($this->owner)->post($endpoint, $this->storyForm('first'))->assertSessionHasErrors('published');
        $this->actingAs($author)->post($endpoint, $this->storyForm('first', false) + ['intent' => 'review'])->assertRedirect();
        $this->actingAs($editor)->post($endpoint, $this->storyForm('first', false) + ['intent' => 'approve'])->assertRedirect();
        $this->assertDatabaseHas('xkar_cms_entries', ['id' => $id, 'review_state' => 'ready']);
        $this->actingAs($this->owner)->get('/admin/publishing/activity')
            ->assertOk()->assertSee('Submitted for review')->assertSee('Approved')->assertSee('Update the headline');
    }

    public function test_stale_edits_are_rejected_and_rich_recovery_is_sanitized(): void
    {
        $id = $this->entry();
        $version = XkarEditorialActivity::version(DB::table('xkar_cms_entries')->find($id));
        $endpoint = "/admin/stories/$id";
        $this->get($endpoint)->assertOk()->assertSee($version)->assertSee('Restore local edits');
        $this->post($endpoint, $this->storyForm('second', false) + ['editor_version' => $version])
            ->assertRedirect($endpoint);
        $this->post($endpoint, $this->storyForm('stale', false) + ['editor_version' => $version])
            ->assertSessionHasErrors('editor_version');
        $this->assertDatabaseHas('xkar_cms_entries', ['id' => $id, 'slug' => 'second']);
        $this->postJson('/admin/publishing/stories/recover', ['body' => '<b onclick="alert(1)">Saved</b><script>alert(1)</script>'])
            ->assertOk()->assertExactJson(['body' => '<b>Saved</b>']);
    }

    public function test_publishing_checks_and_canonical_follow_public_content(): void
    {
        $parent = $this->entry(['kind' => 'pages', 'slug' => 'parent']);
        $child = $this->entry([
            'kind' => 'pages', 'slug' => 'child', 'parent_id' => $parent,
            'body' => '<p><a href="/pages/missing">Link</a><img src="/example.png"></p>', 'body_format' => 'rich',
        ]);
        $this->get("/admin/publishing/pages/$child/checks")->assertOk()
            ->assertSee('Publish the parent page')->assertSee('/pages/missing')
            ->assertSee('image in the content has no alt text')->assertSee('Social card preview');
        $story = $this->entry(['published' => true]);
        $this->post("/admin/stories/$story", $this->storyForm('second'))->assertRedirect();
        $this->get('/stories/first')->assertStatus(301)->assertRedirect('/stories/second');
        $this->get('/stories/second')->assertOk()
            ->assertSee('<link rel="canonical" href="'.url('/stories/second').'">', false);
    }

    public function test_scheduler_records_heartbeat_and_explains_blocked_child_only_once(): void
    {
        $parent = $this->entry(['kind' => 'pages', 'slug' => 'parent']);
        $child = $this->entry([
            'kind' => 'pages', 'slug' => 'child', 'parent_id' => $parent,
            'scheduled_at' => now()->subMinute(), 'scheduled_by' => $this->owner->id,
        ]);
        $this->artisan('xkar:publish-due')->assertExitCode(0);
        $this->artisan('xkar:publish-due')->assertExitCode(0);
        $this->get('/admin/publishing/activity')->assertOk()->assertSee('Completed')->assertSee('1 overdue');
        $this->get('/admin/publishing/queue?tab=scheduled')->assertOk()->assertSee('The parent page is not published.');
        $this->assertSame(1, DB::table('xkar_cms_activity')->where('entry_id', $child)->where('action', 'schedule_blocked')->count());
        DB::table('xkar_cms_entries')->where('id', $parent)->update(['published' => true]);
        $this->artisan('xkar:publish-due')->expectsOutput('Published 1 scheduled entries.')->assertExitCode(0);
        $this->assertDatabaseHas('xkar_cms_activity', ['entry_id' => $child, 'action' => 'published', 'actor' => 'Scheduler']);
        $this->get('/pages/parent/child')->assertOk();
    }

    public function test_live_update_handoff_publishes_at_the_same_url_and_supports_rollback(): void
    {
        $author = User::factory()->create();
        $editor = User::factory()->create();
        $publisher = User::factory()->create();
        $roles = DB::table('xkar_cms_roles')->pluck('id', 'system_key');
        foreach (['author' => $author, 'editor' => $editor, 'publisher' => $publisher] as $role => $user) {
            DB::table('xkar_cms_user_roles')->insert(['user_id' => $user->id, 'role_id' => $roles[$role]]);
        }
        $entry = $this->entry(['published' => true]);
        $start = "/admin/publishing/stories/$entry/propose";
        $this->actingAs($author)->get('/admin/publishing/stories/live')->assertOk()->assertSee('Draft an update');
        $this->post($start)->assertRedirect();
        $id = DB::table('xkar_cms_live_updates')->value('id');
        $url = "/admin/publishing/stories/updates/$id";
        $this->get($url)->assertOk();
        $this->post($url, ['intent' => 'submit', 'version' => 1, 'title' => 'Revised', 'body' => 'Pending copy'])->assertRedirect($url);
        $this->get('/stories/first')->assertOk()->assertDontSee('Pending copy');
        $this->actingAs($editor)->get('/admin/publishing/my-work')->assertOk()->assertSee($url, false);
        $this->post($url, ['intent' => 'changes', 'version' => 2, 'review_note' => 'Add context'])->assertRedirect($url);
        $this->actingAs($author)->get($url)->assertOk()->assertSee('Add context');
        $this->post($url, ['intent' => 'submit', 'version' => 3, 'title' => 'Revised', 'body' => 'Approved copy'])->assertRedirect($url);
        $this->post($url, ['intent' => 'approve', 'version' => 4])->assertForbidden();
        $this->actingAs($editor)->post($url, ['intent' => 'approve', 'version' => 4])->assertRedirect($url);
        $at = now()->addMinutes(2);
        $this->actingAs($publisher)->post($url, [
            'intent' => 'schedule', 'version' => 5, 'scheduled_at' => $at->format('Y-m-d\TH:i'),
        ])->assertRedirect($url);
        $this->artisan('xkar:publish-due')->expectsOutput('Published 0 scheduled entries.')->assertExitCode(0);
        $this->get('/stories/first')->assertOk()->assertDontSee('Approved copy');
        $this->travelTo($at);
        $this->artisan('xkar:publish-due')->expectsOutput('Published 1 scheduled entries.')->assertExitCode(0);
        $this->get('/stories/first')->assertOk()->assertSee('Approved copy');
        $this->get('/admin/publishing/stories/live')->assertOk()->assertSee('Latest applied update');
        $this->post($url, ['intent' => 'rollback', 'version' => 6])->assertRedirect($url);
        $this->get('/stories/first')->assertOk()->assertSee('Draft content')->assertDontSee('Approved copy');
    }

    public function test_content_health_checks_published_entries_and_respects_section_filter(): void
    {
        $this->entry(['published' => true, 'body_format' => 'markdown', 'body' => '[Broken](/stories/missing)']);
        $this->entry(['kind' => 'pages', 'slug' => 'live-page', 'title' => 'Live Page', 'published' => true]);
        $this->entry(['slug' => 'private', 'title' => 'Private Draft']);
        $this->get('/admin/publishing/content-health')->assertOk()
            ->assertSee('/stories/missing')->assertSee('SEO title is missing.')
            ->assertSee('Live Page')->assertDontSee('Private Draft');
        $this->get('/admin/publishing/content-health?section=stories')->assertOk()
            ->assertSee('First Story')->assertDontSee('Live Page');
        $this->actingAs(User::factory()->create())->get('/admin/publishing/content-health')->assertForbidden();
    }

    public function test_layout_draft_is_private_and_can_be_applied_and_restored(): void
    {
        $order = ['home' => 0, 'about' => 10, 'services' => 20, 'portfolio' => 30, 'news' => 40, 'contact' => 50];
        $this->post('/admin/publishing/website', [
            'order' => $order, 'headings' => ['home' => 'Draft headline'], 'hero_section' => 'portfolio',
            'hidden_sections' => ['about'],
        ])->assertSessionHas('saved', 'Homepage draft saved.');
        $this->post('/admin/publishing/menu', [
            'menu_name' => 'Draft navigation',
            'items' => ['portfolio' => ['label' => 'Draft portfolio link', 'position' => 0, 'enabled' => 1]],
        ])->assertSessionHas('saved', 'Navigation draft saved.');

        $state = XkarLayoutDraft::saved();
        $version = XkarLayoutDraft::version($state);
        $this->get('/')->assertOk()->assertDontSee('Draft headline')->assertSee('id="about"', false);
        $this->get('/admin/publishing/layout?device=mobile')->assertOk()->assertSee('width:390px', false);
        $frame = '/admin/publishing/layout/frame?version='.$version;
        $this->get($frame)->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow')->assertSee('Draft headline')
            ->assertSee('Draft portfolio link')->assertDontSee('id="about"', false);
        $this->actingAs(User::factory()->create())->get($frame)->assertForbidden();
        $this->actingAs($this->owner)->post('/admin/publishing/layout', ['action' => 'apply', 'version' => $version])
            ->assertSessionHas('saved', 'Website layout published.');
        $this->get('/')->assertOk()->assertSee('Draft headline')->assertSee('Draft portfolio link')->assertDontSee('id="about"', false);
        $this->get($frame)->assertStatus(409);
        $this->post('/admin/publishing/layout', ['action' => 'restore', 'version' => $version])
            ->assertSessionHasErrors('layout');
        $this->post('/admin/publishing/layout', [
            'action' => 'restore', 'version' => XkarLayoutDraft::version(XkarLayoutDraft::saved()),
        ])->assertSessionHas('saved', 'Previous website layout restored.');
        $this->get('/')->assertOk()->assertDontSee('Draft headline')->assertSee('id="about"', false);
    }

    public function test_unified_content_filters_and_enforces_editorial_visibility(): void
    {
        $author = User::factory()->create(['name' => 'Test Writer']);
        $role = DB::table('xkar_cms_roles')->where('system_key', 'author')->value('id');
        DB::table('xkar_cms_user_roles')->insert(['user_id' => $author->id, 'role_id' => $role]);
        $this->entry(['created_by' => $author->id, 'review_state' => 'changes_requested']);
        $this->entry(['kind' => 'pages', 'slug' => 'a-page', 'title' => 'Published Page', 'published' => true]);
        $this->entry(['slug' => 'private-story', 'title' => 'Private Story']);
        $url = '/admin/publishing/content';
        $this->get($url)->assertOk()->assertSee('Published Page')->assertSee('Private Story')->assertSee('Test Writer');
        $this->get($url.'?section=stories&author=Test+Writer&status=changes&q=First&sort=title')
            ->assertOk()->assertSee('First Story')->assertSee('Changes requested')->assertDontSee('Published Page')->assertDontSee('Private Story');
        $this->get($url.'?section=pages')->assertOk()->assertSee('Page hierarchy')->assertSee('Published Page');
        $this->actingAs($author)->get($url)->assertOk()->assertSee('First Story')
            ->assertDontSee('Published Page')->assertDontSee('Private Story')->assertDontSee('Revision history');
        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
    }

    public function test_content_tabs_keep_section_specific_actions_and_ajax_rows(): void
    {
        foreach (['pages' => 'page', 'stories' => 'story', 'portfolio' => 'portfolio'] as $kind => $selector) {
            $this->entry(['kind' => $kind]);
            $this->get("/admin/$kind")->assertOk()->assertSee("data-$selector-bulk", false)
                ->assertSee("data-$selector-reset", false)->assertSee('data-edit-row', false)
                ->assertSee('aria-label="Content types"', false)
                ->assertSee('href="'.route('xkar.content.index').'"  aria-current="page"', false);
            $this->get("/admin/$kind?q=First", ['X-Requested-With' => 'XMLHttpRequest'])
                ->assertOk()->assertHeader('X-XKAR-CMS-Table', '1')->assertSee('First Story');
        }
        $this->get('/admin/publishing/content')->assertOk()->assertSee('data-unified-reset', false)
            ->assertSee('data-unified-row', false)->assertDontSee('>Filter</button>', false);
    }
}
