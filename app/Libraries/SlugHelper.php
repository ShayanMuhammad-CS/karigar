<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;

class SlugHelper
{
    public static function slugify(string $text): string
    {
        $text = trim(strtolower($text));
        $text = str_replace(['&', '+'], ' and ', $text);
        $text = (string) preg_replace('/[^a-z0-9\s\-]/', '', $text);
        $text = (string) preg_replace('/[\s\-]+/', '-', $text);
        $text = trim($text, '-');

        return $text !== '' ? $text : 'item';
    }

    public static function uniqueSlug(
        BaseConnection $db,
        string $table,
        string $text,
        ?int $ignoreId = null,
        string $column = 'slug'
    ): string {
        $base      = self::slugify($text);
        $candidate = $base;
        $counter   = 2;

        while (true) {
            $builder = $db->table($table)->select('id')->where($column, $candidate);
            if ($ignoreId !== null && $ignoreId > 0) {
                $builder->where('id !=', $ignoreId);
            }

            if ($builder->get()->getRowArray() === null) {
                return $candidate;
            }

            $candidate = $base . '-' . $counter;
            $counter++;
        }
    }
}
