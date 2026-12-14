<?php

namespace Ameen\ArabicSlug\Tests;

use Ameen\ArabicSlug\Concerns\HasArabicSlug;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;

class ModelTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'testing');
    }

    protected function defineDatabaseMigrations(): void
    {
        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('city')->nullable();
            $table->string('slug')->unique();
            $table->softDeletes();
        });
    }

    #[Test]
    public function it_fills_the_slug_on_create(): void
    {
        $post = Post::create(['title' => 'أفضل مطاعم جدة']);

        $this->assertSame('أفضل-مطاعم-جدة', $post->slug);
    }

    #[Test]
    public function it_makes_slugs_unique_even_against_trashed_rows(): void
    {
        $a = Post::create(['title' => 'عرض اليوم']);
        $b = Post::create(['title' => 'عرض اليوم']);
        $b->delete();
        $c = Post::create(['title' => 'عرض اليوم']);

        $this->assertSame(['عرض-اليوم', 'عرض-اليوم-2', 'عرض-اليوم-3'], [$a->slug, $b->slug, $c->slug]);
    }

    #[Test]
    public function it_keeps_the_slug_when_the_title_changes_by_default(): void
    {
        $post = Post::create(['title' => 'عنوان قديم']);
        $post->update(['title' => 'عنوان جديد']);

        $this->assertSame('عنوان-قديم', $post->fresh()->slug);
    }

    #[Test]
    public function it_can_update_the_slug_when_the_title_changes(): void
    {
        config(['arabic-slug.model.update_on_change' => true]);

        $post = Post::create(['title' => 'عنوان قديم']);
        $post->update(['title' => 'عنوان جديد']);

        $this->assertSame('عنوان-جديد', $post->fresh()->slug);
    }

    #[Test]
    public function a_slug_set_by_hand_is_cleaned_and_kept(): void
    {
        $post = Post::create(['title' => 'أي عنوان', 'slug' => 'رابط مخصص!']);

        $this->assertSame('رابط-مخصص', $post->slug);
    }

    #[Test]
    public function models_can_use_several_fields_and_their_own_options(): void
    {
        $place = Place::create(['title' => 'مطعم البيك', 'city' => 'جدة']);

        $this->assertSame('mtam-albyk-jdh', $place->slug);
    }

    #[Test]
    public function it_finds_by_slug_and_works_with_route_binding(): void
    {
        $post = Post::create(['title' => 'أفضل مطاعم جدة']);

        $this->assertTrue($post->is(Post::findBySlug('أفضل-مطاعم-جدة')));

        Route::get('/posts/{post:slug}', fn (Post $post) => $post->title)->middleware(\Illuminate\Routing\Middleware\SubstituteBindings::class);

        $this->get('/posts/'.rawurlencode('أفضل-مطاعم-جدة'))->assertOk()->assertSee('أفضل مطاعم جدة');
    }
}

class Post extends Model
{
    use HasArabicSlug;
    use SoftDeletes;

    public $timestamps = false;

    protected $guarded = [];
}

class Place extends Model
{
    use HasArabicSlug;

    public $timestamps = false;

    protected $table = 'posts';

    protected $guarded = [];

    protected $slugFrom = ['title', 'city'];

    protected $slugOptions = ['mode' => 'transliterate'];
}
