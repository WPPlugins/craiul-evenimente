<?php
/**
 * Cererea la serviciu și cache-ul.
 *
 * @package Craiul_Evenimente
 */

declare(strict_types=1);

namespace Craiul\Evenimente;

defined('ABSPATH') || exit;

/**
 * Sursa boxului: `GET /embed/v1/events` de pe api.craiul.ro, care alege deja
 * evenimentele (săptămâna sau localul). {@see self::get()} nu lasă niciodată un
 * vizitator să aștepte serviciul când există ceva în cache:
 *
 * - cache proaspăt (sub 15 min): servit direct;
 * - cache expirat: servit pe loc, iar reîmprospătarea pleacă în WP-Cron;
 * - cache gol: o cerere sincronă cu timeout scurt; la eșec boxul lipsește și
 *   următoarea încercare vine după 5 minute.
 *
 * Un răspuns eșuat nu suprascrie cardurile bune. Un 404 (localul nu mai există
 * pe Craiul) le suprascrie: boxul unui local retras trebuie să dispară.
 */
final class Feed
{
    public const CRON_HOOK = 'craiul_evenimente_refresh';

    /** Toate transientele pluginului încep așa; uninstall.php le șterge după el. */
    public const TRANSIENT_PREFIX = 'craiul_evenimente_';

    public const MIN_COUNT = 4;
    public const MAX_COUNT = 20;
    public const DEFAULT_COUNT = 10;

    private const FRESH = 15 * MINUTE_IN_SECONDS;
    private const RETRY = 5 * MINUTE_IN_SECONDS;
    private const KEEP = DAY_IN_SECONDS;
    private const TIMEOUT_PAGE = 3;
    private const TIMEOUT_CRON = 10;

    /**
     * Boxul pentru `count` evenimente (al localului cu slug-ul `local`, sau al
     * săptămânii când `local` e ''), ori null când nu există nimic de arătat.
     */
    public static function get(int $count, string $local): ?Snapshot
    {
        $count = self::clamp_count($count);
        $now = time();
        $snapshot = self::cached($count, $local);

        if ($snapshot !== null) {
            if (!$snapshot->is_fresh($now)) {
                // WP-Cron nu dublează același eveniment programat în 10 minute.
                wp_schedule_single_event($now, self::CRON_HOOK, [$count, $local]);
            }

            return $snapshot;
        }

        if (get_transient(self::gate_key($count, $local)) !== false) {
            return null;
        }

        return self::refresh($count, $local, self::TIMEOUT_PAGE);
    }

    /**
     * Reîmprospătarea din WP-Cron (acțiunea {@see self::CRON_HOOK}).
     *
     * @param mixed $count
     * @param mixed $local
     */
    public static function refresh_in_background($count = self::DEFAULT_COUNT, $local = ''): void
    {
        $slug = Local::slug(is_string($local) ? $local : '');
        if ($slug === null) {
            return;
        }

        self::refresh(self::clamp_count(is_numeric($count) ? (int) $count : self::DEFAULT_COUNT), $slug, self::TIMEOUT_CRON);
    }

    public static function clamp_count(int $count): int
    {
        return min(self::MAX_COUNT, max(self::MIN_COUNT, $count));
    }

    private static function refresh(int $count, string $local, int $timeout): ?Snapshot
    {
        $now = time();
        $previous = self::cached($count, $local);
        $fetched = self::fetch($count, $local, $timeout, $now);

        if ($fetched === null) {
            set_transient(self::gate_key($count, $local), 1, self::RETRY);
            if ($previous === null) {
                return null;
            }
            $previous = $previous->with_fresh_until($now + self::RETRY);
            set_transient(self::cache_key($count, $local), $previous, self::KEEP);

            return $previous;
        }

        set_transient(self::cache_key($count, $local), $fetched, self::KEEP);

        return $fetched;
    }

    /**
     * @return Snapshot|null null la orice eșec în afară de 404.
     */
    private static function fetch(int $count, string $local, int $timeout, int $now): ?Snapshot
    {
        $query = ['count' => $count];
        if ($local !== '') {
            $query['local'] = $local;
        }

        $response = wp_remote_get(CRAIUL_EVENIMENTE_API_URL . '?' . http_build_query($query), [
            'timeout' => $timeout,
            'headers' => [
                'Accept' => 'application/json',
                // Versiunea și site-ul: așa se vede în logul serviciului cine
                // folosește pluginul și pe ce versiune (declarat în readme).
                'User-Agent' => 'CraiulEvenimente-WP/' . CRAIUL_EVENIMENTE_VERSION . ' (+' . Renderer::site_host() . ')',
            ],
        ]);
        if (is_wp_error($response)) {
            return null;
        }

        $status = (int) wp_remote_retrieve_response_code($response);
        if ($status === 404 && $local !== '') {
            return Snapshot::missing($now + self::FRESH);
        }
        if ($status !== 200) {
            return null;
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);
        if (!is_array($body) || !is_array($body['events'] ?? null)) {
            return null;
        }

        $cards = [];
        foreach ($body['events'] as $row) {
            $card = Event_Card::from_api($row);
            if ($card !== null) {
                $cards[] = $card;
            }
        }

        $more = is_string($body['more_url'] ?? null) && strpos($body['more_url'], 'https://') === 0
            ? $body['more_url']
            : 'https://craiul.ro/ro/evenimente';

        return new Snapshot(
            $cards,
            is_int($body['total'] ?? null) ? max(count($cards), $body['total']) : count($cards),
            $more,
            self::venue($body['venue'] ?? null),
            false,
            $now + self::FRESH
        );
    }

    /**
     * @param mixed $venue
     * @return array{name: string, url: string}|null
     */
    private static function venue($venue): ?array
    {
        if (!is_array($venue) || !is_string($venue['name'] ?? null) || !is_string($venue['url'] ?? null)) {
            return null;
        }
        if (trim($venue['name']) === '' || strpos($venue['url'], 'https://') !== 0) {
            return null;
        }

        return ['name' => trim($venue['name']), 'url' => $venue['url']];
    }

    private static function cached(int $count, string $local): ?Snapshot
    {
        $value = get_transient(self::cache_key($count, $local));

        return $value instanceof Snapshot ? $value : null;
    }

    /**
     * Versiunea pluginului e în cheie: o schimbare de format nu citește cache
     * vechi. Slug-ul trece prin md5 ca numele opțiunii să rămână scurt.
     */
    private static function cache_key(int $count, string $local): string
    {
        return self::TRANSIENT_PREFIX . CRAIUL_EVENIMENTE_VERSION . '_feed_' . md5($local . '|' . $count);
    }

    private static function gate_key(int $count, string $local): string
    {
        return self::TRANSIENT_PREFIX . CRAIUL_EVENIMENTE_VERSION . '_gate_' . md5($local . '|' . $count);
    }
}
