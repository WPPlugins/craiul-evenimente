<?php
/**
 * Widgetul clasic, pentru sidebar-uri.
 *
 * @package Craiul_Evenimente
 */

declare(strict_types=1);

namespace Craiul\Evenimente;

use WP_Widget;

defined('ABSPATH') || exit;

/**
 * Același box ca shortcode-ul, cu câmpurile din formular. Titlul gol înseamnă
 * titlul implicit („Evenimente în Craiova” / „Evenimente la …”); aspectul și
 * tema goale iau valorile din Setări → Craiul.
 *
 * @phpstan-type Instance array{title?: string, count?: int, local?: string, layout?: string, theme?: string}
 * @extends WP_Widget<Instance>
 */
final class Widget extends WP_Widget
{
    public const ID_BASE = 'craiul_evenimente';

    public function __construct()
    {
        parent::__construct(
            self::ID_BASE,
            'Craiul: evenimente',
            ['description' => __('Evenimentele din Craiova de pe craiul.ro: săptămâna sau ale unui local.', 'craiul-evenimente')]
        );
    }

    /**
     * @param array<string, string> $args
     * @param Instance $instance
     */
    public function widget($args, $instance): void
    {
        $title = trim($instance['title'] ?? '');
        $html = Plugin::box([
            'count' => $instance['count'] ?? Feed::DEFAULT_COUNT,
            'local' => $instance['local'] ?? '',
            'title' => $title === '' ? null : $title,
            'layout' => $instance['layout'] ?? '',
            'theme' => $instance['theme'] ?? '',
        ]);
        if ($html === '') {
            return;
        }

        // Markup-ul sidebar-ului vine din temă; boxul e escapat în Renderer.
        echo $args['before_widget'] ?? '', $html, $args['after_widget'] ?? ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    }

    /**
     * @param Instance $new_instance
     * @param Instance $old_instance
     * @return array{title: string, count: int, local: string, layout: string, theme: string}
     */
    public function update($new_instance, $old_instance): array
    {
        $layout = $new_instance['layout'] ?? '';
        $theme = $new_instance['theme'] ?? '';

        return [
            'title' => sanitize_text_field($new_instance['title'] ?? ''),
            'count' => Feed::clamp_count((int) ($new_instance['count'] ?? Feed::DEFAULT_COUNT)),
            'local' => sanitize_text_field($new_instance['local'] ?? ''),
            'layout' => isset(Settings::LAYOUTS[$layout]) ? $layout : '',
            'theme' => isset(Settings::THEMES[$theme]) ? $theme : '',
        ];
    }

    /**
     * @param Instance $instance
     */
    public function form($instance): string
    {
        $this->text_field('title', __('Titlu (gol = implicit):', 'craiul-evenimente'), $instance['title'] ?? '');
        $this->text_field('local', __('Adresa localului pe Craiul (gol = săptămâna în Craiova):', 'craiul-evenimente'), $instance['local'] ?? '');

        printf(
            '<p><label for="%1$s">%2$s</label> <input class="tiny-text" id="%1$s" name="%3$s" type="number" min="%4$d" max="%5$d" value="%6$d"></p>',
            esc_attr($this->get_field_id('count')),
            esc_html__('Număr de evenimente:', 'craiul-evenimente'),
            esc_attr($this->get_field_name('count')),
            (int) Feed::MIN_COUNT,
            (int) Feed::MAX_COUNT,
            (int) ($instance['count'] ?? Feed::DEFAULT_COUNT)
        );

        $this->select_field('layout', __('Aspect:', 'craiul-evenimente'), Settings::LAYOUTS, $instance['layout'] ?? '');
        $this->select_field('theme', __('Temă:', 'craiul-evenimente'), Settings::THEMES, $instance['theme'] ?? '');

        return '';
    }

    private function text_field(string $field, string $label, string $value): void
    {
        printf(
            '<p><label for="%1$s">%2$s</label><input class="widefat" id="%1$s" name="%3$s" type="text" value="%4$s"></p>',
            esc_attr($this->get_field_id($field)),
            esc_html($label),
            esc_attr($this->get_field_name($field)),
            esc_attr($value)
        );
    }

    /**
     * @param array<string, string> $choices
     */
    private function select_field(string $field, string $label, array $choices, string $value): void
    {
        $options = '<option value="">' . esc_html__('Din setări', 'craiul-evenimente') . '</option>';
        foreach ($choices as $key => $text) {
            $options .= '<option value="' . esc_attr($key) . '"' . selected($value, $key, false) . '>' . esc_html($text) . '</option>';
        }

        printf(
            '<p><label for="%1$s">%2$s</label> <select id="%1$s" name="%3$s">%4$s</select></p>',
            esc_attr($this->get_field_id($field)),
            esc_html($label),
            esc_attr($this->get_field_name($field)),
            $options // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escapat mai sus.
        );
    }
}
