<?php
// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
/*
Plugin Name: CubeLaunch
Description: Displays rotatable shapes with customisable faces for shortcode or block editor insertion, or a separate Coming Soon override.
Version: 1.0.1
Author: DigiBrief
Text Domain: cubelaunch
License: GPLv2 or later 
License URI: https://www.gnu.org/licenses/gpl-2.0.html 
Requires at least: 5.8 
Requires PHP: 7.4
Domain Path: /languages
*/

// Admin Scripts: cubelaunch-admin.js is included when in the admin area for managing image uploads.


// --- Require Constants ---
require_once __DIR__ . '/constants.php';

// --- Define Plugin Main File Constant ---
if ( ! defined( 'CUBELAUNCH_MAIN_FILE' ) ) {
    define( 'CUBELAUNCH_MAIN_FILE', __FILE__ ); 
}


// --- Define Core Version Constant ---
if ( ! defined( 'CUBELAUNCH_CORE_VERSION' ) ) {
    define( 'CUBELAUNCH_CORE_VERSION', '1.0.1' );
}

// --- Show ‘Launching with CubeLaunch’ credit link ---
function cubelaunch_activate() {
    if ( false === get_option( 'cubelaunch_settings', false ) ) {
        add_option( 'cubelaunch_settings', [
            'show_credit_link'     => 0,   // if 1 link visible, no-follow (corrected to 0 default off - guideline 10)
            'credit_link_opted_in' => 0 
        ] );
    }
}
register_activation_hook( CUBELAUNCH_MAIN_FILE, 'cubelaunch_activate' );

// For placeholder to show in elementor editor where check customizer/widgets later
function cubelaunch_is_elementor_edit_mode() : bool {
    return defined( 'ELEMENTOR_VERSION' )
        && class_exists( '\Elementor\Plugin' )
        && \Elementor\Plugin::$instance->editor->is_edit_mode();
}

/**
 * Checks if the genuine CubeLaunch Pro add-on is active and loaded by
 * verifying the existence and return value of a unique marker function.
 * Uses constants defined in constants.php for the marker name and value.
 *
 * IMPORTANT: Only call this function *after* the 'plugins_loaded' hook has fired.
 *
 * @return bool True if Pro is active and verified, false otherwise.
 */
function cubelaunch_is_pro() : bool {
    // Ensure is_plugin_active() is available (needed on frontend checks)
    if ( ! function_exists( 'is_plugin_active' ) ) {
        // Including this multiple times is safe due to include_once
        include_once ABSPATH . 'wp-admin/includes/plugin.php';
    }

    // 1) Check if the Pro plugin file is active.
    $plugin_is_active = is_plugin_active( 'cubelaunch-pro/cubelaunch-pro.php' );

    // 2) Verify the Pro marker function exists.
    $marker_exists = function_exists( CUBELAUNCH_PRO_MARKER_FN );

    // 3) Validate the marker function's return value against the expected checksum.
    // Use call_user_func() to call the function by the name stored in the constant.
    $marker_valid = $marker_exists && ( call_user_func( CUBELAUNCH_PRO_MARKER_FN ) === CUBELAUNCH_PRO_MARKER_VAL );

    // Pro is considered active ONLY if all checks pass
    return $plugin_is_active && $marker_valid;
}

/**
 * Enqueues scripts and styles for CubeLaunch Coming Soon page OR when the shortcode/block is present.
 */
function cubelaunch_enqueue_scripts() {
    global $post;

    $load_scripts = false;
    $options = get_option('cubelaunch_settings');
    if ( ! is_array( $options ) ) {
        $options = [];
    }

        $pagenow   = isset( $GLOBALS['pagenow'] ) ? $GLOBALS['pagenow'] : '';
        $not_login = ( $pagenow !== 'wp-login.php' && $pagenow !== 'wp-register.php' );

    $is_coming_soon_active = ! empty( $options['enable_coming_soon'] )
        && ! is_user_logged_in()
        && ! is_admin()
        && $not_login; 

    if ( $is_coming_soon_active ) {
        $load_scripts = true;
        // Coming soon config used below for localization and CSS
    }

    if ( ! $load_scripts && is_singular() && isset( $post->post_content ) ) {
        if ( has_shortcode( $post->post_content, 'cubelaunch_shape' )
            || has_block( 'cubelaunch/shape', $post->ID ) ) {
            $load_scripts = true;
        }
    }

    if ( $load_scripts ) {
        cubelaunch_do_enqueue_scripts(); 

        // Coming Soon page specific data
        if ( $is_coming_soon_active ) {
            $coming_soon_config = cubelaunch_get_shape_configuration( 0 );
            if ( $coming_soon_config ) {
                $js_data_for_coming_soon = [
                    'canvasId'       => 'cubelaunch-instance-coming-soon-canvas',
                    'config'         => $coming_soon_config,
                    'configOverride' => [],
                    'context'        => 'coming_soon',
                ];
                wp_localize_script(
                    'cubelaunch-webgl',
                    'cubelaunchData',
                    $js_data_for_coming_soon
                );
            }
        }

        // --- Inline styles for Coming Soon page only ---
        if ( $is_coming_soon_active && isset( $coming_soon_config ) ) {
            $coming_soon_bg = isset( $coming_soon_config['backgroundColor'] )
                ? $coming_soon_config['backgroundColor']
                : '#000000';
            $text_color     = isset( $options['text_color'] )
                ? sanitize_hex_color( $options['text_color'] )
                : '#FFFFFF';

            // Reset root scrollbars and set page overlay colors
            $custom_css = "
                /* Coming Soon Specific Styles */
                html, body.cubelaunch-coming-soon-active {
                    margin: 0;
                    padding: 0;
                    width: 100%;
                    min-height: 100%;
                    overflow-x: hidden;
                    background-color: {$coming_soon_bg} !important;
                }
                #cubelaunch-coming-soon-overlay { background-color: {$coming_soon_bg}; }
                .cubelaunch-title h1, .cubelaunch-about .cubelaunch-text, .cubelaunch-thankyou { color: {$text_color}; }
            ";
            wp_add_inline_style( 'cubelaunch-style', $custom_css );
        }

        // --- Optional: Patch for non-Coming Soon pages to avoid double scrollbar ---
        // You can enqueue this only if you ever see a phantom scrollbar after the root rule is removed from main CSS
        /*
        if ( ! $is_coming_soon_active ) {
            $no_scrollbar_css = 'body:not(.cubelaunch-coming-soon-active){ overflow-y: visible !important; }';
            wp_add_inline_style( 'cubelaunch-style', $no_scrollbar_css );
        }
        */
    }
}
add_action( 'wp_enqueue_scripts', 'cubelaunch_enqueue_scripts' );


/**
 * Enqueue CubeLaunch frontend assets (scripts, styles, localizations).
 * Runs at most once per request.
 */
function cubelaunch_do_enqueue_scripts() {
    static $done = false;
    if ( $done ) {
        return;
    }
    $done = true;

    /* -------------------------
     *  JS: libs + main WebGL
     * ------------------------- */

    // GL Matrix
    wp_enqueue_script(
        'gl-matrix',
        plugins_url( '/vendor/js/gl-matrix-min.js', __FILE__ ),
        [],
        '2.8.1',
        true // footer
    );

    // Main WebGL
    wp_enqueue_script(
        'cubelaunch-webgl',
        plugins_url( '/js/cubelaunch-webgl.js', __FILE__ ),
        [ 'gl-matrix' ],
        CUBELAUNCH_CORE_VERSION,
        true // footer
    );
    wp_script_add_data( 'cubelaunch-webgl', 'type', 'module' );
    wp_script_add_data( 'cubelaunch-webgl', 'defer', true );


    /* -----------------------------------------
     *  Shared data for other front-end scripts
     * ----------------------------------------- */
    $frontend_shared_data = [
        'isProActive'       => false,
        'defaultTextureUrl' => esc_url( plugins_url( 'cubetexture.png', CUBELAUNCH_MAIN_FILE ) ),
        'i18n'              => [
            'webglShaderError'  => esc_html__( 'An error occurred compiling the [SHADER_TYPE] shader: [ERROR_INFO]', 'cubelaunch' ),
            'webglInitError'    => esc_html__( 'Unable to initialize WebGL. Your browser or machine may not support it. Error: [ERROR_MESSAGE]', 'cubelaunch' ),
            'webglNotSupported' => esc_html__( 'WebGL is not supported or is disabled in your browser.', 'cubelaunch' ),
        ],
    ];

    // Allow Pro/others to extend this shared payload
    $frontend_shared_data = apply_filters( 'cubelaunch_frontend_shared_data', $frontend_shared_data );

    wp_localize_script(
        'cubelaunch-webgl',
        'CubeLaunchGlobalData',
        $frontend_shared_data
    );
}

// Always enqueue the base stylesheet on the front‑end.
add_action( 'wp_enqueue_scripts', function () {
    if ( is_admin() ) return;

    wp_enqueue_style(
        'cubelaunch-style',
        plugins_url( '/css/cubelaunch-coming-soon.css', __FILE__ ),
        [],
        CUBELAUNCH_CORE_VERSION
    );
}, 5);

// Always enqueue the tiny helper that adds top/bottom rails.
add_action( 'wp_enqueue_scripts', function () {
    if ( is_admin() ) return;

    wp_enqueue_script(
        'cubelaunch-mobile-rails',
        plugins_url( '/js/cubelaunch-mobile-rails.js', __FILE__ ),
        [],
        CUBELAUNCH_CORE_VERSION,
        true
    );
    wp_script_add_data( 'cubelaunch-mobile-rails', 'defer', true );

    $mobile_js_defaults = [
        'breakpoint'      => 600,
        'enableXRails'    => true,
        'enableYRails'    => true,
        'scope'           => 'body:not(.cubelaunch-coming-soon-active)',
        'wrapperSel'      => '.cubelaunch-embedded-shape, .wp-block-cubelaunch-shape',
        'canvasSel'       => 'canvas[id^="cubelaunch-instance-"]',
        'vars'            => [
            'railWidth'  => '--cl-rail-width',
            'railHeight' => '--cl-rail-height',
        ],
    ];
    $opts = apply_filters( 'cubelaunch_mobile_js', $mobile_js_defaults );

    wp_localize_script( 'cubelaunch-mobile-rails', 'CubeLaunchMobileRails', $opts );
}, 15);




// Enqueue admin scripts AND styles (CORE VERSION)
function cubelaunch_enqueue_admin_scripts($hook) {
    $screen = get_current_screen();

    $is_cubelaunch_cpt_screen = ($screen && $screen->post_type === 'cubelaunch_shape' && ($hook === 'post.php' || $hook === 'post-new.php'));
    $is_coming_soon_page = ($hook === 'cubelaunch_page_cubelaunch-coming-soon');
    $is_pro_settings_page = ($hook === 'cubelaunch_page_cubelaunch-settings');

    // If we are not on any of our relevant pages, bail out.
    if ( ! $is_cubelaunch_cpt_screen && ! $is_coming_soon_page && ! $is_pro_settings_page ) {
        return;
    }

    wp_enqueue_media();
    wp_enqueue_script('wp-color-picker');
    wp_enqueue_style('wp-color-picker');

    wp_enqueue_script('cropper-js', plugins_url('/vendor/js/cropper.min.js', __FILE__), ['jquery'], '1.5.12', true);
    wp_enqueue_style('cropper-css', plugins_url('/vendor/css/cropper.min.css', __FILE__), [], '1.5.12');

    wp_enqueue_script(
        'cubelaunch-admin',
        plugins_url('/js/cubelaunch-admin.js', __FILE__),
        ['jquery', 'wp-color-picker', 'cropper-js'],
        CUBELAUNCH_CORE_VERSION,
        true
    );
    wp_enqueue_style(
        'cubelaunch-admin-css',
        plugins_url('/css/cubelaunch-admin.css', __FILE__),
        [],
        CUBELAUNCH_CORE_VERSION
    );

    $global_options = get_option('cubelaunch_settings');
    $stock_api_key_set = !empty($global_options['stockdata_api_key']);
    $coingecko_api_key_set = !empty($global_options['coingecko_api_key']);

    $admin_data = [
        'ajaxUrl' => admin_url('admin-ajax.php'),
        'nonce'   => wp_create_nonce('cubelaunch_admin_nonce'),
        'context' => $is_coming_soon_page ? 'settings_page' : ($is_cubelaunch_cpt_screen ? 'cpt_editor' : 'unknown'), 
        'stockDataApiKeySet' => $stock_api_key_set,
        'coinGeckoApiKeySet' => $coingecko_api_key_set
    ];

    $admin_data = apply_filters('cubelaunch_admin_localize_data', $admin_data);

    $admin_data['i18n'] = [
        'loading'     => __( 'Loading…', 'cubelaunch' ),
        'warning'     => __( 'Warning:', 'cubelaunch' ),
        'error'       => __( 'Error:', 'cubelaunch' ),
        'ajaxFailed'  => __( 'AJAX Request Failed:', 'cubelaunch' ),
        'serverEmpty' => __( 'Server returned an empty response.', 'cubelaunch' ),
        'unknownErr'  => __( 'Unknown error loading fields.', 'cubelaunch' ),
    ];

    wp_localize_script( 'cubelaunch-admin', 'cubelaunchAdminData', $admin_data );

    // Attach the metabox change handler inline (no heredoc, no interpolation)
    $inline_lines = [
        'jQuery(function($){',
        '  const $shapeSelectorMeta = $("#cubelaunch_shape_type_field");',
        '  const $faceFieldsContainerMeta = $("#cubelaunch-face-fields-metabox");',
        '  const $postIdInput = $("#post_ID");',
        '',
        '  $shapeSelectorMeta.off("change.cubelaunchMetaShape").on("change.cubelaunchMetaShape", function(){',
        '    const selectedShape = $(this).val();',
        '    const postId = $postIdInput.val();',
        '    const t = (window.cubelaunchAdminData && cubelaunchAdminData.i18n) || {};',
        '',
        '    $faceFieldsContainerMeta.html(',
        '      \'<p style="text-align:center; padding: 20px;">\' +',
        '      \'<span class="spinner is-active" style="float:none;"></span> \' +',
        '      (t.loading || "Loading…") +',
        '      \'</p>\'',
        '    ).css("opacity", 0.6);',
        '',
        '    $.ajax({',
        '      url: ajaxurl,',
        '      type: "POST",',
        '      data: {',
        '        action: "cubelaunch_get_metabox_face_fields",',
        '        shape: selectedShape,',
        '        post_id: postId,',
        '        security: cubelaunchAdminData.nonce',
        '      },',
        '      success: function(response){',
        '        $faceFieldsContainerMeta.css("opacity", 1);',
        '        if (response.success) {',
        '          if (response.data && response.data.html) {',
        '            $faceFieldsContainerMeta.html(response.data.html);',
        '            if (window.CubeLaunchAdmin &&',
        '                typeof window.CubeLaunchAdmin.initialize==="function" &&',
        '                typeof window.CubeLaunchAdmin.applyVisibility==="function"){',
        '              window.CubeLaunchAdmin.initialize($faceFieldsContainerMeta);',
        '              window.CubeLaunchAdmin.applyVisibility($faceFieldsContainerMeta);',
        '            }',
        '          } else {',
        '            var msg = (response.data && response.data.message) || (t.serverEmpty || "Server returned an empty response.");',
        '            $faceFieldsContainerMeta.html(\'<p style="color: orange; padding: 20px;">\' + (t.warning || "Warning:") + " " + msg + "</p>");',
        '            console.warn("AJAX Warning:", response);',
        '          }',
        '        } else {',
        '          var msg = (response.data && response.data.message) || (t.unknownErr || "Unknown error loading fields.");',
        '          $faceFieldsContainerMeta.html(\'<p style="color: red; padding: 20px;">\' + (t.error || "Error:") + " " + msg + "</p>");',
        '          console.error("AJAX Error:", response);',
        '        }',
        '      },',
        '      error: function(jqXHR, textStatus, errorThrown){',
        '        $faceFieldsContainerMeta.css("opacity", 1);',
        '        $faceFieldsContainerMeta.html(\'<p style="color: red; padding: 20px;">\' + (t.ajaxFailed || "AJAX Request Failed:") + " " + textStatus + "</p>");',
        '        console.error("AJAX Error:", textStatus, errorThrown, jqXHR.responseText);',
        '      }',
        '    });',
        '  });',
        '',
        '  console.log("CPT Inline Script: AJAX event handler attached.");',
        '});'
    ];
    wp_add_inline_script( 'cubelaunch-admin', implode("\n", $inline_lines), 'after' );
}
add_action( 'admin_enqueue_scripts', 'cubelaunch_enqueue_admin_scripts' );


