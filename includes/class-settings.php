<?php
/**
 * Pagina Setări → Craiul: aspectul implicit, tema și „via Craiul”.
 *
 * @package Craiul_Evenimente
 */

declare(strict_types=1);

namespace Craiul\Evenimente;

defined('ABSPATH') || exit;

/**
 * Valorile implicite ale tuturor boxurilor de pe site. Un shortcode sau un
 * widget le poate schimba pe ale lui (`layout`, `theme`).
 *
 * „via Craiul” e oprit până îl pornește omul, cu o alegere clară pe pagina
 * asta: regula 10 a directorului de pluginuri WordPress.
 */
final class Settings
{
    public const OPTION = 'craiul_evenimente_settings';
    public const PAGE = 'craiul-evenimente';

    /** Machetele A, B, C. Valorile apar și în shortcode, deci nu se redenumesc. */
    public const LAYOUTS = [
        'miniaturi' => 'Rânduri cu miniatură',
        'lista' => 'Listă densă, fără poze',
        'carusel' => 'Carusel cu afișe',
    ];

    public const THEMES = [
        'light' => 'Deschisă',
        'dark' => 'Închisă',
    ];

    public const DEFAULT_LAYOUT = 'miniaturi';
    public const DEFAULT_THEME = 'light';

    public static function boot(): void
    {
        add_action('admin_init', [self::class, 'register']);
        add_action('admin_menu', [self::class, 'menu']);
        add_filter('plugin_action_links_' . plugin_basename(CRAIUL_EVENIMENTE_FILE), [self::class, 'action_links']);
    }

    /**
     * @return array{layout: string, theme: string, credit: bool}
     */
    public static function get(): array
    {
        return self::sanitize(get_option(self::OPTION, []));
    }

    public static function layout(string $requested): string
    {
        return isset(self::LAYOUTS[$requested]) ? $requested : self::get()['layout'];
    }

    public static function theme(string $requested): string
    {
        return isset(self::THEMES[$requested]) ? $requested : self::get()['theme'];
    }

    /**
     * Opțiunea salvată, curățată. Date din baza site-ului, deci nevalidate.
     *
     * @param mixed $value
     * @return array{layout: string, theme: string, credit: bool}
     */
    public static function sanitize($value): array
    {
        $value = is_array($value) ? $value : [];
        $layout = is_string($value['layout'] ?? null) ? $value['layout'] : '';
        $theme = is_string($value['theme'] ?? null) ? $value['theme'] : '';

        return [
            'layout' => isset(self::LAYOUTS[$layout]) ? $layout : self::DEFAULT_LAYOUT,
            'theme' => isset(self::THEMES[$theme]) ? $theme : self::DEFAULT_THEME,
            'credit' => !empty($value['credit']),
        ];
    }

    public static function register(): void
    {
        register_setting(self::PAGE, self::OPTION, [
            'type' => 'object',
            'sanitize_callback' => [self::class, 'sanitize'],
            'default' => ['layout' => self::DEFAULT_LAYOUT, 'theme' => self::DEFAULT_THEME, 'credit' => false],
        ]);
    }

    public static function menu(): void
    {
        add_options_page('Craiul: evenimente', 'Craiul', 'manage_options', self::PAGE, [self::class, 'page']);
    }

    /**
     * @param array<int|string, string> $links
     * @return array<int|string, string>
     */
    public static function action_links(array $links): array
    {
        $url = admin_url('options-general.php?page=' . self::PAGE);
        array_unshift($links, '<a href="' . esc_url($url) . '">' . esc_html__('Setări', 'craiul-evenimente') . '</a>');

        return $links;
    }

    public static function page(): void
    {
        if (!current_user_can('manage_options')) {
            return;
        }

        $settings = self::get();
        $name = self::OPTION;
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('Craiul: evenimente', 'craiul-evenimente'); ?></h1>
            <p><?php esc_html_e('Evenimentele din Craiova de pe craiul.ro, pe site-ul tău: săptămâna în oraș sau evenimentele unui local. Lista se actualizează singură.', 'craiul-evenimente'); ?></p>

            <form action="options.php" method="post">
                <?php settings_fields(self::PAGE); ?>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><?php esc_html_e('Aspectul boxului', 'craiul-evenimente'); ?></th>
                        <td>
                            <fieldset>
                                <?php foreach (self::LAYOUTS as $value => $label) : ?>
                                    <label><input type="radio" name="<?php echo esc_attr($name); ?>[layout]" value="<?php echo esc_attr($value); ?>" <?php checked($settings['layout'], $value); ?>> <?php echo esc_html($label); ?> <code><?php echo esc_html($value); ?></code></label><br>
                                <?php endforeach; ?>
                            </fieldset>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('Tema', 'craiul-evenimente'); ?></th>
                        <td>
                            <fieldset>
                                <?php foreach (self::THEMES as $value => $label) : ?>
                                    <label><input type="radio" name="<?php echo esc_attr($name); ?>[theme]" value="<?php echo esc_attr($value); ?>" <?php checked($settings['theme'], $value); ?>> <?php echo esc_html($label); ?></label><br>
                                <?php endforeach; ?>
                                <p class="description"><?php esc_html_e('„Închisă” pentru site-urile cu fundal închis. Culorile se pot schimba și din CSS, prin variabilele --crl-*.', 'craiul-evenimente'); ?></p>
                            </fieldset>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('„via Craiul”', 'craiul-evenimente'); ?></th>
                        <td>
                            <label><input type="checkbox" name="<?php echo esc_attr($name); ?>[credit]" value="1" <?php checked($settings['credit']); ?>> <?php esc_html_e('Arată „via Craiul” în box, cu link spre craiul.ro', 'craiul-evenimente'); ?></label>
                            <p class="description"><?php esc_html_e('Opțional și oprit până îl pornești. Ne ajută să ajungem la mai mulți oameni, ca ghidul să rămână gratuit. Boxul merge la fel și fără el.', 'craiul-evenimente'); ?></p>
                        </td>
                    </tr>
                </table>
                <?php submit_button(); ?>
            </form>

            <h2><?php esc_html_e('Cum îl pui pe site', 'craiul-evenimente'); ?></h2>
            <p><?php esc_html_e('Săptămâna în Craiova:', 'craiul-evenimente'); ?> <code>[craiul_evenimente]</code></p>
            <p><?php esc_html_e('Evenimentele unui local: deschide pagina localului pe craiul.ro, copiază adresa din browser și pune-o în shortcode:', 'craiul-evenimente'); ?><br><code>[craiul_evenimente local="https://craiul.ro/ro/locuri/numele-localului"]</code></p>
            <p><?php esc_html_e('Alte atribute: count="10" (4–20 evenimente), title="…" (gol = fără titlu), layout="miniaturi|lista|carusel", theme="light|dark". Același box există și ca widget: „Craiul: evenimente”.', 'craiul-evenimente'); ?></p>
        </div>
        <?php
    }
}
