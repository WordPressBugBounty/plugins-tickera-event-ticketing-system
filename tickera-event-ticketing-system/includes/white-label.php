<?php
/**
 * White label (define( 'TICKET_PLUGIN_TITLE', 'Event Tickets' ) in wp-config.php): the chosen name
 * instead of "Tickera" in every text of Tickera and its add-ons (admin screens, notices, the
 * Plugins screen), not only in the menu.
 *
 * @since 4.0.0.0
 */
namespace Tickera;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * The name the site shows for Tickera.
 *
 * @return string
 */
function white_label_name() {
    return ( defined( 'TICKET_PLUGIN_TITLE' ) && '' !== trim( (string) \TICKET_PLUGIN_TITLE ) ) ? trim( (string) \TICKET_PLUGIN_TITLE ) : 'Tickera';
}

/**
 * A text with the white label name instead of "Tickera" (WordPress and WooCommerce texts left alone).
 *
 * @param string $text   Translated text.
 * @param string $domain Text domain.
 * @return string
 */
function white_label_text( $text, $domain = '' ) {
    if ( ! is_string( $text ) || false === strpos( $text, 'Tickera' ) || 'default' === $domain || 'woocommerce' === $domain ) {
        return $text;
    }
    return str_replace( 'Tickera', white_label_name(), $text );
}

/**
 * Plugins screen: the white label name in the names, descriptions and author of Tickera's plugins.
 *
 * @param array $plugins Plugin data by file.
 * @return array
 */
function white_label_plugins( $plugins ) {
    foreach ( (array) $plugins as $file => $data ) {
        if ( ! is_array( $data ) ) {
            continue;
        }
        $ours = false;
        foreach ( array( 'Name', 'Author', 'TextDomain' ) as $k ) {
            if ( isset( $data[ $k ] ) && false !== stripos( (string) $data[ $k ], 'tickera' ) ) {
                $ours = true;
            }
        }
        if ( ! $ours ) {
            continue;
        }
        foreach ( array( 'Name', 'Title', 'Description', 'Author', 'AuthorName' ) as $k ) {
            if ( isset( $data[ $k ] ) && is_string( $data[ $k ] ) ) {
                $plugins[ $file ][ $k ] = str_replace( 'Tickera', white_label_name(), $data[ $k ] );
            }
        }
    }
    return $plugins;
}

if ( 'Tickera' !== white_label_name() ) {
    add_filter( 'gettext', function ( $translation, $text, $domain ) { return white_label_text( $translation, $domain ); }, 20, 3 );
    add_filter( 'gettext_with_context', function ( $translation, $text, $context, $domain ) { return white_label_text( $translation, $domain ); }, 20, 4 );
    add_filter( 'ngettext', function ( $translation, $single, $plural, $number, $domain ) { return white_label_text( $translation, $domain ); }, 20, 5 );
    add_filter( 'ngettext_with_context', function ( $translation, $single, $plural, $number, $context, $domain ) { return white_label_text( $translation, $domain ); }, 20, 6 );
    add_filter( 'all_plugins', __NAMESPACE__ . '\\white_label_plugins' );
}
