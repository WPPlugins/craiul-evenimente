<?php
/**
 * Markup-ul boxului.
 *
 * @package Craiul_Evenimente
 */

declare(strict_types=1);

namespace Craiul\Evenimente;

use DateTimeImmutable;

defined('ABSPATH') || exit;

/**
 * Scrie boxul ca un singur rând de HTML, cu părțile cardului în `<span>`: așa
 * wpautop (blocurile Text din WPBakery, widgeturile Text) n-are unde să bage
 * `<p>` sau `<br>`.
 *
 * Markup-ul și clasele sînt aceleași ca în fragmentul pentru widget.js
 * (`apps/backend/resources/views/embed/events.blade.php` în repo-ul Craiul),
 * iar CSS-ul (`assets/box.css`) e copiat la build din același loc. O schimbare
 * de markup se face în amândouă.
 */
final class Renderer
{
    private const ICON_ARROW_LEFT = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5"/><path d="M12 19l-7-7 7-7"/></svg>';
    private const ICON_ARROW_RIGHT = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="M12 5l7 7-7 7"/></svg>';
    private const ICON_CALENDAR = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 11h18"/></svg>';
    private const ICON_PIN = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0z"/><circle cx="12" cy="10" r="3"/></svg>';

    /** @var string|null */
    private static $logo = null;

    /**
     * Hostul site-ului, fără `www.`: `utm_source` pe linkuri și semnătura din
     * User-Agent.
     */
    public static function site_host(): string
    {
        $host = wp_parse_url(home_url(), PHP_URL_HOST);
        $host = is_string($host) ? strtolower($host) : 'wordpress';

        $bare = preg_replace('/^www\./', '', $host);

        return is_string($bare) && $bare !== '' ? $bare : $host;
    }

    /**
     * @param array{layout: string, theme: string, title: string|null, credit: bool} $options
     *        `title` null = titlul implicit („Evenimente în Craiova” / „Evenimente la …”).
     */
    public static function render(Snapshot $snapshot, array $options, DateTimeImmutable $now): string
    {
        $layout = $options['layout'];
        $venue = $snapshot->venue;
        $title = $options['title'] ?? ($venue === null ? 'Evenimente în Craiova' : 'Evenimente la ' . $venue['name']);
        $campaign = $venue === null ? 'evenimente' : 'local';
        $credit = $options['credit']
            ? '<a class="crl__by" href="' . esc_url(self::utm('https://craiul.ro/', $campaign)) . '" target="_blank" rel="noopener"><span>via</span>' . self::logo() . '</a>'
            : '';

        if ($snapshot->cards === []) {
            $body = self::empty_state($venue);
        } elseif ($layout === 'carusel') {
            $body = self::carousel($snapshot->cards, $campaign, $now);
        } elseif ($layout === 'lista') {
            $body = self::items($snapshot->cards, $campaign, static function (Event_Card $card) use ($now): string {
                return '<span class="crl-date"><span class="crl-date__day">' . $card->day_of_month() . '</span><span class="crl-date__month">' . esc_html($card->month()) . '</span></span>'
                    . '<span class="crl-item__body"><span class="crl-item__title">' . esc_html($card->title) . '</span>'
                    . '<span class="crl-item__meta">' . esc_html($card->weekday($now) . ' · ' . $card->time() . ' · ' . $card->venue) . '</span></span>';
            });
        } else {
            $body = self::items($snapshot->cards, $campaign, static function (Event_Card $card) use ($now): string {
                $thumb = $card->image !== null
                    ? '<span class="crl-thumb"><img src="' . esc_url($card->image) . '" alt="' . esc_attr($card->alt) . '" width="800" height="600" loading="lazy" decoding="async"></span>'
                    : '<span class="crl-thumb crl-thumb--empty">' . self::ICON_CALENDAR . '</span>';

                return $thumb
                    . '<span class="crl-item__body"><span class="crl-item__when">' . esc_html($card->when($now)) . '</span>'
                    . '<span class="crl-item__title">' . esc_html($card->title) . '</span>'
                    . '<span class="crl-item__meta">' . esc_html($card->venue) . '</span></span>';
            });
        }

        [$more_url, $more_text] = self::more($snapshot);

        return '<section class="crl crl--' . esc_attr($layout) . ($options['theme'] === 'dark' ? ' crl--dark' : '') . '">'
            . '<div class="crl__head">'
            . ($title !== '' ? '<h3 class="crl__title">' . esc_html($title) . '</h3>' : '')
            . ($layout !== 'lista' ? $credit : '')
            . '</div>'
            . $body
            . '<div class="crl__foot">'
            . '<a class="crl__more" href="' . esc_url(self::utm($more_url, $campaign)) . '" target="_blank" rel="noopener">' . esc_html($more_text) . self::ICON_ARROW_RIGHT . '</a>'
            . ($layout === 'lista' ? $credit : '')
            . '</div>'
            . '</section>';
    }

