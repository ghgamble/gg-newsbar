<?php
/**
 * Plugin Name: GG Newsbar
 * Description: A scrolling news bar with custom post type items (text + link), color controls, speed, enable/disable toggle, and font size control.
 * Version: 1.0.1
 * Author: GG Dev
 * Text Domain: gg-newsbar
 */

if ( ! defined( 'ABSPATH' ) ) exit;

define( 'GG_NEWSBAR_VER', '1.0.1' );
define( 'GG_NEWSBAR_DIR', plugin_dir_path( __FILE__ ) );
define( 'GG_NEWSBAR_URL', plugin_dir_url( __FILE__ ) );

/**
 * Default options on activation
 */
register_activation_hook( __FILE__, function () {
    $defaults = [
        'enabled' => 1,
        'bg'      => '#0f1115',
        'fg'      => '#ffffff',
        'accent'  => '#2c944b',
        'sep'     => 'rgba(255,255,255,.35)',
        'size'    => '2rem',   // NEW: font size
        'speed'   => 80,       // px/sec
    ];
    $opt = get_option( 'gg_newsbar_options' );
    if ( ! is_array( $opt ) ) {
        add_option( 'gg_newsbar_options', $defaults );
    } else {
        update_option( 'gg_newsbar_options', wp_parse_args( $opt, $defaults ) );
    }
});

/**
 * Register Custom Post Type: newsbar_item
 */
add_action( 'init', function () {
    $labels = [
        'name'               => __( 'Newsbar Items', 'gg-newsbar' ),
        'singular_name'      => __( 'Newsbar Item', 'gg-newsbar' ),
        'menu_name'          => __( 'Newsbar', 'gg-newsbar' ),
        'add_new'            => __( 'Add New Item', 'gg-newsbar' ),
        'add_new_item'       => __( 'Add New Newsbar Item', 'gg-newsbar' ),
        'edit_item'          => __( 'Edit Newsbar Item', 'gg-newsbar' ),
        'new_item'           => __( 'New Newsbar Item', 'gg-newsbar' ),
        'view_item'          => __( 'View Newsbar Item', 'gg-newsbar' ),
        'search_items'       => __( 'Search Newsbar Items', 'gg-newsbar' ),
        'not_found'          => __( 'No items found', 'gg-newsbar' ),
        'not_found_in_trash' => __( 'No items found in Trash', 'gg-newsbar' ),
    ];

    register_post_type( 'newsbar_item', [
        'labels'        => $labels,
        'public'        => false,
        'show_ui'       => true,
        'show_in_menu'  => true,
        'menu_icon'     => 'dashicons-megaphone',
        'supports'      => [ 'title', 'page-attributes' ], // title used as admin label; order with menu_order
        'has_archive'   => false,
        'rewrite'       => false,
        'capability_type' => 'post',
    ] );
} );

/**
 * Register meta fields + meta box (Text, Link, New Tab)
 */
add_action( 'init', function () {
    register_post_meta( 'newsbar_item', '_gg_nb_text', [
        'type'              => 'string',
        'single'            => true,
        'sanitize_callback' => 'wp_kses_post',
        'show_in_rest'      => true,
        'auth_callback'     => '__return_true',
    ] );
    register_post_meta( 'newsbar_item', '_gg_nb_link', [
        'type'              => 'string',
        'single'            => true,
        'sanitize_callback' => 'esc_url_raw',
        'show_in_rest'      => true,
        'auth_callback'     => '__return_true',
    ] );
    register_post_meta( 'newsbar_item', '_gg_nb_newtab', [
        'type'              => 'boolean',
        'single'            => true,
        'sanitize_callback' => function( $v ){ return (bool) $v; },
        'show_in_rest'      => true,
        'auth_callback'     => '__return_true',
    ] );
} );

add_action( 'add_meta_boxes', function () {
    add_meta_box(
        'gg_newsbar_mb',
        __( 'Newsbar Item Fields', 'gg-newsbar' ),
        function ( $post ) {
            wp_nonce_field( 'gg_newsbar_mb', 'gg_newsbar_nonce' );
            $text   = get_post_meta( $post->ID, '_gg_nb_text', true );
            $link   = get_post_meta( $post->ID, '_gg_nb_link', true );
            $newtab = (bool) get_post_meta( $post->ID, '_gg_nb_newtab', true );
            ?>
            <p>
                <label for="gg_nb_text"><strong><?php esc_html_e( 'Text', 'gg-newsbar' ); ?></strong></label><br>
                <textarea id="gg_nb_text" name="gg_nb_text" rows="3" style="width:100%;"><?php echo esc_textarea( $text ); ?></textarea>
                <small><?php esc_html_e( 'Short text shown in the scrolling bar.', 'gg-newsbar' ); ?></small>
            </p>
            <p>
                <label for="gg_nb_link"><strong><?php esc_html_e( 'Link (internal or external)', 'gg-newsbar' ); ?></strong></label><br>
                <input type="url" id="gg_nb_link" name="gg_nb_link" value="<?php echo esc_attr( $link ); ?>" style="width:100%;" placeholder="https://example.com/your-page">
                <small><?php esc_html_e( 'Paste a URL. Internal or external links are supported.', 'gg-newsbar' ); ?></small>
            </p>
            <p>
                <label>
                    <input type="checkbox" name="gg_nb_newtab" value="1" <?php checked( $newtab ); ?>>
                    <?php esc_html_e( 'Open link in a new tab (target="_blank")', 'gg-newsbar' ); ?>
                </label>
            </p>
            <?php
        },
        'newsbar_item',
        'normal',
        'default'
    );
} );