/**
 * Adds the CubeLaunch admin menu and submenus.
 * Hooks into 'admin_menu'.
 */
function cubelaunch_add_admin_menu() {
        $menu_icon_url = plugins_url( 'assets/cubelaunch-icon.svg', __FILE__ ); 
        
        add_menu_page(
            'CubeLaunch',            
            'CubeLaunch',            
            'manage_options',       
            'cubelaunch',            
            '',                      
            $menu_icon_url,         
            60                       
        );

        add_submenu_page(
            'cubelaunch',                
            'Coming Soon Settings',      
            'Coming Soon Settings',      
            'manage_options',           
            'cubelaunch-coming-soon',    
            'cubelaunch_options_page'   
        );

        
        add_submenu_page(
            'cubelaunch',           
            'Settings',              
            'Settings',              
            'manage_options',        
            'cubelaunch-settings',   
            'cubelaunch_settings_page_callback'
        );
}
add_action('admin_menu', 'cubelaunch_add_admin_menu', 20);

/**
 * Callback function to render the content of the "Settings" admin page.
 * Includes Core placeholders and outputs registered sections/fields if Pro is active.
 */
function cubelaunch_settings_page_callback() {
    if (!current_user_can('manage_options')) {
        return;
    }
    ?>
    <div class="wrap">
        <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
        <p><?php esc_html_e('Manage general CubeLaunch settings. API keys and Pro License activation are available below when the Pro version is active.', 'cubelaunch'); ?></p>

        <hr> <?php // Separator ?>

        <?php
        if ( ! cubelaunch_is_pro() ) {
             cubelaunch_core_render_api_license_section(); 
        }
        ?>

        <form action="options.php" method="post">
            <?php
                settings_fields( 'cubelaunchSettings' );
                do_settings_sections( 'cubelaunch-settings' );
                global $wp_settings_sections;
                if ( isset( $wp_settings_sections['cubelaunch-settings'] ) && count( $wp_settings_sections['cubelaunch-settings'] ) > 0 ) {
                    submit_button( __( 'Save API & License Settings', 'cubelaunch' ) ); 
                }
            ?>
        </form>
    </div>
    <?php
}

/**
 * Initializes CubeLaunch settings, registers sections, and fields.
 * Hooks into 'admin_init'.
 */
function cubelaunch_settings_init() {
    register_setting('cubelaunchSettings', 'cubelaunch_settings', 'cubelaunch_settings_sanitize');

    add_settings_section('cubelaunch_general_section', __('General Settings', 'cubelaunch'), '', 'cubelaunch_general_settings'); 

    add_settings_field('enable_coming_soon', __('Enable Coming Soon', 'cubelaunch'), 'cubelaunch_enable_field_render', 'cubelaunch_general_settings', 'cubelaunch_general_section');
    add_settings_field('selected_shape', __('Select Shape', 'cubelaunch'), 'cubelaunch_selected_shape_render', 'cubelaunch_general_settings', 'cubelaunch_general_section');

    add_settings_field('display_title', __('Display Title', 'cubelaunch'), 'cubelaunch_display_title_render', 'cubelaunch_general_settings', 'cubelaunch_general_section');
    add_settings_field('cubelaunch_title', __('Coming Soon Title', 'cubelaunch'), 'cubelaunch_title_render', 'cubelaunch_general_settings', 'cubelaunch_general_section');
    add_settings_field('display_about_text', __('Display About Text', 'cubelaunch'), 'cubelaunch_display_about_text_render', 'cubelaunch_general_settings', 'cubelaunch_general_section');
    add_settings_field('cubelaunch_about_text', __('About Text', 'cubelaunch'), 'cubelaunch_about_text_render', 'cubelaunch_general_settings', 'cubelaunch_general_section');
    add_settings_field('display_subscription_form', __('Display Subscription Form', 'cubelaunch'), 'cubelaunch_display_subscription_form_render', 'cubelaunch_general_settings', 'cubelaunch_general_section');

    add_settings_field('subscription_form_integration', __('Subscription Form Integration', 'cubelaunch'), 'cubelaunch_subscription_form_integration_render', 'cubelaunch_general_settings', 'cubelaunch_general_section');

    add_settings_field('show_credit_link', __('Show “Powered By CubeLaunch” link', 'cubelaunch'), 'cubelaunch_show_credit_link_render', 'cubelaunch_general_settings', 'cubelaunch_general_section');
    add_settings_field('background_color', __('Background Color', 'cubelaunch'), 'cubelaunch_background_color_render', 'cubelaunch_general_settings', 'cubelaunch_general_section');
    add_settings_field('text_color', __('General Text Color', 'cubelaunch'), 'cubelaunch_text_color_render', 'cubelaunch_general_settings', 'cubelaunch_general_section');

    
    add_settings_section('cubelaunch_face_fields_section', __('Face Fields', 'cubelaunch'), '', 'cubelaunch_face_fields');

    $options = get_option('cubelaunch_settings');
    $selected_shape = isset($options['selected_shape']) ? $options['selected_shape'] : 'cube';

    if ($selected_shape === 'pyramid') {
        $face_count = 5; // Pyramid 
        $face_labels = ['Base', 'Side 1', 'Side 2', 'Side 3', 'Side 4'];
    } else {
        $face_count = 6; // Cube 
        $face_labels = ['Face 1', 'Face 2', 'Face 3', 'Face 4', 'Face 5', 'Face 6'];
    }

        for ($i = 1; $i <= $face_count; $i++) {
            $face_label_base = $face_labels[$i - 1];
            
            $core_field_args = [
                'face'  => $i,
                'label' => $face_label_base,
                'shape' => $selected_shape,
                'field_class' => 'cubelaunch-core-field-wrapper' 
            ];
            
            // --- Always register Core's basic fields ---
            $label_data_source = sprintf(
                /* translators: %1$s is the face label (e.g. “Front”, “Back”, etc.). */
                esc_html__( '%1$s Data Source', 'cubelaunch' ),
                $face_label_base
            );

            add_settings_field(
                $selected_shape . '_face_' . $i . '_data_source',
                $label_data_source,
                'cubelaunch_face_data_source_render',
                'cubelaunch_face_fields',
                'cubelaunch_face_fields_section',
                $core_field_args
            );

            add_settings_field(
                $selected_shape . '_face_' . $i . '_media',
                __('Media (Image/Video)', 'cubelaunch'),
                'cubelaunch_cube_face_media_field_render', 
                'cubelaunch_face_fields',
                'cubelaunch_face_fields_section',
                $core_field_args 
            );

            // --- Check license status before adding placeholders ---
            $pro_license_is_active = function_exists('cubelaunch_pro_is_license_active') && cubelaunch_pro_is_license_active();

            if ( ! $pro_license_is_active ) {
                $placeholder_args = [
                    'face'  => $i,
                    'label' => $face_label_base,
                    'shape' => $selected_shape,
                    'field_class' => 'cubelaunch-pro-placeholder-wrapper' 
                ];

                // Rotation placeholder (skip pyramid base)
                if ( $selected_shape === 'cube' || ($selected_shape === 'pyramid' && $i !== 1) ) {
                    add_settings_field(
                        $selected_shape . '_face_' . $i . '_rotation_placeholder',
                        __('Texture Rotation', 'cubelaunch'), 
                        'cubelaunch_render_settings_placeholder_rotation', 
                        'cubelaunch_face_fields',
                        'cubelaunch_face_fields_section',
                        $placeholder_args 
                    );
                }

                // URL placeholder
                add_settings_field(
                    $selected_shape . '_face_' . $i . '_url_placeholder',
                    __('Clickable URL', 'cubelaunch'), 
                    'cubelaunch_render_settings_placeholder_url', 
                    'cubelaunch_face_fields',
                    'cubelaunch_face_fields_section',
                    $placeholder_args 
                );
            }
        } 
}
 add_action('admin_init', 'cubelaunch_settings_init');


 function cubelaunch_settings_sanitize($input) {
    if ( function_exists('cubelaunch_is_pro') && cubelaunch_is_pro() ) {
        return is_array($input) ? $input : [];
    }

    $existing_options = get_option('cubelaunch_settings', []);
    if (!is_array($existing_options)) $existing_options = [];

    $options = $existing_options;

    $boolean_fields = [
        'enable_coming_soon',
        'display_title',
        'display_about_text',
        'display_subscription_form',
        'show_credit_link'
    ];
    foreach ( $boolean_fields as $field ) {
        $options[ $field ] = ( isset( $input[ $field ] ) && $input[ $field ] === '1' )
            ? 1   
            : 0;  
    }

    $current_shape = isset($existing_options['selected_shape']) ? $existing_options['selected_shape'] : 'cube'; 
    if (isset($input['selected_shape']) && in_array($input['selected_shape'], ['cube', 'pyramid'])) {
        $current_shape = sanitize_text_field($input['selected_shape']);
    }
    $options['selected_shape'] = $current_shape; 

    $options['cubelaunch_title'] = isset($input['cubelaunch_title']) ? wp_kses_post($input['cubelaunch_title']) : ($existing_options['cubelaunch_title'] ?? '');
    $options['cubelaunch_about_text'] = isset($input['cubelaunch_about_text']) ? wp_kses_post($input['cubelaunch_about_text']) : ($existing_options['cubelaunch_about_text'] ?? '');

    
    if (isset($input['subscription_form_integration'])) {
        $sanitized_form_code = wp_kses_post( $input['subscription_form_integration'] );
        if (!empty(trim($sanitized_form_code))) {
             $options['subscription_form_integration'] = $sanitized_form_code;
        } else {
            unset($options['subscription_form_integration']);
        }
    } else {
        unset($options['subscription_form_integration']);
    }

    $color_fields = [ 'background_color', 'text_color' ];
    foreach ($color_fields as $field) {
        // Simplified default color logic
        $default_color = ($field === 'background_color') ? '#000000' : '#FFFFFF';
        $submitted_color = isset($input[$field]) ? sanitize_hex_color($input[$field]) : null;
        $options[$field] = $submitted_color ?: ($existing_options[$field] ?? $default_color);
    }

    
        $face_count = ($current_shape === 'pyramid') ? 5 : 6;

        for ($i = 1; $i <= $face_count; $i++) {
            $data_source_key        = $current_shape . '_face_' . $i . '_data_source';
            $media_type_key         = $current_shape . '_face_' . $i . '_media_type';
            $media_key              = $current_shape . '_face_' . $i . '_media';
            $options[ $data_source_key ] = 'none';
            $options[ $media_type_key ] = 'image';

            $video_extensions = [ 'mp4', 'webm', 'mov', 'ogv' ]; 

            if ( isset( $input[ $media_key ] ) ) {
                $current_media_url = esc_url_raw( trim( $input[ $media_key ] ) );
                if ( ! empty( $current_media_url ) ) {
                    $path = wp_parse_url( $current_media_url, PHP_URL_PATH );
                    $file_extension = strtolower( pathinfo( $path, PATHINFO_EXTENSION ) );

                    if ( ! in_array( $file_extension, $video_extensions, true ) ) {
                        $options[ $media_key ] = $current_media_url;
                    } else {
                        unset( $options[ $media_key ] );
                    }
                } else {
                    unset( $options[ $media_key ] );
                }
            } else {
                $existing_url = $existing_options[ $media_key ] ?? '';
                if ( ! empty( $existing_url ) ) {
                    $path = wp_parse_url( $existing_url, PHP_URL_PATH );
                    $file_extension = strtolower( pathinfo( $path, PATHINFO_EXTENSION ) );

                    if ( ! in_array( $file_extension, $video_extensions, true ) ) {
                        $options[ $media_key ] = $existing_url;
                    } else {
                        unset( $options[ $media_key ] );
                    }
                } else {
                    unset( $options[ $media_key ] );
                }
            }
        

            $iex_symbol_key         = $current_shape . '_face_' . $i . '_iex_symbol';
            $coingecko_id_key       = $current_shape . '_face_' . $i . '_coingecko_id';
            $coingecko_currency_key = $current_shape . '_face_' . $i . '_coingecko_vs_currency';
            $coingecko_days_key     = $current_shape . '_face_' . $i . '_coingecko_days';
            $fallback_image_key     = $current_shape . '_face_' . $i . '_fallback_image';
            $url_key                = $current_shape . '_face_' . $i . '_url';
            $rotation_key           = $current_shape . '_face_' . $i . '_rotation';

            unset( $options[ $iex_symbol_key ] );
            unset( $options[ $coingecko_id_key ] );
            unset( $options[ $coingecko_currency_key ] );
            unset( $options[ $coingecko_days_key ] );
            unset( $options[ $fallback_image_key ] );
            unset( $options[ $url_key ] );
            unset( $options[ $rotation_key ] );

        } 

/*
    // --- Cleanup: Remove options for the *other* shape type ---
    // This prevents storing outdated 'pyramid_face_X' settings when 'cube' is selected, and vice-versa but will remove other shape's saved face settings if enabled.
    $other_shape = ($current_shape === 'cube') ? 'pyramid' : 'cube';
foreach (array_keys($options) as $key) {
    if (strpos($key, $other_shape . '_face_') === 0) {
         // Check if the key ends with known suffixes including _rotation
         $known_suffixes = [
             '_data_source', '_iex_symbol', '_coingecko_id', '_coingecko_vs_currency',
             '_coingecko_days', '_media_type', '_media', '_fallback_image', '_url',
             '_rotation' // <-- ADDED
         ];
         $should_unset = false;
         foreach ($known_suffixes as $suffix) {
             if (substr($key, -strlen($suffix)) === $suffix) {
                 $should_unset = true;
                 break;
             }
         }
         if ($should_unset) {
             unset($options[$key]);
         }
    }
} */

        /* ---------- credit-link follow logic ---------- */
        $prev_show = isset( $existing_options['show_credit_link'] )
            ? (int) $existing_options['show_credit_link']
            : null;                       // null == first save after install
        $new_show  = $options['show_credit_link'];

        /*
        * State table (.org starts at 0 no display guideline 10)
        * prev_show | new_show | credit_link_opted_in
        * ----------+----------+---------------------
        *  null     |   1      | 0   (fresh install, keep no-follow)
        *  1        |   0      | keep previous value
        *  0        |   1      | 1   (first explicit opt-in → do-follow)
        *  1        |   1      | keep previous value
        *  0        |   0      | keep previous value
        */
        if ( $prev_show === 0 && $new_show === 1 ) {
            // first re-check → editorial opt-in
            $options['credit_link_opted_in'] = 1;
        } elseif ( $prev_show === null ) {
            // initial creation, ensure key exists
            $options['credit_link_opted_in'] = 0;
        } else {
            // keep whatever was there
            $options['credit_link_opted_in'] = $existing_options['credit_link_opted_in'] ?? 0;
        }
        /* ---------- /credit-link logic ---------- */

return $options;
}

    

