<?php
if ( ! defined( 'ABSPATH' ) ) exit;

// Emitted through the WordPress API rather than a hand-written <script> tag.
// wp_add_inline_script() is not usable here: this partial is printed from
// wp_footer, after the enqueue queue for propeller-firebase-auth has already
// been flushed, so the attachment would be silently dropped.
wp_print_inline_script_tag(
    'window.propellerFirebaseConfig = ' . wp_json_encode($config) . ';'
);