add_action( 'save_post_newsbar_item', function ( $post_id ) {
    if ( ! isset( $_POST['gg_newsbar_nonce'] ) || ! wp_verify_nonce( $_POST['gg_newsbar_nonce'], 'gg_newsbar_mb' ) ) {
        return;
    }
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
    if ( ! current_user_can( 'edit_post', $post_id ) ) return;

    $text   = isset( $_POST['gg_nb_text'] )   ? wp_kses_post( wp_unslash( $_POST['gg_nb_text'] ) ) : '';
    $link   = isset( $_POST['gg_nb_link'] )   ? esc_url_raw( wp_unslash( $_POST['gg_nb_link'] ) ) : '';
    $newtab = isset( $_POST['gg_nb_newtab'] ) ? 1 : 0;

    update_post_meta( $post_id, '_gg_nb_text', $text );
    update_post_meta( $post_id, '_gg_nb_link', $link );
    update_post_meta( $post_id, '_gg_nb_newtab', $newtab );
} );

/**
 * Settings page (enable/disable + colors + speed + size)
 */
add_action( 'admin_menu', function () {
    add_options_page(
        __( 'GG Newsbar Settings', 'gg-newsbar' ),
        __( 'GG Newsbar', 'gg-newsbar' ),
        'manage_options',
        'gg-newsbar',
        'gg_newsbar_settings_page'
    );
} );

/** sanitize a CSS length like 16px, 1.5rem, 120%, 10vw, etc. */
function gg_newsbar_sanitize_size( $val ) {
    $val = trim( (string) $val );
    if ( $val === '' ) return '2rem';
    if ( preg_match( '/^\d+(\.\d+)?(px|rem|em|vw|vh|%)$/i', $val ) ) {
        return $val;
    }
    return '2rem';
}

add_action( 'admin_init', function () {
    register_setting( 'gg_newsbar_options_group', 'gg_newsbar_options', [
        'type'              => 'array',
        'sanitize_callback' => function ( $input ) {
            $out = [];
            $out['enabled'] = empty( $input['enabled'] ) ? 0 : 1;
            $out['bg']      = sanitize_text_field( $input['bg'] ?? '#0f1115' );
            $out['fg']      = sanitize_text_field( $input['fg'] ?? '#ffffff' );
            $out['accent']  = sanitize_text_field( $input['accent'] ?? '#2c944b' );
            $out['sep']     = sanitize_text_field( $input['sep'] ?? 'rgba(255,255,255,.35)' );
            $out['size']    = gg_newsbar_sanitize_size( $input['size'] ?? '2rem' );   // NEW
            $out['speed']   = (int) ( $input['speed'] ?? 80 );
            if ( $out['speed'] < 10 ) $out['speed'] = 10;
            if ( $out['speed'] > 400 ) $out['speed'] = 400;
            return $out;
        }
    ] );
} );

