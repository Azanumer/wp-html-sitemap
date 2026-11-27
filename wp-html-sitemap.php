<?php
/**
 * Plugin Name:       WP HTML Sitemap
 * Plugin URI:        https://github.com/Azanumer/wp-html-sitemap
 * Description:       A human-readable HTML sitemap page — all pages and posts grouped by category — via the [html_sitemap] shortcode. Helps visitors find content and gives search engines a crawlable overview.
 * Version:           1.0.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Azanumer
 * Author URI:        https://github.com/Azanumer
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wp-html-sitemap
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'WHS_VERSION', '1.0.0' );
define( 'WHS_OPTION', 'whs_settings' );
define( 'WHS_TRANSIENT', 'whs_sitemap_html' );

/**
 * Default settings.
 *
 * @return array
 */
function whs_default_settings() {
    return array(
        'show_pages'        => 1,
        'show_posts'        => 1,
        'show_counts'       => 1,
        'exclude_pages'     => '', // Comma-separated page IDs.
        'exclude_categories' => '', // Comma-separated category IDs.
        'cache_hours'       => 12,
    );
}

/**
 * Get a setting value.
 *
 * @param string $key Setting key.
 * @return mixed
 */
function whs_get_setting( $key ) {
    $settings = get_option( WHS_OPTION, array() );
    $defaults = whs_default_settings();

    return isset( $settings[ $key ] ) ? $settings[ $key ] : $defaults[ $key ];
}

/**
 * Parse a comma-separated list of IDs into an array of positive integers.
 *
 * @param string $raw Raw setting value.
 * @return int[]
 */
function whs_parse_id_list( $raw ) {
    $ids = array();
    foreach ( explode( ',', (string) $raw ) as $part ) {
        $id = absint( trim( $part ) );
        if ( $id > 0 ) {
            $ids[] = $id;
        }
    }

    return array_unique( $ids );
}

/**
 * Build the sitemap HTML.
 *
 * Pages are listed hierarchically (wp_list_pages), posts are grouped under their
 * category headings with an optional post count. Output is escaped throughout and
 * cached in a transient; the cache is flushed whenever content changes.
 *
 * @return string
 */
function whs_build_sitemap() {
    $cached = get_transient( WHS_TRANSIENT );
    if ( false !== $cached ) {
        return $cached;
    }

    $html = '<div class="wp-html-sitemap">';

    // Pages.
    if ( whs_get_setting( 'show_pages' ) ) {
        $exclude_pages = whs_parse_id_list( whs_get_setting( 'exclude_pages' ) );
        $pages         = wp_list_pages(
            array(
                'title_li' => '',
                'echo'     => 0,
                'exclude'  => implode( ',', $exclude_pages ),
                'sort_column' => 'menu_order, post_title',
            )
        );

        if ( '' !== trim( $pages ) ) {
            $html .= '<h2>' . esc_html__( 'Pages', 'wp-html-sitemap' ) . '</h2>';
            $html .= '<ul class="whs-pages">' . $pages . '</ul>';
        }
    }

    // Posts grouped by category.
    if ( whs_get_setting( 'show_posts' ) ) {
        $exclude_cats = whs_parse_id_list( whs_get_setting( 'exclude_categories' ) );
        $categories   = get_categories(
            array(
                'hide_empty' => true,
                'exclude'    => $exclude_cats,
                'orderby'    => 'name',
                'order'      => 'ASC',
            )
        );

        if ( ! empty( $categories ) ) {
            $html .= '<h2>' . esc_html__( 'Posts by Category', 'wp-html-sitemap' ) . '</h2>';

            foreach ( $categories as $category ) {
                $posts = get_posts(
                    array(
                        'category'       => $category->term_id,
                        'posts_per_page' => -1,
                        'post_status'    => 'publish',
                        'orderby'        => 'title',
                        'order'          => 'ASC',
                    )
                );

                if ( empty( $posts ) ) {
                    continue;
                }

                $heading = esc_html( $category->name );
                if ( whs_get_setting( 'show_counts' ) ) {
                    $heading .= ' <span class="whs-count">(' . (int) count( $posts ) . ')</span>';
                }

                $html .= '<h3><a href="' . esc_url( get_category_link( $category->term_id ) ) . '">' . $heading . '</a></h3>';
                $html .= '<ul class="whs-posts">';
                foreach ( $posts as $post ) {
                    $html .= '<li><a href="' . esc_url( get_permalink( $post->ID ) ) . '">' . esc_html( get_the_title( $post->ID ) ) . '</a></li>';
                }
                $html .= '</ul>';
            }
        }
    }

    $html .= '</div>';

    $ttl = max( 1, (int) whs_get_setting( 'cache_hours' ) ) * HOUR_IN_SECONDS;
    set_transient( WHS_TRANSIENT, $html, $ttl );

    return $html;
}

/**
 * Shortcode: [html_sitemap].
 *
 * The shortcode takes no attributes — display is controlled from
 * Settings → HTML Sitemap. Minimal scoped CSS is printed once per page.
 *
 * @return string
 */
function whs_shortcode() {
    static $css_printed = false;

    $output = '';
    if ( ! $css_printed ) {
        $css_printed = true;
        $output     .= '<style>'
            . '.wp-html-sitemap ul{list-style:disc;margin:0 0 1.5em 1.25em}'
            . '.wp-html-sitemap li{margin:0 0 .3em}'
            . '.wp-html-sitemap h3{margin:1.2em 0 .4em}'
            . '.wp-html-sitemap .whs-count{color:#666;font-weight:400}'
            . '</style>';
    }

    return $output . whs_build_sitemap();
}
add_shortcode( 'html_sitemap', 'whs_shortcode' );