    /**
     * @param list<Event_Card> $cards
     */
    private static function carousel(array $cards, string $campaign, DateTimeImmutable $now): string
    {
        $items = '';
        foreach ($cards as $card) {
            $media = $card->image !== null
                ? '<span class="crl-card__media"><img src="' . esc_url($card->image) . '" alt="' . esc_attr($card->alt) . '" width="800" height="600" loading="lazy" decoding="async"></span>'
                : '<span class="crl-card__media crl-card__media--empty">' . self::ICON_CALENDAR . '</span>';

            $items .= '<li class="crl-card"><a class="crl-card__link" href="' . esc_url(self::utm($card->url, $campaign)) . '" target="_blank" rel="noopener">'
                . $media
                . '<span class="crl-card__title">' . esc_html($card->title) . '</span>'
                . '<span class="crl-card__meta">' . self::ICON_CALENDAR . '<span>' . esc_html($card->when($now)) . '</span></span>'
                . '<span class="crl-card__meta">' . self::ICON_PIN . '<span>' . esc_html($card->venue) . '</span></span>'
                . '</a></li>';
        }

        return '<div class="crl-carousel" data-crl-carousel>'
            . '<button type="button" class="crl-nav crl-nav--prev" aria-label="' . esc_attr__('Evenimentele anterioare', 'craiul-evenimente') . '" hidden>' . self::ICON_ARROW_LEFT . '</button>'
            . '<ul class="crl-track" role="list">' . $items . '</ul>'
            . '<button type="button" class="crl-nav crl-nav--next" aria-label="' . esc_attr__('Evenimentele următoare', 'craiul-evenimente') . '">' . self::ICON_ARROW_RIGHT . '</button>'
            . '</div>';
    }

    /**
     * Listele B și C: același rând, alt conținut.
     *
     * @param list<Event_Card> $cards
     * @param callable(Event_Card): string $inside HTML deja escapat
     */
    private static function items(array $cards, string $campaign, callable $inside): string
    {
        $items = '';
        foreach ($cards as $card) {
            $items .= '<li class="crl-item"><a class="crl-item__link" href="' . esc_url(self::utm($card->url, $campaign)) . '" target="_blank" rel="noopener">'
                . $inside($card)
                . '</a></li>';
        }

        return '<ul class="crl-list" role="list">' . $items . '</ul>';
    }

    /**
     * @param array{name: string, url: string}|null $venue
     */
    private static function empty_state(?array $venue): string
    {
        $text = $venue === null
            ? '<strong>' . esc_html__('Niciun eveniment în următoarele 7 zile', 'craiul-evenimente') . '</strong><span>' . esc_html__('Calendarul complet e pe Craiul.', 'craiul-evenimente') . '</span>'
            /* translators: %s: numele localului */
            : '<strong>' . esc_html__('Niciun eveniment anunțat', 'craiul-evenimente') . '</strong><span>' . esc_html(sprintf(__('Când %s anunță ceva nou, apare aici.', 'craiul-evenimente'), $venue['name'])) . '</span>';

        return '<div class="crl-empty">' . self::ICON_CALENDAR . '<span class="crl-empty__text">' . $text . '</span></div>';
    }

    /**
     * Linkul de jos: tot calendarul, toate evenimentele localului, sau pagina
     * localului când n-are niciunul anunțat.
     *
     * @return array{0: string, 1: string}
     */
    private static function more(Snapshot $snapshot): array
    {
        $plus = $snapshot->remaining() > 0 ? ' (+' . $snapshot->remaining() . ')' : '';
        $venue = $snapshot->venue;

        if ($venue === null) {
            return [$snapshot->more_url, __('Vezi toate evenimentele', 'craiul-evenimente') . $plus];
        }
        if ($snapshot->cards === []) {
            /* translators: %s: numele localului */
            return [$venue['url'], sprintf(__('Vezi %s pe Craiul', 'craiul-evenimente'), $venue['name'])];
        }

        /* translators: %s: numele localului */
        return [$snapshot->more_url, sprintf(__('Toate evenimentele de la %s', 'craiul-evenimente'), $venue['name']) . $plus];
    }

    /** UTM pe orice link spre craiul.ro: vizitele de la fiecare site se văd separat. */
    private static function utm(string $url, string $campaign): string
    {
        return add_query_arg([
            'utm_source' => rawurlencode(self::site_host()),
            'utm_medium' => 'box',
            'utm_campaign' => $campaign,
        ], $url);
    }

    /**
     * Logo-ul Craiul inline (copiat la build din docs/brand/logo/, sursa unică a
     * semnului), în culoarea textului. Fără fișier, rămâne numele ca text.
     */
    private static function logo(): string
    {
        if (self::$logo === null) {
            self::$logo = self::load_logo();
        }

        return self::$logo;
    }

    private static function load_logo(): string
    {
        $file = dirname(CRAIUL_EVENIMENTE_FILE) . '/assets/craiul-wordmark.svg';
        $raw = is_readable($file) ? file_get_contents($file) : false;
        if (!is_string($raw) || strpos($raw, '<svg') === false) {
            return '<span class="crl-logo crl-logo--text">Craiul</span>';
        }

        // Tagul <svg> pierde width/height (mărimea vine din CSS) și primește clasa
        // și eticheta; culoarea fixă devine `currentColor`, ca logo-ul să urmeze tema.
        $raw = str_replace(["\r", "\n"], '', $raw);
        $raw = (string) preg_replace('/fill="#[0-9a-fA-F]{3,6}"/', 'fill="currentColor"', $raw);

        return (string) preg_replace_callback(
            '/<svg\b[^>]*>/',
            static function (array $tag): string {
                return str_replace(
                    '<svg',
                    '<svg class="crl-logo" role="img" aria-label="Craiul"',
                    (string) preg_replace('/\s(?:width|height)="[^"]*"/', '', $tag[0])
                );
            },
            $raw,
            1
        );
    }
}