function gg_newsbar_settings_page() {
    if ( ! current_user_can( 'manage_options' ) ) return;
    $opt = wp_parse_args( get_option( 'gg_newsbar_options', [] ), [
        'enabled' => 1, 'bg' => '#0f1115', 'fg' => '#ffffff', 'accent' => '#2c944b',
        'sep' => 'rgba(255,255,255,.35)', 'size' => '2rem', 'speed' => 80,
    ] );
    ?>
    <div class="wrap">
        <h1><?php esc_html_e( 'GG Newsbar Settings', 'gg-newsbar' ); ?></h1>
        <form method="post" action="options.php">
            <?php settings_fields( 'gg_newsbar_options_group' ); ?>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><?php esc_html_e( 'Enable Newsbar', 'gg-newsbar' ); ?></th>
                    <td>
                        <label>
                            <input type="checkbox" name="gg_newsbar_options[enabled]" value="1" <?php checked( $opt['enabled'] ); ?>>
                            <?php esc_html_e( 'Show the newsbar on pages where the shortcode is used.', 'gg-newsbar' ); ?>
                        </label>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e( 'Background Color', 'gg-newsbar' ); ?></th>
                    <td><input type="text" name="gg_newsbar_options[bg]" value="<?php echo esc_attr( $opt['bg'] ); ?>" class="regular-text" placeholder="#0f1115"></td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e( 'Text Color', 'gg-newsbar' ); ?></th>
                    <td><input type="text" name="gg_newsbar_options[fg]" value="<?php echo esc_attr( $opt['fg'] ); ?>" class="regular-text" placeholder="#ffffff"></td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e( 'Accent Color', 'gg-newsbar' ); ?></th>
                    <td><input type="text" name="gg_newsbar_options[accent]" value="<?php echo esc_attr( $opt['accent'] ); ?>" class="regular-text" placeholder="#2c944b"></td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e( 'Separator Color (rgba or hex)', 'gg-newsbar' ); ?></th>
                    <td><input type="text" name="gg_newsbar_options[sep]" value="<?php echo esc_attr( $opt['sep'] ); ?>" class="regular-text" placeholder="rgba(255,255,255,.35)"></td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e( 'Font Size', 'gg-newsbar' ); ?></th>
                    <td>
                        <input type="text" name="gg_newsbar_options[size]" value="<?php echo esc_attr( $opt['size'] ); ?>" class="regular-text" placeholder="2rem">
                        <p class="description"><?php esc_html_e( 'Any CSS length: e.g., 18px, 1.25rem, 110%, 4vw. Default 2rem.', 'gg-newsbar' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e( 'Scroll Speed (px/sec)', 'gg-newsbar' ); ?></th>
                    <td><input type="number" name="gg_newsbar_options[speed]" value="<?php echo esc_attr( (int) $opt['speed'] ); ?>" min="10" max="400"></td>
                </tr>
            </table>
            <?php submit_button(); ?>
        </form>
        <p><strong>Shortcode:</strong> <code>[gg_newsbar]</code></p>
    </div>
    <?php
}

/**
 * Enqueue assets (frontend)
 */
function gg_newsbar_maybe_enqueue() {
    $opt = get_option( 'gg_newsbar_options', [] );
    if ( empty( $opt['enabled'] ) ) return;

    wp_enqueue_style( 'gg-newsbar', GG_NEWSBAR_URL . 'assets/css/newsbar.css', [], GG_NEWSBAR_VER );
    wp_enqueue_script( 'gg-newsbar', GG_NEWSBAR_URL . 'assets/js/newsbar.js', [], GG_NEWSBAR_VER, true );
}
add_action( 'wp_enqueue_scripts', 'gg_newsbar_maybe_enqueue' );

/**
 * Render the bar (server-side build, then JS animates)
 */
function gg_newsbar_render( $atts = [] ) {
    $opt = get_option( 'gg_newsbar_options', [] );
    if ( empty( $opt['enabled'] ) ) return '';

    $atts = shortcode_atts( [
        'limit' => 100,
    ], $atts, 'gg_newsbar' );

    $q = new WP_Query( [
        'post_type'      => 'newsbar_item',
        'posts_per_page' => (int) $atts['limit'],
        'orderby'        => [ 'menu_order' => 'ASC', 'date' => 'DESC' ],
        'no_found_rows'  => true,
        'post_status'    => 'publish',
    ] );

    // Inline CSS variables from settings (now includes --size)
    $bg     = esc_attr( $opt['bg'] ?? '#0f1115' );
    $fg     = esc_attr( $opt['fg'] ?? '#ffffff' );
    $accent = esc_attr( $opt['accent'] ?? '#2c944b' );
    $sep    = esc_attr( $opt['sep'] ?? 'rgba(255,255,255,.35)' );
    $size   = esc_attr( $opt['size'] ?? '2rem' );
    $speed  = (int) ( $opt['speed'] ?? 80 );

    ob_start(); ?>
    <div class="gg-newsbar"
         role="region"
         aria-label="<?php esc_attr_e('Newsbar', 'gg-newsbar'); ?>"
         data-speed="<?php echo $speed; ?>"
         style="--bg:<?php echo $bg; ?>;--fg:<?php echo $fg; ?>;--accent:<?php echo $accent; ?>;--sep:<?php echo $sep; ?>;--size:<?php echo $size; ?>;">
        <div class="gg-newsbar__inner">
            <div class="gg-newsbar__viewport" aria-live="polite">
                <ul class="gg-newsbar__track">
                    <?php if ( $q->have_posts() ) : ?>
                        <?php while ( $q->have_posts() ) : $q->the_post();
                            $text   = get_post_meta( get_the_ID(), '_gg_nb_text', true );
                            $link   = get_post_meta( get_the_ID(), '_gg_nb_link', true );
                            $newtab = (bool) get_post_meta( get_the_ID(), '_gg_nb_newtab', true );

                            $label  = $text !== '' ? $text : get_the_title();
                            $label  = wp_strip_all_tags( $label );
                            ?>
                            <li class="gg-newsbar__item">
                                <?php if ( $link ) : ?>
                                    <a href="<?php echo esc_url( $link ); ?>" <?php echo $newtab ? 'target="_blank" rel="noopener"' : ''; ?>>
                                        <?php echo esc_html( $label ); ?>
                                    </a>
                                <?php else : ?>
                                    <span><?php echo esc_html( $label ); ?></span>
                                <?php endif; ?>
                            </li>
                        <?php endwhile; wp_reset_postdata(); ?>
                    <?php else : ?>
                        <li class="gg-newsbar__item"><span><?php esc_html_e( 'No news items yet.', 'gg-newsbar' ); ?></span></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode( 'gg_newsbar', 'gg_newsbar_render' );