/**
 * Flush the cached sitemap whenever content changes.
 */
function whs_flush_cache() {
    delete_transient( WHS_TRANSIENT );
}
add_action( 'save_post', 'whs_flush_cache' );
add_action( 'delete_post', 'whs_flush_cache' );
add_action( 'created_category', 'whs_flush_cache' );
add_action( 'edited_category', 'whs_flush_cache' );
add_action( 'delete_category', 'whs_flush_cache' );
add_action( 'update_option_' . WHS_OPTION, 'whs_flush_cache' );

/**
 * Settings page: Settings → HTML Sitemap.
 */
function whs_settings_page() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'You do not have permission to access this page.', 'wp-html-sitemap' ) );
    }

    if ( isset( $_POST['whs_save'] ) ) {
        check_admin_referer( 'whs_save_settings' );

        $settings = array(
            'show_pages'         => isset( $_POST['show_pages'] ) ? 1 : 0,
            'show_posts'         => isset( $_POST['show_posts'] ) ? 1 : 0,
            'show_counts'        => isset( $_POST['show_counts'] ) ? 1 : 0,
            'exclude_pages'      => isset( $_POST['exclude_pages'] ) ? sanitize_text_field( wp_unslash( $_POST['exclude_pages'] ) ) : '',
            'exclude_categories' => isset( $_POST['exclude_categories'] ) ? sanitize_text_field( wp_unslash( $_POST['exclude_categories'] ) ) : '',
            'cache_hours'        => isset( $_POST['cache_hours'] ) ? max( 1, (int) $_POST['cache_hours'] ) : 12,
        );
        update_option( WHS_OPTION, $settings, false );
        whs_flush_cache();

        echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings saved.', 'wp-html-sitemap' ) . '</p></div>';
    }

    $settings = array_merge( whs_default_settings(), get_option( WHS_OPTION, array() ) );

    echo '<div class="wrap">';
    echo '<h1>' . esc_html__( 'HTML Sitemap', 'wp-html-sitemap' ) . '</h1>';
    echo '<p>' . esc_html__( 'Add the shortcode [html_sitemap] to any page to show a human-readable sitemap of your pages and posts grouped by category.', 'wp-html-sitemap' ) . '</p>';
    echo '<form method="post" action="">';
    wp_nonce_field( 'whs_save_settings' );
    echo '<table class="form-table"><tbody>';

    echo '<tr><th scope="row">' . esc_html__( 'Show pages', 'wp-html-sitemap' ) . '</th><td><label><input type="checkbox" name="show_pages" value="1"' . checked( $settings['show_pages'], 1, false ) . '> ' . esc_html__( 'List pages (hierarchical)', 'wp-html-sitemap' ) . '</label></td></tr>';
    echo '<tr><th scope="row">' . esc_html__( 'Show posts', 'wp-html-sitemap' ) . '</th><td><label><input type="checkbox" name="show_posts" value="1"' . checked( $settings['show_posts'], 1, false ) . '> ' . esc_html__( 'List posts grouped by category', 'wp-html-sitemap' ) . '</label></td></tr>';
    echo '<tr><th scope="row">' . esc_html__( 'Show post counts', 'wp-html-sitemap' ) . '</th><td><label><input type="checkbox" name="show_counts" value="1"' . checked( $settings['show_counts'], 1, false ) . '> ' . esc_html__( 'Show "(N)" next to each category', 'wp-html-sitemap' ) . '</label></td></tr>';
    echo '<tr><th scope="row"><label for="whs-exclude-pages">' . esc_html__( 'Exclude pages', 'wp-html-sitemap' ) . '</label></th><td><input type="text" id="whs-exclude-pages" name="exclude_pages" class="regular-text" value="' . esc_attr( $settings['exclude_pages'] ) . '"><p class="description">' . esc_html__( 'Comma-separated page IDs, e.g. 2, 15', 'wp-html-sitemap' ) . '</p></td></tr>';
    echo '<tr><th scope="row"><label for="whs-exclude-cats">' . esc_html__( 'Exclude categories', 'wp-html-sitemap' ) . '</label></th><td><input type="text" id="whs-exclude-cats" name="exclude_categories" class="regular-text" value="' . esc_attr( $settings['exclude_categories'] ) . '"><p class="description">' . esc_html__( 'Comma-separated category IDs, e.g. 4, 9', 'wp-html-sitemap' ) . '</p></td></tr>';
    echo '<tr><th scope="row"><label for="whs-cache-hours">' . esc_html__( 'Cache (hours)', 'wp-html-sitemap' ) . '</label></th><td><input type="number" id="whs-cache-hours" name="cache_hours" min="1" max="168" value="' . esc_attr( (int) $settings['cache_hours'] ) . '"><p class="description">' . esc_html__( 'The sitemap is cached for this long and rebuilt automatically when content changes.', 'wp-html-sitemap' ) . '</p></td></tr>';

    echo '</tbody></table>';
    submit_button( __( 'Save Settings', 'wp-html-sitemap' ), 'primary', 'whs_save' );
    echo '</form></div>';
}

/**
 * Register the settings page.
 */
function whs_register_menu() {
    add_options_page(
        __( 'HTML Sitemap', 'wp-html-sitemap' ),
        __( 'HTML Sitemap', 'wp-html-sitemap' ),
        'manage_options',
        'wp-html-sitemap',
        'whs_settings_page'
    );
}
add_action( 'admin_menu', 'whs_register_menu' );
