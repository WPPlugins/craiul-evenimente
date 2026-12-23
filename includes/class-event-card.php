<?php
/**
 * Un eveniment din serviciu, gata de afișat.
 *
 * @package Craiul_Evenimente
 */

declare(strict_types=1);

namespace Craiul\Evenimente;

use DateTimeImmutable;
use DateTimeZone;
use Exception;

defined('ABSPATH') || exit;

/**
 * Cardul unui eveniment. Se construiește doar prin {@see self::from_api()}, care
 * citește un rând din `GET /embed/v1/events` și întoarce null când lipsește
 * ceva esențial; restul pluginului lucrează doar cu carduri complete.
 *
 * Cod pentru PHP 7.4: fără tipuri union, `match` sau proprietăți `readonly`.
 */
final class Event_Card
{
    public const TIMEZONE = 'Europe/Bucharest';

    private const DAYS = ['Lun', 'Mar', 'Mie', 'Joi', 'Vin', 'Sâm', 'Dum'];
    private const MONTHS = ['ian', 'feb', 'mar', 'apr', 'mai', 'iun', 'iul', 'aug', 'sep', 'oct', 'noi', 'dec'];

    /** @var string */
    public $title;

    /** @var string Fișa evenimentului pe craiul.ro, fără UTM. */
    public $url;

    /** @var DateTimeImmutable În fusul Craiovei. */
    public $starts_at;

    /** @var bool */
    public $all_day;

    /** @var string */
    public $venue;

    /** @var string|null */
    public $image;

    /** @var string */
    public $alt;

    private function __construct(string $title, string $url, DateTimeImmutable $starts_at, bool $all_day, string $venue, ?string $image, string $alt)
    {
        $this->title = $title;
        $this->url = $url;
        $this->starts_at = $starts_at;
        $this->all_day = $all_day;
        $this->venue = $venue;
        $this->image = $image;
        $this->alt = $alt;
    }

    /**
     * Citește un rând din răspunsul serviciului (date externe, nevalidate).
     *
     * @param mixed $row
     */
    public static function from_api($row): ?self
    {
        if (!is_array($row)) {
            return null;
        }

        $title = self::text($row['name'] ?? null);
        $url = self::link($row['url'] ?? null);
        $starts_raw = self::text($row['starts_at'] ?? null);
        if ($title === null || $url === null || $starts_raw === null) {
            return null;
        }

        try {
            $starts_at = (new DateTimeImmutable($starts_raw))->setTimezone(new DateTimeZone(self::TIMEZONE));
        } catch (Exception $e) {
            return null;
        }

        return new self(
            $title,
            $url,
            $starts_at,
            ($row['all_day'] ?? false) === true,
            self::text($row['venue'] ?? null) ?? 'Craiova',
            self::link($row['image'] ?? null),
            self::text($row['image_alt'] ?? null) ?? $title
        );
    }

    /**
     * Eticheta de dată: „Azi · 19:00”, „Mâine”, „Sâm, 19 dec · 21:00”.
     * Se calculează la afișare, nu la cache, ca „Azi” să nu rămână de ieri.
     */
    public function when(DateTimeImmutable $now): string
    {
        $relative = $this->relative($now);
        $day = $relative ?? sprintf(
            '%s, %d %s',
            self::DAYS[(int) $this->starts_at->format('N') - 1],
            (int) $this->starts_at->format('j'),
            $this->month()
        );

        return $this->all_day ? $day : $day . ' · ' . $this->starts_at->format('H:i');
    }

    /** „Azi”, „Mâine” sau ziua scurtă a săptămânii (lista B). */
    public function weekday(DateTimeImmutable $now): string
    {
        return $this->relative($now) ?? self::DAYS[(int) $this->starts_at->format('N') - 1];
    }

    /** Ora, sau „toată ziua” (lista B). */
    public function time(): string
    {
        return $this->all_day ? 'toată ziua' : $this->starts_at->format('H:i');
    }

    public function day_of_month(): int
    {
        return (int) $this->starts_at->format('j');
    }

    public function month(): string
    {
        return self::MONTHS[(int) $this->starts_at->format('n') - 1];
    }

    private function relative(DateTimeImmutable $now): ?string
    {
        $local = $now->setTimezone(new DateTimeZone(self::TIMEZONE));
        $day = $this->starts_at->format('Y-m-d');

        if ($day === $local->format('Y-m-d')) {
            return 'Azi';
        }

        return $day === $local->modify('+1 day')->format('Y-m-d') ? 'Mâine' : null;
    }

    /**
     * @param mixed $value
     */
    private static function text($value): ?string
    {
        if (!is_string($value)) {
            return null;
        }
        $value = trim($value);

        return $value === '' ? null : $value;
    }

    /**
     * Doar adrese https: o valoare stricată nu ajunge într-un `href` sau `src`.
     *
     * @param mixed $value
     */
    private static function link($value): ?string
    {
        $value = self::text($value);

        return $value !== null && strpos($value, 'https://') === 0 ? $value : null;
    }
}