/**
 * “Enable coming-soon” checkbox + hidden fallback
 */
function cubelaunch_enable_field_render() {
    $options      = get_option( 'cubelaunch_settings', [] );
    $current_val  = isset( $options['enable_coming_soon'] ) ? (int) $options['enable_coming_soon'] : 0;
    $field_name   = 'cubelaunch_settings[enable_coming_soon]';
    $field_id     = 'cubelaunch_settings_enable_coming_soon'; 

    echo '<input type="hidden" name="' . esc_attr( $field_name ) . '" value="0">';
    echo '<input type="checkbox" id="' . esc_attr( $field_id ) . '" name="' . esc_attr( $field_name ) . '" value="1" ' . checked( 1, $current_val, false ) . '>';
    echo '<p class="description">' .
    wp_kses_post(
        sprintf(
            /* translators: %s is your site’s main URL, wrapped in <strong>. */
            __( 'To view the coming‑soon page as a visitor, open your site\'s main URL (<strong>%s</strong>) in an Incognito/Private window, a different browser, or another device where you are not logged in.<br>Remember to clear any caching and refresh (Ctrl+F5 / Cmd+Shift+R) to see saved changes.', 'cubelaunch' ),
            esc_url( home_url( '/' ) )
        )
    ) .
'</p>';
}



// Render function for the shape selection field
function cubelaunch_selected_shape_render() {
    $options = get_option('cubelaunch_settings');
    $selected_shape = isset($options['selected_shape']) ? $options['selected_shape'] : 'cube';
    ?>
    <select name='cubelaunch_settings[selected_shape]'>
        <option value='cube' <?php selected($selected_shape, 'cube'); ?>>Cube</option>
        <option value='pyramid' <?php selected($selected_shape, 'pyramid'); ?>>Pyramid</option>
    </select>
    <?php
}

// Render function for the coming soon title field
function cubelaunch_title_render() {
    $options = get_option('cubelaunch_settings');
    $title = isset($options['cubelaunch_title']) ? $options['cubelaunch_title'] : '';
    ?>
    <textarea name='cubelaunch_settings[cubelaunch_title]' rows='2' style='width: 100%;'><?php echo esc_textarea($title); ?></textarea>
    <p class="description">You can use basic HTML tags like &lt;b&gt;, &lt;i&gt;, &lt;br&gt;. To style the title with CSS, target .cubelaunch-title h1</p>
    <?php
}

// Render function for the about text field
function cubelaunch_about_text_render() {
    $options = get_option('cubelaunch_settings');
    $about_text = isset($options['cubelaunch_about_text']) ? $options['cubelaunch_about_text'] : '';
    ?>
    <textarea name='cubelaunch_settings[cubelaunch_about_text]' rows='3' style='width: 100%;'><?php echo esc_textarea($about_text); ?></textarea>
    <p class="description">You can use basic HTML tags like &lt;b&gt;, &lt;i&gt;, &lt;br&gt;, &lt;p&gt;. To edit with CSS it has class="cubelaunch-text"</p>
    <?php
}

// Render function for display title checkbox
function cubelaunch_display_title_render() {
    $options = get_option('cubelaunch_settings');
    $field_name = 'cubelaunch_settings[display_title]';
    $current_value = isset($options['display_title']) ? $options['display_title'] : 0;
    ?>
    <input type="hidden" name="<?php echo esc_attr($field_name); ?>" value="0"> <?php // ADD HIDDEN INPUT ?>
    <input type='checkbox' name='<?php echo esc_attr($field_name); ?>' <?php checked($current_value, 1); ?> value='1'>
    <?php
}

function cubelaunch_display_about_text_render() {
    $options = get_option('cubelaunch_settings');
    $field_name = 'cubelaunch_settings[display_about_text]';
    $current_value = isset($options['display_about_text']) ? $options['display_about_text'] : 0;
    ?>
    <input type="hidden" name="<?php echo esc_attr($field_name); ?>" value="0"> <?php // ADD HIDDEN INPUT ?>
    <input type='checkbox' name='<?php echo esc_attr($field_name); ?>' <?php checked($current_value, 1); ?> value='1'>
    <?php
}

// Render functions for display subscription form checkbox and formatting
function cubelaunch_display_subscription_form_render() {
    $options = get_option('cubelaunch_settings');
    $field_name = 'cubelaunch_settings[display_subscription_form]';
    $current_value = isset($options['display_subscription_form']) ? $options['display_subscription_form'] : 0;
    ?>
    <input type="hidden" name="<?php echo esc_attr($field_name); ?>" value="0"> <?php // ADD HIDDEN INPUT ?>
    <input type='checkbox' name='<?php echo esc_attr($field_name); ?>' <?php checked($current_value, 1); ?> value='1'>
    <?php
}


function cubelaunch_subscription_form_integration_render() {
    $options = get_option('cubelaunch_settings');
    $form_code = isset($options['subscription_form_integration']) ? $options['subscription_form_integration'] : '';
    ?>
    <textarea name='cubelaunch_settings[subscription_form_integration]' rows='5' style='width: 100%;'><?php echo esc_textarea( wp_unslash($form_code) ); ?></textarea>
    <p class="description">
        <?php esc_html_e("To collect visitors' details, paste your form shortcode (e.g., from Contact Form 7, Gravity Forms) or HTML embed code from your email marketing service here.", 'cubelaunch'); ?>
        <br>
        <?php esc_html_e('This form will be displayed on the Coming Soon page if "Display Subscription Form" is checked.', 'cubelaunch'); ?>
    </p>
    <?php
}

function cubelaunch_show_credit_link_render() {
    $opt = get_option( 'cubelaunch_settings', [] );
    ?>
      <input type="hidden" name="cubelaunch_settings[show_credit_link]" value="0">
      <input type="checkbox"
             name="cubelaunch_settings[show_credit_link]"
             value="1"
             <?php checked( !empty( $opt['show_credit_link'] ) ); ?>>
      <span><?php esc_html_e( 'Display a small credit in the Coming-Soon page footer.', 'cubelaunch' ); ?></span>
    <?php
}

/**
 * Render function for the Data Source dropdown (CORE VERSION - Coming Soon Settings Page).
 */
function cubelaunch_face_data_source_render( $args ) {
    $face            = $args['face'];
    $shape           = $args['shape'];
    $field_class     = $args['field_class'] ?? 'cubelaunch-field-wrapper';
    $data_source_key = $shape . '_face_' . $face . '_data_source';
    $allow_charts    = ( $shape === 'cube' || ( $shape === 'pyramid' && $face === 1 ) );
    ?>
    <div class="<?php echo esc_attr($field_class); ?>">
        <select
            id="<?php echo esc_attr( $data_source_key ); ?>"
            name="cubelaunch_settings[<?php echo esc_attr( $data_source_key ); ?>]"
            class="cubelaunch-data-source-selector"
            data-face="<?php echo esc_attr( $face ); ?>"
            data-shape="<?php echo esc_attr( $shape ); ?>"
            style="min-width: 200px;"
        >
            <option value="none" selected><?php echo esc_html__('None (Use Media Below)', 'cubelaunch'); ?></option>
            <?php if ( $allow_charts ) : ?>
                <option value="stock" disabled><?php echo esc_html__('Stock Chart (Available in Pro)', 'cubelaunch'); ?></option>
                <option value="crypto" disabled><?php echo esc_html__('Crypto Chart (Available in Pro)', 'cubelaunch'); ?></option>
            <?php endif; ?>
        </select>
        <input type="hidden" name="cubelaunch_settings[<?php echo esc_attr( $data_source_key ); ?>]" value="none">
        <p class="description"><?php esc_html_e('Select data source for this face. Charts are a Pro feature and require API keys.', 'cubelaunch'); ?></p>
    </div>
    <?php
}
/**
 * Renders the placeholder Rotation select field (CORE).
 */
function cubelaunch_render_settings_placeholder_rotation($args) {
    $field_class = $args['field_class'] ?? 'cubelaunch-field-wrapper'; 
    $rotation_placeholder_id = $args['shape'] . '_face_' . $args['face'] . '_rotation_placeholder_settings';
    ?>
    <div class="<?php echo esc_attr($field_class); ?>"> 
        <select id="<?php echo esc_attr($rotation_placeholder_id); ?>" disabled style="min-width: 150px; background-color: #f0f0f1;">
            <option selected><?php esc_html_e('Available in Pro', 'cubelaunch'); ?></option>
        </select>
        <p class="description"><?php esc_html_e('Rotate image or video textures.', 'cubelaunch'); ?></p>
    </div>
    <?php
}

/**
 * Renders the placeholder URL input field (CORE).
 */
function cubelaunch_render_settings_placeholder_url($args) {
    $field_class = $args['field_class'] ?? 'cubelaunch-field-wrapper'; 
    $url_placeholder_id = $args['shape'] . '_face_' . $args['face'] . '_url_placeholder_settings';
    ?>
    <div class="<?php echo esc_attr($field_class); ?>"> 
         <input type="text" id="<?php echo esc_attr($url_placeholder_id); ?>" disabled class="cubelaunch-url-placeholder-input" placeholder="<?php esc_attr_e('Available in Pro', 'cubelaunch'); ?>" style="width: 70%; background-color: #f0f0f1; opacity: 50%;">
        <p class="description"><?php esc_html_e('Make this face link to a URL.', 'cubelaunch'); ?></p>
    </div> 
    <?php
}


/**
 * Render function for the Data Source dropdown (CORE VERSION - CPT Metabox).
 * Shows use media selectable, others placeholder.
 */
function cubelaunch_render_metabox_field_data_source($args) {
    $post_id = $args['post_id']; 
    $face    = $args['face'];
    $shape   = $args['shape'];
    $prefix  = $args['field_prefix'];

    $meta_key   = $prefix . $shape . '_face_' . $face . '_data_source';
    $field_name = $meta_key;
    $field_id   = $meta_key;
    $current_value = 'none'; 

    $allow_charts = ($shape === 'cube' || ($shape === 'pyramid' && $face === 1));

    ?>
     <select class="cubelaunch-data-source-selector"
        name="<?php echo esc_attr($field_name); ?>"
        id="<?php echo esc_attr($field_id); ?>"
        data-face="<?php echo esc_attr($face); ?>"
        data-shape="<?php echo esc_attr($shape); ?>"
        style="min-width: 200px;"
>
    <option value="none" selected><?php echo esc_html__('None (Use Media Below)', 'cubelaunch'); ?></option>

    <?php if ($allow_charts): ?>
        <option value="stock" disabled>
            <?php echo esc_html__('Stock Chart (Available in Pro)', 'cubelaunch'); ?>
        </option>
        <option value="crypto" disabled>
            <?php echo esc_html__('Crypto Chart (Available in Pro)', 'cubelaunch'); ?>
        </option>
    <?php endif; ?>
</select>
 <input type="hidden" name="<?php echo esc_attr($field_name); ?>" value="none">
     <?php
}


/**
 * Renders the API & License section for the Core plugin's Settings page.
 * Includes non-interactive placeholders as upsell points.
 */
function cubelaunch_core_render_api_license_section() {
    ?>
    <h3><?php esc_html_e('API & Pro License', 'cubelaunch'); ?></h3>
    <p><?php esc_html_e('Enter API keys and your license key after upgrading to CubeLaunch Pro to unlock Stock/Crypto charts and other premium features.', 'cubelaunch'); ?></p>
    <table class="form-table">
        <tbody>
            <tr>
                <th scope="row"><?php esc_html_e('StockData.org API Key', 'cubelaunch'); ?></th>
                <td>
                    <input type="text" disabled="disabled" placeholder="<?php esc_attr_e('Available in Pro', 'cubelaunch'); ?>" style="width: 50%; background-color: #f0f0f1;">
                    <p class="description"><?php esc_html_e('Required for Stock Charts. (Free API key available, no payment method needed.)', 'cubelaunch'); ?></p>
                </td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e('CoinGecko API Key', 'cubelaunch'); ?></th>
                <td>
                    <input type="text" disabled="disabled" placeholder="<?php esc_attr_e('Available in Pro', 'cubelaunch'); ?>" style="width: 50%; background-color: #f0f0f1;">
                    <p class="description"><?php esc_html_e('Required for Crypto Charts. (Free API key available, no payment method needed.)', 'cubelaunch'); ?></p>
                </td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e('CubeLaunch Pro License Key', 'cubelaunch'); ?></th>
                <td>
                    <input type="text" disabled="disabled" placeholder="<?php esc_attr_e('Enter your license key after purchase', 'cubelaunch'); ?>" style="width: 50%; background-color: #f0f0f1;">
                    <p><a href="https://DigiBrief.com" target="_blank" rel="noopener" class="button button-secondary"><?php esc_html_e('Upgrade to Pro', 'cubelaunch'); ?></a></p>
                </td>
            </tr>
        </tbody>
    </table>
    <?php
}



