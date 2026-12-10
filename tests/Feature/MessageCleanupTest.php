<?php
namespace Tests\Feature;

use App\Models\User;
use App\Services\MessageAttachments;
use App\Services\MessageCleanup;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;

class MessageCleanupTest extends TestCase
{
    private const NOW = '2024-03-31 12:00:00';
    private const RECENT = '2024-03-15 12:00:00';

    private int $user;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.url' => null,
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.foreign_key_constraints' => true,
            'session.driver' => 'array',
            'cache.default' => 'array',
        ]);
        $this->app->instance('env', 'testing');
        DB::purge('sqlite');
        $this->artisan('migrate', ['--force' => true])->assertSuccessful();
        $this->travelTo(Carbon::parse(self::NOW, config('app.timezone')));
        $this->user = DB::table('users')->insertGetId([
            'real_name' => 'Member Uji', 'username' => 'uji_cleanup', 'password' => 'fixture',
        ]);
    }

    public static function sizeCases(): array
    {
        return [[499, 0], [500, 0], [501, 1]];
    }

    #[DataProvider('sizeCases')]
    public function test_combined_limit_counts_pending_posts_and_hidden_comments(int $size, int $removed): void
    {
        $parent = $this->seedPost();
        $oldest = $this->comment($parent, '2024-03-14 12:00:00');
        $this->fillComments($parent, $size - 2);

        self::assertSame(['posts' => 0, 'comments' => $removed], app(MessageCleanup::class)->run());
        self::assertSame($size - $removed, $this->total());
        self::assertTrue(DB::table('posts')->where('id', $parent)->exists());
        self::assertSame($removed === 0, DB::table('comments')->where('id', $oldest)->exists());
    }

    public function test_cascade_can_take_total_below_limit_and_stops_further_removals(): void
    {
        $old = $this->seedPost('2024-03-11 12:00:00');
        $next = $this->seedPost('2024-03-12 12:00:00');
        $this->fillComments($old, 3);
        $this->fillComments($next, 496);
        DB::table('likes')->insert(['post_id' => $old, 'user_id' => $this->user]);
        DB::table('reports')->insert([
            'post_id' => $old, 'user_id' => $this->user, 'reason' => 'Spam', 'created_at' => now(),
        ]);
        $disk = Storage::fake('local');
        $oldComment = DB::table('comments')->where('post_id', $old)->value('id');
        $postFile = $this->attachment('post', $old);
        $commentFile = $this->attachment('comment', $oldComment);

        self::assertSame(501, $this->total());
        self::assertSame(['posts' => 1, 'comments' => 3], app(MessageCleanup::class)->run());
        self::assertSame(497, $this->total());
        self::assertTrue(DB::table('posts')->where('id', $next)->exists());
        self::assertSame(0, DB::table('likes')->count());
        self::assertSame(0, DB::table('reports')->count());
        $disk->assertMissing(MessageAttachments::path($postFile));
        $disk->assertMissing(MessageAttachments::path($commentFile));
    }

    public function test_attachment_access_is_revoked_even_when_storage_needs_a_retry(): void
    {
        $post = $this->seedPost();
        DB::table('posts')->where('id', $post)->update(['status' => 'published']);
        $disk = Storage::fake('local');
        $id = $this->attachment('post', $post);
        $path = MessageAttachments::path($id);
        $admin = User::findOrFail($this->user);
        $admin->update(['is_admin' => true]);

        $manager = Storage::getFacadeRoot();
        $failing = \Mockery::mock();
        $failing->shouldReceive('delete')->with($path)->once()->andReturn(false);
        $failing->shouldReceive('missing')->with($path)->once()->andReturn(false);
        Storage::shouldReceive('disk')->with('local')->andReturn($failing);
        try {
            $this->actingAs($admin, 'admin')->post('/admin/lampiran/'.$id.'/hapus')->assertRedirect();
        } finally {
            Storage::swap($manager);
        }

        $disk->assertExists($path);
        self::assertTrue(DB::table('message_attachments')->where('id', $id)->whereNull('post_id')->exists());
        $this->get('/lampiran/'.$id)->assertNotFound();
        $this->get('/admin/lampiran/'.$id)->assertNotFound();
        app(MessageCleanup::class)->run();
        $disk->assertMissing($path);
        self::assertFalse(DB::table('message_attachments')->where('id', $id)->exists());
    }

    public function test_calendar_cutoff_uses_leap_month_end_and_keeps_entries_at_the_boundary(): void
    {
        $expired = '2024-02-29 11:59:59';
        $boundary = '2024-02-29 12:00:00';
        $oldPost = $this->seedPost($expired);
        $keptPost = $this->seedPost($boundary);
        $this->comment($oldPost);
        $this->comment($keptPost, $expired);
        $keptComment = $this->comment($keptPost, $boundary);

        self::assertSame(['posts' => 1, 'comments' => 2], app(MessageCleanup::class)->run());
        self::assertSame([$keptPost], DB::table('posts')->pluck('id')->all());
        self::assertSame([$keptComment], DB::table('comments')->pluck('id')->all());
    }

    public function test_equal_timestamps_use_kind_then_id(): void
    {
        $first = $this->seedPost();
        $second = $this->seedPost();
        $parent = $this->seedPost('2024-03-16 12:00:00');
        $firstComment = $this->comment($parent);
        $secondComment = $this->comment($parent);
        $this->fillComments($parent, 498, '2024-03-17 12:00:00');

        self::assertSame(['posts' => 2, 'comments' => 1], app(MessageCleanup::class)->run());
        self::assertSame([$parent], DB::table('posts')->pluck('id')->all());
        self::assertFalse(DB::table('posts')->whereIn('id', [$first, $second])->exists());
        self::assertFalse(DB::table('comments')->where('id', $firstComment)->exists());
        self::assertTrue(DB::table('comments')->where('id', $secondComment)->exists());
    }

    public function test_at_exactly_the_limit_age_cleanup_still_applies(): void
    {
        $parent = $this->seedPost();
        $this->comment($parent, '2024-02-01 12:00:00');
        $this->fillComments($parent, 498);

        self::assertSame(500, $this->total());
        self::assertSame(['posts' => 0, 'comments' => 1], app(MessageCleanup::class)->run());
        self::assertSame(499, $this->total());
    }

    public function test_post_and_comment_routes_apply_cleanup_before_returning(): void
    {
        $parent = $this->seedPost();
        DB::table('posts')->where('id', $parent)->update(['status' => 'published']);
        $this->fillComments($parent, 499, '2024-03-14 12:00:00');
        $user = User::findOrFail($this->user);
        $user->update(['status' => 'approved']);
        $this->actingAs($user, 'web');

        $this->post('/menfess', [
            'recipient' => 'Fixture', 'category' => 'Random', 'content' => 'Menfess baru untuk pengujian.',
        ])->assertRedirect('/');
        self::assertSame(500, $this->total());
        self::assertTrue(DB::table('posts')->where('content', 'Menfess baru untuk pengujian.')->exists());

        $this->from('/menfess/'.$parent)->post('/menfess/'.$parent.'/komentar', [
            'content' => 'Komentar baru untuk pengujian.',
        ])->assertRedirect('/menfess/'.$parent);
        self::assertSame(500, $this->total());
        self::assertTrue(DB::table('comments')->where('content', 'Komentar baru untuk pengujian.')->exists());
    }

    public function test_dry_run_includes_cascades_and_does_not_write_or_print_content(): void
    {
        $old = $this->seedPost('2024-02-01 12:00:00');
        $kept = $this->seedPost();
        $this->comment($old);
        $this->comment($kept, '2024-02-01 12:00:00');
        DB::enableQueryLog();
        DB::flushQueryLog();

        self::assertSame(0, Artisan::call('sepens:cleanup-messages', ['--dry-run' => true]));
        self::assertStringContainsString('Menfess: 1. Komentar: 2.', Artisan::output());
        self::assertStringNotContainsString('isi fixture pribadi', Artisan::output());
        foreach (DB::getQueryLog() as $query) {
            self::assertDoesNotMatchRegularExpression('/^\s*(insert|update|delete|replace)\b/i', $query['query']);
        }
        self::assertSame(4, $this->total());
        self::assertSame(['posts' => 1, 'comments' => 2], app(MessageCleanup::class)->run());
    }

    public function test_write_and_cleanup_share_a_transaction_and_failed_writes_roll_back(): void
    {
        $parent = $this->seedPost();
        $first = $this->comment($parent, '2024-03-14 12:00:00');
        $this->fillComments($parent, 498);
        $cleanup = app(MessageCleanup::class);
        $new = $cleanup->store(fn () => $this->comment($parent, self::NOW));
        self::assertSame(500, $this->total());
        self::assertFalse(DB::table('comments')->where('id', $first)->exists());
        self::assertTrue(DB::table('comments')->where('id', $new)->exists());

        try {
            $cleanup->store(function () {
                $this->seedPost();
                throw new RuntimeException('fixture gagal');
            });
            self::fail('Seharusnya transaksi gagal.');
        } catch (RuntimeException $error) {
            self::assertSame('fixture gagal', $error->getMessage());
        }
        self::assertSame(500, $this->total());
        self::assertSame(1, DB::table('posts')->count());
    }

    private function seedPost(string $time = self::RECENT): int
    {
        return DB::table('posts')->insertGetId([
            'user_id' => $this->user, 'recipient' => 'Fixture', 'category' => 'Random',
            'content' => 'isi fixture pribadi', 'status' => 'pending', 'created_at' => $time,
        ]);
    }

    private function comment(int $post, string $time = self::RECENT): int
    {
        return DB::table('comments')->insertGetId($this->commentData($post, $time));
    }

    private function fillComments(int $post, int $count, string $time = self::RECENT): void
    {
        foreach (array_chunk(array_fill(0, $count, $this->commentData($post, $time)), 100) as $rows) {
            DB::table('comments')->insert($rows);
        }
    }

    private function commentData(int $post, string $time): array
    {
        return [
            'user_id' => $this->user, 'post_id' => $post, 'content' => 'isi fixture pribadi',
            'hidden' => true, 'created_at' => $time,
        ];
    }

    private function total(): int
    {
        return DB::table('posts')->count() + DB::table('comments')->count();
    }

    private function attachment(string $parent, int $parentId): string
    {
        $id = (string) Str::uuid();
        DB::table('message_attachments')->insert([
            'id' => $id, $parent.'_id' => $parentId, 'mime' => 'text/plain', 'bytes' => 7,
        ]);
        Storage::disk('local')->put(MessageAttachments::path($id), 'fixture');

        return $id;
    }
}
