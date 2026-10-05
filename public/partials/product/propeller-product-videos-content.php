<?php
if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! function_exists( 'propeller_v2_video_embed_url' ) ) {
    /**
     * Normalise a video share URL into an embeddable iframe URL.
     *
     * YouTube "watch" and "youtu.be" pages send X-Frame-Options: SAMEORIGIN and
     * cannot be shown in an <iframe>; only the /embed/ form can. Same idea for Vimeo.
     */
    function propeller_v2_video_embed_url( $uri ) {
        $uri = trim( (string) $uri );
        if ( $uri === '' ) {
            return $uri;
        }

        // youtu.be/ID, youtube.com/watch?v=ID, /embed/ID, /shorts/ID, /v/ID, /live/ID
        // (also matches m.youtube.com and youtube-nocookie.com). Leave already-embeddable
        // /embed/ URLs untouched so we don't strip their query params.
        if ( strpos( $uri, '/embed/' ) === false && preg_match(
            '~(?:youtu\.be/|youtube(?:-nocookie)?\.com/(?:watch\?(?:.*&)?v=|shorts/|live/|v/))([A-Za-z0-9_-]{11})~i',
            $uri,
            $m
        ) ) {
            return 'https://www.youtube.com/embed/' . $m[1];
        }

        // vimeo.com/VIDEO_ID or vimeo.com/VIDEO_ID/PRIVACY_HASH (channels/... share links too).
        // Preserve the privacy hash as ?h= so unlisted/private videos still play.
        // Leave existing player.vimeo.com/video/ URLs untouched.
        if ( strpos( $uri, 'player.vimeo.com' ) === false
            && preg_match( '~vimeo\.com/(?:[\w-]+/){0,2}(\d+)(?:/([A-Za-z0-9]+))?~i', $uri, $m ) ) {
            $embed = 'https://player.vimeo.com/video/' . $m[1];
            if ( ! empty( $m[2] ) ) {
                $embed .= '?h=' . $m[2];
            }
            return $embed;
        }

        return $uri;
    }
}
?>
<div class="row">
    <div class="col-12">
        <h3><?php echo esc_html( __("Videos", 'propeller-ecommerce-v2') ); ?></h3>
    </div>
    <div class="col-12">
        <?php 
            if ($product->has_videos()) { 
                foreach ($product->videos as $vid) {
        ?>
            <?php $embed_url = propeller_v2_video_embed_url( $vid->videos[0]->uri ); ?>
            <div class="mb-4 embed-responsive embed-responsive-16by9 video">
                <iframe class="embed-responsive-item" src="<?php echo esc_url($embed_url); ?>" title="<?php echo esc_attr( isset($vid->alt) && count($vid->alt) && !empty($vid->alt[0]->value) ? $vid->alt[0]->value : $vid->videos[0]->uri ); ?>" allowfullscreen></iframe>
            </div>
        <?php
                }
        } else { ?>
            <p><?php echo esc_html( __('No videos', 'propeller-ecommerce-v2') ); ?></p>
        <?php } ?>
    </div>
</div>