/**
 * Render function for cube face media fields (CORE VERSION - Settings Page).
 */
function cubelaunch_cube_face_media_field_render( $args ) {
    $face                  = $args['face'];
    $label                 = $args['label'];
    $shape                 = $args['shape'];
    $field_class           = $args['field_class'] ?? 'cubelaunch-field-wrapper'; 
    $options               = get_option( 'cubelaunch_settings' );
    if ( ! is_array( $options ) ) $options = [];

    $face_media_key       = $shape . '_face_' . $face . '_media';
    $face_media_type_key  = $shape . '_face_' . $face . '_media_type';
    $face_media_url       = isset( $options[ $face_media_key ] ) ? $options[ $face_media_key ] : '';
    $data_triangle_overlay = ( $shape === 'pyramid' && $face !== 1 ) ? 'true' : 'false';
    ?>
    <div class="<?php echo esc_attr($field_class); ?> cubelaunch-media-fields" 
         data-face="<?php echo esc_attr( $face ); ?>"
         data-shape="<?php echo esc_attr( $shape ); ?>">

        <select
            id="<?php echo esc_attr( $face_media_type_key ); ?>_selector"
            name="cubelaunch_settings[<?php echo esc_attr( $face_media_type_key ); ?>]"
            class="cubelaunch-media-type-selector"
            data-face="<?php echo esc_attr( $face ); ?>"
            data-shape="<?php echo esc_attr( $shape ); ?>">
            <option value="image" selected><?php esc_html_e('Image', 'cubelaunch'); ?></option>
            <option value="video" disabled><?php esc_html_e('Video (Available in Pro)', 'cubelaunch'); ?></option>
        </select>
         <input type="hidden" name="cubelaunch_settings[<?php echo esc_attr( $face_media_type_key ); ?>]" value="image">
        <br/><br/>
        <input
            type="text"
            id="<?php echo esc_attr( $face_media_key ); ?>"
            name="cubelaunch_settings[<?php echo esc_attr( $face_media_key ); ?>]"
            value="<?php echo esc_attr( $face_media_url ); ?>"
            style="width:70%;"
            placeholder="<?php esc_attr_e('Enter Image URL or Upload', 'cubelaunch'); ?>"/>
        <button
            type="button" class="button cubelaunch_upload_media_button"
            data-face="<?php echo esc_attr( $face ); ?>"
            data-field="<?php echo esc_attr( $face_media_key ); ?>"
            data-media-type="image"
            data-triangle-overlay="<?php echo esc_attr( $data_triangle_overlay ); ?>"><?php esc_html_e('Upload Image', 'cubelaunch'); ?>
        </button>
        <button
            type="button" class="button cubelaunch_remove_media_button"
            data-field="<?php echo esc_attr( $face_media_key ); ?>"><?php esc_html_e('Remove', 'cubelaunch'); ?></button>
        <div id="<?php echo esc_attr( $face_media_key ); ?>_preview" style="margin-top:10px;">
            <?php if ( $face_media_url ) : ?>
                <img src="<?php echo esc_url( $face_media_url ); ?>" style="max-width:200px;height:auto;" alt="<?php echo esc_attr( $label ) . ' ' . esc_attr__('Image Preview', 'cubelaunch'); ?>"/>
            <?php endif; ?>
        </div>
        <?php if ( $shape === 'pyramid' && $face !== 1 ) : ?>
            <p class="description"><?php esc_html_e('Note: Media for pyramid sides will be cropped/masked into a triangle.', 'cubelaunch'); ?></p>
        <?php endif; ?>
    </div>
    <?php
}


// Render function for background color field
function cubelaunch_background_color_render() {
    $options = get_option('cubelaunch_settings');
    $background_color = isset($options['background_color']) ? $options['background_color'] : '#000000';
    ?>
    <input type='text' name='cubelaunch_settings[background_color]' value='<?php echo esc_attr($background_color); ?>' class='cubelaunch-color-field' data-default-color='#000000'>
    <?php
}

// Render function for general text color field
function cubelaunch_text_color_render() {
    $options = get_option('cubelaunch_settings');
    $text_color = isset($options['text_color']) ? $options['text_color'] : '#FFFFFF';
    ?>
    <input type='text' name='cubelaunch_settings[text_color]' value='<?php echo esc_attr($text_color); ?>' class='cubelaunch-color-field' data-default-color='#FFFFFF'>
    <?php
}



/**
 * Callback function to render the content of the "Coming Soon Settings" admin page.
 */
function cubelaunch_options_page() {
    if (!current_user_can('manage_options')) {
        return;
    }
    ?>
    <form action='options.php' method='post'>
        <h2><?php echo esc_html( get_admin_page_title() ); ?></h2> 

        <?php
        settings_fields('cubelaunchSettings');
        do_settings_sections('cubelaunch_general_settings'); 

        echo '<hr>'; 

        printf(
            '<h3>%s</h3>',
            esc_html__( 'Face Settings', 'cubelaunch' )
        );
        ?>
        <div id="cubelaunch-face-fields"> 
        <?php
        do_settings_sections('cubelaunch_face_fields'); 
        ?>
        </div>
        <?php
        submit_button( __( 'Save Changes', 'cubelaunch' ) ); 
        ?>
    </form>
    <?php
}

/**
 * Overrides the theme template with the Coming Soon template if conditions are met.
 * Hooks into 'template_include'.
 *
 * @param string $template The path to the template file WordPress is about to use.
 * @return string The path to the CubeLaunch Coming Soon template or the original template.
 */
function cubelaunch_coming_soon_template($template) {
    $options = get_option('cubelaunch_settings');
    if (!is_array($options)) {
        $options = [];
    }

    $pagenow   = isset( $GLOBALS['pagenow'] ) ? $GLOBALS['pagenow'] : '';
    $not_login = ( $pagenow !== 'wp-login.php' );

    if ( ! empty( $options['enable_coming_soon'] )
        && ! is_user_logged_in()
        && ! is_admin()
        && $not_login ) { 
        return plugin_dir_path( __FILE__ ) . 'coming-soon-template.php';
    }

    return $template;
}
add_filter( 'template_include', 'cubelaunch_coming_soon_template' );

// Shortcode for the Cube Canvas used in the Coming Soon template
function cubelaunch_shortcode() {
    return '<canvas id="glcanvas" width="1600" height="1600"></canvas>';
}
// **IMPORTANT:** Rename this shortcode tag to avoid conflicts
// Use 'cubelaunch_canvas' for the coming soon template's internal use.
add_shortcode('cubelaunch_canvas', 'cubelaunch_shortcode');


