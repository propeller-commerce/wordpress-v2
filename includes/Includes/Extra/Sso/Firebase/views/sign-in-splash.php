<?php
if ( ! defined( 'ABSPATH' ) ) exit; ?>
<div id="firebase-auth-container" class="firebase-sso-container">
    <div class="firebase-auth-splash">
        <h2><?php echo esc_html(__('Sign in with SSO', 'propeller-ecommerce-v2')); ?></h2>

        <div id="firebase-status-message" class="alert" style="display: none;"></div>

        <div class="sso-providers">

            <!-- Auth0 Provider -->
            <button type="button" class="btn-green btn-proceed sso-provider-btn" id="auth0-login-btn">
                <i class="fab fa-auth0"></i>
                <?php echo esc_html(__('Sign in with Auth0', 'propeller-ecommerce-v2')); ?>
            </button>

            <?php /*
            <!-- Google Provider -->
            <button type="button" class="btn-green btn-proceed sso-provider-btn" id="google-login-btn">
                <i class="fab fa-google"></i>
                <?php echo __('Sign in with Google', 'propeller-ecommerce-v2'); ?>
            </button>

            <!-- Microsoft/Azure AD Provider -->
            <button type="button" class="btn-green btn-proceed sso-provider-btn" id="microsoft-login-btn">
                <i class="fab fa-microsoft"></i>
                <?php echo __('Sign in with Microsoft', 'propeller-ecommerce-v2'); ?>
            </button>

            <!-- OKTA Provider -->
            <button type="button" class="btn-green btn-proceed sso-provider-btn" id="okta-login-btn">
                <i class="fas fa-building"></i>
                <?php echo __('Sign in with OKTA', 'propeller-ecommerce-v2'); ?>
            </button>

            <!-- MockSAML Provider -->
            <button type="button" class="btn-green btn-proceed sso-provider-btn" id="mocksaml-login-btn">
                <i class="fas fa-key"></i>
                <?php echo __('Sign in with MockSAML', 'propeller-ecommerce-v2'); ?>
            </button>
            */ ?>
        </div>

        <div id="firebase-loading" class="text-center" style="display: none;">
            <div class="spinner-border" role="status">
                <span class="sr-only"><?php echo esc_html(__('Loading...', 'propeller-ecommerce-v2')); ?></span>
            </div>
            <p id="loading-message"><?php echo esc_html(__('Authenticating...', 'propeller-ecommerce-v2')); ?></p>
        </div>
    </div>
</div>
