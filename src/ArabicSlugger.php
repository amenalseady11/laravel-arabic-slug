<?php

namespace Ameen\ArabicSlug;

class ArabicSlugger
{
    /** Short vowels, shadda, sukun, tanween, dagger alef and Quranic marks. */
    public const DIACRITICS = '/[\x{0610}-\x{061A}\x{064B}-\x{065F}\x{0670}\x{06D6}-\x{06ED}]/u';

    public const TATWEEL = "\u{0640}";

    protected const DIGITS = [
        '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
        '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
        '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
    ];

    protected const LATIN = [
        'ا' => 'a', 'أ' => 'a', 'إ' => 'i', 'آ' => 'a', 'ٱ' => 'a', 'ء' => '', 'ؤ' => 'u', 'ئ' => 'e',
        'ب' => 'b', 'ت' => 't', 'ث' => 'th', 'ج' => 'j', 'ح' => 'h', 'خ' => 'kh', 'د' => 'd',
        'ذ' => 'dh', 'ر' => 'r', 'ز' => 'z', 'س' => 's', 'ش' => 'sh', 'ص' => 's', 'ض' => 'd',
        'ط' => 't', 'ظ' => 'z', 'ع' => 'a', 'غ' => 'gh', 'ف' => 'f', 'ق' => 'q', 'ك' => 'k',
        'ل' => 'l', 'م' => 'm', 'ن' => 'n', 'ه' => 'h', 'ة' => 'h', 'و' => 'w', 'ي' => 'y',
        'ى' => 'a', 'پ' => 'p', 'چ' => 'ch', 'ڤ' => 'v', 'گ' => 'g', 'ک' => 'k', 'ی' => 'y',
    ];

    /** @param  array<string, mixed>  $options */
    public function __construct(protected array $options = []) {}

    /**
     * Make a slug.
     *
     * @param  array<string, mixed>  $options  Overrides for this call: mode, separator, max_length, normalize_alef, latin_digits, stop_words.
     */
    public function make(?string $text, array $options = []): string
    {
        $o = $options + $this->options + [
            'mode' => 'arabic',
            'separator' => '-',
            'max_length' => 80,
            'normalize_alef' => false,
            'latin_digits' => true,
            'stop_words' => [],
        ];

        $sep = (string) $o['separator'];
        $text = (string) $text;

        // Strip HTML and entities first: titles often come from editors.
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = \Normalizer::isNormalized($text) ? $text : (\Normalizer::normalize($text) ?: $text);

        $text = preg_replace(self::DIACRITICS, '', $text) ?? $text;
        $text = str_replace(self::TATWEEL, '', $text);

        if ($o['normalize_alef']) {
            $text = strtr($text, ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ٱ' => 'ا']);
        }

        if ($o['latin_digits'] || $o['mode'] === 'transliterate') {
            $text = strtr($text, self::DIGITS);
        }

        if ($o['mode'] === 'transliterate') {
            $text = strtr($text, self::LATIN);
            $text = \Illuminate\Support\Str::ascii($text);
        }

        $text = mb_strtolower($text, 'UTF-8');

        // "&" and "@" read as words in titles.
        $text = strtr($text, ['&' => ' and ', '@' => ' at ']);

        // Anything that isn't a letter, a mark that belongs to a letter, or a digit becomes a space.
        $text = preg_replace('/[^\p{L}\p{Mn}\p{Nd}]+/u', ' ', $text) ?? '';

        $words = preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if ($o['stop_words'] !== []) {
            $stop = array_map(fn ($w) => mb_strtolower((string) $w, 'UTF-8'), (array) $o['stop_words']);
            $kept = array_values(array_filter($words, fn ($w) => ! in_array($w, $stop, true)));
            $words = $kept === [] ? $words : $kept;
        }

        return $this->limit($words, $sep, (int) $o['max_length']);
    }

    /** @param  list<string>  $words */
    protected function limit(array $words, string $sep, int $max): string
    {
        $slug = implode($sep, $words);

        if ($max <= 0 || mb_strlen($slug, 'UTF-8') <= $max) {
            return $slug;
        }

        $out = '';
        foreach ($words as $word) {
            $next = $out === '' ? $word : $out.$sep.$word;
            if (mb_strlen($next, 'UTF-8') > $max) {
                break;
            }
            $out = $next;
        }

        // A single word longer than the limit is cut.
        return $out !== '' ? $out : mb_substr($words[0] ?? '', 0, $max, 'UTF-8');
    }
}
