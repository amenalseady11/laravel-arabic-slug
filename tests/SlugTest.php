<?php

namespace Ameen\ArabicSlug\Tests;

use Ameen\ArabicSlug\Facades\ArabicSlug;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class SlugTest extends TestCase
{
    public static function titles(): array
    {
        return [
            'plain Arabic' => ['أفضل مطاعم جدة', 'أفضل-مطاعم-جدة'],
            'punctuation' => ['ما هو لارافيل؟ دليل المبتدئين!', 'ما-هو-لارافيل-دليل-المبتدئين'],
            'diacritics and tatweel' => ['مَرْحَباً بِكُمْ في جـــدة', 'مرحبا-بكم-في-جدة'],
            'Arabic comma' => ['الرياض، جدة، الدمام', 'الرياض-جدة-الدمام'],
            'mixed with English' => ['دورة Laravel 12 للمبتدئين', 'دورة-laravel-12-للمبتدئين'],
            'Arabic-Indic digits' => ['أفضل ١٠ أدوات', 'أفضل-10-أدوات'],
            'HTML' => ['<b>عرض</b> &amp; خصم', 'عرض-and-خصم'],
            'English only' => ['Hello World', 'hello-world'],
            'empty' => ['', ''],
        ];
    }

    #[Test]
    #[DataProvider('titles')]
    public function it_keeps_arabic_readable(string $title, string $expected): void
    {
        $this->assertSame($expected, ArabicSlug::make($title));
    }

    #[Test]
    public function it_transliterates_when_asked(): void
    {
        $this->assertSame('afdl-mtaam-jdh', ArabicSlug::make('أفضل مطاعم جدة', ['mode' => 'transliterate']));
        $this->assertSame('shrkh-ldwrh-10', ArabicSlug::make('شركة لدورة ١٠', ['mode' => 'transliterate']));
    }

    #[Test]
    public function it_can_unify_alef_forms(): void
    {
        $this->assertSame('احمد', ArabicSlug::make('أحمد', ['normalize_alef' => true]));
        $this->assertSame('أحمد', ArabicSlug::make('أحمد'));
    }

    #[Test]
    public function it_cuts_long_titles_at_a_word(): void
    {
        $slug = ArabicSlug::make('كيف تبني متجراً إلكترونياً ناجحاً باستخدام لارافيل في المملكة', ['max_length' => 25]);

        $this->assertLessThanOrEqual(25, mb_strlen($slug));
        $this->assertSame('كيف-تبني-متجرا-إلكترونيا', $slug);
    }

    #[Test]
    public function it_drops_stop_words_and_uses_a_custom_separator(): void
    {
        $this->assertSame('مطاعم_جدة', ArabicSlug::make('مطاعم في جدة', ['stop_words' => ['في'], 'separator' => '_']));
    }

    #[Test]
    public function str_and_stringable_macros(): void
    {
        $this->assertSame('أفضل-مطاعم-جدة', Str::arabicSlug('أفضل مطاعم جدة'));
        $this->assertSame('أفضل-مطاعم-جدة', (string) Str::of('أفضل مطاعم جدة')->arabicSlug());
    }

    #[Test]
    public function laravels_own_slug_loses_the_arabic(): void
    {
        // Why this package exists: the built-in helper turns Arabic into Latin guesses.
        $this->assertNotSame('أفضل-مطاعم-جدة', Str::slug('أفضل مطاعم جدة'));
    }
}