// Server‑side handler to process the uploaded cropped image.
function cubelaunch_upload_cropped_image() {

	/* ――― Security checks ――― */
	check_ajax_referer( 'cubelaunch_admin_nonce', 'security' );

	if ( ! current_user_can( 'upload_files' ) ) {
		wp_send_json_error(
			[ 'message' => esc_html__( 'You do not have permission to upload files.', 'cubelaunch' ) ]
		);
	}

	if ( empty( $_FILES['file'] ) ) {
		wp_send_json_error(
			[ 'message' => esc_html__( 'No file provided.', 'cubelaunch' ) ]
		);
	}

	/* ――― Normalise & sanitise the $_FILES array ――― */
	$raw_file = wp_unslash( $_FILES['file'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	$file     = [
		'name'     => sanitize_file_name( $raw_file['name'] ),
		'type'     => sanitize_mime_type( $raw_file['type'] ),
		'tmp_name' => $raw_file['tmp_name'],
		'error'    => (int) $raw_file['error'],
		'size'     => (int) $raw_file['size'],
	];

	/* ---------- Secure filename re‑sanitisation & uniquification ---------- */
	$upload_dir = wp_get_upload_dir();

	$parts      = pathinfo( $file['name'] );
	$base_raw   = $parts['filename'] ?? '';
	$ext_raw    = $parts['extension'] ?? '';

	// 1 Sanitise the base.
	$base_safe = sanitize_file_name( $base_raw );

	// 2 Sanitise the extension (a–z, 0–9 only).
	$ext_safe = preg_replace( '/[^a-z0-9]/i', '', $ext_raw );

	// 3 Re‑assemble with a clean prefix.
	$clean_name = 'cubelaunch_' . $base_safe;
	if ( '' !== $ext_safe ) {
		$clean_name .= '.' . strtolower( $ext_safe );
	}

	// 4 Make the name unique in the target folder.
	$file['name'] = wp_unique_filename( $upload_dir['path'], $clean_name );
	/* ---------- /Secure filename ---------- */

	/* ――― Validation rules ――― */
	$allowed_types = [ 'image/jpeg', 'image/png', 'image/gif', 'image/webp' ];
	if ( ! in_array( $file['type'], $allowed_types, true ) ) {
		wp_send_json_error(
			[ 'message' => esc_html__( 'Unsupported file type.', 'cubelaunch' ) ]
		);
	}

	$max_size = 2 * 1024 * 1024; // 2 MB
	if ( $file['size'] > $max_size ) {
		wp_send_json_error(
			[
				'message' => sprintf(
                    /* translators: %d: size in MB. */
					esc_html__( 'File size exceeds the maximum allowed size of %d MB.', 'cubelaunch' ),
					2
				),
			]
		);
	}

	$image_info  = getimagesize( $file['tmp_name'] );
	$min_width   = 100;
	$min_height  = 100;
	if ( $image_info[0] < $min_width || $image_info[1] < $min_height ) {
		wp_send_json_error(
			[
				'message' => sprintf(
                    /* translators: 1: width in px, 2: height in px. */
					esc_html__( 'Image dimensions are too small. Minimum size is %1$d×%2$d pixels.', 'cubelaunch' ),
					$min_width,
					$min_height
				),
			]
		);
	}

	/* ――― Upload via WP core helper ――― */
	$uploaded = wp_handle_upload( $file, [ 'test_form' => false ] );

	if ( isset( $uploaded['file'], $uploaded['url'] ) ) {

		$file_path   = $uploaded['file'];
		$file_info   = wp_check_filetype( basename( $file_path ), null );

		// Double‑check MIME after upload.
		if ( ! in_array( $file_info['type'], $allowed_types, true ) ) {
			wp_delete_file( $file_path ); // remove suspect file
			wp_send_json_error(
				[ 'message' => esc_html__( 'Invalid file type after upload.', 'cubelaunch' ) ]
			);
		}

		wp_send_json_success( [ 'url' => $uploaded['url'] ] );

	} elseif ( isset( $uploaded['error'] ) ) {
		wp_send_json_error( [ 'message' => $uploaded['error'] ] );
	}

	wp_send_json_error(
		[ 'message' => esc_html__( 'Error uploading file.', 'cubelaunch' ) ]
	);
}
add_action( 'wp_ajax_cubelaunch_upload_cropped_image', 'cubelaunch_upload_cropped_image' );



/**
 * AJAX handler to get face fields based on shape selection for the Coming Soon Settings Page.
 * CORE VERSION: Returns structured data for Core fields. Includes placeholders if Pro is inactive.
 * Adds a filter hook ('cubelaunch_settings_ajax_fields_data') for Pro to modify the data.
 */
function cubelaunch_get_face_fields() {
    check_ajax_referer('cubelaunch_admin_nonce', 'security');
    if (!current_user_can('manage_options')) {
        wp_send_json_error(['message' => __('Unauthorized', 'cubelaunch')], 403);
        return;
    }

    $shape = isset($_POST['shape']) ? sanitize_key($_POST['shape']) : 'cube';
    if (!in_array($shape, ['pyramid'], true)) { 
        $shape = 'cube';
    }

    $fields_data = [];

    if ($shape === 'pyramid') {
        $face_count = 5;
        $face_labels = ['Base', 'Side 1', 'Side 2', 'Side 3', 'Side 4'];
    } else {
        $face_count = 6;
        $face_labels = ['Face 1', 'Face 2', 'Face 3', 'Face 4', 'Face 5', 'Face 6'];
    }

    for ($i = 1; $i <= $face_count; $i++) {
        $face_label_base = $face_labels[$i - 1];
        $face_args = [
            'context' => 'settings_ajax',
            'face'    => $i,
            'label'   => $face_label_base,
            'shape'   => $shape,
        ];

        // Data Source field
        ob_start();
        cubelaunch_face_data_source_render($face_args);
        $ds_html = ob_get_clean();
        $fields_data[] = [
            'field_id' => $shape.'_face_'.$i.'_data_source',
            'label_text' => $face_label_base . ' ' . __('Data Source', 'cubelaunch'),
            'content_html' => $ds_html
        ];

        // Media field
        ob_start();
        cubelaunch_cube_face_media_field_render($face_args);
        $media_html = ob_get_clean();
        $fields_data[] = [
            'field_id' => $shape.'_face_'.$i.'_media',
            'label_text' => __('Media (Image/Video)', 'cubelaunch'),
            'content_html' => $media_html
        ];

    
        // Check if the Pro license is active.
        $pro_license_is_active = function_exists('cubelaunch_pro_is_license_active') && cubelaunch_pro_is_license_active();

        // If the license is NOT active, show the Core placeholders.
        if ( ! $pro_license_is_active ) {
            // Rotation placeholder (skip pyramid base)
            if ( $shape === 'cube' || ( $shape === 'pyramid' && $i !== 1 ) ) {
                ob_start();
                cubelaunch_render_settings_placeholder_rotation($face_args);
                $rotation_html = ob_get_clean();
                $fields_data[] = [
                    'field_id'    => "{$shape}_face_{$i}_rotation_placeholder",
                    'label_text'  => __('Texture Rotation', 'cubelaunch'),
                    'content_html'=> $rotation_html,
                ];
            }

            // URL placeholder
            ob_start();
            cubelaunch_render_settings_placeholder_url($face_args);
            $url_html = ob_get_clean();
            $fields_data[] = [
                'field_id'    => "{$shape}_face_{$i}_url_placeholder",
                'label_text'  => __('Clickable URL', 'cubelaunch'),
                'content_html'=> $url_html,
            ];
        }

    } // End for loop

    // The cubelaunch_settings_ajax_fields_data filter is applied by Pro to replace this data when active.
    $final_fields_data = apply_filters('cubelaunch_settings_ajax_fields_data', $fields_data, $shape, $face_args ?? []);
    wp_send_json_success(['fields' => $final_fields_data]);
}
add_action('wp_ajax_cubelaunch_get_face_fields', 'cubelaunch_get_face_fields');


/**
 * Registers the 'cubelaunch_shape' Custom Post Type.
 * Hooks into 'init'.
 */
function cubelaunch_register_shape_post_type() {
    $labels = array(
        'name'                  => _x( 'CubeLaunch Shapes', 'Post type general name', 'cubelaunch' ),
        'singular_name'         => _x( 'CubeLaunch Shape', 'Post type singular name', 'cubelaunch' ),
        'menu_name'             => _x( 'CubeLaunch', 'Admin Menu text', 'cubelaunch' ), 
        'name_admin_bar'        => _x( 'CubeLaunch Shape', 'Add New on Toolbar', 'cubelaunch' ),
        'add_new'               => __( 'Add New', 'cubelaunch' ),
        'add_new_item'          => __( 'Add New Shape Configuration', 'cubelaunch' ),
        'new_item'              => __( 'New Shape Configuration', 'cubelaunch' ),
        'edit_item'             => __( 'Edit Shape Configuration', 'cubelaunch' ),
        'view_item'             => __( 'View Shape Configuration', 'cubelaunch' ),
        'all_items'             => __( 'Shapes for Pages & Posts', 'cubelaunch' ), 
        'search_items'          => __( 'Search Shape Configurations', 'cubelaunch' ),
        'parent_item_colon'     => __( 'Parent Shape Configuration:', 'cubelaunch' ),
        'not_found'             => __( 'No shape configurations found.', 'cubelaunch' ),
        'not_found_in_trash'    => __( 'No shape configurations found in Trash.', 'cubelaunch' ),
    );

    $args = array(
        'labels'             => $labels,
        'public'             => false, 
        'publicly_queryable' => false, 
        'show_ui'            => true, 
        'show_in_menu'       => 'cubelaunch', 
        'query_var'          => false, 
        'rewrite'            => false, 
        'capability_type'    => 'post',
        'has_archive'        => false, 
        'hierarchical'       => false, 
        'menu_position'      => 25,    
        'menu_icon'          => 'dashicons-layout', 
        'supports'           => array( 'title' ), 
        'show_in_rest'       => true, 
    );

    register_post_type( 'cubelaunch_shape', $args ); 
}
add_action( 'init', 'cubelaunch_register_shape_post_type' );

/**
 * Adds meta boxes to the 'cubelaunch_shape' CPT edit screen.
 * Hooks into 'add_meta_boxes_cubelaunch_shape'.
 */
function cubelaunch_add_shape_meta_boxes() {
    add_meta_box(
        'cubelaunch_shape_config_metabox_id',       
        __( 'Shape Configuration', 'cubelaunch' ), 
        'cubelaunch_render_shape_config_metabox',    
        'cubelaunch_shape',                          
        'normal',                                    
        'high'                                       
    );
}
add_action( 'add_meta_boxes_cubelaunch_shape', 'cubelaunch_add_shape_meta_boxes' );

/**
 * Renders the content of the Shape Configuration meta box.
 * UPDATED for Data Source model.
 */
function cubelaunch_render_shape_config_metabox( $post ) {
    wp_nonce_field( 'cubelaunch_save_shape_meta_action', 'cubelaunch_shape_meta_nonce' );

    $shape_type = get_post_meta( $post->ID, '_cubelaunch_shape_type', true ) ?: 'cube';
    $bg_color   = get_post_meta( $post->ID, '_cubelaunch_background_color', true ) ?: '#000000';

    ?>
    <table class="form-table">
        <tbody>
            <tr>
                <th scope="row">
                    <label for="cubelaunch_shape_type_field">
                        <?php esc_html_e( 'Shape Type', 'cubelaunch' ); ?>
                    </label>
                </th>
                <td>
                    <select name="_cubelaunch_shape_type" id="cubelaunch_shape_type_field">
                        <option value="cube" <?php selected( $shape_type, 'cube' ); ?>>
                            <?php esc_html_e( 'Cube', 'cubelaunch' ); ?>
                        </option>
                        <option value="pyramid" <?php selected( $shape_type, 'pyramid' ); ?>>
                            <?php esc_html_e( 'Pyramid', 'cubelaunch' ); ?>
                        </option>
                    </select>
                    <p class="description">
                        <?php esc_html_e( 'Select the 3D shape. Changing this will reload face settings below (unsaved changes may be lost).', 'cubelaunch' ); ?>
                    </p>
                </td>
            </tr>

            <tr>
                <th scope="row">
                    <label for="cubelaunch_background_color_field">
                        <?php esc_html_e( 'Background Color', 'cubelaunch' ); ?>
                    </label>
                </th>
                <td>
                    <input
                        type="text"
                        id="cubelaunch_background_color_field"
                        name="_cubelaunch_background_color"
                        value="<?php echo esc_attr( $bg_color ); ?>"
                        class="cubelaunch-color-field"
                        data-default-color="#000000"
                    >
                    <p class="description">
                        <?php esc_html_e( 'Default background color for this shape instance.', 'cubelaunch' ); ?>
                    </p>
                </td>
            </tr>
        </tbody>
    </table>

    <hr>

    <h3><?php esc_html_e( 'Face Settings', 'cubelaunch' ); ?></h3>
    <div id="cubelaunch-face-fields-metabox">
        <?php
        $face_count  = ( $shape_type === 'pyramid' ) ? 5 : 6;
        $face_labels = ( $shape_type === 'pyramid' )
            ? [ 'Base', 'Side 1', 'Side 2', 'Side 3', 'Side 4' ]
            : [ 'Face 1', 'Face 2', 'Face 3', 'Face 4', 'Face 5', 'Face 6' ];

        echo '<table class="form-table cubelaunch-metabox-face-table">';
        for ( $i = 1; $i <= $face_count; $i++ ) {
            $field_prefix      = '_cubelaunch_';
            $face_label_base   = $face_labels[ $i - 1 ];
            $face_args         = [
                'context'      => 'metabox',
                'post_id'      => $post->ID,
                'face'         => $i,
                'label'        => $face_label_base,
                'shape'        => $shape_type,
                'field_prefix' => $field_prefix,
            ];
            $data_source_key   = $field_prefix . $shape_type . '_face_' . $i . '_data_source';
            $saved_data_source = get_post_meta( $post->ID, $data_source_key, true ) ?: 'none';

            // Separator row
            echo '<tr class="cubelaunch-face-separator">';
            echo '<td colspan="2" style="padding-top: 20px; padding-bottom: 5px; border-top: 1px solid #ddd;">';
            echo '<h4>' . esc_html( $face_label_base ) . '</h4>';
            echo '</td>';
            echo '</tr>';

            // Data Source field
            echo '<tr>';
            echo '<th scope="row"><label for="' . esc_attr( $data_source_key ) . '">' . esc_html__( 'Data Source', 'cubelaunch' ) . '</label></th>';
            echo '<td>';
            cubelaunch_render_metabox_field_data_source( $face_args );
            echo '</td>';
            echo '</tr>';

            // Media row (hidden if no data source)
            $style_rule = ( 'none' === $saved_data_source ) ? '' : 'display: none;';
            printf(
                '<tr class="cubelaunch-media-row"%s>',
                $style_rule ? ' style="' . esc_attr( $style_rule ) . '"' : ''
            );
            echo '<th scope="row"><label for="' . esc_attr( $field_prefix . $shape_type . '_face_' . $i . '_media_type' ) . '">' . esc_html__( 'Media (Image/Video)', 'cubelaunch' ) . '</label></th>';
            echo '<td>';
            cubelaunch_render_metabox_field_media( $face_args );
            echo '</td>';
            echo '</tr>';

            // Rotation placeholder (Pro feature)
            if ( $shape_type === 'cube' || ( $shape_type === 'pyramid' && $i !== 1 ) ) {
                $rotation_placeholder_id = $field_prefix . $shape_type . '_face_' . $i . '_rotation_placeholder';
                echo '<tr class="cubelaunch-rotation-row-placeholder">';
                echo '<th scope="row"><label for="' . esc_attr( $rotation_placeholder_id ) . '">' . esc_html__( 'Texture Rotation', 'cubelaunch' ) . '</label></th>';
                echo '<td>';
                echo '<select id="' . esc_attr( $rotation_placeholder_id ) . '" disabled style="min-width: 150px; background-color: #f0f0f1;">';
                echo '<option selected>' . esc_html__( 'Available in Pro', 'cubelaunch' ) . '</option>';
                echo '</select>';
                echo '<p class="description">' . esc_html__( 'Rotate image or video textures.', 'cubelaunch' ) . '</p>';
                echo '</td>';
                echo '</tr>';
            }

            // URL placeholder (Pro feature)
            $url_placeholder_id = $field_prefix . $shape_type . '_face_' . $i . '_url_placeholder';
            echo '<tr class="cubelaunch-url-row-placeholder">';
            echo '<th scope="row"><label for="' . esc_attr( $url_placeholder_id ) . '">' . esc_html__( 'Clickable URL', 'cubelaunch' ) . '</label></th>';
            echo '<td>';
            echo '<input type="text" id="' . esc_attr( $url_placeholder_id ) . '" disabled placeholder="' . esc_attr__( 'Available in Pro', 'cubelaunch' ) . '" style="width: 70%; background-color: #f0f0f1; opacity: 50%;">';
            echo '<p class="description">' . esc_html__( 'Make this face link to a URL.', 'cubelaunch' ) . '</p>';
            echo '</td>';
            echo '</tr>';
        }
        echo '</table>';
        ?>
    </div>
    <?php
}

// --- Meta Box Field Rendering Functions ---

// ** Media Field (Core Version - For CPT Metabox) **
function cubelaunch_render_metabox_field_media($args) {
    $post_id = $args['post_id'];
    $face    = $args['face'];
    $shape   = $args['shape'];
    $prefix  = $args['field_prefix'];

    $media_key      = $prefix . $shape . '_face_' . $face . '_media';
    $media_type_key = $prefix . $shape . '_face_' . $face . '_media_type';
    $media_url  = get_post_meta( $post_id, $media_key, true );
    $data_triangle_overlay = ($shape === 'pyramid' && $face !== 1) ? 'true' : 'false';

    $media_field_id   = $media_key;
    $media_field_name = $media_key;
    $media_type_field_id   = $media_type_key; 
    $media_type_field_name = $media_type_key; 
    $preview_div_id = $media_field_id . '_preview';

    ?>
    <div class="cubelaunch-face-field cubelaunch-media-fields" data-face="<?php echo esc_attr($face); ?>">

        <select
            id="<?php echo esc_attr($media_type_field_id); ?>_selector" 
            name="<?php echo esc_attr($media_type_field_name); ?>" 
            class="cubelaunch-media-type-selector"
            data-face="<?php echo esc_attr($face); ?>"
        >
            <option value="image" selected><?php esc_html_e('Image', 'cubelaunch'); ?></option>
            <option value="video" disabled><?php esc_html_e('Video (Available in Pro)', 'cubelaunch'); ?></option>
        </select>

        <input type="hidden" name="<?php echo esc_attr($media_type_field_name); ?>" value="image">

        <span style="margin: 0 10px;">|</span> 

        <input type="text"
               id="<?php echo esc_attr($media_field_id); ?>"
               name="<?php echo esc_attr($media_field_name); ?>"
               value="<?php echo esc_attr($media_url); ?>"
               style="width: 50%; margin-right: 5px;"
               placeholder="Enter Image URL or Upload" />

        <button type="button" class="button cubelaunch_upload_media_button"
            data-face="<?php echo esc_attr($face); ?>"
            data-field="<?php echo esc_attr($media_field_id); ?>"
            data-media-type="image"
            data-triangle-overlay="<?php echo esc_attr($data_triangle_overlay); ?>">
            <?php esc_html_e('Upload Image', 'cubelaunch'); ?>
        </button>

        <button type="button" class="button cubelaunch_remove_media_button" data-field="<?php echo esc_attr($media_field_id); ?>"><?php esc_html_e('Remove', 'cubelaunch'); ?></button>

        <div id="<?php echo esc_attr($preview_div_id); ?>" style="margin-top:10px;">
            <?php if ($media_url): ?>
                <img src="<?php echo esc_url($media_url); ?>" style="max-width:200px; height:auto;" alt="<?php echo esc_attr($args['label']); ?> <?php esc_attr_e('Media Preview', 'cubelaunch'); ?>">
            <?php endif; ?>
        </div>

        <?php if ($shape === 'pyramid' && $face !== 1): ?>
            <p class="description"><?php esc_html_e('Note: Media for pyramid sides will be cropped/masked into a triangle.', 'cubelaunch'); ?></p>
        <?php endif; ?>
    </div>
    <?php
} 

/**
 * Saves the meta‑box data for the “cubelaunch_shape” CPT (Core version).
 *
 * Handles Shape Type, Background Color, Image Media and cleans up any Pro‑only
 * meta when Pro is inactive.
 *
 * @param int     $post_id The ID of the post being saved.
 * @param WP_Post $post    The post object.
 * @return int|void Returns early if conditions fail; otherwise nothing.
 */
function cubelaunch_save_shape_meta( $post_id, $post ) {
	/* ───── Early‑exit security checks ───── */
	$nonce = isset( $_POST['cubelaunch_shape_meta_nonce'] )
        ? sanitize_text_field( wp_unslash( $_POST['cubelaunch_shape_meta_nonce'] ) )
        : '';

	if (
		! wp_verify_nonce( $nonce, 'cubelaunch_save_shape_meta_action' ) ||
		( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) ||
		! current_user_can( 'edit_post', $post_id ) ||
		( is_object( $post ) && 'cubelaunch_shape' !== $post->post_type ) ||
		( ! is_object( $post ) && 'cubelaunch_shape' !== get_post_type( $post_id ) )
	) {
		return $post_id;
	}

	$prefix = '_cubelaunch_'; /* meta‑key prefix */

	/* ───── Shape type ───── */
	$old_shape_type = get_post_meta( $post_id, "{$prefix}shape_type", true ) ?: 'cube';

	$shape_type = 'cube';
	if ( isset( $_POST[ "{$prefix}shape_type" ] ) ) {
		$submitted_shape = sanitize_text_field( wp_unslash( $_POST[ "{$prefix}shape_type" ] ) );
		if ( in_array( $submitted_shape, [ 'cube', 'pyramid' ], true ) ) {
			$shape_type = $submitted_shape;
		}
	}
	update_post_meta( $post_id, "{$prefix}shape_type", $shape_type );

	/* ───── Background colour ───── */
	if ( isset( $_POST[ "{$prefix}background_color" ] ) ) {
		$bg_color_value = sanitize_hex_color(
			wp_unslash( $_POST[ "{$prefix}background_color" ] )
		);
		if ( $bg_color_value ) {
			update_post_meta( $post_id, "{$prefix}background_color", $bg_color_value );
		} else {
			delete_post_meta( $post_id, "{$prefix}background_color" );
		}
	} else {
		delete_post_meta( $post_id, "{$prefix}background_color" );
	}

	/* ───── Per‑face data ───── */
	$face_count = ( 'pyramid' === $shape_type ) ? 5 : 6;
	$video_exts = [ 'mp4', 'webm', 'mov', 'ogv' ];

	for ( $i = 1; $i <= $face_count; $i++ ) {
		$data_source_key = "{$prefix}{$shape_type}_face_{$i}_data_source";
		$media_type_key  = "{$prefix}{$shape_type}_face_{$i}_media_type";
		$media_key       = "{$prefix}{$shape_type}_face_{$i}_media";

		update_post_meta( $post_id, $data_source_key, 'none' ); // Core always defaults to none

		/* Media‑type select (image only in Core) */
		if ( isset( $_POST[ $media_type_key ] ) ) {
			$media_type_raw = sanitize_key( wp_unslash( $_POST[ $media_type_key ] ) );
			update_post_meta( $post_id, $media_type_key, ( 'image' === $media_type_raw ? 'image' : 'image' ) );
		} else {
			update_post_meta( $post_id, $media_type_key, 'image' );
		}

		/* ───── Media URL ───── */
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        if ( isset( $_POST[ $media_key ] ) ) {
            // 1. Pull raw input once, unslash it immediately. 
            $media_raw = wp_unslash( $_POST[ $media_key ] );

            // 2. Trim + esc_url_raw() sanitises & validates the URL.
            $sanitized_value = esc_url_raw( trim( $media_raw ) );
        } else {
            $sanitized_value = '';
        }

        if ( '' !== $sanitized_value ) {
            $path           = wp_parse_url( $sanitized_value, PHP_URL_PATH );
            $file_extension = strtolower( pathinfo( $path, PATHINFO_EXTENSION ) );
            $video_exts     = [ 'mp4', 'webm', 'mov', 'ogv' ];

            if ( in_array( $file_extension, $video_exts, true ) ) {
                $sanitized_value = ''; // Core rejects video URLs
            }
        }

        if ( '' !== $sanitized_value ) {
            update_post_meta( $post_id, $media_key, $sanitized_value );
        } else {
            delete_post_meta( $post_id, $media_key );
        }

		/* Remove Pro‑only meta for this face */
		$pro_keys = [
			'_iex_symbol',
			'_coingecko_id',
			'_coingecko_vs_currency',
			'_coingecko_days',
			'_fallback_image',
			'_url',
			'_rotation',
		];
		foreach ( $pro_keys as $suffix ) {
			delete_post_meta( $post_id, "{$prefix}{$shape_type}_face_{$i}{$suffix}" );
		}
	}

	/* ───── Clean up old‑shape meta if the type was changed ───── */
	if ( $old_shape_type && $old_shape_type !== $shape_type ) {
		$other_face_count = ( 'pyramid' === $old_shape_type ) ? 5 : 6;
		$all_suffixes     = [
			'data_source',
			'media_type',
			'media',
			'iex_symbol',
			'coingecko_id',
			'coingecko_vs_currency',
			'coingecko_days',
			'fallback_image',
			'url',
			'rotation',
		];

		for ( $j = 1; $j <= $other_face_count; $j++ ) {
			foreach ( $all_suffixes as $suf ) {
				delete_post_meta( $post_id, "{$prefix}{$old_shape_type}_face_{$j}_{$suf}" );
			}
		}
	}
}
add_action( 'save_post_cubelaunch_shape', 'cubelaunch_save_shape_meta', 10, 2 );



/**
 * AJAX handler to retrieve HTML for face fields in the CPT metabox (Core Version).
 * Called when the shape type is changed in the 'cubelaunch_shape' CPT editor.
 * Outputs Core fields and placeholders for Pro features.
 * Hooks into 'wp_ajax_cubelaunch_get_metabox_face_fields'.
 */
function cubelaunch_get_metabox_face_fields_ajax_handler() {
    check_ajax_referer( 'cubelaunch_admin_nonce', 'security' );

    if ( ! current_user_can( 'edit_posts' ) ) {
        wp_send_json_error( [ 'message' => esc_html__( 'Permission denied.', 'cubelaunch' ) ], 403 );
        return;
    }

    $shape   = isset( $_POST['shape'] ) ? sanitize_key( $_POST['shape'] ) : 'cube'; 
    $post_id = isset( $_POST['post_id'] )  ? intval( $_POST['post_id'] )   : 0;

    if ( $post_id <= 0 || ! in_array( $shape, [ 'cube', 'pyramid' ], true ) ) { 
        wp_send_json_error( [ 'message' => esc_html__( 'Invalid input.', 'cubelaunch' ) ], 400 );
        return;
    }

    if ( ! current_user_can( 'edit_post', $post_id ) ) {
        wp_send_json_error( [ 'message' => esc_html__( 'Permission denied for this post.', 'cubelaunch' ) ], 403 );
        return;
    }

    ob_start();

    $face_count  = ( $shape === 'pyramid' ) ? 5 : 6;
    $face_labels = ( $shape === 'pyramid' )
        ? [ 'Base', 'Side 1', 'Side 2', 'Side 3', 'Side 4' ]
        : [ 'Face 1', 'Face 2', 'Face 3', 'Face 4', 'Face 5', 'Face 6' ];

    echo '<table class="form-table cubelaunch-metabox-face-table">';
    for ( $i = 1; $i <= $face_count; $i++ ) {
        $field_prefix    = '_cubelaunch_';
        $face_label_base = $face_labels[ $i - 1 ];

        $face_args = [
            'context'      => 'metabox_ajax',
            'post_id'      => $post_id,
            'face'         => $i,
            'label'        => $face_label_base,
            'shape'        => $shape,
            'field_prefix' => $field_prefix,
        ];

        echo '<tr class="cubelaunch-face-separator">';
        echo '<td colspan="2" style="padding-top: 20px; padding-bottom: 5px; border-top: 1px solid #ddd;">';
        echo '<h4>' . esc_html( $face_label_base ) . '</h4>';
        echo '</td>';
        echo '</tr>';

        $field_id = $field_prefix . $shape . '_face_' . $i . '_data_source';
        echo '<tr>';
        echo '<th scope="row"><label for="' . esc_attr( $field_id ) . '">' . esc_html__( 'Data Source', 'cubelaunch' ) . '</label></th>';
        echo '<td>';
        cubelaunch_render_metabox_field_data_source( $face_args );
        echo '</td>';
        echo '</tr>';

        $field_id = $field_prefix . $shape . '_face_' . $i . '_media_type';
        echo '<tr class="cubelaunch-media-row">';
        echo '<th scope="row"><label for="' . esc_attr( $field_id ) . '">' . esc_html__( 'Media (Image/Video)', 'cubelaunch' ) . '</label></th>';
        echo '<td>';
        cubelaunch_render_metabox_field_media( $face_args );
        echo '</td>';
        echo '</tr>';

        if ( $shape === 'cube' || ( $shape === 'pyramid' && $i !== 1 ) ) {
            $rotation_placeholder_id = $field_prefix . $shape . '_face_' . $i . '_rotation_placeholder';
            echo '<tr class="cubelaunch-rotation-row-placeholder">';
            echo '<th scope="row"><label for="' . esc_attr( $rotation_placeholder_id ) . '">' . esc_html__( 'Texture Rotation', 'cubelaunch' ) . '</label></th>';
            echo '<td>';
            echo '<select id="' . esc_attr( $rotation_placeholder_id ) . '" disabled style="min-width: 150px; background-color: #f0f0f1;">';
            echo '<option selected>' . esc_html__( 'Available in Pro', 'cubelaunch' ) . '</option>';
            echo '</select>';
            echo '<p class="description">' . esc_html__( 'Rotate image or video textures.', 'cubelaunch' ) . '</p>';
            echo '</td>';
            echo '</tr>';
        }

        $url_placeholder_id = $field_prefix . $shape . '_face_' . $i . '_url_placeholder';
        echo '<tr class="cubelaunch-url-row-placeholder">';
        echo '<th scope="row"><label for="' . esc_attr( $url_placeholder_id ) . '">' . esc_html__( 'Clickable URL', 'cubelaunch' ) . '</label></th>';
        echo '<td>';
        echo '<input type="text" id="' . esc_attr( $url_placeholder_id ) . '" disabled placeholder="' . esc_attr__( 'Available in Pro', 'cubelaunch' ) . '" style="width: 70%; background-color: #f0f0f1; opacity: 50%;">';
        echo '<p class="description">' . esc_html__( 'Make this face link to a URL.', 'cubelaunch' ) . '</p>';
        echo '</td>';
        echo '</tr>';
    }
    echo '</table>';

    $html_output = ob_get_clean();

    wp_send_json_success( [ 'html' => $html_output ] );
}
add_action( 'wp_ajax_cubelaunch_get_metabox_face_fields', 'cubelaunch_get_metabox_face_fields_ajax_handler' );


/**
 * Helper function to retrieve and structure shape configuration (CORE VERSION).
 * Gathers only free feature data (Shape, BG Color, Image Media).
 *
 * @param int $post_id The ID of the CPT post OR 0 for global settings.
 * @return array|false The configuration array or false if invalid ID/context.
 */
function cubelaunch_get_shape_configuration( $post_id = 0 ) {

    $config_source = ($post_id > 0) ? 'cpt' : 'global';
    $options = []; 

    if ($config_source === 'cpt') {
        if ( get_post_type( $post_id ) !== 'cubelaunch_shape' || get_post_status( $post_id ) !== 'publish' ) {
       //     if (defined('WP_DEBUG') && WP_DEBUG) {
       //         error_log("CubeLaunch Core (get_shape_configuration): CPT ID {$post_id} is invalid or not published. Cannot load configuration.");
       //     }
             return false;
         }
         $prefix = '_cubelaunch_';
         $get_setting = function($key) use ($post_id) {
             return get_post_meta($post_id, $key, true);
         };
         $shape_type = $get_setting($prefix.'shape_type') ?: 'cube';
         $options[$prefix.'shape_type'] = $shape_type;
         $options[$prefix.'background_color'] = $get_setting($prefix.'background_color');

    } else {
        $global_options = get_option('cubelaunch_settings');
        if (!is_array($global_options)) $global_options = [];
        $options = $global_options;
        $prefix = ''; 
        $get_setting = function($key) use ($options) {
            return $options[$key] ?? null;
        };

        $shape_type = $get_setting('selected_shape') ?: 'cube';
        $options[$prefix.'shape_type'] = $shape_type; 
        $options[$prefix.'background_color'] = $get_setting('background_color');
    }

    $bg_color_key = $prefix . 'background_color';
    $config = [
        'postId'          => $post_id,
        'configSource'    => $config_source,
        'selectedShape'   => sanitize_key($shape_type), 
        'backgroundColor' => isset($options[$bg_color_key]) ? sanitize_hex_color($options[$bg_color_key]) : '#000000',
        'faceMedia'       => [],
        'faceUrls'        => [], 
        'faceRotations'   => null, 
    ];

    $face_count = ($shape_type === 'pyramid') ? 5 : 6;
    $default_texture_url = plugins_url('cubetexture.png', __FILE__);

    $config['faceUrls'] = array_fill(0, $face_count, '');

    for ( $i = 1; $i <= $face_count; $i++ ) {
        $face_index = $i - 1;
        $media_key          = $prefix . $shape_type . '_face_' . $i . '_media';
        $media_url = $get_setting($media_key);

    
        $final_media_url = $default_texture_url; 
        $final_media_type = 'image'; 
        $final_fallback_url = ''; 

        if ( ! empty( $media_url ) ) {
            $path           = wp_parse_url( $media_url, PHP_URL_PATH );       
            $file_extension = strtolower( pathinfo( $path, PATHINFO_EXTENSION ) );

            $video_extensions = [ 'mp4', 'webm', 'mov', 'ogv' ];

            if ( ! in_array( $file_extension, $video_extensions, true ) ) {
                $final_media_url = $media_url;
            }
        }

        $config['faceMedia'][$face_index] = [
            'url'      => esc_url($final_media_url),
            'type'     => $final_media_type, 
            'fallback' => $final_fallback_url, 
        ];

    } 
    return apply_filters('cubelaunch_get_shape_configuration', $config, $post_id);
}

/*
Handles the [cubelaunch_shape] shortcode to display a configured CubeLaunch shape.
Usage: [cubelaunch_shape id="123"]
@param array $atts Shortcode attributes. Expects 'id' for the CPT shape configuration.
@return string HTML output for the shape instance or an error comment.
*/
function cubelaunch_shape_shortcode_handler( $atts ) {

    // Merge shortcode attributes
    $atts = shortcode_atts(
        [
            'id'    => 0,
            'class' => '',
        ],
        $atts,
        'cubelaunch_shape'
    );

    $shape_config_id = intval( $atts['id'] );

    // Multi-class support: sanitize each class, ensure uniqueness
    $user_class_raw = trim( $atts['class'] );
    $classes = array_filter( preg_split( '/\s+/', $user_class_raw ) );
    $classes = array_map( 'sanitize_html_class', $classes );
    $classes = array_unique( $classes );
    $user_class = implode( ' ', $classes );

    // Build IDs and class lists
    $instance_id = 'cubelaunch-instance-' . $shape_config_id . '-' . wp_rand( 1000, 9999 );
    $canvas_id   = $instance_id . '-canvas';

    $wrapper_classes = [ 'cubelaunch-embedded-shape' ];
    $canvas_classes  = [ 'cubelaunch-canvas' ];
    if ( $user_class ) {
        $wrapper_classes[] = $user_class;
        $canvas_classes[]  = $user_class;
    }

    /* --- Customizer / Widgets / Page-Builder placeholder --- */
    if (
        ( function_exists( 'is_customize_preview' ) && is_customize_preview() )
        || ( is_admin() && isset( $GLOBALS['pagenow'] ) && $GLOBALS['pagenow'] === 'widgets.php' )
        || ( defined( 'ELEMENTOR_VERSION' ) && class_exists( '\Elementor\Plugin' )
            && \Elementor\Plugin::$instance->editor->is_edit_mode() )
    ) {
        $placeholder_msg = sprintf(
            /* translators: 1: shortcode example, 2: CSS example */
            __( 'CubeLaunch dimensions preview – shape spins and zooms (pinch) within it on the front-end. Save and view the page to see your 3D shape. Too big? Add a class on the shortcode, e.g. %1$s, and set max-width in Custom CSS, e.g. %2$s', 'cubelaunch' ),
            '[cubelaunch_shape id="705" class="my-cube"]',
            '.my-cube.cubelaunch-canvas {max-width:450px;}'
        );

        return sprintf(
            '<div class="%1$s cubelaunch-placeholder" id="%2$s" data-config-id="%3$d" style="position:relative;display:block;max-width:750px;margin:0 auto;">' .
                /* canvas */
                '<canvas id="%4$s" class="%5$s" data-buf-w="1600" data-buf-h="1600" style="background:#f0f8ff;border:1px solid #ccc;display:block;width:clamp(150px,75vmin,750px);height:auto;aspect-ratio:1/1;"></canvas>' .
                /* overlay note */
                '<span class="cubelaunch-placeholder-note" style="position:absolute;left:50%%;bottom:8px;transform:translateX(-50%%);width:90%%;max-width:calc(100%% - 16px);font-size:13px;line-height:1.3;text-align:center;color:#888;background:rgba(255,255,255,0.8);backdrop-filter:blur(2px);padding:4px 6px;border-radius:4px;">%6$s</span>' .
            '</div>',
            esc_attr( implode( ' ', $wrapper_classes ) ),
            esc_attr( $instance_id ),
            $shape_config_id,
            esc_attr( $canvas_id ),
            esc_attr( implode( ' ', $canvas_classes ) ),
            $placeholder_msg
        );
    }


    // ----------- FRONT-END PATH BELOW (unchanged) -----------
    if ( function_exists( 'cubelaunch_do_enqueue_scripts' ) ) {
        cubelaunch_do_enqueue_scripts();
    }
    if ( function_exists( 'cubelaunch_pro_maybe_enqueue_frontend_assets' ) ) {
        cubelaunch_pro_maybe_enqueue_frontend_assets();
    }

    if ( $shape_config_id <= 0 ) {
        return '<!-- CubeLaunch Shape Shortcode: Invalid ID -->';
    }
    $config = cubelaunch_get_shape_configuration( $shape_config_id );
    if ( ! $config ) {
        return '<!-- CubeLaunch Shape Shortcode: Config not found for ID ' . esc_html( $shape_config_id ) . ' -->';
    }

    $js_data = [
        'canvasId'          => $canvas_id,
        'config'            => $config,
        'configOverride'    => [],
        'defaultTextureUrl' => plugins_url( 'cubetexture.png', CUBELAUNCH_MAIN_FILE ),
        'context'           => 'shortcode',
    ];

    $output  = sprintf(
        '<div class="%s" id="%s" data-config-id="%s" style="position: relative;">',
        esc_attr( implode( ' ', $wrapper_classes ) ),
        esc_attr( $instance_id ),
        esc_attr( $shape_config_id )
    );
    $output .= sprintf(
        '<canvas id="%s" class="%s" width="1600" height="1600"></canvas>',
        esc_attr( $canvas_id ),
        esc_attr( implode( ' ', $canvas_classes ) )
    );
    $output .= '</div>';

    $js_template =
        '(function(){' . "\n" .
        '    const id = %s;' . "\n" .
        '    const data = %s;' . "\n\n" .
        '    window.cubelaunchDelayedInit = window.cubelaunchDelayedInit || [];' . "\n" .
        '    window.cubelaunchDelayedInit.push({id: id, data: data});' . "\n\n" .
        '    if (typeof window.CubeLaunchWebGL === "object" && typeof window.CubeLaunchWebGL.initInstance === "function") {' . "\n" .
        '        window.CubeLaunchWebGL.initInstance(id, data);' . "\n" .
        '    }' . "\n" .
        '})();' . "\n" .
        '/*# sourceURL=cubelaunch-inline-%s.js */';

    $javascript_string = sprintf(
    $js_template,
    wp_json_encode( $instance_id ),
    wp_json_encode( $js_data, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES ),
    esc_js( $instance_id )
    );

    $base_handle = wp_script_is( 'cubelaunch-pro-webgl', 'enqueued' )
    ? 'cubelaunch-pro-webgl'
    : 'cubelaunch-webgl';

    /**
     * Register a tiny bootstrap handle that depends on the chosen WebGL bundle.
     * We use a unique handle per instance so multiple shapes on a page each get their init.
     * Empty src, footer = true.
     */
    $init_handle = 'cubelaunch-init-' . $instance_id;

    wp_register_script( $init_handle, '', [ $base_handle ], CUBELAUNCH_CORE_VERSION, true );
    wp_add_inline_script( $init_handle, $javascript_string, 'after' );
    wp_enqueue_script( $init_handle );

        return $output;
    }
add_shortcode( 'cubelaunch_shape', 'cubelaunch_shape_shortcode_handler' );





/**
 * Adds custom columns (ID, Shortcode) to the 'cubelaunch_shape' CPT list table.
 * Hooks into 'manage_cubelaunch_shape_posts_columns'.
 *
 * @param array $columns An array of existing columns.
 * @return array An array of columns with custom columns added.
 */
function cubelaunch_add_shape_columns( $columns ) {
    $new_columns = array();
    foreach ( $columns as $key => $title ) {
        $new_columns[$key] = $title;
        if ( $key === 'title' ) { 
            $new_columns['cubelaunch_post_id'] = __( 'ID', 'cubelaunch' );
            $new_columns['cubelaunch_shortcode'] = __( 'Shortcode', 'cubelaunch' );
        }
    }
    return $new_columns;
}
add_filter( 'manage_cubelaunch_shape_posts_columns', 'cubelaunch_add_shape_columns' );

/**
 * Displays the content for custom columns in the 'cubelaunch_shape' CPT list table.
 * Hooks into 'manage_cubelaunch_shape_posts_custom_column'.
 *
 * @param string $column  The name of the current column.
 * @param int    $post_id The ID of the current post.
 */
function cubelaunch_display_shape_columns( $column, $post_id ) {
    switch ( $column ) {
        case 'cubelaunch_post_id':
            echo intval( $post_id ); 
            break;

        case 'cubelaunch_shortcode':
            $shortcode = sprintf( '[cubelaunch_shape id="%d"]', intval( $post_id ) );
            echo '<input type="text" value="' . esc_attr( $shortcode ) . '" readonly onfocus="this.select();" style="width: 100%; min-width: 200px; background:#f0f0f1;">';
            echo '<p class="description" style="margin-top: 3px;">' . esc_html__('Copy and paste this shortcode into your posts or pages.', 'cubelaunch') . '</p>';
            break;
    }
}
add_action( 'manage_cubelaunch_shape_posts_custom_column', 'cubelaunch_display_shape_columns', 10, 2 );

/**
 * Makes the custom 'ID' column sortable in the 'cubelaunch_shape' CPT list table.
 * Hooks into 'manage_edit-cubelaunch_shape_sortable_columns'.
 *
 * @param array $columns An array of sortable columns.
 * @return array An array of sortable columns with the 'ID' column added.
 */
 function cubelaunch_make_id_column_sortable( $columns ) {
     $columns['cubelaunch_post_id'] = 'ID'; 
     return $columns;
 }
 add_filter( 'manage_edit-cubelaunch_shape_sortable_columns', 'cubelaunch_make_id_column_sortable' );

/**
 * Registers the 'cubelaunch/shape' Gutenberg block.
 * Uses block.json for metadata and specifies a server-side render callback.
 * Hooks into 'init'.
 */
function cubelaunch_register_block() {
    if ( ! function_exists('cubelaunch_render_shape_block') ) {
        // if ( defined('WP_DEBUG') && WP_DEBUG && defined('WP_DEBUG_LOG') && WP_DEBUG_LOG ) {
        //     error_log('CubeLaunch Core ERROR: cubelaunch_render_shape_block function does not exist when trying to register block! Block registration will fail.');
        // }
        return;
    }

    if ( function_exists( 'register_block_type' ) ) {
        $block_path = plugin_dir_path( __FILE__ ) . 'build/block';
        $block_args = array(
            'render_callback' => 'cubelaunch_render_shape_block',
        );
        $result = register_block_type( $block_path, $block_args );

        // --- Debugging Log ---
        // if ( defined('WP_DEBUG') && WP_DEBUG && defined('WP_DEBUG_LOG') && WP_DEBUG_LOG ) {
        //     if ($result instanceof WP_Block_Type) {
        //         error_log('CubeLaunch Core DEBUG: Block type "cubelaunch/shape" registered. Render callback specified in args: ' . (isset($result->render_callback) && is_callable($result->render_callback) ? 'VALID' : 'INVALID or MISSING'));
        //     } else {
        //         error_log('CubeLaunch Core DEBUG: FAILED to register block type "cubelaunch/shape". Result: ' . print_r($result, true));
        //     }
        // }
    } else {
        // if ( defined('WP_DEBUG') && WP_DEBUG && defined('WP_DEBUG_LOG') && WP_DEBUG_LOG ) { 
        //     error_log('CubeLaunch Core WARNING: register_block_type function does not exist! Block cannot be registered.');
        // }
    }
}
add_action( 'init', 'cubelaunch_register_block' );


/**
 * Server-side rendering function for the CubeLaunch Shape block.
 *
 * @param array    $attributes Block attributes.
 * @param string   $content    Block default content (not used).
 * @param WP_Block $block      Block instance (not strictly used here but available).
 * @return string The rendered block HTML.
 */
function cubelaunch_render_shape_block( $attributes, $content, $block ) {

    /* --------------------------------
     * 1) Enqueue frontend assets
     * -------------------------------- */
    if ( function_exists( 'cubelaunch_do_enqueue_scripts' ) ) {
        cubelaunch_do_enqueue_scripts();
    }
    if ( function_exists( 'cubelaunch_pro_maybe_enqueue_frontend_assets' ) ) {
        cubelaunch_pro_maybe_enqueue_frontend_assets();
    }

    /* --------------------------------
     * 2) Read attributes
     * -------------------------------- */
    $shape_id    = isset( $attributes['shapeId'] ) ? intval( $attributes['shapeId'] ) : 0;
    $size_preset = isset( $attributes['sizePreset'] ) ? sanitize_key( $attributes['sizePreset'] ) : 'medium';
    $caption     = isset( $attributes['caption'] ) ? $attributes['caption'] : '';

    // Append our size class once; WP adds base/user/align classes.
    $extra_classes = $size_preset ? 'is-size-' . $size_preset : '';

    /* --------------------------------
     * 3) Build wrapper attributes string once
     *    - get_block_wrapper_attributes() returns an already-escaped attribute string
     *    - Provide an escaped fallback for very old WP installs
     * -------------------------------- */
    if ( function_exists( 'get_block_wrapper_attributes' ) ) {
        $wrapper_attrs_str = get_block_wrapper_attributes( [
            'class' => $extra_classes,
        ] );
    } else {
        $classes           = array_filter( [ 'wp-block-cubelaunch-shape', $extra_classes ] );
        $wrapper_attrs_str = 'class="' . esc_attr( implode( ' ', $classes ) ) . '"';
    }

    /* --------------------------------
     * 4) Early returns – keep size class so your CSS still applies
     * -------------------------------- */
    if ( $shape_id <= 0 ) {
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_block_wrapper_attributes() output is already escaped; fallback is esc_attr()'d.
        return sprintf(
            '<div %s><p>%s</p></div>',
            $wrapper_attrs_str,
            esc_html__( 'CubeLaunch Shape: No shape selected. Please choose a shape in the block settings.', 'cubelaunch' )
        );
    }

    $config = cubelaunch_get_shape_configuration( $shape_id );
    if ( ! $config ) {
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_block_wrapper_attributes() output is already escaped; fallback is esc_attr()'d.
        return sprintf(
            '<div %s><p>%s</p></div>',
            $wrapper_attrs_str,
            sprintf(
                /* translators: %s is the numeric post‑ID of the CubeLaunch shape. */
                esc_html__( 'CubeLaunch Shape: Configuration for ID %s not found or invalid.', 'cubelaunch' ),
                absint( $shape_id )
            )
        );
    }

    /* --------------------------------
     * 5) Background override
     * -------------------------------- */
    $final_bg_color = $config['backgroundColor'];
    if ( ! empty( $attributes['overrideBackgroundColor'] ) ) {
        $sanitized = sanitize_hex_color( '#' . ltrim( $attributes['overrideBackgroundColor'], '#' ) );
        if ( $sanitized ) {
            $final_bg_color = $sanitized;
        }
    }

    /* --------------------------------
     * 6) IDs (avoid duplicating id when/if "anchor" support is used)
     * -------------------------------- */
    $instance_id       = 'cubelaunch-instance-' . $shape_id . '-' . wp_rand( 10000, 99999 );
    $canvas_id         = $instance_id . '-canvas';
    $has_anchor        = ! empty( $attributes['anchor'] );             // Only true if block.json enables "anchor"
    $wrapper_id_for_js = $has_anchor ? $attributes['anchor'] : $instance_id;

    /* --------------------------------
     * 7) Data for inline init
     * -------------------------------- */
    $js_data_for_inline = [
        'canvasId'          => $canvas_id,
        'config'            => $config,
        'configOverride'    => [ 'backgroundColor' => $final_bg_color ],
        'defaultTextureUrl' => plugins_url( 'cubetexture.png', defined( 'CUBELAUNCH_MAIN_FILE' ) ? CUBELAUNCH_MAIN_FILE : __FILE__ ),
        'context'           => 'block',
    ];

    /* --------------------------------
     * 8) Markup
     * -------------------------------- */
    ob_start();
    ?>
    <figure <?php
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_block_wrapper_attributes() returns an escaped attribute string; fallback is escaped.
        echo $wrapper_attrs_str;
    ?>
        <?php if ( ! $has_anchor ) : // If anchor support is present, WP outputs id automatically. ?>
            id="<?php echo esc_attr( $instance_id ); ?>"
        <?php endif; ?>
        data-config-id="<?php echo esc_attr( $shape_id ); ?>">
        <div class="cubelaunch-canvas-wrapper" style="position: relative;">
            <canvas id="<?php echo esc_attr( $canvas_id ); ?>" width="1600" height="1600"></canvas>
        </div>
        <?php if ( trim( $caption ) !== '' ) : ?>
            <figcaption class="wp-element-caption"><?php echo wp_kses_post( $caption ); ?></figcaption>
        <?php endif; ?>
    </figure>
    <?php
    $figure_html = ob_get_clean();

    /* --------------------------------
     * 9) Inline init script
     * -------------------------------- */
    $js_template = implode( "\n", [
        '(function(){',
        '    const id   = %s;',
        '    const data = %s;',
        '',
        '    window.cubelaunchDelayedInit = window.cubelaunchDelayedInit || [];',
        '    window.cubelaunchDelayedInit.push( { id, data } );',
        '',
        '    if ( typeof window.CubeLaunchWebGL === "object" &&',
        '         typeof window.CubeLaunchWebGL.initInstance === "function" ) {',
        '        window.CubeLaunchWebGL.initInstance( id, data );',
        '    }',
        '})();',
        '/*# sourceURL=cubelaunch-inline-%s.js */',
    ] );

    $javascript_string = sprintf(
        $js_template,
        wp_json_encode( $wrapper_id_for_js ),
        wp_json_encode( $js_data_for_inline, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES ),
        esc_js( $instance_id )
    );

    $base_handle = wp_script_is( 'cubelaunch-pro-webgl', 'enqueued' )
    ? 'cubelaunch-pro-webgl'
    : 'cubelaunch-webgl';

    $init_handle = 'cubelaunch-init-' . $instance_id;

    wp_register_script( $init_handle, '', [ $base_handle ], CUBELAUNCH_CORE_VERSION, true );
    wp_add_inline_script( $init_handle, $javascript_string, 'after' );
    wp_enqueue_script( $init_handle );

    return $figure_html; 
}



/**
 * Contextual admin notice on the CubeLaunch CPT list table with
 * a persistent "Don't show again" option and a link to docs.
 */
function cubelaunch_cpt_list_table_info_notice() {
    // Only show to users who can edit posts
    if ( ! current_user_can( 'edit_posts' ) ) {
        return;
    }

    // Only on the CPT list table screen
    if ( ! function_exists( 'get_current_screen' ) ) {
        return;
    }
    $screen = get_current_screen();
    if ( ! $screen || $screen->id !== 'edit-cubelaunch_shape' || $screen->post_type !== 'cubelaunch_shape' ) {
        return;
    }

    // Per-user persistent dismiss (bump suffix to re-show after major changes)
    $dismiss_meta_key = 'cl_hide_cpt_mobile_notice_v1';
    if ( get_user_meta( get_current_user_id(), $dismiss_meta_key, true ) ) {
        return;
    }

    // Build dismiss URL for *this* page (preserves paging/search filters)
    $dismiss_url = wp_nonce_url(
        add_query_arg( 'cl_dismiss_cpt_notice', '1' ), // current URL + flag
        'cl_dismiss_cpt_notice'
    );

    // Documentation URL (external)
    $doc_url = 'https://digibrief.com/cubelaunch-mobile-sizing-scroll-rails-complete-guide/';
    ?>
    <div class="notice notice-info is-dismissible cubelaunch-cpt-info-notice" style="margin-top:10px;margin-bottom:15px;">
        <p style="margin-bottom:6px;">
            <strong><?php echo esc_html__( 'CubeLaunch tips', 'cubelaunch' ); ?>:</strong>
            <?php
            echo wp_kses_post(
                __( 'Create your 3D shape configurations here. Add them to posts or pages via the <strong>“CubeLaunch Shape”</strong> block, or paste the shortcode into widgets, page builders, or the classic editor.', 'cubelaunch' )
            );
            ?>
        </p>

        <p style="margin-bottom:6px;">
            <?php
            echo esc_html__(
                'On phones we auto-limit cube size and add slim “scroll rails” around the canvas so pages still scroll naturally.',
                'cubelaunch'
            );
            ?>
            <a href="<?php echo esc_url( $doc_url ); ?>" target="_blank" rel="noopener noreferrer">
                <?php echo esc_html__( 'Read the guide →', 'cubelaunch' ); ?>
            </a>
        </p>

        <p style="margin-top:0;margin-bottom:0;">
            <?php echo esc_html__( 'Per‑instance sizing (example):', 'cubelaunch' ); ?>
            <code>.promo-cube{ --cl-mobile-size: 78vw; --cl-rail-width: 0; }</code>
            <?php
            // Show a literal shortcode example (not executed)
            $shortcode_example = '&#91;cubelaunch_shape id="123" class="promo-cube"&#93;';
            echo wp_kses_post(
                '<br>' .
                __( 'Add a class on the block (Advanced → Additional CSS class) or on the shortcode:', 'cubelaunch' ) .
                ' <code>' . $shortcode_example . '</code>'
            );
            ?>
            &nbsp;|&nbsp;<a href="<?php echo esc_url( $dismiss_url ); ?>">
                <?php echo esc_html__( 'Don’t show again', 'cubelaunch' ); ?>
            </a>
        </p>
    </div>
    <?php
}
add_action( 'admin_notices', 'cubelaunch_cpt_list_table_info_notice' );


/**
 * Handle the persistent dismiss of the CPT notice.
 */
function cubelaunch_cpt_notice_handle_dismiss() {
    if ( ! is_admin() ) {
        return;
    }

    $dismiss = isset( $_GET['cl_dismiss_cpt_notice'] )
        ? sanitize_key( wp_unslash( $_GET['cl_dismiss_cpt_notice'] ) )
        : '';

    if ( '1' !== $dismiss ) {
        return; 
    }

    $nonce = isset( $_GET['_wpnonce'] )
        ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) )
        : '';

    if ( ! $nonce || ! wp_verify_nonce( $nonce, 'cl_dismiss_cpt_notice' ) ) {
        return;
    }

    // Persist dismissal for this user.
    update_user_meta( get_current_user_id(), 'cl_hide_cpt_mobile_notice_v1', 1 );

    $redirect = wp_get_referer();
    if ( ! $redirect ) {
        $redirect = admin_url();
    }
    $redirect = remove_query_arg( array( 'cl_dismiss_cpt_notice', '_wpnonce' ), $redirect );
    wp_safe_redirect( esc_url_raw( $redirect ) );
    exit;
}
add_action( 'admin_init', 'cubelaunch_cpt_notice_handle_dismiss' );




