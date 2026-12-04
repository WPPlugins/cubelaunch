<?php
// Public Coming Soon requests, document title and shared instance localization.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** Read a relative request target without decoding its path or query. */
function cubelaunch_request_uri() {
    if ( ! isset( $_SERVER['REQUEST_URI'] ) || ! is_string( $_SERVER['REQUEST_URI'] ) ) {
        return '';
    }
    $uri = wp_unslash( $_SERVER['REQUEST_URI'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized below; retain original only to reject lossy normalization.
    $sanitized = sanitize_url( $uri );
    // Do not let stripped characters turn a different target into the root/login.
    return $uri === $sanitized ? $sanitized : '';
}

/** Preserve the GET default and normalize valid HTTP method tokens consistently. */
function cubelaunch_request_method() {
    if ( ! isset( $_SERVER['REQUEST_METHOD'] ) || ! is_string( $_SERVER['REQUEST_METHOD'] ) ) {
        return 'GET';
    }
    return strtoupper( sanitize_key( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) );
}

/** Match a filtered local authentication URL without exempting every root query. */
function cubelaunch_request_matches_auth_url( $url ) {
    if ( ! is_string( $url ) || '' === $url ) {
        return false;
    }
    $host = wp_parse_url( $url, PHP_URL_HOST );
    if ( $host && strtolower( $host ) !== strtolower( (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) ) ) {
        return false; // An external SSO URL does not exempt a same-named local page.
    }
    $uri = cubelaunch_request_uri();
    $path = wp_parse_url( $uri, PHP_URL_PATH );
    $auth_path = wp_parse_url( $url, PHP_URL_PATH );
    if ( ! is_string( $path ) || ! is_string( $auth_path ) || rtrim( $path, '/' ) !== rtrim( $auth_path, '/' ) ) {
        return false;
    }
    $home_path = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
    if ( rtrim( $auth_path, '/' ) !== rtrim( $home_path, '/' ) ) {
        return true; // The auth slug also handles reset/logout queries and redirects.
    }
    $query = wp_parse_url( $url, PHP_URL_QUERY );
    $required = [];
    if ( is_string( $query ) ) {
        parse_str( $query, $required );
    }
    // WordPress validates nonce age and redirect targets itself. They do not
    // identify the login route and may legitimately differ between auth steps.
    unset( $required['_wpnonce'], $required['_wp_http_referer'], $required['redirect_to'], $required['reauth'] );
    $query = wp_parse_url( $uri, PHP_URL_QUERY );
    $submitted = [];
    if ( is_string( $query ) ) {
        parse_str( $query, $submitted );
    }
    foreach ( $required as $key => $value ) {
        if ( ! array_key_exists( $key, $submitted ) || $submitted[ $key ] !== $value ) {
            return false;
        }
    }
    return ! empty( $required );
}

function cubelaunch_is_authentication_request() {
    if ( in_array( $GLOBALS['pagenow'] ?? '', [ 'wp-login.php', 'wp-register.php', 'wp-signup.php', 'wp-activate.php' ], true ) ) {
        return true;
    }
    $uri = cubelaunch_request_uri();
    $path = wp_parse_url( $uri, PHP_URL_PATH );
    $admin_path = wp_parse_url( admin_url(), PHP_URL_PATH );
    if ( is_string( $path ) && is_string( $admin_path ) && '' !== rtrim( $admin_path, '/' ) ) {
        $admin_path = rtrim( $admin_path, '/' );
        if ( $path === $admin_path || 0 === strpos( $path, $admin_path . '/' ) ) {
            return true;
        }
    }
    foreach ( [ wp_login_url(), wp_lostpassword_url(), wp_registration_url(), wp_logout_url() ] as $url ) {
        if ( cubelaunch_request_matches_auth_url( $url ) ) {
            return true;
        }
    }
    return false;
}

/** One visitor/request decision shared by the gate and frontend assets. */
function cubelaunch_should_gate_public_request() {
    $options = get_option( 'cubelaunch_settings', [] );
    if ( ! is_array( $options ) || empty( $options['enable_coming_soon'] ) ) {
        return false;
    }
    $method = cubelaunch_request_method();
    if ( ! in_array( $method, [ 'GET', 'HEAD' ], true )
        || is_admin() || wp_doing_ajax() || wp_doing_cron()
        || ( defined( 'WP_CLI' ) && WP_CLI )
        || cubelaunch_is_authentication_request() ) {
        return false;
    }
    /**
     * Exempt only the unusual admin/login route that a site integration needs.
     * @param bool   $bypass      Whether this request is exempt (default false).
     * @param string $request_uri Current request URI, including its query string.
     * @param string $method      Current GET/HEAD method.
     */
    if ( apply_filters( 'cubelaunch_coming_soon_bypass_request', false, cubelaunch_request_uri(), $method ) ) {
        return false;
    }
    return ! current_user_can( 'manage_options' );
}

/** Runs before priority-0 frontend responders, including feeds and redirects. */
function cubelaunch_gate_public_frontend() {
    if ( is_robots() || is_favicon() || ! cubelaunch_should_gate_public_request() ) {
        return;
    }
    // REST has its own JSON error policy, even if another caller fires this hook.
    if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
        return;
    }
    $home = home_url( '/' );
    $root_path = wp_parse_url( $home, PHP_URL_PATH );
    $root_path = is_string( $root_path ) && '' !== $root_path ? $root_path : '/';
    $request_uri = cubelaunch_request_uri();
    nocache_headers();
    // Query-driven routes (including /?p=... and the early probe) are hidden too.
    if ( $request_uri !== $root_path ) {
        wp_safe_redirect( $home, 302, 'CubeLaunch' );
        exit;
    }
    status_header( 200 );
    if ( 'HEAD' === cubelaunch_request_method() ) {
        exit;
    }
    $GLOBALS['cubelaunch_coming_soon_document'] = true;
    // Our standalone template owns its title; prevent WordPress emitting a second.
    remove_action( 'wp_head', '_wp_render_title_tag', 1 );
    require plugin_dir_path( CUBELAUNCH_MAIN_FILE ) . 'coming-soon-template.php';
    exit;
}
add_action( 'template_redirect', 'cubelaunch_gate_public_frontend', -1000 );

/** Keep WordPress's robots response, without its automatic hidden sitemap link. */
function cubelaunch_coming_soon_prepare_robots() {
    $options = get_option( 'cubelaunch_settings', [] );
    if ( is_array( $options ) && ! empty( $options['enable_coming_soon'] ) ) {
        remove_filter( 'robots_txt', [ wp_sitemaps_get_server(), 'add_robots' ], 0 );
    }
}
add_action( 'do_robotstxt', 'cubelaunch_coming_soon_prepare_robots' );

/** Block anonymous REST reads without replacing authentication or write handlers. */
function cubelaunch_gate_public_rest_request( $result, $server, $request ) {
    if ( ! in_array( $request->get_method(), [ 'GET', 'HEAD' ], true )
        || is_user_logged_in() || ! cubelaunch_should_gate_public_request()
        || is_wp_error( $result ) ) {
        return $result;
    }
    /**
     * Exempt a specific public integration request, normally by get_route().
     * @param bool            $allowed Whether this anonymous read may proceed.
     * @param WP_REST_Request $request The current REST request.
     */
    if ( apply_filters( 'cubelaunch_coming_soon_allow_rest_request', false, $request ) ) {
        return $result;
    }
    nocache_headers();
    return new WP_Error(
        'cubelaunch_coming_soon',
        __( 'Public API access is temporarily unavailable while this site is coming soon.', 'cubelaunch' ),
        [ 'status' => 503 ]
    );
}
add_filter( 'rest_pre_dispatch', 'cubelaunch_gate_public_rest_request', PHP_INT_MAX, 3 );

/** Separate from the visible title and the shared Core/Pro settings array. */
function cubelaunch_get_coming_soon_title_suffix() {
    $suffix = get_option( 'cubelaunch_coming_soon_title_suffix', __( 'Coming Soon', 'cubelaunch' ) );
    return is_string( $suffix ) ? $suffix : '';
}

function cubelaunch_sanitize_coming_soon_title_suffix( $value ) {
    // options.php updates every registered option in this group, even when the
    // API/license form omitted this field. Omitted and deliberately blank differ.
    if ( null === $value && cubelaunch_is_settings_form_submission() ) {
        return cubelaunch_get_coming_soon_title_suffix();
    }
    return is_string( $value ) ? sanitize_text_field( $value ) : '';
}

function cubelaunch_browser_title_suffix_render() {
    printf(
        '<input type="text" name="cubelaunch_coming_soon_title_suffix" value="%s" class="regular-text">',
        esc_attr( cubelaunch_get_coming_soon_title_suffix() )
    );
    echo '<p class="description">' . esc_html__( 'Displayed after the site title in browser tabs and search results. Leave blank to use the site title alone.', 'cubelaunch' ) . '</p>';
}

function cubelaunch_get_coming_soon_document_title() {
    $site_title = get_bloginfo( 'name' );
    $suffix = cubelaunch_get_coming_soon_title_suffix();
    return '' === $suffix ? $site_title : $site_title . ' – ' . $suffix;
}

function cubelaunch_filter_coming_soon_document_title( $title ) {
    return ! empty( $GLOBALS['cubelaunch_coming_soon_document'] )
        ? cubelaunch_get_coming_soon_document_title() : $title;
}
add_filter( 'pre_get_document_title', 'cubelaunch_filter_coming_soon_document_title', 99 );
add_filter( 'wp_title', 'cubelaunch_filter_coming_soon_document_title', 99 );

/** Localize after Pro can select its bundle, including older Pro installations. */
function cubelaunch_localize_coming_soon_data() {
    if ( ! cubelaunch_should_gate_public_request() ) {
        return;
    }
    $handle = wp_script_is( 'cubelaunch-pro-webgl', 'enqueued' ) ? 'cubelaunch-pro-webgl' : 'cubelaunch-webgl';
    if ( ! wp_script_is( $handle, 'enqueued' ) ) {
        return;
    }
    $config = cubelaunch_get_shape_configuration( 0 );
    if ( $config ) {
        wp_localize_script( $handle, 'cubelaunchData', [
            'canvasId' => 'cubelaunch-instance-coming-soon-canvas',
            'config' => $config,
            'configOverride' => [],
            'context' => 'coming_soon',
        ] );
    }
}
add_action( 'wp_enqueue_scripts', 'cubelaunch_localize_coming_soon_data', 40 );
