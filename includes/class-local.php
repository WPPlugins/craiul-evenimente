<?php
/**
 * Localul dintr-un shortcode sau widget.
 *
 * @package Craiul_Evenimente
 */

declare(strict_types=1);

namespace Craiul\Evenimente;

defined('ABSPATH') || exit;

/**
 * Omul lipește adresa paginii localului de pe Craiul, așa cum o vede în
 * browser; slug-ul se scoate de aici. Merg toate formele:
 *
 * - `elix-club`
 * - `https://craiul.ro/ro/locuri/elix-club`
 * - `https://craiul.ro/ro/locuri/elix-club/evenimente?utm_source=…`
 */
final class Local
{
    private const SLUG = '[a-z0-9]+(?:-[a-z0-9]+)*';

    /**
     * Slug-ul, '' când câmpul e gol (boxul săptămânii), sau null când textul
     * nu e nici slug, nici adresa unui local.
     */
    public static function slug(string $input): ?string
    {
        $input = strtolower(trim($input));
        if ($input === '') {
            return '';
        }

        if (preg_match('#/locuri/(' . self::SLUG . ')(?:[/?\#]|$)#', $input, $match) === 1) {
            return $match[1];
        }

        return preg_match('#^' . self::SLUG . '$#', $input) === 1 ? $input : null;
    }
}
