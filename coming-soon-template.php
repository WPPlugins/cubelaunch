<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
/*
Template Name: CubeLaunch Coming Soon Template
*/

// Retrieve options once at the top
// RENAMED VARIABLES to satisfy PrefixAllGlobals check
$cubelaunch_options = get_option('cubelaunch_settings');
if (!is_array($cubelaunch_options)) {
    $cubelaunch_options = [];
}
$cubelaunch_title_text = isset($cubelaunch_options['cubelaunch_title']) ? $cubelaunch_options['cubelaunch_title'] : '';
$cubelaunch_about_text = isset($cubelaunch_options['cubelaunch_about_text']) ? $cubelaunch_options['cubelaunch_about_text'] : '';
$cubelaunch_show_title = !empty($cubelaunch_options['display_title']) && !empty($cubelaunch_title_text);
$cubelaunch_show_about = !empty($cubelaunch_options['display_about_text']) && !empty($cubelaunch_about_text);
$cubelaunch_show_form  = !empty($cubelaunch_options['display_subscription_form']);

// Get the General Text Color setting (provide a default)
$cubelaunch_text_color = isset($cubelaunch_options['text_color']) ? sanitize_hex_color($cubelaunch_options['text_color']) : '#FFFFFF'; // Default to white

?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title><?php echo esc_html( get_bloginfo( 'name' ) ); ?> – <?php esc_html_e( 'Coming Soon', 'cubelaunch' ); ?></title>
    <?php wp_head(); ?>
</head>
<body <?php body_class('cubelaunch-coming-soon-active'); ?>>
<?php wp_body_open(); ?>

<?php // --- ADD SVG DEFINITIONS EARLY --- ?>
    <svg width="0" height="0" style="position:absolute;z-index:-1;overflow:hidden;">
      <defs>
        <filter id="cubelaunch-noise-filter">
          <feTurbulence
            id="cubelaunch-noise-turbulence"
            type="fractalNoise"
            baseFrequency="0.005 0.01"
            numOctaves="2"
            stitchTiles="stitch"
            result="noise" />
          <feColorMatrix in="noise" type="matrix"
            values="1 0 0 0 0
                    0 1 0 0 0
                    0 0 1 0 0
                    0 0 0 0.25 0"
            result="alphanoise" />
          <feBlend in="SourceGraphic" in2="alphanoise" mode="multiply" />

          <!-- Animation -->
          <animate
            xlink:href="#cubelaunch-noise-turbulence"
            href="#cubelaunch-noise-turbulence"
            attributeName="baseFrequency"
            dur="60s"
            keyTimes="0;0.5;1"
            values="0.005 0.01; 0.01 0.005; 0.005 0.01"
            repeatCount="indefinite" />
        </filter>
      </defs>
    </svg>
    <?php // --- END SVG DEFINITIONS --- ?>

    <div id="cubelaunch-coming-soon-overlay">
        <div id="cubelaunch-container">

            <?php // --- Display Title ---
            if ( $cubelaunch_show_title ): ?>
                <header class="cubelaunch-title">
                    <?php // Apply the General Text Color as an inline style to the H1 ?>
                    <h1 style="color: <?php echo esc_attr( $cubelaunch_text_color ); ?>;">
                        <?php
                            // Output sanitized title. Use nl2br() if needed.
                            echo wp_kses_post( nl2br( $cubelaunch_title_text ) );
                        ?>
                    </h1>
                </header>
            <?php endif; ?>

            <main class="cubelaunch-main">
                <?php echo do_shortcode('[cubelaunch_canvas]'); ?>
            </main>

            <?php // --- Display About Text ---
            if ( $cubelaunch_show_about ) : ?>
                <section id="about-section" class="cubelaunch-about">
                    <!-- Apply the General Text Color as an inline style -->
                    <div class="cubelaunch-text" style="color: <?php echo esc_attr( $cubelaunch_text_color ); ?>;">
                        <?php
                            echo wp_kses_post( wpautop( $cubelaunch_about_text ) );
                        ?>
                    </div>
                </section>
            <?php endif; ?>

            <?php // --- Display Subscription Form ---
            if ( $cubelaunch_show_form ): // $show_form is still controlled by 'display_subscription_form' checkbox
                $cubelaunch_form_code = isset($cubelaunch_options['subscription_form_integration']) ? $cubelaunch_options['subscription_form_integration'] : '';
            ?>
                <section id="subscription-section" class="cubelaunch-subscription">
                    <?php
                    if ( !empty($cubelaunch_form_code) ) {
                        echo do_shortcode( wp_kses_post( $cubelaunch_form_code ) ); // Process shortcodes and sanitize
                    } else {
                        // Optional: Display a message if the form code is empty but display is checked
                        echo '<p style="color:' . esc_attr( $cubelaunch_text_color ) . ';">' . esc_html__( '[Subscription form content to be configured in settings.]', 'cubelaunch' ) . '</p>';
                    }
                    ?>
                </section>
            <?php endif; ?>

        </div><!-- /#cubelaunch-container -->

    </div><!-- /#cubelaunch-coming-soon-overlay -->
    <?php
    /* ---------- CubeLaunch credit link ---------- */
    if ( ! empty( $cubelaunch_options['show_credit_link'] ) ) {

        // Only show when the user has enabled it (default is off in .org).
        // If explicitly opted in, allow referrer (strict policy) and remove nofollow/noreferrer.
        $cubelaunch_opted_in = ! empty( $cubelaunch_options['credit_link_opted_in'] );

        $cubelaunch_rel_attr = $cubelaunch_opted_in
            ? 'ugc noopener'
            : 'nofollow ugc noopener noreferrer';

        $cubelaunch_ref_policy = $cubelaunch_opted_in
            ? 'strict-origin-when-cross-origin'
            : 'no-referrer';

        printf(
    '<footer class="cubelaunch-credit"
             style="position:fixed;
                    bottom:.25rem;
                    left:1.25rem;
                    z-index:10001;
                    line-height:1;
                    opacity:.55;">
         <a href="%1$s"
            target="_blank"
            rel="%2$s"
            referrerpolicy="%5$s"
            style="font-size:0.75rem;
                   color:%3$s !important;  /* ← Coming Soon chosen text color */
                   text-decoration:none;">
             🚀 %4$s
         </a>
     </footer>',
    esc_url( 'https://digibrief.com/' ),
    esc_attr( $cubelaunch_rel_attr ),
    esc_attr( $cubelaunch_text_color ),
    esc_html__( 'Powered by CubeLaunch', 'cubelaunch' ),
    esc_attr( $cubelaunch_ref_policy )
);
    }
    /* ---------- /credit link ---------- */
    ?>

    <?php wp_footer(); ?>

</body>
</html>