// -----------------------------------------------------------------------------
// Fix Customizer/Edit Widgets “edit pencil” overlay bug
// and size/center the CubeLaunch placeholder sanely in admin previews.
// -----------------------------------------------------------------------------
//
// What this does:
// 1. Disables CSS transforms on CubeLaunch wrappers so WP's blue edit icons
//    position correctly (prevents the “frozen pencil” bug).
// 2. Makes the placeholder wrapper shrink to its contents and center itself.
// 3. Forces the <canvas> to be a square and centered, ignoring the intrinsic
//    300×150 size (since we removed width/height attrs in preview).
// 4. Scopes everything to Customizer/Widgets only — front‑end CSS is untouched.
// -----------------------------------------------------------------------------

/**
 * Customizer PREVIEW shim – runs in the preview iframe only.
 */
function cubelaunch_customizer_preview_shim() {
    if ( ! function_exists( 'is_customize_preview' ) || ! is_customize_preview() ) {
        return;
    }

    wp_register_style( 'cubelaunch-customizer-shim', false, [], CUBELAUNCH_CORE_VERSION );
    wp_enqueue_style(  'cubelaunch-customizer-shim' );

    $css = '
    /* Stop transforms so edit bubbles don’t freeze */
    .cubelaunch-embedded-shape{ transform: none !important; }

    /* Wrapper: shrink-wrap, center, and stack children vertically */
    .cubelaunch-placeholder{
    display: inline-flex;          /* stack note below canvas */
    flex-direction: column;
    align-items: center;
    gap: 8px;                      /* space between canvas and note */
    margin-inline: auto;           /* center the whole wrapper */
    max-width: 750px;
    width: fit-content;
    position: relative;
    }

    @supports not (width: fit-content){
    .cubelaunch-placeholder{
        display: inline-flex;        /* still flex, but fallback width */
        width: auto;
    }
    }

    /* Canvas: square and centered */
    .cubelaunch-placeholder canvas{
    width: clamp(150px, 75vmin, 750px);
    height: auto;
    aspect-ratio: 1 / 1;
    display: block;
    margin: 0 auto;
    box-sizing: border-box;
    }

    /* Note: always under the square, centered */
    .cubelaunch-placeholder-note{
    text-align: center;
    max-width: 100%;
    line-height: 1.3;
    }
';
    wp_add_inline_style( 'cubelaunch-customizer-shim', $css );
}
add_action( 'customize_preview_init', 'cubelaunch_customizer_preview_shim' );

