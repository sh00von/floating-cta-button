<?php
/**
 * Plugin Name: Floating CTA Button
 * Description: A lightweight, responsive, and customizable floating CTA button for WordPress with zero external asset dependencies (uses inline SVGs).
 * Version:     1.0.0
 * Author:      Antigravity Code Assistant
 * License:     GPLv2 or later
 * Text Domain: floating-cta-button
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Floating_CTA_Button {

    /**
     * Singleton instance.
     *
     * @var Floating_CTA_Button|null
     */
    private static $instance = null;

    /**
     * Settings option key.
     *
     * @var string
     */
    private $option_name = 'floating_cta_settings';

    /**
     * Settings group name.
     *
     * @var string
     */
    private $settings_group = 'floating_cta_settings_group';

    /**
     * Hook suffix for the settings page.
     *
     * @var string
     */
    private $settings_page_hook = '';

    /**
     * Get instance of the class.
     *
     * @return Floating_CTA_Button
     */
    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor.
     */
    private function __construct() {
        // Register backend settings
        add_action( 'admin_init', array( $this, 'register_settings' ) );

        // Build admin settings menu
        add_action( 'admin_menu', array( $this, 'add_settings_page' ) );

        // Enqueue admin assets (color picker and scripts)
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );

        // Enqueue frontend CSS conditionally
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_assets' ) );

        // Inject button into footer
        add_action( 'wp_footer', array( $this, 'render_cta_button' ) );
    }

    /**
     * Get plugin option values with defaults.
     *
     * @return array
     */
    public function get_settings() {
        $defaults = array(
            'platform_type'   => 'whatsapp',
            'contact_value'   => '',
            'button_color'    => '#25d366',
            'position'        => 'bottom-right',
            'bottom_offset'   => 20,
            'side_offset'     => 20,
            'mobile_only'     => 0,
            'button_label'    => '',
            'animation_style' => 'pulse',
        );

        $saved = get_option( $this->option_name, array() );
        return wp_parse_args( $saved, $defaults );
    }

    /**
     * Register plugin settings with the WordPress Settings API.
     */
    public function register_settings() {
        register_setting(
            $this->settings_group,
            $this->option_name,
            array(
                'sanitize_callback' => array( $this, 'sanitize_settings' ),
                'default'           => array(),
            )
        );

        add_settings_section(
            'floating_cta_main_section',
            __( 'Button Configurations', 'floating-cta-button' ),
            array( $this, 'render_section_description' ),
            'floating-cta-settings'
        );

        add_settings_field(
            'platform_type',
            __( 'Platform Type', 'floating-cta-button' ),
            array( $this, 'render_field_platform_type' ),
            'floating-cta-settings',
            'floating_cta_main_section'
        );

        add_settings_field(
            'contact_value',
            __( 'Contact Value / URL', 'floating-cta-button' ),
            array( $this, 'render_field_contact_value' ),
            'floating-cta-settings',
            'floating_cta_main_section'
        );

        add_settings_field(
            'button_label',
            __( 'Button Label (Optional)', 'floating-cta-button' ),
            array( $this, 'render_field_button_label' ),
            'floating-cta-settings',
            'floating_cta_main_section'
        );

        add_settings_field(
            'button_color',
            __( 'Button Background Color', 'floating-cta-button' ),
            array( $this, 'render_field_button_color' ),
            'floating-cta-settings',
            'floating_cta_main_section'
        );

        add_settings_field(
            'position',
            __( 'Button Position', 'floating-cta-button' ),
            array( $this, 'render_field_position' ),
            'floating-cta-settings',
            'floating_cta_main_section'
        );

        add_settings_field(
            'bottom_offset',
            __( 'Bottom Offset (px)', 'floating-cta-button' ),
            array( $this, 'render_field_bottom_offset' ),
            'floating-cta-settings',
            'floating_cta_main_section'
        );

        add_settings_field(
            'side_offset',
            __( 'Side Offset (px)', 'floating-cta-button' ),
            array( $this, 'render_field_side_offset' ),
            'floating-cta-settings',
            'floating_cta_main_section'
        );

        add_settings_field(
            'animation_style',
            __( 'Animation Style', 'floating-cta-button' ),
            array( $this, 'render_field_animation_style' ),
            'floating-cta-settings',
            'floating_cta_main_section'
        );

        add_settings_field(
            'mobile_only',
            __( 'Mobile Only', 'floating-cta-button' ),
            array( $this, 'render_field_mobile_only' ),
            'floating-cta-settings',
            'floating_cta_main_section'
        );
    }

    /**
     * Sanitization callback for settings.
     *
     * @param array $input
     * @return array
     */
    public function sanitize_settings( $input ) {
        $sanitized = array();

        // Platform Type
        $allowed_platforms = array( 'whatsapp', 'phone', 'email', 'custom' );
        $sanitized['platform_type'] = isset( $input['platform_type'] ) && in_array( $input['platform_type'], $allowed_platforms, true ) ? $input['platform_type'] : 'whatsapp';

        // Contact Value sanitization depending on platform type
        if ( isset( $input['contact_value'] ) ) {
            $raw_val = trim( $input['contact_value'] );
            if ( 'email' === $sanitized['platform_type'] ) {
                $sanitized['contact_value'] = sanitize_email( $raw_val );
            } elseif ( 'custom' === $sanitized['platform_type'] ) {
                $sanitized['contact_value'] = esc_url_raw( $raw_val );
            } else {
                $sanitized['contact_value'] = sanitize_text_field( $raw_val );
            }
        } else {
            $sanitized['contact_value'] = '';
        }

        // Button Label
        $sanitized['button_label'] = isset( $input['button_label'] ) ? sanitize_text_field( $input['button_label'] ) : '';

        // Button Color
        $sanitized['button_color'] = ( isset( $input['button_color'] ) && sanitize_hex_color( $input['button_color'] ) ) ? sanitize_hex_color( $input['button_color'] ) : '#25d366';

        // Position
        $allowed_positions = array( 'bottom-right', 'bottom-left' );
        $sanitized['position'] = isset( $input['position'] ) && in_array( $input['position'], $allowed_positions, true ) ? $input['position'] : 'bottom-right';

        // Offsets (must be positive integers)
        $sanitized['bottom_offset'] = isset( $input['bottom_offset'] ) ? absint( $input['bottom_offset'] ) : 20;
        $sanitized['side_offset']   = isset( $input['side_offset'] ) ? absint( $input['side_offset'] ) : 20;

        // Animation Style
        $allowed_animations = array( 'none', 'pulse', 'wiggle', 'scale' );
        $sanitized['animation_style'] = isset( $input['animation_style'] ) && in_array( $input['animation_style'], $allowed_animations, true ) ? $input['animation_style'] : 'none';

        // Mobile Only Checkbox
        $sanitized['mobile_only'] = isset( $input['mobile_only'] ) ? 1 : 0;

        return $sanitized;
    }

    /**
     * Render section description.
     */
    public function render_section_description() {
        echo '<p>' . esc_html__( 'Configure the behavior, look, and placement of your Floating CTA Button. All styling is hyper-optimized to ensure zero impact on page load times.', 'floating-cta-button' ) . '</p>';
    }

    /* --- Field Rendering Functions --- */

    public function render_field_platform_type() {
        $settings = $this->get_settings();
        $options = array(
            'whatsapp' => __( 'WhatsApp Chat', 'floating-cta-button' ),
            'phone'    => __( 'Phone Call', 'floating-cta-button' ),
            'email'    => __( 'Email Form', 'floating-cta-button' ),
            'custom'   => __( 'Custom URL Link', 'floating-cta-button' ),
        );

        echo '<select name="' . esc_attr( $this->option_name ) . '[platform_type]" id="floating_cta_platform_type">';
        foreach ( $options as $value => $label ) {
            $selected = selected( $settings['platform_type'], $value, false );
            echo '<option value="' . esc_attr( $value ) . '" ' . $selected . '>' . esc_html( $label ) . '</option>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        }
        echo '</select>';
    }

    public function render_field_contact_value() {
        $settings = $this->get_settings();
        echo '<input type="text" name="' . esc_attr( $this->option_name ) . '[contact_value]" value="' . esc_attr( $settings['contact_value'] ) . '" class="regular-text" id="floating_cta_contact_value" />';
        echo '<p class="description" id="floating_cta_contact_value_help">';
        switch ( $settings['platform_type'] ) {
            case 'whatsapp':
                echo esc_html__( 'Enter your full phone number in international format (e.g. 15551234567). Do not include plus signs (+), zeroes (00), or hyphens.', 'floating-cta-button' );
                break;
            case 'phone':
                echo esc_html__( 'Enter the phone number to call (e.g. +15551234567 or 555-123-4567).', 'floating-cta-button' );
                break;
            case 'email':
                echo esc_html__( 'Enter the recipient email address (e.g. support@example.com).', 'floating-cta-button' );
                break;
            case 'custom':
                echo esc_html__( 'Enter the destination URL (e.g. https://example.com/contact).', 'floating-cta-button' );
                break;
        }
        echo '</p>';

        // Script to dynamically adjust help text depending on selected platform
        ?>
        <script type="text/javascript">
            jQuery(document).ready(function($) {
                var platformSelect = $('#floating_cta_platform_type');
                var helpText = $('#floating_cta_contact_value_help');
                var helpStrings = {
                    whatsapp: '<?php echo esc_js( __( "Enter your full phone number in international format (e.g. 15551234567). Do not include plus signs (+), zeroes (00), or hyphens.", "floating-cta-button" ) ); ?>',
                    phone: '<?php echo esc_js( __( "Enter the phone number to call (e.g. +15551234567 or 555-123-4567).", "floating-cta-button" ) ); ?>',
                    email: '<?php echo esc_js( __( "Enter the recipient email address (e.g. support@example.com).", "floating-cta-button" ) ); ?>',
                    custom: '<?php echo esc_js( __( "Enter the destination URL (e.g. https://example.com/contact).", "floating-cta-button" ) ); ?>'
                };

                platformSelect.on('change', function() {
                    var val = $(this).val();
                    if (helpStrings[val]) {
                        helpText.text(helpStrings[val]);
                    }
                });
            });
        </script>
        <?php
    }

    public function render_field_button_label() {
        $settings = $this->get_settings();
        echo '<input type="text" name="' . esc_attr( $this->option_name ) . '[button_label]" value="' . esc_attr( $settings['button_label'] ) . '" class="regular-text" placeholder="' . esc_attr__( 'e.g. Chat with us', 'floating-cta-button' ) . '" />';
        echo '<p class="description">' . esc_html__( 'Optional text displayed alongside the button.', 'floating-cta-button' ) . '</p>';
    }

    public function render_field_button_color() {
        $settings = $this->get_settings();
        echo '<input type="text" name="' . esc_attr( $this->option_name ) . '[button_color]" value="' . esc_attr( $settings['button_color'] ) . '" class="wp-color-picker-field" data-default-color="#25d366" />';
    }

    public function render_field_position() {
        $settings = $this->get_settings();
        echo '<select name="' . esc_attr( $this->option_name ) . '[position]">';
        echo '<option value="bottom-right" ' . selected( $settings['position'], 'bottom-right', false ) . '>' . esc_html__( 'Bottom Right Corner', 'floating-cta-button' ) . '</option>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        echo '<option value="bottom-left" ' . selected( $settings['position'], 'bottom-left', false ) . '>' . esc_html__( 'Bottom Left Corner', 'floating-cta-button' ) . '</option>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        echo '</select>';
    }

    public function render_field_bottom_offset() {
        $settings = $this->get_settings();
        echo '<input type="number" name="' . esc_attr( $this->option_name ) . '[bottom_offset]" value="' . esc_attr( $settings['bottom_offset'] ) . '" class="small-text" min="0" /> px';
    }

    public function render_field_side_offset() {
        $settings = $this->get_settings();
        echo '<input type="number" name="' . esc_attr( $this->option_name ) . '[side_offset]" value="' . esc_attr( $settings['side_offset'] ) . '" class="small-text" min="0" /> px';
    }

    public function render_field_animation_style() {
        $settings = $this->get_settings();
        $animations = array(
            'none'   => __( 'No Animation (Static)', 'floating-cta-button' ),
            'pulse'  => __( 'Continuous Pulse', 'floating-cta-button' ),
            'wiggle' => __( 'Continuous Wiggle', 'floating-cta-button' ),
            'scale'  => __( 'Continuous Scale-up', 'floating-cta-button' ),
        );

        echo '<select name="' . esc_attr( $this->option_name ) . '[animation_style]">';
        foreach ( $animations as $value => $label ) {
            $selected = selected( $settings['animation_style'], $value, false );
            echo '<option value="' . esc_attr( $value ) . '" ' . $selected . '>' . esc_html( $label ) . '</option>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        }
        echo '</select>';
    }

    public function render_field_mobile_only() {
        $settings = $this->get_settings();
        $checked = checked( $settings['mobile_only'], 1, false );
        echo '<label><input type="checkbox" name="' . esc_attr( $this->option_name ) . '[mobile_only]" value="1" ' . $checked . ' /> ' . esc_html__( 'Show button on mobile devices only (hides on desktop).', 'floating-cta-button' ) . '</label>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    }

    /**
     * Add the settings page under standard Settings submenu.
     */
    public function add_settings_page() {
        $this->settings_page_hook = add_options_page(
            __( 'Floating CTA Button Settings', 'floating-cta-button' ),
            __( 'Floating CTA', 'floating-cta-button' ),
            'manage_options',
            'floating-cta-settings',
            array( $this, 'render_settings_page' )
        );
    }

    /**
     * Render the admin Settings Page.
     */
    public function render_settings_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'floating-cta-button' ) );
        }
        ?>
        <div class="wrap">
            <h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
            <hr />
            <form method="post" action="options.php">
                <?php
                settings_fields( $this->settings_group );
                do_settings_sections( 'floating-cta-settings' );
                submit_button();
                ?>
            </form>
        </div>
        <?php
    }

    /**
     * Enqueue native wp-color-picker script and CSS, along with plugin admin script.
     * Only loaded on our specific settings page.
     *
     * @param string $hook_suffix
     */
    public function enqueue_admin_assets( $hook_suffix ) {
        if ( $this->settings_page_hook !== $hook_suffix ) {
            return;
        }

        // Enqueue native color picker style & scripts
        wp_enqueue_style( 'wp-color-picker' );
        wp_enqueue_script(
            'floating-cta-admin',
            plugins_url( 'assets/js/admin.js', __FILE__ ),
            array( 'wp-color-picker', 'jquery' ),
            '1.0.0',
            true
        );
    }

    /**
     * Enqueue the frontend stylesheet conditionally (only if CTA button has configured content).
     */
    public function enqueue_frontend_assets() {
        if ( is_admin() ) {
            return;
        }

        $settings = $this->get_settings();
        if ( empty( $settings['contact_value'] ) ) {
            return;
        }

        wp_enqueue_style(
            'floating-cta-frontend',
            plugins_url( 'assets/css/frontend.css', __FILE__ ),
            array(),
            '1.0.0'
        );
    }

    /**
     * Convert HEX color string to RGB array.
     *
     * @param string $hex
     * @return array
     */
    private function hex_to_rgb( $hex ) {
        $hex = str_replace( '#', '', $hex );
        if ( strlen( $hex ) === 3 ) {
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

    /**
     * Output floating button HTML in wp_footer.
     */
    public function render_cta_button() {
        if ( is_admin() ) {
            return;
        }

        $settings = $this->get_settings();
        if ( empty( $settings['contact_value'] ) ) {
            return;
        }

        // Generate target link action
        $link = '';
        switch ( $settings['platform_type'] ) {
            case 'whatsapp':
                $clean_phone = preg_replace( '/[^0-9]/', '', $settings['contact_value'] );
                $link        = 'https://wa.me/' . $clean_phone;
                break;
            case 'phone':
                $clean_phone = preg_replace( '/\s+/', '', $settings['contact_value'] );
                $link        = 'tel:' . $clean_phone;
                break;
            case 'email':
                $link = 'mailto:' . sanitize_email( $settings['contact_value'] );
                break;
            case 'custom':
                $link = esc_url( $settings['contact_value'] );
                break;
        }

        if ( empty( $link ) ) {
            return;
        }

        // Resolve RGB values for custom pulse animation opacity
        $rgb_arr = $this->hex_to_rgb( $settings['button_color'] );
        $rgba_str = sprintf( 'rgba(%d, %d, %d, 0.45)', $rgb_arr[0], $rgb_arr[1], $rgb_arr[2] );

        // Dynamic inline styles using custom CSS variables
        ?>
        <style type="text/css">
            :root {
                --cta-button-color: <?php echo esc_attr( $settings['button_color'] ); ?>;
                --cta-pulse-shadow-color: <?php echo esc_attr( $rgba_str ); ?>;
                --cta-bottom-offset: <?php echo esc_attr( $settings['bottom_offset'] ); ?>px;
                --cta-side-offset: <?php echo esc_attr( $settings['side_offset'] ); ?>px;
            }
        </style>
        <?php

        // Class list builder
        $container_classes = array( 'floating-cta-container' );
        $container_classes[] = 'floating-cta-position-' . $settings['position'];

        if ( ! empty( $settings['animation_style'] ) && 'none' !== $settings['animation_style'] ) {
            $container_classes[] = 'floating-cta-animate-' . $settings['animation_style'];
        }

        if ( $settings['mobile_only'] ) {
            $container_classes[] = 'floating-cta-mobile-only';
        }

        $classes_str = implode( ' ', array_map( 'sanitize_html_class', $container_classes ) );

        // Output CTA container
        ?>
        <a href="<?php echo esc_url( $link ); ?>" class="<?php echo esc_attr( $classes_str ); ?>" target="_blank" rel="noopener noreferrer" id="floating-cta-button-link">
            <?php if ( ! empty( $settings['button_label'] ) ) : ?>
                <span class="floating-cta-label"><?php echo esc_html( $settings['button_label'] ); ?></span>
            <?php endif; ?>
            <div class="floating-cta-button-circle">
                <?php $this->render_platform_svg( $settings['platform_type'] ); ?>
            </div>
        </a>
        <?php
    }

    /**
     * Output appropriate inline SVG.
     *
     * @param string $platform
     */
    private function render_platform_svg( $platform ) {
        switch ( $platform ) {
            case 'whatsapp':
                ?>
                <svg class="floating-cta-icon" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <path d="M12.012 2c-5.506 0-9.988 4.482-9.988 9.988 0 1.761.46 3.475 1.332 4.988L2 22l5.176-1.357c1.467.801 3.118 1.223 4.832 1.223 5.506 0 9.988-4.482 9.988-9.988C22 6.482 17.518 2 12.012 2zm6.757 14.186c-.277.781-1.611 1.432-2.222 1.5-1.121.123-2.617-.674-4.836-1.59-3.418-1.412-5.632-4.9-5.803-5.132-.171-.231-1.378-1.83-1.378-3.491 0-1.662.871-2.48 1.183-2.813.312-.333.684-.416.912-.416.228 0 .456.002.656.012.213.01.5.011.783.693.307.74.871 2.128.948 2.284.077.156.129.338.026.546-.103.208-.156.338-.307.513-.151.175-.317.391-.453.525-.152.149-.311.312-.132.618.179.306.8 1.303 1.714 2.118 1.177 1.05 2.167 1.374 2.474 1.528.307.153.487.129.668-.078.181-.208.784-.912.992-1.224.208-.312.416-.26.699-.156.284.104 1.802.85 2.11 1.004.308.154.513.23.587.356.074.126.074.728-.203 1.509z"/>
                </svg>
                <?php
                break;
            case 'phone':
                ?>
                <svg class="floating-cta-icon" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <path d="M20 15.5c-1.25 0-2.45-.2-3.57-.57a1.02 1.02 0 0 0-1.02.24l-2.2 2.2a15.04 15.04 0 0 1-6.59-6.59l2.2-2.2a1 1 0 0 0 .25-1.02C8.7 6.45 8.5 5.25 8.5 4c0-.55-.45-1-1-1H4c-.55 0-1 .45-1 1 0 9.39 7.61 17 17 17 .55 0 1-.45 1-1v-3.5c0-.55-.45-1-1-1z"/>
                </svg>
                <?php
                break;
            case 'email':
                ?>
                <svg class="floating-cta-icon" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <path d="M20 4H4c-1.1 0-1.99.9-1.99 2L2 18c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 4l-8 5-8-5V6l8 5 8-5v2z"/>
                </svg>
                <?php
                break;
            case 'custom':
                ?>
                <svg class="floating-cta-icon" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <path d="M3.9 12c0-1.71 1.39-3.1 3.1-3.1h4V7H7c-2.76 0-5 2.24-5 5s2.24 5 5 5h4v-1.9H7c-1.71 0-3.1-1.39-3.1-3.1zM8 13h8v-2H8v2zm9-6h-4v1.9h4c1.71 0 3.1 1.39 3.1 3.1s-1.39 3.1-3.1 3.1h-4V17h4c2.76 0 5-2.24 5-5s-2.24-5-5-5z"/>
                </svg>
                <?php
                break;
        }
    }
}

// Initialize the plugin
Floating_CTA_Button::get_instance();
