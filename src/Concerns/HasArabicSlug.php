<?php

namespace Ameen\ArabicSlug\Concerns;

use Ameen\ArabicSlug\ArabicSlugger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Fills a slug column when a model is saved.
 *
 * Set these on the model to change the defaults from config/arabic-slug.php:
 *   protected $slugFrom = 'title';          // or ['title', 'city']
 *   protected $slugColumn = 'slug';
 *   protected $slugOptions = ['mode' => 'transliterate'];
 *
 * @mixin Model
 */
trait HasArabicSlug
{
    public static function bootHasArabicSlug(): void
    {
        static::saving(function (Model $model) {
            /** @var Model&HasArabicSlug $model */
            $model->fillArabicSlug();
        });
    }

    /** Fill the slug column now, if it needs it. */
    public function fillArabicSlug(): void
    {
        $column = $this->arabicSlugColumn();
        $current = $this->getAttribute($column);

        $sourceChanged = collect((array) $this->arabicSlugSource())->contains(fn ($f) => $this->isDirty($f));

        $needsSlug = blank($current)
            || ($this->exists && $sourceChanged && ! $this->isDirty($column) && config('arabic-slug.model.update_on_change', false));

        if (! $needsSlug) {
            // A slug set by hand is still cleaned and made unique.
            if ($this->isDirty($column) && filled($current)) {
                $this->setAttribute($column, $this->uniqueArabicSlug($this->slugger()->make((string) $current, $this->arabicSlugOptions())));
            }

            return;
        }

        $base = $this->slugger()->make($this->arabicSlugSourceText(), $this->arabicSlugOptions());

        if ($base === '') {
            return;
        }

        $this->setAttribute($column, $this->uniqueArabicSlug($base));
    }

    /** Find a model by its slug. */
    public static function findBySlug(string $slug): ?static
    {
        return static::query()->where((new static)->arabicSlugColumn(), $slug)->first();
    }

    public static function findBySlugOrFail(string $slug): static
    {
        return static::query()->where((new static)->arabicSlugColumn(), $slug)->firstOrFail();
    }

    public function arabicSlugColumn(): string
    {
        return property_exists($this, 'slugColumn') ? $this->slugColumn : config('arabic-slug.model.column', 'slug');
    }

    /** @return string|list<string> */
    public function arabicSlugSource(): string|array
    {
        return property_exists($this, 'slugFrom') ? $this->slugFrom : config('arabic-slug.model.source', 'title');
    }

    /** @return array<string, mixed> */
    public function arabicSlugOptions(): array
    {
        return property_exists($this, 'slugOptions') ? $this->slugOptions : [];
    }

    /** Override to limit uniqueness, for example to one tenant: $query->where('tenant_id', $this->tenant_id). */
    protected function arabicSlugUniqueQuery(Builder $query): Builder
    {
        return $query;
    }

    protected function arabicSlugSourceText(): string
    {
        return collect((array) $this->arabicSlugSource())
            ->map(fn ($field) => (string) data_get($this, $field))
            ->filter()
            ->implode(' ');
    }

    protected function uniqueArabicSlug(string $base): string
    {
        if (! config('arabic-slug.model.unique', true)) {
            return $base;
        }

        $sep = $this->arabicSlugOptions()['separator'] ?? config('arabic-slug.separator', '-');
        $column = $this->arabicSlugColumn();
        $slug = $base;
        $i = 2;

        while ($this->arabicSlugTaken($column, $slug)) {
            $slug = $base.$sep.$i++;
        }

        return $slug;
    }

    protected function arabicSlugTaken(string $column, string $slug): bool
    {
        // Ignore global scopes (soft deletes too), because a unique index would.
        $query = $this->newQueryWithoutScopes()->where($column, $slug);

        if ($this->exists) {
            $query->whereKeyNot($this->getKey());
        }

        return $this->arabicSlugUniqueQuery($query)->exists();
    }

    protected function slugger(): ArabicSlugger
    {
        return app(ArabicSlugger::class);
    }
}