/**
 * Classic Widgets (widgets.php) shim.
 */
function cubelaunch_widgets_screen_shim( $hook ) {
    if ( $hook !== 'widgets.php' ) {
        return;
    }

    wp_register_style( 'cubelaunch-widget-shim', false, [], CUBELAUNCH_CORE_VERSION );
    wp_enqueue_style(  'cubelaunch-widget-shim' );

    $css = '
    /* Stop transforms so edit bubbles don’t freeze */
    .cubelaunch-embedded-shape{ transform: none !important; }

    /* Wrapper: shrink-wrap, center, and stack children vertically */
    .cubelaunch-placeholder{
    display: inline-flex;          /* stack note below canvas */
    flex-direction: column;
    align-items: center;
    gap: 8px;                      /* space between canvas and note */
    margin-inline: auto;           /* center the whole wrapper */
    max-width: 750px;
    width: fit-content;
    position: relative;
    }

    @supports not (width: fit-content){
    .cubelaunch-placeholder{
        display: inline-flex;        /* still flex, but fallback width */
        width: auto;
    }
    }

    /* Canvas: square and centered */
    .cubelaunch-placeholder canvas{
    width: clamp(150px, 75vmin, 750px);
    height: auto;
    aspect-ratio: 1 / 1;
    display: block;
    margin: 0 auto;
    box-sizing: border-box;
    }

    /* Note: always under the square, centered */
    .cubelaunch-placeholder-note{
    text-align: center;
    max-width: 100%;
    line-height: 1.3;
    }
';
    wp_add_inline_style( 'cubelaunch-widget-shim', $css );
}
add_action( 'admin_enqueue_scripts', 'cubelaunch_widgets_screen_shim' );

