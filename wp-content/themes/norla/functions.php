<?php
define( 'CHILD_THEME_NORLA_VERSION', '1.0.0' );
function child_enqueue_styles() {
	wp_enqueue_style( 'norla-theme-css', get_stylesheet_directory_uri() . '/style.css', array('astra-theme-css'), CHILD_THEME_NORLA_VERSION, 'all' );
	wp_enqueue_style( 'sohib-style', get_stylesheet_directory_uri() . '/sohib-style.css');
}
add_action( 'wp_enqueue_scripts', 'child_enqueue_styles', 15 );

// Include custom function files
require_once get_stylesheet_directory() . '/inc/theme-edits.php';
require_once get_stylesheet_directory() . '/inc/product-page.php';
require_once get_stylesheet_directory() . '/inc/checkout-edits.php';
require_once get_stylesheet_directory() . '/inc/landing-page-cpt.php';
require_once get_stylesheet_directory() . '/inc/offers.php';
require_once get_stylesheet_directory() . '/inc/transparent-header.php';