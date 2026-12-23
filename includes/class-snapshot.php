<?php
/**
 * Ce ține cache-ul: cardurile, totalul, localul și până când sunt proaspete.
 *
 * @package Craiul_Evenimente
 */

declare(strict_types=1);

namespace Craiul\Evenimente;

defined('ABSPATH') || exit;

/**
 * Starea unui box la un moment dat. `total` e numărul tuturor evenimentelor din
 * fereastră, din care cardurile sunt doar o parte; diferența apare pe link.
 *
 * Un box „local” cu localul inexistent pe Craiul (404) e tot o stare, ținută
 * în cache ca să nu întrebăm serviciul la fiecare afișare: {@see self::missing()}.
 */
final class Snapshot
{
    /** @var list<Event_Card> */
    public $cards;

    /** @var int */
    public $total;

    /** @var string Unde duce linkul de jos (fără UTM). */
    public $more_url;

    /** @var array{name: string, url: string}|null Localul, doar pentru boxul „local”. */
    public $venue;

    /** @var bool Localul cerut nu există (sau nu e public) pe Craiul. */
    public $missing;

    /** @var int */
    public $fresh_until;

    /**
     * @param list<Event_Card> $cards
     * @param array{name: string, url: string}|null $venue
     */
    public function __construct(array $cards, int $total, string $more_url, ?array $venue, bool $missing, int $fresh_until)
    {
        $this->cards = $cards;
        $this->total = $total;
        $this->more_url = $more_url;
        $this->venue = $venue;
        $this->missing = $missing;
        $this->fresh_until = $fresh_until;
    }

    public static function missing(int $fresh_until): self
    {
        return new self([], 0, '', null, true, $fresh_until);
    }

    public function is_fresh(int $now): bool
    {
        return $now < $this->fresh_until;
    }

    /** Câte evenimente din fereastră nu încap în box: „Vezi toate (+N)”. */
    public function remaining(): int
    {
        return max(0, $this->total - count($this->cards));
    }

    public function with_fresh_until(int $fresh_until): self
    {
        return new self($this->cards, $this->total, $this->more_url, $this->venue, $this->missing, $fresh_until);
    }
}