/**
 * CubeLaunch mobile CSS variables injector (values only).
 *
 * Prints a tiny inline block that defines:
 *   --cl-mobile-size-*
 *   --cl-rail-width     (left/right rails)
 *   --cl-rail-height    (top/bottom rails)
 *
 * No media queries or pseudo-element rules here; those live in cubelaunch-coming-soon.css.
 * Developers can override the numbers via the `cubelaunch_mobile_css` filter.
 */
function cubelaunch_inject_mobile_css_values_only() {
    static $done = false;
    if ( $done ) return;
    $done = true;

    // Ensure our base stylesheet handle exists so inline CSS has a target.
    if ( ! wp_style_is( 'cubelaunch-style', 'enqueued' ) ) {
        if ( wp_style_is( 'cubelaunch-style', 'registered' ) ) {
            wp_enqueue_style( 'cubelaunch-style' );
        } else {
            wp_register_style( 'cubelaunch-style', false, [], CUBELAUNCH_CORE_VERSION );
            wp_enqueue_style(  'cubelaunch-style' );
        }
    }

    // Defaults (can be changed via filter).
    $defaults = [
        'sizes' => [
            'default' => '85vw',
            'small'   => '70vw',
            'medium'  => '85vw',
            'large'   => '90vw',
        ],
        'rail_width'     => '15%', // left/right rails (CSS)
        'rail_height'    => '15%', // top/bottom rails (JS helper uses this)
        'breakpoint'     => 600,   // px
        'enable_rails_x' => true,  // left/right rails (CSS is always present; set width 0% to "off")
        'enable_rails_y' => true,  // top/bottom rails (JS overlay adds these)
        // Back-compat: if a caller passes 'enable_rails', mirror to both axes:
    ];

    $args = apply_filters( 'cubelaunch_mobile_css', $defaults );
    if ( array_key_exists( 'enable_rails', $args ) ) {
        $args['enable_rails_x'] = $args['enable_rails_y'] = (bool) $args['enable_rails'];
    }

    // Scrub units to safe values.
    $scrub = static function( $v ){ return preg_replace( '/[^0-9.%vwvhpx]/', '', (string) $v ); };

    $sizes = array_merge( $defaults['sizes'], is_array( $args['sizes'] ?? null ) ? $args['sizes'] : [] );
    foreach ( $sizes as $k => $v ) { $sizes[$k] = $scrub( $v ); }

    $rail_width  = $scrub( $args['rail_width']  ?? $defaults['rail_width'] );
    $rail_height = $scrub( $args['rail_height'] ?? $defaults['rail_height'] );

    $css  = "/* CubeLaunch mobile variables (values-only) */\n";
    $css .= ":root{\n";
    $css .= "  --cl-mobile-size-default: {$sizes['default']};\n";
    $css .= "  --cl-mobile-size-small:   {$sizes['small']};\n";
    $css .= "  --cl-mobile-size-medium:  {$sizes['medium']};\n";
    $css .= "  --cl-mobile-size-large:   {$sizes['large']};\n";
    $css .= "  --cl-rail-width:          {$rail_width};\n";
    $css .= "  --cl-rail-height:         {$rail_height};\n";
    $css .= "}\n";

    wp_add_inline_style( 'cubelaunch-style', $css );

    // Expose a few values to other hooks (e.g., to feed JS config if desired).
    $GLOBALS['cubelaunch_mobile_css_last_args'] = [
        'breakpoint'     => (int)($args['breakpoint']     ?? $defaults['breakpoint']),
        'enable_rails_x' => ! empty($args['enable_rails_x']),
        'enable_rails_y' => ! empty($args['enable_rails_y']),
    ];
}
add_action( 'wp_enqueue_scripts', 'cubelaunch_inject_mobile_css_values_only', 120 );

/**
 * Optionally pass the mobile rails config into the shared JS payload.
 * (Useful if other front-end scripts want to read the same values.)
 */
add_filter( 'cubelaunch_frontend_shared_data', function( $data ) {
    $d = $GLOBALS['cubelaunch_mobile_css_last_args'] ?? null;

    $data['mobileRails'] = [
        'breakpoint'      => (int)  ($d['breakpoint']     ?? 600),
        'enableSides'     => (bool) ($d['enable_rails_x'] ?? true),
        'enableTopBottom' => (bool) ($d['enable_rails_y'] ?? true),
    ];
    return $data;
}, 20 );




/**
 * Ensure cubelaunch-webgl *and* cubelaunch-pro-webgl have type="module" and defer even if an optimiser strips them.
 */
function cubelaunch_force_module_attr( $tag, $handle, $src ) {
	// Match BOTH script handles
	if (
		in_array( $handle, [ 'cubelaunch-webgl', 'cubelaunch-pro-webgl' ], true )
		&& strpos( $tag, 'type="module"' ) === false
	) {
		$tag = str_replace( '<script ', '<script type="module" defer ', $tag );
	}
	return $tag;
}
add_filter( 'script_loader_tag', 'cubelaunch_force_module_attr', 99, 3 );


