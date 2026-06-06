<?php
/**
 * Plugin Name: Floating CTA Button
 * Description: A lightweight, responsive, and customizable floating CTA button for WordPress. Supports WhatsApp, Phone, Email, and custom URLs. Zero external dependencies — uses inline SVGs.
 * Version:     2.0.0
 * Author:      Md. Minaruzzaman Shovon
 * Author URI:  https://shovon.bd
 * License:     GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: floating-cta-button
 * Requires at least: 5.0
 * Requires PHP: 7.4
 * Tested up to: 7.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Floating_CTA_Button {

    private static $instance = null;
    private $option_name        = 'floating_cta_settings';
    private $settings_group     = 'floating_cta_settings_group';
    private $settings_page_hook = '';

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action( 'admin_init',            array( $this, 'register_settings' ) );
        add_action( 'admin_menu',            array( $this, 'add_settings_page' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
        add_action( 'wp_enqueue_scripts',    array( $this, 'enqueue_frontend_assets' ) );
        add_action( 'wp_footer',             array( $this, 'render_cta_button' ) );
        add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), array( $this, 'add_action_links' ) );
    }

    // ─────────────────────────────────────────────────────────────────
    // Settings
    // ─────────────────────────────────────────────────────────────────

    public function get_settings() {
        $defaults = array(
            'platform_type'     => 'whatsapp',
            'contact_value'     => '',
            'button_color'      => '#25d366',
            'position'          => 'bottom-right',
            'bottom_offset'     => 20,
            'side_offset'       => 20,
            'mobile_only'       => 0,
            'mobile_breakpoint' => 768,
            'button_label'      => '',
            'label_visible'     => 'always',
            'animation_style'   => 'pulse',
            'button_size'       => 60,
            'show_delay'        => 0,
            'excluded_pages'    => '',
        );
        return wp_parse_args( get_option( $this->option_name, array() ), $defaults );
    }

    public function register_settings() {
        register_setting(
            $this->settings_group,
            $this->option_name,
            array(
                'sanitize_callback' => array( $this, 'sanitize_settings' ),
                'default'           => array(),
            )
        );
    }

    public function sanitize_settings( $input ) {
        $s = array();

        $allowed_platforms  = array( 'whatsapp', 'phone', 'email', 'custom' );
        $s['platform_type'] = ( isset( $input['platform_type'] ) && in_array( $input['platform_type'], $allowed_platforms, true ) )
            ? $input['platform_type'] : 'whatsapp';

        $raw = isset( $input['contact_value'] ) ? trim( $input['contact_value'] ) : '';
        if ( 'email' === $s['platform_type'] ) {
            $s['contact_value'] = sanitize_email( $raw );
        } elseif ( 'custom' === $s['platform_type'] ) {
            $s['contact_value'] = esc_url_raw( $raw );
        } else {
            $s['contact_value'] = sanitize_text_field( $raw );
        }

        $s['button_label'] = isset( $input['button_label'] ) ? sanitize_text_field( $input['button_label'] ) : '';

        $s['button_color'] = ( isset( $input['button_color'] ) && sanitize_hex_color( $input['button_color'] ) )
            ? sanitize_hex_color( $input['button_color'] ) : '#25d366';

        $allowed_positions = array( 'bottom-right', 'bottom-left' );
        $s['position']     = ( isset( $input['position'] ) && in_array( $input['position'], $allowed_positions, true ) )
            ? $input['position'] : 'bottom-right';

        $s['bottom_offset'] = isset( $input['bottom_offset'] ) ? absint( $input['bottom_offset'] ) : 20;
        $s['side_offset']   = isset( $input['side_offset'] )   ? absint( $input['side_offset'] )   : 20;

        $s['button_size'] = isset( $input['button_size'] )
            ? max( 40, min( 90, absint( $input['button_size'] ) ) ) : 60;

        $s['show_delay'] = isset( $input['show_delay'] )
            ? max( 0, min( 30, absint( $input['show_delay'] ) ) ) : 0;

        $s['mobile_breakpoint'] = isset( $input['mobile_breakpoint'] )
            ? max( 320, min( 1920, absint( $input['mobile_breakpoint'] ) ) ) : 768;

        $allowed_animations    = array( 'none', 'pulse', 'wiggle', 'scale' );
        $s['animation_style']  = ( isset( $input['animation_style'] ) && in_array( $input['animation_style'], $allowed_animations, true ) )
            ? $input['animation_style'] : 'none';

        $s['mobile_only'] = isset( $input['mobile_only'] ) ? 1 : 0;

        $allowed_label_vis  = array( 'always', 'hover', 'hidden' );
        $s['label_visible'] = ( isset( $input['label_visible'] ) && in_array( $input['label_visible'], $allowed_label_vis, true ) )
            ? $input['label_visible'] : 'always';

        if ( isset( $input['excluded_pages'] ) && '' !== trim( $input['excluded_pages'] ) ) {
            $ids = array_filter( array_map( 'absint', explode( ',', $input['excluded_pages'] ) ) );
            $s['excluded_pages'] = implode( ',', $ids );
        } else {
            $s['excluded_pages'] = '';
        }

        return $s;
    }

    // ─────────────────────────────────────────────────────────────────
    // Admin
    // ─────────────────────────────────────────────────────────────────

    public function add_settings_page() {
        $this->settings_page_hook = add_options_page(
            __( 'Floating CTA Button', 'floating-cta-button' ),
            __( 'Floating CTA', 'floating-cta-button' ),
            'manage_options',
            'floating-cta-settings',
            array( $this, 'render_settings_page' )
        );
    }

    public function add_action_links( $links ) {
        $settings_link = '<a href="options-general.php?page=floating-cta-settings">' . __( 'Settings', 'floating-cta-button' ) . '</a>';
        array_unshift( $links, $settings_link );
        return $links;
    }

    public function enqueue_admin_assets( $hook_suffix ) {
        if ( $this->settings_page_hook !== $hook_suffix ) {
            return;
        }
        wp_enqueue_style( 'wp-color-picker' );
        wp_enqueue_style(
            'floating-cta-admin',
            plugins_url( 'assets/css/admin.css', __FILE__ ),
            array(),
            '2.0.0'
        );
        wp_enqueue_script(
            'floating-cta-admin',
            plugins_url( 'assets/js/admin.js', __FILE__ ),
            array( 'wp-color-picker', 'jquery' ),
            '2.0.0',
            true
        );
    }

    public function render_settings_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'floating-cta-button' ) );
        }

        $s   = $this->get_settings();
        $opt = esc_attr( $this->option_name );
        ?>
        <div class="wrap">
            <h1 style="display:flex;align-items:center;gap:12px;margin-bottom:4px;">
                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" style="display:inline-block;vertical-align:middle;flex-shrink:0;">
                    <circle cx="12" cy="12" r="12" fill="url(#cta-header-logo-grad)"/>
                    <path d="M12 5.5c-3.59 0-6.5 2.91-6.5 6.5c0 1.2.33 2.33.91 3.3L5.5 18.5l3.3-.91c.97.58 2.1.91 3.3.91c3.59 0 6.5-2.91 6.5-6.5s-2.91-6.5-6.5-6.5zm3.17 9.83c-.14.39-.82.72-1.12.74-.35.03-.8-.22-1.5-.52-1.1-.45-2.05-1.55-2.1-1.6-.05-.05-.45-.6-.45-1.1s.27-.75.37-.85c.1-.1.22-.12.33-.12.07 0 .14 0 .2.01.17 0 .25.01.36.27.14.33.47 1.14.51 1.22.04.08.04.18-.01.29-.05.11-.1.17-.18.27-.08.1-.16.17-.24.26-.08.08-.17.17-.07.34.1.17.42.69.89 1.11.61.54 1.11.71 1.27.78.16.07.26.05.35-.05.1-.1.4-.46.5-.61.1-.15.2-.13.34-.08.14.05.89.42 1.04.5.15.08.25.12.28.18.03.07.03.37-.1.76z" fill="white"/>
                    <defs>
                        <linearGradient id="cta-header-logo-grad" x1="0" y1="0" x2="24" y2="24" gradientUnits="userSpaceOnUse">
                            <stop stop-color="#25D366"/>
                            <stop offset="1" stop-color="#00E1D9"/>
                        </linearGradient>
                    </defs>
                </svg>
                <?php esc_html_e( 'Floating CTA Button', 'floating-cta-button' ); ?>
            </h1>
            <p style="color:#777;margin-top:0;margin-bottom:20px;"><?php esc_html_e( 'Configure your floating call-to-action button. All changes preview live on the right.', 'floating-cta-button' ); ?></p>

            <form method="post" action="options.php" id="fcta-settings-form">
                <?php settings_fields( $this->settings_group ); ?>

                <div id="floating-cta-wrap">

                    <!-- Settings Panel -->
                    <div id="floating-cta-settings-panel">

                        <nav class="fcta-tabs">
                            <button type="button" class="fcta-tab-btn is-active" data-tab="button">
                                <span class="dashicons dashicons-admin-customizer"></span>
                                <?php esc_html_e( 'Button', 'floating-cta-button' ); ?>
                            </button>
                            <button type="button" class="fcta-tab-btn" data-tab="layout">
                                <span class="dashicons dashicons-move"></span>
                                <?php esc_html_e( 'Position', 'floating-cta-button' ); ?>
                            </button>
                            <button type="button" class="fcta-tab-btn" data-tab="behavior">
                                <span class="dashicons dashicons-controls-play"></span>
                                <?php esc_html_e( 'Behavior', 'floating-cta-button' ); ?>
                            </button>
                            <button type="button" class="fcta-tab-btn" data-tab="visibility">
                                <span class="dashicons dashicons-visibility"></span>
                                <?php esc_html_e( 'Visibility', 'floating-cta-button' ); ?>
                            </button>
                        </nav>

                        <!-- Tab: Button -->
                        <div class="fcta-tab-panel is-active" id="fcta-tab-button">

                            <div class="fcta-field-row">
                                <div class="fcta-field-label">
                                    <?php esc_html_e( 'Platform', 'floating-cta-button' ); ?>
                                    <small><?php esc_html_e( 'Button action type', 'floating-cta-button' ); ?></small>
                                </div>
                                <div class="fcta-field-control">
                                    <select name="<?php echo $opt; ?>[platform_type]" id="fcta_platform_type" class="fcta-select">
                                        <?php
                                        foreach ( array(
                                            'whatsapp' => __( 'WhatsApp Chat', 'floating-cta-button' ),
                                            'phone'    => __( 'Phone Call', 'floating-cta-button' ),
                                            'email'    => __( 'Email', 'floating-cta-button' ),
                                            'custom'   => __( 'Custom URL', 'floating-cta-button' ),
                                        ) as $val => $label ) {
                                            printf(
                                                '<option value="%s" %s>%s</option>',
                                                esc_attr( $val ),
                                                selected( $s['platform_type'], $val, false ),
                                                esc_html( $label )
                                            );
                                        }
                                        ?>
                                    </select>
                                </div>
                            </div>

                            <div class="fcta-field-row">
                                <div class="fcta-field-label">
                                    <?php esc_html_e( 'Contact / URL', 'floating-cta-button' ); ?>
                                    <small><?php esc_html_e( 'Phone, email, or link', 'floating-cta-button' ); ?></small>
                                </div>
                                <div class="fcta-field-control">
                                    <input type="text" name="<?php echo $opt; ?>[contact_value]" id="fcta_contact_value" class="fcta-input" value="<?php echo esc_attr( $s['contact_value'] ); ?>" />
                                    <p class="description" id="fcta_contact_value_help">
                                        <?php
                                        $help = array(
                                            'whatsapp' => __( 'Enter your full phone number in international format (e.g. 15551234567). No plus signs, zeroes, or hyphens.', 'floating-cta-button' ),
                                            'phone'    => __( 'Enter the phone number to call (e.g. +15551234567 or 555-123-4567).', 'floating-cta-button' ),
                                            'email'    => __( 'Enter the recipient email address (e.g. support@example.com).', 'floating-cta-button' ),
                                            'custom'   => __( 'Enter the destination URL (e.g. https://example.com/contact).', 'floating-cta-button' ),
                                        );
                                        echo esc_html( $help[ $s['platform_type'] ] ?? '' );
                                        ?>
                                    </p>
                                </div>
                            </div>

                            <div class="fcta-field-row">
                                <div class="fcta-field-label">
                                    <?php esc_html_e( 'Button Label', 'floating-cta-button' ); ?>
                                    <small><?php esc_html_e( 'Optional text next to button', 'floating-cta-button' ); ?></small>
                                </div>
                                <div class="fcta-field-control">
                                    <input type="text" name="<?php echo $opt; ?>[button_label]" id="fcta_button_label" class="fcta-input" value="<?php echo esc_attr( $s['button_label'] ); ?>" placeholder="<?php esc_attr_e( 'e.g. Chat with us', 'floating-cta-button' ); ?>" />
                                </div>
                            </div>

                            <div class="fcta-field-row">
                                <div class="fcta-field-label">
                                    <?php esc_html_e( 'Label Visibility', 'floating-cta-button' ); ?>
                                    <small><?php esc_html_e( 'When to show the label', 'floating-cta-button' ); ?></small>
                                </div>
                                <div class="fcta-field-control">
                                    <div class="fcta-radio-group">
                                        <?php
                                        foreach ( array(
                                            'always' => __( 'Always', 'floating-cta-button' ),
                                            'hover'  => __( 'On Hover', 'floating-cta-button' ),
                                            'hidden' => __( 'Hidden', 'floating-cta-button' ),
                                        ) as $val => $label ) {
                                            printf(
                                                '<span class="fcta-radio-option"><input type="radio" name="%s[label_visible]" id="fcta_label_vis_%s" value="%s" %s><label for="fcta_label_vis_%s">%s</label></span>',
                                                $opt, esc_attr( $val ), esc_attr( $val ),
                                                checked( $s['label_visible'], $val, false ),
                                                esc_attr( $val ), esc_html( $label )
                                            );
                                        }
                                        ?>
                                    </div>
                                </div>
                            </div>

                            <div class="fcta-field-row">
                                <div class="fcta-field-label"><?php esc_html_e( 'Button Color', 'floating-cta-button' ); ?></div>
                                <div class="fcta-field-control">
                                    <input type="text" name="<?php echo $opt; ?>[button_color]" id="fcta_button_color" class="wp-color-picker-field fcta-input" value="<?php echo esc_attr( $s['button_color'] ); ?>" data-default-color="#25d366" />
                                </div>
                            </div>

                            <div class="fcta-field-row">
                                <div class="fcta-field-label">
                                    <?php esc_html_e( 'Button Size', 'floating-cta-button' ); ?>
                                    <small><?php esc_html_e( '40 – 90 px', 'floating-cta-button' ); ?></small>
                                </div>
                                <div class="fcta-field-control">
                                    <div class="fcta-range-wrap">
                                        <input type="range" name="<?php echo $opt; ?>[button_size]" id="fcta_button_size" class="fcta-range" min="40" max="90" value="<?php echo esc_attr( $s['button_size'] ); ?>" />
                                        <span class="fcta-range-value" id="fcta_button_size_val"><?php echo esc_html( $s['button_size'] ); ?>px</span>
                                    </div>
                                </div>
                            </div>

                        </div><!-- /tab-button -->

                        <!-- Tab: Position & Layout -->
                        <div class="fcta-tab-panel" id="fcta-tab-layout">

                            <div class="fcta-field-row">
                                <div class="fcta-field-label"><?php esc_html_e( 'Button Position', 'floating-cta-button' ); ?></div>
                                <div class="fcta-field-control">
                                    <div class="fcta-position-grid">
                                        <?php
                                        foreach ( array(
                                            'bottom-left'  => array( '↙', __( 'Bottom Left', 'floating-cta-button' ) ),
                                            'bottom-right' => array( '↘', __( 'Bottom Right', 'floating-cta-button' ) ),
                                        ) as $val => $data ) {
                                            printf(
                                                '<span class="fcta-position-option"><input type="radio" name="%s[position]" id="fcta_pos_%s" value="%s" %s><label for="fcta_pos_%s"><span class="pos-icon">%s</span>%s</label></span>',
                                                $opt, esc_attr( $val ), esc_attr( $val ),
                                                checked( $s['position'], $val, false ),
                                                esc_attr( $val ), esc_html( $data[0] ), esc_html( $data[1] )
                                            );
                                        }
                                        ?>
                                    </div>
                                </div>
                            </div>

                            <div class="fcta-field-row">
                                <div class="fcta-field-label">
                                    <?php esc_html_e( 'Bottom Offset', 'floating-cta-button' ); ?>
                                    <small><?php esc_html_e( 'Distance from bottom edge', 'floating-cta-button' ); ?></small>
                                </div>
                                <div class="fcta-field-control">
                                    <div class="fcta-offset-pair">
                                        <input type="number" name="<?php echo $opt; ?>[bottom_offset]" class="fcta-input fcta-input-sm" min="0" value="<?php echo esc_attr( $s['bottom_offset'] ); ?>" />
                                        <span>px</span>
                                    </div>
                                </div>
                            </div>

                            <div class="fcta-field-row">
                                <div class="fcta-field-label">
                                    <?php esc_html_e( 'Side Offset', 'floating-cta-button' ); ?>
                                    <small><?php esc_html_e( 'Distance from side edge', 'floating-cta-button' ); ?></small>
                                </div>
                                <div class="fcta-field-control">
                                    <div class="fcta-offset-pair">
                                        <input type="number" name="<?php echo $opt; ?>[side_offset]" class="fcta-input fcta-input-sm" min="0" value="<?php echo esc_attr( $s['side_offset'] ); ?>" />
                                        <span>px</span>
                                    </div>
                                </div>
                            </div>

                        </div><!-- /tab-layout -->

                        <!-- Tab: Behavior -->
                        <div class="fcta-tab-panel" id="fcta-tab-behavior">

                            <div class="fcta-field-row">
                                <div class="fcta-field-label"><?php esc_html_e( 'Animation Style', 'floating-cta-button' ); ?></div>
                                <div class="fcta-field-control">
                                    <select name="<?php echo $opt; ?>[animation_style]" id="fcta_animation_style" class="fcta-select">
                                        <?php
                                        foreach ( array(
                                            'none'   => __( 'No Animation (Static)', 'floating-cta-button' ),
                                            'pulse'  => __( 'Continuous Pulse', 'floating-cta-button' ),
                                            'wiggle' => __( 'Continuous Wiggle', 'floating-cta-button' ),
                                            'scale'  => __( 'Continuous Scale-up', 'floating-cta-button' ),
                                        ) as $val => $label ) {
                                            printf(
                                                '<option value="%s" %s>%s</option>',
                                                esc_attr( $val ),
                                                selected( $s['animation_style'], $val, false ),
                                                esc_html( $label )
                                            );
                                        }
                                        ?>
                                    </select>
                                </div>
                            </div>

                            <div class="fcta-field-row">
                                <div class="fcta-field-label">
                                    <?php esc_html_e( 'Appearance Delay', 'floating-cta-button' ); ?>
                                    <small><?php esc_html_e( 'Show button after X seconds', 'floating-cta-button' ); ?></small>
                                </div>
                                <div class="fcta-field-control">
                                    <div class="fcta-offset-pair">
                                        <input type="number" name="<?php echo $opt; ?>[show_delay]" class="fcta-input fcta-input-sm" min="0" max="30" value="<?php echo esc_attr( $s['show_delay'] ); ?>" />
                                        <span><?php esc_html_e( 'seconds (0 = instant)', 'floating-cta-button' ); ?></span>
                                    </div>
                                </div>
                            </div>

                        </div><!-- /tab-behavior -->

                        <!-- Tab: Visibility -->
                        <div class="fcta-tab-panel" id="fcta-tab-visibility">

                            <div class="fcta-field-row">
                                <div class="fcta-field-label">
                                    <?php esc_html_e( 'Mobile Only', 'floating-cta-button' ); ?>
                                    <small><?php esc_html_e( 'Hide on larger screens', 'floating-cta-button' ); ?></small>
                                </div>
                                <div class="fcta-field-control">
                                    <div class="fcta-toggle-wrap">
                                        <label class="fcta-toggle">
                                            <input type="checkbox" name="<?php echo $opt; ?>[mobile_only]" id="fcta_mobile_only" value="1" <?php checked( $s['mobile_only'], 1 ); ?> />
                                            <span class="fcta-toggle-slider"></span>
                                        </label>
                                        <span class="fcta-toggle-label"><?php esc_html_e( 'Show on mobile devices only', 'floating-cta-button' ); ?></span>
                                    </div>
                                </div>
                            </div>

                            <div class="fcta-field-row fcta-conditional-row <?php echo $s['mobile_only'] ? '' : 'fcta-hidden'; ?>" id="fcta-breakpoint-row">
                                <div class="fcta-field-label">
                                    <?php esc_html_e( 'Mobile Breakpoint', 'floating-cta-button' ); ?>
                                    <small><?php esc_html_e( 'Hide above this width', 'floating-cta-button' ); ?></small>
                                </div>
                                <div class="fcta-field-control">
                                    <div class="fcta-offset-pair">
                                        <input type="number" name="<?php echo $opt; ?>[mobile_breakpoint]" class="fcta-input fcta-input-sm" min="320" max="1920" value="<?php echo esc_attr( $s['mobile_breakpoint'] ); ?>" />
                                        <span>px</span>
                                    </div>
                                </div>
                            </div>

                            <div class="fcta-field-row">
                                <div class="fcta-field-label">
                                    <?php esc_html_e( 'Exclude Pages', 'floating-cta-button' ); ?>
                                    <small><?php esc_html_e( 'Hide button on specific pages', 'floating-cta-button' ); ?></small>
                                </div>
                                <div class="fcta-field-control">
                                    <input type="text" name="<?php echo $opt; ?>[excluded_pages]" class="fcta-input" value="<?php echo esc_attr( $s['excluded_pages'] ); ?>" placeholder="<?php esc_attr_e( 'e.g. 12, 45, 78', 'floating-cta-button' ); ?>" />
                                    <p class="description"><?php esc_html_e( 'Comma-separated page/post IDs where the button should NOT appear.', 'floating-cta-button' ); ?></p>
                                </div>
                            </div>

                        </div><!-- /tab-visibility -->

                        <div class="fcta-submit-row">
                            <?php submit_button( __( 'Save Settings', 'floating-cta-button' ), 'primary', 'submit', false ); ?>
                        </div>

                    </div><!-- /settings-panel -->

                    <!-- Live Preview Panel -->
                    <div id="floating-cta-preview-panel">
                        <div class="fcta-preview-card">
                            <div class="fcta-preview-card-head">
                                <span class="dashicons dashicons-desktop"></span>
                                <h3><?php esc_html_e( 'Live Preview', 'floating-cta-button' ); ?></h3>
                            </div>
                            <div class="fcta-browser-mockup">
                                <div class="fcta-browser-bar">
                                    <div class="fcta-browser-dots">
                                        <span></span><span></span><span></span>
                                    </div>
                                    <div class="fcta-browser-url">yoursite.com</div>
                                </div>
                                <div class="fcta-preview-viewport">
                                    <a id="fcta-preview-btn"
                                       class="pos-<?php echo esc_attr( $s['position'] ); ?><?php echo ( 'none' !== $s['animation_style'] ) ? ' anim-' . esc_attr( $s['animation_style'] ) : ''; ?><?php echo ( 'always' !== $s['label_visible'] ) ? ' label-' . esc_attr( $s['label_visible'] ) : ''; ?>"
                                       href="#" onclick="return false;">
                                        <?php if ( $s['button_label'] && 'hidden' !== $s['label_visible'] ) : ?>
                                            <span id="fcta-preview-label"><?php echo esc_html( $s['button_label'] ); ?></span>
                                        <?php else : ?>
                                            <span id="fcta-preview-label" style="display:none;"></span>
                                        <?php endif; ?>
                                        <div id="fcta-preview-circle" style="background-color:<?php echo esc_attr( $s['button_color'] ); ?>;">
                                            <svg id="fcta-preview-icon" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" style="fill:#fff;display:block;">
                                                <?php $this->render_platform_svg_path( $s['platform_type'] ); ?>
                                            </svg>
                                        </div>
                                    </a>
                                </div>
                            </div>
                            <p class="fcta-preview-note"><?php esc_html_e( 'Preview updates as you change settings above.', 'floating-cta-button' ); ?></p>
                        </div>
                    </div><!-- /preview-panel -->

                </div><!-- /floating-cta-wrap -->
            </form>
        </div>
        <?php
    }

    // ─────────────────────────────────────────────────────────────────
    // Frontend
    // ─────────────────────────────────────────────────────────────────

    public function enqueue_frontend_assets() {
        if ( is_admin() ) {
            return;
        }
        $s = $this->get_settings();
        if ( empty( $s['contact_value'] ) ) {
            return;
        }
        wp_enqueue_style(
            'floating-cta-frontend',
            plugins_url( 'assets/css/frontend.css', __FILE__ ),
            array(),
            '2.0.0'
        );
    }

    public function render_cta_button() {
        if ( is_admin() ) {
            return;
        }

        $s = $this->get_settings();
        if ( empty( $s['contact_value'] ) ) {
            return;
        }

        // Page exclusions
        if ( ! empty( $s['excluded_pages'] ) && is_singular() ) {
            $excluded = array_filter( array_map( 'absint', explode( ',', $s['excluded_pages'] ) ) );
            if ( in_array( get_the_ID(), $excluded, true ) ) {
                return;
            }
        }

        // Build link
        $link = '';
        switch ( $s['platform_type'] ) {
            case 'whatsapp':
                $link = 'https://wa.me/' . preg_replace( '/[^0-9]/', '', $s['contact_value'] );
                break;
            case 'phone':
                $link = 'tel:' . preg_replace( '/\s+/', '', $s['contact_value'] );
                break;
            case 'email':
                $link = 'mailto:' . sanitize_email( $s['contact_value'] );
                break;
            case 'custom':
                $link = esc_url( $s['contact_value'] );
                break;
        }

        if ( empty( $link ) ) {
            return;
        }

        // ARIA label
        $aria_defaults = array(
            'whatsapp' => __( 'Chat on WhatsApp', 'floating-cta-button' ),
            'phone'    => __( 'Call us', 'floating-cta-button' ),
            'email'    => __( 'Send us an email', 'floating-cta-button' ),
            'custom'   => __( 'Learn more', 'floating-cta-button' ),
        );
        $aria_label = ! empty( $s['button_label'] )
            ? $s['button_label']
            : ( $aria_defaults[ $s['platform_type'] ] ?? '' );

        // CSS variables
        $rgb     = $this->hex_to_rgb( $s['button_color'] );
        $rgba    = sprintf( 'rgba(%d, %d, %d, 0.45)', $rgb[0], $rgb[1], $rgb[2] );
        $delay   = absint( $s['show_delay'] );

        ?>
        <style type="text/css">
            :root {
                --cta-button-color: <?php echo esc_attr( $s['button_color'] ); ?>;
                --cta-pulse-shadow-color: <?php echo esc_attr( $rgba ); ?>;
                --cta-bottom-offset: <?php echo esc_attr( $s['bottom_offset'] ); ?>px;
                --cta-side-offset: <?php echo esc_attr( $s['side_offset'] ); ?>px;
                --cta-button-size: <?php echo esc_attr( $s['button_size'] ); ?>px;
            }
            <?php if ( $s['mobile_only'] ) : ?>
            @media (min-width: <?php echo esc_attr( $s['mobile_breakpoint'] ); ?>px) {
                .floating-cta-mobile-only { display: none !important; }
            }
            <?php endif; ?>
        </style>
        <?php

        // Class list
        $classes   = array( 'floating-cta-container', 'floating-cta-position-' . $s['position'] );
        if ( ! empty( $s['animation_style'] ) && 'none' !== $s['animation_style'] ) {
            $classes[] = 'floating-cta-animate-' . $s['animation_style'];
        }
        if ( $s['mobile_only'] ) {
            $classes[] = 'floating-cta-mobile-only';
        }
        if ( 'always' !== $s['label_visible'] ) {
            $classes[] = 'floating-cta-label-' . $s['label_visible'];
        }
        if ( $delay > 0 ) {
            $classes[] = 'floating-cta-delayed';
        }

        $classes_str = implode( ' ', array_map( 'sanitize_html_class', $classes ) );
        ?>
        <a href="<?php echo esc_url( $link ); ?>"
           class="<?php echo esc_attr( $classes_str ); ?>"
           target="_blank"
           rel="noopener noreferrer"
           id="floating-cta-button-link"
           aria-label="<?php echo esc_attr( $aria_label ); ?>">
            <?php if ( ! empty( $s['button_label'] ) ) : ?>
                <span class="floating-cta-label"><?php echo esc_html( $s['button_label'] ); ?></span>
            <?php endif; ?>
            <div class="floating-cta-button-circle">
                <?php $this->render_platform_svg( $s['platform_type'] ); ?>
            </div>
        </a>
        <?php
        if ( $delay > 0 ) :
            ?>
            <script>
            (function(){
                setTimeout(function(){
                    var el=document.getElementById('floating-cta-button-link');
                    if(el){el.classList.add('floating-cta-visible');}
                },<?php echo absint( $delay ) * 1000; ?>);
            })();
            </script>
            <?php
        endif;
    }

    // ─────────────────────────────────────────────────────────────────
    // Helpers
    // ─────────────────────────────────────────────────────────────────

    private function hex_to_rgb( $hex ) {
        $hex = str_replace( '#', '', $hex );
        if ( 3 === strlen( $hex ) ) {
            $r = hexdec( substr( $hex, 0, 1 ) . substr( $hex, 0, 1 ) );
            $g = hexdec( substr( $hex, 1, 1 ) . substr( $hex, 1, 1 ) );
            $b = hexdec( substr( $hex, 2, 1 ) . substr( $hex, 2, 1 ) );
        } else {
            $r = hexdec( substr( $hex, 0, 2 ) );
            $g = hexdec( substr( $hex, 2, 2 ) );
            $b = hexdec( substr( $hex, 4, 2 ) );
        }
        return array( $r, $g, $b );
    }

    /** Output the SVG path only (for use inside an existing <svg> tag in admin preview). */
    private function render_platform_svg_path( $platform ) {
        switch ( $platform ) {
            case 'whatsapp':
                echo '<path d="M12.012 2c-5.506 0-9.988 4.482-9.988 9.988 0 1.761.46 3.475 1.332 4.988L2 22l5.176-1.357c1.467.801 3.118 1.223 4.832 1.223 5.506 0 9.988-4.482 9.988-9.988C22 6.482 17.518 2 12.012 2zm6.757 14.186c-.277.781-1.611 1.432-2.222 1.5-1.121.123-2.617-.674-4.836-1.59-3.418-1.412-5.632-4.9-5.803-5.132-.171-.231-1.378-1.83-1.378-3.491 0-1.662.871-2.48 1.183-2.813.312-.333.684-.416.912-.416.228 0 .456.002.656.012.213.01.5.011.783.693.307.74.871 2.128.948 2.284.077.156.129.338.026.546-.103.208-.156.338-.307.513-.151.175-.317.391-.453.525-.152.149-.311.312-.132.618.179.306.8 1.303 1.714 2.118 1.177 1.05 2.167 1.374 2.474 1.528.307.153.487.129.668-.078.181-.208.784-.912.992-1.224.208-.312.416-.26.699-.156.284.104 1.802.85 2.11 1.004.308.154.513.23.587.356.074.126.074.728-.203 1.509z"/>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                break;
            case 'phone':
                echo '<path d="M20 15.5c-1.25 0-2.45-.2-3.57-.57a1.02 1.02 0 0 0-1.02.24l-2.2 2.2a15.04 15.04 0 0 1-6.59-6.59l2.2-2.2a1 1 0 0 0 .25-1.02C8.7 6.45 8.5 5.25 8.5 4c0-.55-.45-1-1-1H4c-.55 0-1 .45-1 1 0 9.39 7.61 17 17 17 .55 0 1-.45 1-1v-3.5c0-.55-.45-1-1-1z"/>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                break;
            case 'email':
                echo '<path d="M20 4H4c-1.1 0-1.99.9-1.99 2L2 18c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 4l-8 5-8-5V6l8 5 8-5v2z"/>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                break;
            default:
                echo '<path d="M3.9 12c0-1.71 1.39-3.1 3.1-3.1h4V7H7c-2.76 0-5 2.24-5 5s2.24 5 5 5h4v-1.9H7c-1.71 0-3.1-1.39-3.1-3.1zM8 13h8v-2H8v2zm9-6h-4v1.9h4c1.71 0 3.1 1.39 3.1 3.1s-1.39 3.1-3.1 3.1h-4V17h4c2.76 0 5-2.24 5-5s-2.24-5-5-5z"/>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                break;
        }
    }

    /** Output full <svg> element for frontend use. */
    private function render_platform_svg( $platform ) {
        ?>
        <svg class="floating-cta-icon" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
            <?php $this->render_platform_svg_path( $platform ); ?>
        </svg>
        <?php
    }
}

Floating_CTA_Button::get_instance();
