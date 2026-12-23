<?php
/**
 * Legăturile cu WordPress: shortcode, widget, setări, resurse, WP-Cron.
 *
 * @package Craiul_Evenimente
 */

declare(strict_types=1);

namespace Craiul\Evenimente;

use DateTimeImmutable;
use WP_Post;

defined('ABSPATH') || exit;

final class Plugin
{
    public const SHORTCODE = 'craiul_evenimente';

    private const HANDLE = 'craiul-evenimente';

    public static function boot(): void
    {
        add_shortcode(self::SHORTCODE, [self::class, 'shortcode']);
        add_action('widgets_init', static function (): void {
            register_widget(Widget::class);
        });
        add_action('init', [self::class, 'register_assets']);
        add_action('wp_enqueue_scripts', [self::class, 'enqueue_where_used']);
        add_action(Feed::CRON_HOOK, [Feed::class, 'refresh_in_background'], 10, 2);
        register_deactivation_hook(CRAIUL_EVENIMENTE_FILE, static function (): void {
            wp_unschedule_hook(Feed::CRON_HOOK);
        });
        Settings::boot();
    }

    /**
     * `[craiul_evenimente count="10" local="https://craiul.ro/ro/locuri/…" title="…" layout="miniaturi" theme="light"]`
     *
     * @param array<int|string, string>|string $atts
     */
    public static function shortcode($atts): string
    {
        $atts = shortcode_atts(
            ['count' => (string) Feed::DEFAULT_COUNT, 'local' => '', 'title' => null, 'layout' => '', 'theme' => ''],
            is_array($atts) ? $atts : [],
            self::SHORTCODE
        );

        return self::box([
            'count' => (int) $atts['count'],
            'local' => (string) $atts['local'],
            'title' => $atts['title'] === null ? null : sanitize_text_field((string) $atts['title']),
            'layout' => (string) $atts['layout'],
            'theme' => (string) $atts['theme'],
        ]);
    }

    /**
     * Boxul gata de pus în pagină, sau '' când nu există nimic de arătat.
     * `layout` și `theme` goale iau valorile din Setări → Craiul.
     *
     * @param array{count: int, local: string, title: string|null, layout: string, theme: string} $args
     */
    public static function box(array $args): string
    {
        $local = Local::slug($args['local']);
        if ($local === null) {
            /* translators: %s: textul din atributul local */
            return self::notice(sprintf(__('„%s” nu e adresa unui local de pe craiul.ro. Copiază adresa paginii localului din browser.', 'craiul-evenimente'), $args['local']));
        }

        $snapshot = Feed::get($args['count'], $local);
        if ($snapshot === null) {
            return '';
        }
        if ($snapshot->missing) {
            /* translators: %s: slug-ul localului */
            return self::notice(sprintf(__('Localul „%s” nu există pe craiul.ro (sau nu mai e public). Verifică adresa din shortcode.', 'craiul-evenimente'), $local));
        }

        $settings = Settings::get();
        $layout = Settings::layout($args['layout']);
        // Deja în <head> când enqueue_where_used() a văzut boxul; altfel
        // WordPress pune CSS-ul în subsol (constructorii de pagini ca Elementor
        // țin shortcode-ul în altă parte decât `post_content`).
        wp_enqueue_style(self::HANDLE);
        if ($layout === 'carusel') {
            wp_enqueue_script(self::HANDLE);
        }

        return Renderer::render($snapshot, [
            'layout' => $layout,
            'theme' => Settings::theme($args['theme']),
            'title' => $args['title'],
            'credit' => $settings['credit'],
        ], new DateTimeImmutable());
    }

    /**
     * CSS-ul boxului și JS-ul caruselului, ca fișiere din `assets/`. Se pun în
     * pagină doar unde apare un box.
     */
    public static function register_assets(): void
    {
        $url = plugin_dir_url(CRAIUL_EVENIMENTE_FILE);
        wp_register_style(self::HANDLE, $url . 'assets/box.css', [], CRAIUL_EVENIMENTE_VERSION);
        wp_register_script(self::HANDLE, $url . 'assets/carousel.js', [], CRAIUL_EVENIMENTE_VERSION, true);
    }

    /**
     * Pune CSS-ul în <head> pe paginile unde se vede boxul: pagina are
     * shortcode-ul (has_shortcode() intră și în shortcode-urile imbricate din
     * WPBakery) sau widgetul e activ într-un sidebar. Fără asta, boxul ar
     * apărea o clipă nestilizat până la CSS-ul din subsol.
     */
    public static function enqueue_where_used(): void
    {
        $post = get_post();
        if (($post instanceof WP_Post && has_shortcode($post->post_content, self::SHORTCODE))
            || is_active_widget(false, false, Widget::ID_BASE) !== false) {
            wp_enqueue_style(self::HANDLE);
        }
    }

    /** Un rând doar pentru cine poate edita site-ul; vizitatorii nu văd nimic. */
    private static function notice(string $message): string
    {
        if (!current_user_can('edit_posts')) {
            return '';
        }

        return '<p class="crl-notice" style="padding:8px 12px;border:1px solid #d63638;color:#d63638">Craiul: ' . esc_html($message) . '</p>';
    }
}
