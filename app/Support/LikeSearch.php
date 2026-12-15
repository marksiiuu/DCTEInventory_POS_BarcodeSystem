<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;

/**
 * Safe "contains" search for SQL LIKE.
 *
 * Escapes the LIKE wildcards %, _ and the escape character itself so a search
 * for "%" matches only records that contain a literal "%". Uses "!" as the
 * escape character so the same SQL works on MySQL, SQLite and PostgreSQL.
 */
class LikeSearch
{
    public const ESCAPE = '!';

    public static function pattern(string $term): string
    {
        $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term);

        return '%' . $escaped . '%';
    }

    public static function where(Builder $query, string $column, string $term, string $boolean = 'and'): Builder
    {
        $wrapped = $query->getQuery()->getGrammar()->wrap($query->qualifyColumn($column));

        $query->getQuery()->whereRaw(
            "{$wrapped} LIKE ? ESCAPE '" . self::ESCAPE . "'",
            [self::pattern($term)],
            $boolean
        );

        return $query;
    }

    /**
     * Match rows where any listed column literally contains the search term.
     *
     * @param  list<string>  $columns
     */
    public static function whereAny(Builder $query, ?string $term, array $columns): Builder
    {
        $term = trim((string) $term);
        if ($term === '' || $columns === []) {
            return $query;
        }

        return $query->where(function (Builder $w) use ($term, $columns) {
            foreach ($columns as $idx => $column) {
                self::where($w, $column, $term, $idx === 0 ? 'and' : 'or');
            }
        });
    }
}
