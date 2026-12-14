# Laravel Arabic Slug

[![tests](https://github.com/amenalseady11/laravel-arabic-slug/actions/workflows/tests.yml/badge.svg)](https://github.com/amenalseady11/laravel-arabic-slug/actions/workflows/tests.yml)
![PHP](https://img.shields.io/badge/PHP-8.2%2B-777bb4)
![Laravel](https://img.shields.io/badge/Laravel-11%20%7C%2012%20%7C%2013-ff2d20)
[![License: MIT](https://img.shields.io/badge/License-MIT-green.svg)](LICENSE)

Readable Arabic slugs for Laravel, and unique slugs for your Eloquent models.

```php
Str::slug('أفضل مطاعم جدة');        // "afdl-mtaaam-gd"   (Laravel's own helper)
Str::arabicSlug('أفضل مطاعم جدة');  // "أفضل-مطاعم-جدة"  (this package)
```

[العربية ↓](#بالعربي)

## Why

Slugs are one of the most installed features in Laravel (`spatie/laravel-sluggable` and `cviebrock/eloquent-sluggable` have over 30 million downloads together), but Laravel's own `Str::slug` turns Arabic into Latin guesses, and the popular slug packages transliterate the same way by default. Arabic-speaking visitors can't read `afdl-mtaaam-gd`, and it doesn't match what they search for. The Arabic slug packages that exist on Packagist are small and mostly stuck on Laravel 5.

This package:

- Keeps Arabic letters: `/posts/أفضل-مطاعم-جدة`, which browsers show as Arabic and search engines read as Arabic.
- Removes harakat (diacritics) and tatweel, so `مَرْحَباً` and `مرحبا` give the same slug.
- Treats Arabic punctuation (، ؛ ؟) as separators and turns ٠١٢٣ into 0123.
- Strips HTML and entities from editor titles.
- Can transliterate to Latin instead, if you prefer ASCII URLs.
- Gives models unique slugs (`-2`, `-3`), counting soft-deleted rows so your unique index never fails.
- Works with route model binding: `Route::get('/posts/{post:slug}', …)`.

## Install

```bash
composer require amenalseady11/laravel-arabic-slug
php artisan vendor:publish --tag=arabic-slug-config   # optional
```

## Usage

### Strings

```php
use Illuminate\Support\Str;
use Ameen\ArabicSlug\Facades\ArabicSlug;

Str::arabicSlug('ما هو لارافيل؟ دليل المبتدئين!'); // "ما-هو-لارافيل-دليل-المبتدئين"
Str::of('دورة Laravel 12')->arabicSlug();           // "دورة-laravel-12"

ArabicSlug::make('أفضل مطاعم جدة', ['mode' => 'transliterate']); // "afdl-mtaam-jdh"
ArabicSlug::make('أحمد', ['normalize_alef' => true]);             // "احمد"
ArabicSlug::make('مطاعم في جدة', ['stop_words' => ['في']]);       // "مطاعم-جدة"
```

### Eloquent models

```php
use Ameen\ArabicSlug\Concerns\HasArabicSlug;

class Post extends Model
{
    use HasArabicSlug;

    // All optional:
    protected $slugFrom = 'title';               // or ['title', 'city']
    protected $slugColumn = 'slug';
    protected $slugOptions = ['max_length' => 60];
}

$post = Post::create(['title' => 'أفضل مطاعم جدة']);
$post->slug;                                   // "أفضل-مطاعم-جدة"
Post::create(['title' => 'أفضل مطاعم جدة'])->slug; // "أفضل-مطاعم-جدة-2"

Post::findBySlug('أفضل-مطاعم-جدة');
```

Route model binding works as usual:

```php
Route::get('/posts/{post:slug}', fn (Post $post) => view('posts.show', compact('post')));
```

By default the slug stays the same when the title changes, so old links keep working. Set `model.update_on_change` to `true` to change that. To keep slugs unique per tenant, override `arabicSlugUniqueQuery()` on the model.

### Options

| Option | Default | |
| --- | --- | --- |
| `mode` | `arabic` | `arabic` keeps Arabic letters, `transliterate` makes Latin |
| `separator` | `-` | |
| `max_length` | `80` | Cut at a word boundary, `0` for no limit |
| `normalize_alef` | `false` | `أ إ آ` → `ا` |
| `latin_digits` | `true` | `١٠` → `10` |
| `stop_words` | `[]` | Words to leave out |

## Testing

```bash
composer test
```

---

## بالعربي

حزمة Laravel تصنع **روابط (slugs) عربية مقروءة** بدل الحروف اللاتينية اللي يطلعها `Str::slug`.

```php
Str::slug('أفضل مطاعم جدة');        // "afdl-mtaaam-gd"  ❌
Str::arabicSlug('أفضل مطاعم جدة');  // "أفضل-مطاعم-جدة" ✅
```

### وش تقدّم؟

- تحافظ على الحروف العربية في الرابط، وتشيل التشكيل والتطويل
- تعامل علامات الترقيم العربية (، ؛ ؟) كفواصل وتحول الأرقام العربية إلى 0-9
- Trait للموديلات يعبي الـ slug تلقائياً ويخليه فريد (`-2` و `-3`)
- تشتغل مع Route Model Binding مباشرة
- خيار تحويل الحروف للاتيني إذا تبي روابط ASCII

### التثبيت والاستخدام

```bash
composer require amenalseady11/laravel-arabic-slug
```

```php
class Post extends Model
{
    use \Ameen\ArabicSlug\Concerns\HasArabicSlug;
}

Post::create(['title' => 'أفضل مطاعم جدة'])->slug; // "أفضل-مطاعم-جدة"
```

## License

MIT. See [LICENSE](LICENSE).
