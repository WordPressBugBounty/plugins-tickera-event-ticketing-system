<?php
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

if ( ! function_exists( 'tickera_add_filter' ) ) {

    function tickera_add_filter( $hook_name, $callback, $priority = 10, $arguments = 1, $deprecated_hook_name = '', $support_deprecated_hook = true ) {
        
        add_filter( $hook_name, $callback, $priority, $arguments );

        // Continue to register deprecated hook if supported.
        if ( $deprecated_hook_name && $support_deprecated_hook ) {

            if ( is_array( $deprecated_hook_name ) ) {

                array_map( function( $name ) use ( $hook_name, $callback, $priority, $arguments ) {
                    $deprecated_name = sanitize_text_field( $name );
                    if ( ! has_filter( $deprecated_name, $callback ) ) {
                        add_filter( $deprecated_name, $callback, $priority, $arguments );
                    }
                }, $deprecated_hook_name );

            } else {

                $deprecated_name = sanitize_text_field( $deprecated_hook_name );
                if ( ! has_filter( $deprecated_name, $callback ) ) {
                    add_filter( $deprecated_name, $callback, $priority, $arguments );
                }
            }
        }
    }
}

if ( ! function_exists( 'tickera_add_action' ) ) {

    function tickera_add_action( $hook_name, $callback, $priority = 10, $arguments = 1, $deprecated_hook_name = '', $support_deprecated_hook = true ) {

        add_action( $hook_name, $callback, $priority, $arguments );

        // Continue to register deprecated hook if supported.
        if ( $deprecated_hook_name && $support_deprecated_hook ) {

            if ( is_array( $deprecated_hook_name ) ) {

                array_map( function( $name ) use ( $hook_name, $callback, $priority, $arguments ) {
                    $deprecated_name = sanitize_text_field( $name );
                    if ( ! has_action( $deprecated_name, $callback ) ) {
                        add_action( $deprecated_name, $callback, $priority, $arguments );
                    }
                }, $deprecated_hook_name );

            } else {

                $deprecated_name = sanitize_text_field( $deprecated_hook_name );
                if ( ! has_action( $deprecated_name, $callback ) ) {
                    add_action( $deprecated_name, $callback, $priority, $arguments );
                }
            }
        }
    }
}

if ( ! function_exists( 'tickera_apply_filters' ) ) {

    function tickera_apply_filters( $hook_name, $value ) {
        $args = array_slice( func_get_args(), 2 );
        $clean_hook_name = preg_replace( '/^(tc_|tickera_)/', '', $hook_name );

        if ( ! in_array( $clean_hook_name, [ 'the_content', 'the_title', 'the_excerpt', 'the_content_filtered' ] ) ) {
            // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound
            $value = apply_filters( $clean_hook_name, $value, ...$args );
        }

        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
        $value = apply_filters( 'tc_' . $clean_hook_name, $value, ...$args );

        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound
        return apply_filters( $hook_name, $value, ...$args );
    }
}

if ( ! function_exists( 'tickera_do_action' ) ) {

    function tickera_do_action( $hook_name ) {
        $args = array_slice( func_get_args(), 1 );
        $clean_hook_name = preg_replace( '/^(tc_|tickera_)/', '', $hook_name );

        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound
        do_action( $clean_hook_name, ...$args );

        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
        do_action( 'tc_' . $clean_hook_name, ...$args );

        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound
        do_action( $hook_name, ...$args );
    }
}

/**
 * Check which radio value should be checked in the cart form
 *
 * @param type $field
 * @param type $field_value
 * @param type $field_values
 * @param $field_name
 * @param bool $ticket_type
 * @param bool $owner_index
 * @return boolean
 *
 * Deprecated function "tc_cart_field_get_radio_value_checked".
 * New function "tickera_cart_field_get_radio_value_checked"
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_cart_field_get_radio_value_checked' ) ) {

    function tickera_cart_field_get_radio_value_checked( $field, $field_value, $field_values, $field_name, $ticket_type = false, $owner_index = false ) {

        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Cart field helper only reads submitted checkout values for form state.
        if ( ! $_POST ) {
            return false;
        }

        $result = false;

        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Cart radio field is sanitized before checking selected state.
        if ( isset( $_POST[ $field_name ] ) ) {

            // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Cart radio field is sanitized before checking selected state.
            if ( is_array( $_POST[ $field_name ] ) ) {
                // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized within tickera_sanitize_array().
                $posted_value = tickera_sanitize_array( wp_unslash( $_POST[ $field_name ] ), false, true );
                $posted_value = isset( $posted_value[ $ticket_type ][ $owner_index ] ) ? sanitize_text_field( $posted_value[ $ticket_type ][ $owner_index ] ) : ( isset( $field[ 'field_default_value' ] ) ? sanitize_text_field( $field[ 'field_default_value' ] ) : '' );

            } else {
                // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Cart radio field is sanitized before checking selected state.
                $posted_value = sanitize_text_field( wp_unslash( $_POST[ $field_name ] ) );
            }
        }

        if ( isset( $posted_value ) ) {

            if ( trim( $posted_value ) == trim( $field_value ) ) {
                $result = true;
            }

        } else {

            if ( ( isset( $field[ 'field_default_value' ] ) && $field[ 'field_default_value' ] == trim( $field_value ) ) ) {
                $result = true;
            }
        }

        return $result;
    }
}

/**
 * Deprecated function "tc_check_ajax".
 * New function "tickera_check_ajax"
 *
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_check_ajax' ) ) {

    function tickera_check_ajax(){
        $no_ajax = '';
        if( isset( $_SERVER[ 'HTTP_X_REQUESTED_WITH' ] ) && '' !== sanitize_text_field( wp_unslash( $_SERVER[ 'HTTP_X_REQUESTED_WITH' ] ) ) && strtolower( sanitize_text_field( wp_unslash( $_SERVER[ 'HTTP_X_REQUESTED_WITH' ] ) ) ) == 'xmlhttprequest' ) {
            $no_ajax = true;
        }
        return $no_ajax;
    }
}

/**
 * Deprecated function "tc_final_cart_check".
 * New function "tickera_final_cart_check"
 *
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_final_cart_check_quantities' ) ) {

    /**
     * Cart quantities above the tickets left (ticket type quantity, or the event
     * limit when the event limits tickets per event).
     *
     * @param array $cart            Ticket type ID => quantity.
     * @param array $tickets_soldout Ticket types already reported as sold out.
     * @return array { cart: lowered quantities, messages: string[] }
     *
     * @since 4.0.0.0
     */
    function tickera_final_cart_check_quantities( $cart, $tickets_soldout = [] ) {

        $messages = [];
        $per_event = [];

        foreach ( (array) $cart as $ticket_type_id => $quantity ) {

            $ticket_type_id = (int) $ticket_type_id;
            $quantity = (int) $quantity;

            if ( $quantity < 1 || in_array( $ticket_type_id, (array) $tickets_soldout ) ) {
                continue;
            }

            /**
             * Skip this check for a ticket type. Add-ons that check quantities
             * themselves return true, e.g. Recurring Events checks each date.
             *
             * @since 4.0.0.0
             * @param bool $skip           Skip the quantity check.
             * @param int  $ticket_type_id Ticket type ID.
             * @param int  $quantity       Quantity in the cart.
             */
            if ( tickera_apply_filters( 'tickera_final_cart_check_skip_quantity', false, $ticket_type_id, $quantity ) ) {
                continue;
            }

            $event_id = (int) get_post_meta( $ticket_type_id, 'event_name', true );

            if ( $event_id && get_post_meta( $event_id, 'limit_level', true ) ) {
                $per_event[ $event_id ][ $ticket_type_id ] = $quantity;
                continue;
            }

            $left = tickera_get_tickets_count_left( $ticket_type_id );
            if ( is_numeric( $left ) && $quantity > (int) $left ) {
                $cart[ $ticket_type_id ] = max( 0, (int) $left );
                $messages[] = tickera_final_cart_check_left_message( $ticket_type_id, (int) $left );
            }
        }

        foreach ( $per_event as $event_id => $lines ) {

            $left = tickera_get_event_tickets_count_left( $event_id );
            if ( ! is_numeric( $left ) ) {
                continue;
            }

            $left = (int) $left;
            if ( array_sum( $lines ) <= $left ) {
                continue;
            }

            // Keep the first lines up to what is left.
            foreach ( $lines as $ticket_type_id => $quantity ) {
                $keep = min( $quantity, $left );
                if ( $keep < $quantity ) {
                    $cart[ $ticket_type_id ] = $keep;
                    $messages[] = tickera_final_cart_check_left_message( $ticket_type_id, $keep );
                }
                $left -= $keep;
            }
        }

        foreach ( $cart as $ticket_type_id => $quantity ) {
            if ( (int) $quantity < 1 ) {
                unset( $cart[ $ticket_type_id ] );
            }
        }

        return [ 'cart' => $cart, 'messages' => $messages ];
    }
}

if ( ! function_exists( 'tickera_final_cart_check_left_message' ) ) {

    /**
     * "Only N tickets left" / "sold out" for a ticket type.
     *
     * @param int $ticket_type_id Ticket type ID.
     * @param int $left           Tickets left.
     * @return string
     *
     * @since 4.0.0.0
     */
    function tickera_final_cart_check_left_message( $ticket_type_id, $left ) {

        $title = get_the_title( $ticket_type_id );

        return ( $left > 0 )
            /* translators: 1: Number of tickets left, 2: Ticket type name. */
            ? esc_html( sprintf( _n( 'Only %1$d "%2$s" ticket is left. The quantity in your cart was lowered.', 'Only %1$d "%2$s" tickets are left. The quantity in your cart was lowered.', $left, 'tickera-event-ticketing-system' ), $left, $title ) )
            /* translators: %s: Ticket type name. */
            : esc_html( sprintf( __( '%s has been sold out.', 'tickera-event-ticketing-system' ), $title ) );
    }
}

if ( ! function_exists( 'tickera_final_cart_check' ) ) {

    function tickera_final_cart_check( $cart ) {

        global $tc;
        $tickets_soldout = [];
        $error_numbers = 0;

        // Cart items validation
        foreach ( $cart as $ticket_type_id => $tc_quantity ) {
            $ticket = new \Tickera\TC_Ticket( $ticket_type_id );

            if ( ! \Tickera\TC_Ticket::is_sales_available( $ticket_type_id )
                || $ticket->is_sold_ticket_exceeded_limit_level() ) {
                $tickets_soldout[] = $ticket->id;
                $error_numbers++;
            }
        }

        /*
         * Enough tickets left for the quantities in the cart? The cart was checked when
         * the buyer left the cart page, but someone else may have bought tickets since.
         * Quantities above what is left are lowered and the buyer is sent back to the cart.
         */
        $over = tickera_final_cart_check_quantities( $cart, $tickets_soldout );
        if ( $over[ 'messages' ] ) {
            $error_numbers++;
            $tc->set_cart_cookie( $over[ 'cart' ] );
            $tc->session->set( 'tc_cart_errors', implode( '<br>', $over[ 'messages' ] ) );
        }

        // Discount code validation
        $discount_code = $tc->session->get( 'tc_discount_code' );
        if ( $discount_code ) {
            $tickera_discount = ( new \Tickera\TC_Discounts() )->discounted_cart_total( false, $discount_code );
            if ( ! $tickera_discount[ 'success' ] ) {
                $tc->session->set( 'tc_cart_errors', trim( implode( '<br>', array_filter( array( $over[ 'messages' ] ? implode( '<br>', $over[ 'messages' ] ) : '', $tickera_discount[ 'message' ] ) ) ) ) );
                $error_numbers++;

                // The code can not be used (expired, used up...): take it off the cart, so the buyer sees
                // the message and the price without it, and is not sent back here on every try.
                ( new \Tickera\TC_Discounts() )->unset_discount();
            }
        }

        tickera_do_action( 'tickera_add_more_final_checks', $cart );

        if ( $error_numbers > 0 ) {
            $tc->session->set( 'tc_cart_ticket_error_ids', $tickets_soldout );
            $tc->session->set( 'tc_remove_from_cart', $tickets_soldout );
            tickera_redirect( $tc->get_cart_slug( true ), true );
        }
    }
}

/**
 * Check which select option value should be selected in the cart form
 *
 * @param type $field
 * @param type $field_value
 * @param type $field_name
 * @param bool $ticket_type
 * @param bool $owner_index
 * @return boolean
 *
 * Deprecated function "tc_cart_field_get_option_value_selected".
 * New function "tickera_cart_field_get_option_value_selected"
 *
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_cart_field_get_option_value_selected' ) ) {

    function tickera_cart_field_get_option_value_selected( $field, $field_value, $field_name, $ticket_type = false, $owner_index = false ) {

        $result = false;

        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Cart select field is sanitized before checking selected state.
        if ( isset( $_POST[ $field_name ] ) ) {

            // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Cart select field is sanitized before checking selected state.
            if ( is_array( $_POST[ $field_name ] ) ) {
                // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized within tickera_sanitize_array().
                $posted_value = tickera_sanitize_array( wp_unslash( $_POST[ $field_name ] ), false, true );
                $posted_value = isset( $posted_value[ $ticket_type ][ $owner_index ] ) ? sanitize_text_field( $posted_value[ $ticket_type ][ $owner_index ] ) : '';

            } else {
                // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Cart select field is sanitized before checking selected state.
                $posted_value = sanitize_text_field( wp_unslash( $_POST[ $field_name ] ) );
            }
        }

        if ( isset( $posted_value ) ) {

            if ( trim( $posted_value ) == trim( $field_value ) ) {
                $result = true;
            }

        } else {

            if ( isset( $field[ 'field_default_value' ] ) && $field[ 'field_default_value' ] == trim( $field_value ) ) {
                $result = true;
            }
        }

        return $result;
    }
}

/**
 * Get checkbox or radio button posted values
 *
 * @param type $field_name
 * @param bool $ticket_type
 * @param bool $owner_index
 * @return type
 *
 * Deprecated function "tc_cart_field_posted_values".
 * New function "tickera_cart_field_posted_values"
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_cart_field_posted_values' ) ) {

    function tickera_cart_field_posted_values( $field_name, $ticket_type = false, $owner_index = false ) {

        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Cart field value is sanitized before use.
        if ( isset( $_POST[ $field_name ] ) ) {

            // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Cart field value is sanitized before use.
            if ( is_array( $_POST[ $field_name ] ) ) {
                // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized within tickera_sanitize_array().
                $posted_value = tickera_sanitize_array( wp_unslash( $_POST[ $field_name ] ), false, true );
                $posted_value = isset( $posted_value[ $ticket_type ][ $owner_index ] ) ? sanitize_text_field( $posted_value[ $ticket_type ][ $owner_index ] ) : '';

            } else {
                // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Cart field value is sanitized before use.
                $posted_value = sanitize_text_field( wp_unslash( $_POST[ $field_name ] ) );
            }
        }

        if ( isset( $posted_value ) ) {
            return $posted_value;
        }
    }
}

/**
 * Check which checboxes should be checked on the cart form
 *
 * @param type $field
 * @param type $field_value
 * @param type $field_values
 * @param type $field_name
 * @param bool $ticket_type
 * @param bool $owner_index
 * @return boolean
 *
 * Deprecated function "tc_cart_field_get_checkbox_value_checked".
 * New function "titckera_cart_field_get_checkbox_value_checked"
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_cart_field_get_checkbox_value_checked' ) ) {

    function tickera_cart_field_get_checkbox_value_checked( $field, $field_value, $field_values, $field_name, $ticket_type = false, $owner_index = false ) {
        $result = false;

        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Cart checkbox field is sanitized before checking selected state.
        if ( isset( $_POST[ $field_name ] ) ) {

            // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Cart checkbox field is sanitized before checking selected state.
            if ( is_array( $_POST[ $field_name ] ) ) {
                // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized within tickera_sanitize_array().
                $posted_value = tickera_sanitize_array( wp_unslash( $_POST[ $field_name ] ), false, true );
                $posted_value = isset( $posted_value[ $ticket_type ][ $owner_index ] ) ? sanitize_text_field( $posted_value[ $ticket_type ][ $owner_index ] ) : '';

            } else {
                // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Cart checkbox field is sanitized before checking selected state.
                $posted_value = sanitize_text_field( wp_unslash( $_POST[ $field_name ] ) );
            }

            $posted_value = explode( ', ', $posted_value );
        }

        if ( isset( $posted_value ) ) {

            if ( in_array( trim( $field_value ), $posted_value ) ) {
                $result = true;
            }

        } else {

            if ( isset( $field[ 'field_default_value' ] ) && $field[ 'field_default_value' ] == trim( $field_value ) ) {
                $result = true;
            }
        }

        return $result;
    }
}

/**
 * Start Session
 * Suppressed error to avoid process interruption.
 * Remove @ to display error.
 * Keeping the function for other add-on to use.
 *
 * Deprecated function "tc_session_start".
 * New function "tickera_session_start"
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_session_start' ) ) {

    function tickera_session_start() {
        if ( ! session_id() || ! isset( $_SESSION ) || session_status() != PHP_SESSION_ACTIVE ) {
            @session_start();
        }
    }
}

/**
 * Disable session write right after a data is stored.
 * Suppressed error to avoid process interruption.
 * Keeping the function for other add-on to use.
 * @since 3.5.1.5
 */
if ( ! function_exists( 'tickera_session_write_close' ) ) {

    function tickera_session_write_close() {
        if ( session_id() || isset( $_SESSION ) || session_status() == PHP_SESSION_ACTIVE ) {
            @session_write_close();
        }
    }
}

if ( ! function_exists( 'tickera_order_status_sql' ) ) {

    /**
     * SQL for the status of the order a ticket belongs to, for queries over ticket posts.
     * Standalone orders are posts, so it is the order post's status. Bridge for WooCommerce
     * replaces it when WooCommerce keeps orders in its own tables (HPOS), where the order post is
     * only a placeholder ("draft") whatever the order's real status is.
     *
     * @param string $parent_column Column holding the order ID, e.g. "wp.post_parent".
     * @return string
     *
     * @since 4.0.0.0
     */
    function tickera_order_status_sql( $parent_column = 'wp.post_parent' ) {
        global $wpdb;
        $sql = "( SELECT post_status FROM {$wpdb->posts} tc_os WHERE tc_os.ID = {$parent_column} )";
        return (string) apply_filters( 'tickera_order_status_sql', $sql, $parent_column );
    }
}

if ( ! function_exists( 'tickera_keep_settings_not_shown' ) ) {

    /**
     * A settings screen saves only the fields it shows. Keep the stored values of fields the screen
     * did not show (for example the standalone currency, tax and e-mail settings, which are hidden
     * while Bridge for WooCommerce is active), so switching modes later does not lose them.
     * A field the screen showed and did not post (an unticked checkbox) is still cleared.
     *
     * @param array $posted  Sanitized values from the form.
     * @param mixed $stored  The option as stored before saving.
     * @param array $fields  Field definitions (field_name, section) the screen could show.
     * @param array $sections Section definitions (name) the screen showed.
     * @return array
     *
     * @since 4.0.0.0
     */
    function tickera_keep_settings_not_shown( $posted, $stored, $fields, $sections ) {
        $posted = is_array( $posted ) ? $posted : [];
        if ( ! is_array( $stored ) ) {
            return $posted;
        }
        $shown_sections = [];
        foreach ( (array) $sections as $section ) {
            if ( isset( $section[ 'name' ] ) ) {
                $shown_sections[ $section[ 'name' ] ] = true;
            }
        }
        $shown = [];
        foreach ( (array) $fields as $field ) {
            if ( isset( $field[ 'field_name' ] ) && isset( $field[ 'section' ] ) && isset( $shown_sections[ $field[ 'section' ] ] ) ) {
                $shown[ $field[ 'field_name' ] ] = true;
            }
        }
        foreach ( $stored as $key => $value ) {
            if ( ! array_key_exists( $key, $posted ) && ! isset( $shown[ $key ] ) ) {
                $posted[ $key ] = $value;
            }
        }
        return $posted;
    }
}

if ( ! function_exists( 'tickera_sanitize_array' ) ) {

    /**
     * Tickera specific sanitization.
     *
     * @param $value
     * @param bool $allow_html      'Allow html elements within an array'
     * @param bool $deep            'Recursively sanitize multidimensional array'
     * @param bool $strict          'Strictly sanitize array based on Tickera specific filters.'
     *
     * @return array|bool|float|int|mixed|string|void
     * @throws Exception
     */
    function tickera_sanitize_array( $value, $allow_html = false, $deep = false, $strict = false ) {

        if ( ! $value ) {
            return ! is_array( $value ) ? $value : [];
        }

        switch( gettype( $value ) ) {

            case 'integer':
                return (int) $value;

            case 'double':
                return (float) $value;

            case 'boolean':
                return (bool) $value;

            case 'object':
                return tickera_map_deep( $value, 'sanitize_text_field' );

            case 'string':
            case 'array':

                if ( is_serialized( $value ) ) {

                    $value = @unserialize( trim( $value ), [ 'allowed_classes' => false ] );
                    
                    if ( is_object( $value ) ) {
                        return '';

                    } else {
                        $value = json_encode( $value );
                        $value = json_decode( $value, true );
                    }
                }

                if ( is_array( $value ) ) {

                    if ( $deep ) {

                        if ( $allow_html ) {
                            return ( $strict ) ? tickera_map_deep( $value, [ new \Tickera\TC_Kses( false ), 'callback' ] ) : tickera_map_deep( $value, 'wp_kses_post' );

                        } else {
                            return tickera_map_deep( $value, 'sanitize_text_field' );
                        }

                    } else {

                        if ( $allow_html ) {
                            return ( $strict ) ? array_map( [ new \Tickera\TC_Kses( false ), 'callback' ], $value ) : array_map( 'wp_kses_post', $value );

                        } else {
                            return array_map( 'sanitize_text_field', $value );
                        }
                    }

                } else {
                    
                    if ( $allow_html ) {
                        return ( $strict ) ? wp_kses( $value, wp_kses_allowed_html( 'tickera' ) ) : wp_kses_post( $value );

                    } else {
                        return sanitize_text_field( $value );
                    }
                }

            default:
                throw new \Exception( esc_html__( 'Invalid data type passed on tickera_sanitize_array function.', 'tickera-event-ticketing-system' ) );
                exit;
        }
    }
}

if ( ! function_exists( 'tickera_map_deep' ) ) {

    /**
     * Maps a function to all non-iterable elements of an array or an object.
     * In reference to `map_deep` but filters out __PHP_Incomplete_Class_Name.
     *
     * This is similar to `array_walk_recursive()` but acts upon objects too.
     *
     * @param mixed    $value    The array, object, or scalar.
     * @param callable $callback The function to map onto $value.
     * @return mixed The value with the callback applied to all non-arrays and non-objects inside it.
     */
    function tickera_map_deep( $value, $callback ) {

        if ( is_serialized( $value ) ) {
            
            $value = @unserialize( trim( $value ), [ 'allowed_classes' => false ] );
            if ( is_object( $value ) ) {
                return '';

            } else {
                $value = json_encode( $value );
                $value = json_decode( $value, true );
            }
        }

        if ( is_array( $value ) ) {

            foreach ( $value as $index => $item ) {
                $value[ $index ] = tickera_map_deep( $item, $callback );
            }

        } elseif ( is_object( $value )  ) {

            if ( $value instanceof __PHP_Incomplete_Class ) {
                return;
            }

            $object_vars = get_object_vars( $value );
            foreach ( $object_vars as $property_name => $property_value ) {
                $value->$property_name = tickera_map_deep( $property_value, $callback );
            }

        } else {
            $value = call_user_func( $callback, $value );
        }

        return $value;
    }
}

/**
 * Additional allowed style properties in wp_kses
 * As default, Wordpress check style attributes against a list of safe/allowed properties.
 */
add_filter( 'safe_style_css', 'tickera_modify_safe_css_styles' );
if ( ! function_exists( 'tickera_modify_safe_css_styles' ) ) {

    function tickera_modify_safe_css_styles( $styles ) {
        $styles[] = 'display';
        return $styles;
    }
}

/**
 * Deprecated function "tc_discount_codes_admin".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_discount_codes_admin' ) ) {

    function tickera_discount_codes_admin() {
        global $tc;
        require_once( $tc->plugin_dir . "includes/admin-pages/discount_codes.php" );
    }
}

/**
 * Deprecated function "tc_orders_admin".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_orders_admin' ) ) {

    function tickera_orders_admin() {
        global $tc;
        require_once( $tc->plugin_dir . "includes/admin-pages/orders.php" );
    }
}

/**
 * Deprecated function "tc_attendees_admin".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_attendees_admin' ) ) {

    function tickera_attendees_admin() {
        global $tc;
        require_once( $tc->plugin_dir . "includes/admin-pages/attendees.php" );
    }
}

/**
 * Deprecated function "tc_ticket_templates_admin".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_ticket_templates_admin' ) ) {

    function tickera_ticket_templates_admin() {
        global $tc;
        if ( defined( 'TC_DEV' ) ) {
            require_once( $tc->plugin_dir . "includes/admin-pages/ticket_templates_new.php" );

        } else {
            require_once( $tc->plugin_dir . "includes/admin-pages/ticket_templates.php" );
        }
    }
}

/**
 * Deprecated function "tc_settings_admin".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_settings_admin' ) ) {

    function tickera_settings_admin() {
        global $tc;
        require_once( $tc->plugin_dir . "includes/admin-pages/settings.php" );
    }
}

/**
 * Deprecated function "tc_addons_admin".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_addons_admin' ) ) {

    function tickera_addons_admin() {
        global $tc;
        require_once( $tc->plugin_dir . "includes/admin-pages/addons.php" );
    }
}

/**
 * Deprecated function "tc_network_settings_admin".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_network_settings_admin' ) ) {

    function tickera_network_settings_admin() {
        global $tc;
        require_once( $tc->plugin_dir . "includes/network-admin-pages/network_settings.php" );
    }
}

/**
 * Internal cache functions
 * @param $key
 * @param $value
 * @param int $ttl
 *
 * Deprecated function "tc_cache_set".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_cache_set' ) ) {

    function tickera_cache_set( $key, $value, $ttl = 3600 ) {
        set_transient( $key, $value, $ttl );
    }
}

/**
 * Deprecated function "tc_cache_get".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_cache_get' ) ) {

    function tickera_cache_get( $key ) {
        return get_transient( $key );
    }
}

/**
 * Deprecated function "tc_cache_delete".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_cache_delete' ) ) {

    function tickera_cache_delete( $key ) {
        delete_transient( $key );
    }
}

/**
 * Deprecated function "tc_the_content".
 * @since 3.5.3.0
 */
tickera_add_filter( 'tickera_the_content', 'tickera_the_content', 10, 1, array( 'tc_the_content' ) );
if ( ! function_exists( 'tickera_the_content' ) ) {

    function tickera_the_content( $content ) {

        if ( tickera_apply_filters( 'tickera_the_content_wpautop', true ) ) {
            return wpautop( $content );
        }

        return $content;
    }
}

/**
 * Deprecated function "tc_tooltip".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_tooltip' ) ) {

    function tickera_tooltip( $content ) {

        if ( ! empty( $content ) ) {
            return '<a title="' . esc_attr( htmlentities( $content ) ) . '" class="tc_tooltip"><span class="dashicons dashicons-editor-help"></span></a>';
        }
    }
}

/**
 * Handles server side redirection
 * @param $url
 * @param bool $force client side redirection as a fallback function
 * @param bool $exit
 * @return void
 * @since 3.5.1.6
 *
 * Deprecated function "tc_redirect".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_redirect' ) ) {

    function tickera_redirect( $url, $force = false, $exit = true ) {

        /**
         * Don't execute redirection if request is coming from REST API.
         * @since 3.5.1.7
         */
        if ( ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
            return;
        }

        if ( ! $url ) {
            return;
        }

        if ( tickera_apply_filters( 'tickera_bypass_redirection', false ) ) {
            return;
        }

        ob_start();

        $base_url = wp_parse_url( $url, PHP_URL_HOST );
        add_filter( 'allowed_redirect_hosts', function ( $hosts ) use ( $base_url ) {
            if ( $base_url && !in_array( $base_url, $hosts ) ) { $hosts[] = $base_url; }
            return $hosts;
        } );

        @wp_safe_redirect( $url );

        if ( $force ) {
            tickera_js_redirect( $url, false );
        }

        if ( $exit ) {
            exit;
        }
    }
}

/**
 * Handles client side redirection
 * @param $url
 * @param bool $buffer
 * @return bool
 *
 * Deprecated function "tc_js_redirect".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_js_redirect' ) ) {

    function tickera_js_redirect( $url, $buffer = true ) {

        if ( $buffer ) {
            ob_start();
        }

        if ( tickera_apply_filters( 'tickera_bypass_redirection', false ) ) {
            return false;
        }
        ?>
        <script type="text/javascript">
            window.location = "<?php echo esc_url( $url ); ?>";
        </script>
        <?php
    }
}

/**
 * Deprecated function "tc_get_ticket_price".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_ticket_price' ) ) {

    function tickera_get_ticket_price( $id ) {
        $price_per_ticket = get_post_meta( $id, 'price_per_ticket', true );
        return (float) tickera_apply_filters( 'tickera_price_per_ticket', $price_per_ticket, $id );
    }
}

/**
 * Deprecated function "tc_unistr_to_ords".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_unistr_to_ords' ) ) {

    function tickera_unistr_to_ords( $str, $encoding = 'UTF-8' ) {

        /*
        * Turns a string of unicode characters into an array of ordinal values,
        * Even if some of those characters are multibyte.
        */
        $str = mb_convert_encoding( $str, "UCS-4BE", $encoding );
        $ords = [];

        /*
        * Visit each unicode character
        * Result: Now we have 4 bytes. Find their total
        * Type: numeric value.
        */
        for ( $i = 0; $i < mb_strlen( $str, "UCS-4BE" ); $i++ ) {
            $s2 = mb_substr( $str, $i, 1, "UCS-4BE" );
            $val = unpack( "N", $s2 );
            $ords[] = $val[ 1 ];
        }

        return ( $ords );
    }
}

/**
 * Format date.
 * Ex. February 18, 2020 -1:00 pm
 *
 * Deprecated function "tc_format_date".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_format_date' ) ) {

    function tickera_format_date( $timestamp, $date_only = false, $local = true ) {

        if ( $local ) {

            $format = get_option( 'date_format' );

            if ( ! $date_only ) {
                $format .= ' - ' . get_option( 'time_format' );
            }

            $date = get_date_from_gmt( date_i18n( 'Y-m-d H:i:s', (int) $timestamp ) );
            return date_i18n( $format, strtotime( $date ) );

        } else {

            $format = $date_only ? get_option( 'date_format' ) : get_option( 'date_format' ) . ' - ' . get_option( 'time_format' );
            return date_i18n( $format, $timestamp );
        }
    }
}

if ( ! function_exists( 'ticker_timestamp_to_local' ) ) {

    function tickera_timestamp_to_local( $timestamp = null ) {
        $local_datetime = wp_date( 'Y-m-d H:i:s', $timestamp );
        $local_timestamp = strtotime( $local_datetime );
        return $local_timestamp;
    }
}

/**
 * Render Ticket Type Quantity Selector
 * @param $ticket_id
 * @param $value
 * @param bool $return
 * @return false|string
 *
 * Deprecated function "tc_quantity_selector".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_quantity_selector' ) ) {

    function tickera_quantity_selector( $ticket_id, $return = false, $value = false, $number_field = false ) {

        global $tc;

        $cart_contents = $tc->get_cart_cookie();
        $quantity = ( $cart_contents && isset( $cart_contents[ $ticket_id ] ) ) ? $cart_contents[ $ticket_id ] : null;
        $general_settings = get_option( 'tickera_general_setting', [] );

        $ticket = new \Tickera\TC_Ticket( $ticket_id );
        $quantity_left = (int) $ticket->get_tickets_quantity_left();
        $min_quantity = $ticket->details->min_tickets_per_order ? (int) $ticket->details->min_tickets_per_order : 1;
        $max_quantity = (int) $ticket->details->max_tickets_per_order;
        $max_quantity = ( $max_quantity && $quantity_left > $max_quantity ) ? $max_quantity : $quantity_left;

        if ( $return ) ob_start();

        if ( $quantity_left > 0 ) {
            if ( $quantity_left ) : ?>
                <?php if ( $number_field ) : ?>
                    <div class="ticket-quantity"><div class="inner-wrap"><input type="button" class="tickera_button minus" value="-" data-action="minus"/><input type="number" class="tc_quantity_selector" min="<?php echo esc_attr( (int) $min_quantity ); ?>" max="<?php echo esc_attr( $max_quantity ); ?>" value="<?php echo (int) tickera_apply_filters( 'tickera_quantity_selector_default_value', ( $quantity ? $quantity : ( $min_quantity ? $min_quantity : 1 ) ) ); ?>" tabindex="0"><input type="button" class="tickera_button plus" value="+" data-action="plus"/></div></div>
                <?php else : ?>
                    <div class="ticket-quantity"><div class="inner-wrap"><input type="button" class="tickera_button minus" value="-" data-action="minus"/><input type="text" inputmode="numeric" pattern="[0-9]*" class="tc_quantity_selector" min="<?php echo esc_attr( (int) $min_quantity ); ?>" max="<?php echo esc_attr( $max_quantity ); ?>" value="<?php echo (int) tickera_apply_filters( 'tickera_quantity_selector_default_value', ( $quantity ? $quantity : ( $min_quantity ? $min_quantity : 1 ) ) ); ?>" tabindex="0"><input type="button" class="tickera_button plus" value="+" data-action="plus"/></div></div>
                <?php endif; ?>
            <?php else : ?>
                <span><?php esc_html_e( 'Sold out', 'tickera-event-ticketing-system' ); ?></span>
            <?php endif; ?>
            <?php if ( $return ) { return ob_get_clean(); }
        }
        if ( $return ) return ob_get_clean();
    }
}

/**
 * Deprecated function "tc_is_tax_inclusive".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_is_tax_inclusive' ) ) {

    function tickera_is_tax_inclusive() {
        $tickera_general_settings = get_option( 'tickera_general_setting', false );
        return ( isset( $tickera_general_settings[ 'tax_inclusive' ] ) && 'yes' == $tickera_general_settings[ 'tax_inclusive' ] ) ? true : false;;
    }
}

/**
 * Deprecated function "tc_get_tickets_user_purchased_count".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_tickets_user_purchased_count' ) ) {

    function tickera_get_tickets_user_purchased_count( $user_id, $ticket_type_id = null ) {

        if ( ! $user_id )
            return false;

        $order_statuses = [ 'order_paid', 'order_received', 'order_fraud' ];
        $user_purchase = get_posts( [
            'post_type' => 'tc_orders',
            'author' => (int) $user_id,
            'post_status' => $order_statuses,
            'posts_per_page' => -1,
            'fields' => 'ids',
            'no_found_rows' => true,
            'update_post_meta_cache' => false,
            'update_post_term_cache' => false,
        ] );

        $sold_count = 0;

        foreach ( $user_purchase as $order_id ) {
            $post_content = maybe_unserialize( get_post_field( 'post_content', $order_id ) );

            if ( empty( $post_content ) || ! is_array( $post_content ) ) {
                continue;
            }

            $quantity = ( $ticket_type_id ) ? ( isset( $post_content[ $ticket_type_id ] ) ? $post_content[ $ticket_type_id ] : 0 ) : array_sum( $post_content );
            $sold_count = $sold_count + $quantity;
        }

        /**
         * Tickets a user already bought (for "Max tickets per user"). Add-ons can
         * narrow it, e.g. to one date of a recurring event.
         *
         * @since 4.0.0.0
         * @param int      $sold_count     Tickets bought.
         * @param int      $user_id        User ID.
         * @param int|null $ticket_type_id Ticket type ID, or null for all.
         * @param int[]    $order_ids      The user's orders that were counted.
         */
        return tickera_apply_filters( 'tickera_tickets_user_purchased_count', $sold_count, $user_id, $ticket_type_id, $user_purchase );
    }
}

/**
 * Calculate the total number of quantity left of a ticket.
 * @param $ticket_id
 * @return float|int|string
 *
 * Deprecated function "tc_get_tickets_count_left".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_tickets_count_left' ) ) {

    function tickera_get_tickets_count_left( $ticket_id ) {

        $global_quantity_available = 0;
        $unlimited = false;

        $quantity_available = get_post_meta( $ticket_id, 'quantity_available', true );

        if ( is_numeric( $quantity_available ) ) {
            $global_quantity_available = $global_quantity_available + $quantity_available;

        } else {
            $unlimited = true;
        }

        if ( $unlimited ) {
            $left = '∞';

        } else {
            $quantity_sold = tickera_get_tickets_count_sold( $ticket_id );
            $left = ( $global_quantity_available > $quantity_sold ) ? abs( $global_quantity_available - $quantity_sold ) : 0;
        }

        /**
         * Tickets left for a ticket type. Add-ons can narrow it, e.g. to one date
         * of a recurring event.
         *
         * @since 4.0.0.0
         * @param int|string $left      Tickets left, or '∞' when unlimited.
         * @param int        $ticket_id Ticket type ID.
         */
        return tickera_apply_filters( 'tickera_tickets_count_left', $left, $ticket_id );
    }
}

/**
 * Get the total number of ticket purchased
 * @param $ticket_ids
 * @return int
 *
 * Deprecated function "tc_get_tickets_count_sold".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_tickets_count_sold' ) ) {

    function tickera_get_tickets_count_sold( $ticket_ids ) {

        $tickera_general_settings = get_option( 'tickera_general_setting', false );
        $removed_cancelled_orders_from_stock = isset( $tickera_general_settings[ 'removed_cancelled_orders_from_stock' ] ) ? $tickera_general_settings[ 'removed_cancelled_orders_from_stock' ] : 'yes';

        // $return_cancelled_orders_in_stock
        $skip_statuses = ( 'yes' == $removed_cancelled_orders_from_stock ) ? [ 'trash', 'draft', 'order_cancelled', 'order_refunded', 'order_fraud' ] : [ 'trash', 'draft' ];

        $ticket_ids = is_array( $ticket_ids ) ? array_map( 'intval', $ticket_ids ) : [ (int) $ticket_ids ];
        $ticket_ids = array_filter( $ticket_ids );

        if ( empty( $ticket_ids ) ) {
            return 0;
        }

        /**
         * Meta query used to count sold tickets. Add-ons can add clauses, e.g. to
         * count only the tickets of one date of a recurring event.
         *
         * @since 4.0.0.0
         * @param array $meta_query Meta query.
         * @param int[] $ticket_ids Ticket type IDs.
         */
        $sold_meta_query = tickera_apply_filters( 'tickera_tickets_count_sold_meta_query', [
            [
                'key' => 'ticket_type_id',
                'value' => $ticket_ids,
                'compare' => 'IN',
                'type' => 'NUMERIC',
            ],
        ], $ticket_ids );

        $sold_records = get_posts( [
            'post_type' => 'tc_tickets_instances',
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'fields' => 'id=>parent',
            'no_found_rows' => true,
            'update_post_meta_cache' => false,
            'update_post_term_cache' => false,
            // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Required to count ticket instances for the selected ticket type IDs.
            'meta_query' => $sold_meta_query,
        ] );

        /*
         * WooCommerce orders stored in HPOS tables (Bridge for WooCommerce) only keep a
         * "shop_order_placehold" post with status "draft" in wp_posts, so the order
         * status has to come from the wc_orders table, otherwise those tickets never count.
         * @since 4.0.0.0
         */
        $hpos_statuses = [];
        $parent_ids = array_values( array_unique( array_filter( array_map( 'intval', $sold_records ) ) ) );
        if ( $parent_ids ) {
            global $wpdb;
            $in = implode( ',', $parent_ids );
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- integer IDs only.
            $placeholders = $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE ID IN ({$in}) AND post_type = 'shop_order_placehold'" );
            if ( $placeholders ) {
                $table = $wpdb->prefix . 'wc_orders';
                if ( $table === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) ) {
                    $in = implode( ',', array_map( 'intval', $placeholders ) );
                    // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- integer IDs only.
                    foreach ( $wpdb->get_results( "SELECT id, status FROM {$table} WHERE id IN ({$in})" ) as $row ) {
                        $hpos_statuses[ (int) $row->id ] = (string) $row->status;
                    }
                }
            }
        }
        $hpos_skip = [ 'trash', 'draft', 'checkout-draft', 'wc-checkout-draft', 'wc-failed', 'wc-cancelled', 'wc-refunded' ];

        $sold_count = 0;
        foreach ( $sold_records as $sold_record_parent_id ) {
            if ( isset( $hpos_statuses[ (int) $sold_record_parent_id ] ) ) {
                if ( ! in_array( $hpos_statuses[ (int) $sold_record_parent_id ], $hpos_skip ) ) {
                    $sold_count++;
                }
                continue;
            }
            $order_status = get_post_status( $sold_record_parent_id );
            if ( ! in_array( $order_status, $skip_statuses ) ) {
                $sold_count++;
            }
        }

        return $sold_count;
    }
}

/**
 * Calculate the total number of quantity left of an event.
 * @param $event_id
 * @return float|int|string
 *
 * Deprecated function "tc_get_event_tickets_count_left".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_event_tickets_count_left' ) ) {

    function tickera_get_event_tickets_count_left( $event_id ) {

        $event_obj = get_post_meta( $event_id );
        $limit_level = isset( $event_obj[ 'limit_level' ] ) ? $event_obj[ 'limit_level' ][ 0 ] : 0;

        if ( $limit_level ) {

            $max_limit_value = ''; // Unlimited as default
            if ( isset( $event_obj[ 'limit_level_value' ] ) && '' != $event_obj[ 'limit_level_value' ][0] ) {
                $max_limit_value = (int) $event_obj[ 'limit_level_value' ][0];
            }

            $event_ticket_sold_count = (int) tickera_get_event_tickets_count_sold( $event_id );

            if ( '' !== $max_limit_value ) {
                return ( $max_limit_value > $event_ticket_sold_count ) ? abs( $max_limit_value - $event_ticket_sold_count ) : 0;

            } else {
                // Unlimited
                return '∞';
            }

        } else {

            $event = new \Tickera\TC_Event( $event_id );
            $ticket_types = $event->get_event_ticket_types();

            $global_quantity_available = 0;
            $unlimited = false;

            foreach ( $ticket_types as $ticket_type_id ) {

                $ticket_count_left = tickera_get_tickets_count_left( $ticket_type_id );

                if ( is_numeric( $ticket_count_left ) ) {
                    $global_quantity_available = $global_quantity_available + $ticket_count_left;

                } else {
                    $unlimited = true;
                    break;
                }
            }

            return ( ! $unlimited ) ? $global_quantity_available : '∞';
        }
    }
}

/**
 * Count the number of ticket purchases based on event id
 * @param $event_id
 * @return int
 *
 * Deprecated function "tc_get_event_tickets_count_sold".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_event_tickets_count_sold' ) ) {

    function tickera_get_event_tickets_count_sold( $event_id ) {
        $event = new \Tickera\TC_Event( $event_id );
        $ticket_types = $event->get_event_ticket_types();
        return ( $ticket_types ) ? tickera_get_tickets_count_sold( $ticket_types ) : 0;
    }
}

/**
 * Ticket types of many events, in one query.
 *
 * The same lookup TC_Event::get_event_ticket_types() does with its defaults: every tc_tickets
 * post whose event_name meta is one of these events, any status WordPress includes in "any"
 * (all but trash, auto-draft and inherit), ordered by menu_order.
 *
 * Returns null when an add-on filters that lookup (Bridge for WooCommerce, where the ticket
 * types are WooCommerce products), so the caller asks each event's own function and gets the
 * add-on's answer instead of a guess.
 *
 * @param int[] $event_ids Event IDs.
 * @return array<int,int>|null Ticket type ID => event ID, or null when the lookup is filtered.
 * @since 4.0.0.1
 */
if ( ! function_exists( 'tickera_events_ticket_types_map' ) ) {

    function tickera_events_ticket_types_map( $event_ids ) {
        $event_ids = array_values( array_unique( array_filter( array_map( 'intval', (array) $event_ids ) ) ) );
        if ( ! $event_ids ) {
            return [];
        }
        foreach ( [ 'get_event_ticket_types_args', 'tc_get_event_ticket_types_args', 'tickera_get_event_ticket_types_args', 'get_event_ticket_types', 'tc_get_event_ticket_types', 'tickera_get_event_ticket_types' ] as $hook ) {
            if ( has_filter( $hook ) ) {
                return null;
            }
        }

        global $wpdb;
        $order = array_flip( $event_ids );
        $in    = implode( "','", $event_ids );
        // 'post_status' => 'any' leaves out every status excluded from search; same list here.
        $skip  = array_map( 'esc_sql', get_post_stati( [ 'exclude_from_search' => true ], 'names' ) );
        $skip  = $skip ? " AND p.post_status NOT IN ( '" . implode( "','", $skip ) . "' )" : '';
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- integer IDs and status names only.
        $rows  = $wpdb->get_results( "SELECT p.ID AS ticket_type_id, m.meta_value AS event_id FROM {$wpdb->posts} p INNER JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = 'event_name' WHERE p.post_type = 'tc_tickets'{$skip} AND m.meta_value IN ( '{$in}' )" );

        $map = [];
        foreach ( (array) $rows as $row ) {
            $ticket_type_id = (int) $row->ticket_type_id;
            $event_id       = (int) $row->event_id;
            if ( $ticket_type_id <= 0 || ! isset( $order[ $event_id ] ) ) {
                continue;
            }
            // A type claimed by two events in the list belongs to the first of them, as it did
            // when each event's own lookup filled this map in the order the IDs came in.
            if ( ! isset( $map[ $ticket_type_id ] ) || $order[ $event_id ] < $order[ $map[ $ticket_type_id ] ] ) {
                $map[ $ticket_type_id ] = $event_id;
            }
        }
        return $map;
    }
}

/**
 * Tickets sold and tickets left for many events at once, in a fixed number of queries.
 *
 * tickera_get_event_tickets_count_sold() and tickera_get_event_tickets_count_left() run
 * one unbounded scan of tc_tickets_instances per event and per ticket type. A screen that
 * shows the sales of every event on the page (the Events list summary strip, its Sales
 * column and the Attendees row action) runs that scan once per event, which cannot finish
 * on a site with hundreds of thousands of ticket instances.
 *
 * This returns the numbers those two functions return, for a set of events, with one
 * aggregate over the instances of their ticket types, one read of the ticket types'
 * capacity and one read of the events' own limits, whatever the number of events.
 *
 * @param int[] $event_ids Event IDs.
 * @return array<int,array{sold:int,left:int|null}>|false Event ID => array( 'sold' => int, 'left' => int|null (null = no limit, same as the 'infinity' left of tickera_get_event_tickets_count_left() ) ), or false when an add-on narrows the sold-ticket query and the per-event functions have to be used.
 * @since 4.0.0.0
 */
if ( ! function_exists( 'tickera_get_events_tickets_sales' ) ) {

    function tickera_get_events_tickets_sales( $event_ids ) {
        global $wpdb;

        $event_ids = array_values( array_unique( array_filter( array_map( 'intval', (array) $event_ids ) ) ) );
        $sales = [];
        foreach ( $event_ids as $event_id ) {
            $sales[ $event_id ] = [ 'sold' => 0, 'left' => 0 ];
        }
        if ( ! $event_ids ) {
            return $sales;
        }

        // Ticket types of these events, by the same lookup the single-event functions use.
        // One query for all of them; null means an add-on filters that lookup, so each event
        // is asked on its own and the add-on's answer is what gets counted.
        $type_event = tickera_events_ticket_types_map( $event_ids );
        if ( null === $type_event ) {
            $type_event = [];
            _prime_post_caches( $event_ids, false, false );
            foreach ( $event_ids as $event_id ) {
                $event = new \Tickera\TC_Event( $event_id );
                foreach ( (array) $event->get_event_ticket_types() as $ticket_type_id ) {
                    $ticket_type_id = (int) $ticket_type_id;
                    if ( $ticket_type_id > 0 && ! isset( $type_event[ $ticket_type_id ] ) ) {
                        $type_event[ $ticket_type_id ] = $event_id;
                    }
                }
            }
        }
        if ( ! $type_event ) {
            return $sales;
        }
        $in_types = implode( ',', array_map( 'intval', array_keys( $type_event ) ) );

        // The filter check below reads each ticket type and each event; one read brings their
        // posts and meta into the cache so it costs no query per type.
        _prime_post_caches( array_merge( array_keys( $type_event ), $event_ids ), false, true );

        /*
         * An add-on may narrow the sold-ticket query (e.g. to one date of a recurring event),
         * so the plain aggregate above would not be the count. Ask the filter about each ticket
         * type on its own: if it adds a clause, the caller keeps the per-event functions.
         */
        foreach ( array_keys( $type_event ) as $ticket_type_id ) {
            $default_sold_query = [
                [
                    'key' => 'ticket_type_id',
                    'value' => [ (int) $ticket_type_id ],
                    'compare' => 'IN',
                    'type' => 'NUMERIC',
                ],
            ];
            if ( tickera_apply_filters( 'tickera_tickets_count_sold_meta_query', $default_sold_query, [ (int) $ticket_type_id ] ) !== $default_sold_query ) {
                return false;
            }
        }

        $tickera_general_settings = get_option( 'tickera_general_setting', false );
        $removed_cancelled_orders_from_stock = isset( $tickera_general_settings[ 'removed_cancelled_orders_from_stock' ] ) ? $tickera_general_settings[ 'removed_cancelled_orders_from_stock' ] : 'yes';
        $skip_statuses = ( 'yes' == $removed_cancelled_orders_from_stock ) ? [ 'trash', 'draft', 'order_cancelled', 'order_refunded', 'order_fraud' ] : [ 'trash', 'draft' ];

        /*
         * Order status of the parent of an instance: the wc_orders table for orders stored
         * there (HPOS), the parent post otherwise. Same statuses tickera_get_tickets_count_sold()
         * skips.
         */
        $in_sql = function ( $values ) {
            return "'" . implode( "','", array_map( 'esc_sql', $values ) ) . "'";
        };
        $posts_case = 'CASE WHEN parent.post_status IN (' . $in_sql( $skip_statuses ) . ') THEN 0 ELSE 1 END';
        $join = '';
        $count_case = $posts_case;
        $wc_orders = $wpdb->prefix . 'wc_orders';
        if ( $wc_orders === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wc_orders ) ) ) {
            $hpos_skip = [ 'trash', 'draft', 'checkout-draft', 'wc-checkout-draft', 'wc-failed', 'wc-cancelled', 'wc-refunded' ];
            $join = "LEFT JOIN {$wc_orders} hpos ON hpos.id = i.post_parent";
            $count_case = 'CASE WHEN hpos.id IS NOT NULL THEN CASE WHEN hpos.status IN (' . $in_sql( $hpos_skip ) . ') THEN 0 ELSE 1 END ELSE ' . $posts_case . ' END';
        }

        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- integer IDs and prepared status lists only.
        $sold_by_type = [];
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- integer IDs and prepared status lists only.
        foreach ( $wpdb->get_results( "SELECT m.meta_value AS ticket_type_id, SUM( {$count_case} ) AS sold FROM {$wpdb->posts} i INNER JOIN {$wpdb->postmeta} m ON m.post_id = i.ID AND m.meta_key = 'ticket_type_id' LEFT JOIN {$wpdb->posts} parent ON parent.ID = i.post_parent {$join} WHERE i.post_type = 'tc_tickets_instances' AND i.post_status = 'publish' AND m.meta_value IN ( {$in_types} ) GROUP BY m.meta_value" ) as $row ) {
            $sold_by_type[ (int) $row->ticket_type_id ] = (int) $row->sold;
        }

        // Capacity of each ticket type, read in one query (first value wins, as get_post_meta() does).
        $capacity = [];
        foreach ( $wpdb->get_results( "SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = 'quantity_available' AND post_id IN ( {$in_types} )" ) as $row ) { // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- integer IDs only.
            if ( ! isset( $capacity[ (int) $row->post_id ] ) ) {
                $capacity[ (int) $row->post_id ] = $row->meta_value;
            }
        }

        $left_sum = array_fill_keys( $event_ids, 0 );
        $unlimited = [];
        foreach ( $type_event as $ticket_type_id => $event_id ) {
            $sold = isset( $sold_by_type[ $ticket_type_id ] ) ? $sold_by_type[ $ticket_type_id ] : 0;
            $sales[ $event_id ][ 'sold' ] += $sold;
            $available = isset( $capacity[ $ticket_type_id ] ) ? $capacity[ $ticket_type_id ] : '';
            if ( ! is_numeric( $available ) ) {
                $unlimited[ $event_id ] = true;
                continue;
            }
            $left = ( $available > $sold ) ? abs( $available - $sold ) : 0;
            // The same filter tickera_get_tickets_count_left() applies per ticket type.
            $left = tickera_apply_filters( 'tickera_tickets_count_left', $left, $ticket_type_id );
            if ( is_numeric( $left ) ) {
                $left_sum[ $event_id ] += $left;
            } else {
                $unlimited[ $event_id ] = true;
            }
        }

        // Event limits, read in one query.
        $limits = [];
        foreach ( $wpdb->get_results( "SELECT post_id, meta_key, meta_value FROM {$wpdb->postmeta} WHERE meta_key IN ( 'limit_level', 'limit_level_value' ) AND post_id IN ( " . implode( ',', $event_ids ) . " )" ) as $row ) { // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- integer IDs only.
            if ( ! isset( $limits[ (int) $row->post_id ][ $row->meta_key ] ) ) {
                $limits[ (int) $row->post_id ][ $row->meta_key ] = $row->meta_value;
            }
        }
        foreach ( $event_ids as $event_id ) {
            $limit_level = isset( $limits[ $event_id ][ 'limit_level' ] ) ? $limits[ $event_id ][ 'limit_level' ] : 0;
            if ( $limit_level ) {
                $max = isset( $limits[ $event_id ][ 'limit_level_value' ] ) ? $limits[ $event_id ][ 'limit_level_value' ] : '';
                if ( '' !== (string) $max && is_numeric( $max ) ) {
                    $max = (int) $max;
                    $sales[ $event_id ][ 'left' ] = ( $max > $sales[ $event_id ][ 'sold' ] ) ? abs( $max - $sales[ $event_id ][ 'sold' ] ) : 0;
                } else {
                    $sales[ $event_id ][ 'left' ] = null;
                }
                continue;
            }
            $sales[ $event_id ][ 'left' ] = empty( $unlimited[ $event_id ] ) ? (int) $left_sum[ $event_id ] : null;
        }

        return $sales;
    }
}

/**
 * Deprecated function "tc_get_payment_page_slug".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_payment_page_slug' ) ) {

    function tickera_get_payment_page_slug() {
        $page_id = get_option( 'tickera_payment_page_id', false );
        $page = get_post( $page_id, OBJECT );
        return isset( $page->post_name ) ? isset( $page->post_name ) : null;
    }
}

/**
 * Deprecated function "tc_create_page".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_create_page' ) ) {

    function tickera_create_page( $slug, $option = '', $page_title = '', $page_content = '', $post_parent = 0 ) {

        $option_value = get_option( sanitize_key( $option ) );

        if ( $option_value > 0 && get_post( $option_value ) ) {
            return -1;
        }

        $page_found = null;

        if ( strlen( $page_content ) > 0 ) {
            $pages = get_posts( [
                'post_type' => 'page',
                'post_status' => 'any',
                'posts_per_page' => -1,
                'fields' => 'ids',
                'no_found_rows' => true,
                'update_post_meta_cache' => false,
                'update_post_term_cache' => false,
            ] );

            foreach ( $pages as $page_id ) {
                if ( false !== strpos( get_post_field( 'post_content', $page_id ), $page_content ) ) {
                    $page_found = $page_id;
                    break;
                }
            }

        } else {
            $page = get_page_by_path( $slug, OBJECT, 'page' );
            $page_found = $page ? $page->ID : null;
        }

        $page_found = (int) tickera_apply_filters( 'tickera_create_page_id', $page_found, $slug, $page_content );

        if ( $page_found ) {

            if ( ! $option_value ) {
                update_option( sanitize_key( $option ), (int) $page_found );
            }

            return $page_found;
        }

        $args = [
            'post_status'       => 'publish',
            'post_type'         => 'page',
            'post_author'       => 1,
            'post_name'         => $slug,
            'post_title'        => $page_title,
            'post_content'      => $page_content,
            'post_parent'       => (int) $post_parent,
            'comment_status'    => 'closed'
        ];

        $page_id = wp_insert_post( tickera_sanitize_array( $args, true ) );

        if ( $option ) {
            update_option( sanitize_key( $option ), (int) $page_id );
        }

        return $page_id;
    }
}

/**
 * Deprecated function "tc_get_events_and_tickets_shortcode_select_box".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_events_and_tickets_shortcode_select_box' ) ) {

    function tickera_get_events_and_tickets_shortcode_select_box() { ?>
        <select name="tc_events_tickets_shortcode_select" class="tc_events_tickets_shortcode_select">
            <?php
            $wp_events_search = new \Tickera\TC_Events_Search( '', '', -1 );
            foreach ( $wp_events_search->get_results() as $event ) {
                $event_obj = new \Tickera\TC_Event( $event->ID );
                $ticket_types = $event_obj->get_event_ticket_types(); ?>
                <option class="option_event" value="<?php echo esc_attr( (int) $event_obj->details->ID ); ?>"><?php echo esc_html( $event_obj->details->post_title ); ?></option>
                <?php
                foreach ( $ticket_types as $ticket_type ) {
                    $ticket_type_obj = new \Tickera\TC_Ticket( $ticket_type );
                    ?>
                    <option class="option_ticket" value="<?php echo esc_attr( (int) $ticket_type_obj->details->ID ); ?>"><?php echo esc_html( $ticket_type_obj->details->post_title ); ?></option>
                    <?php
                }
            } ?>
        </select>
        <?php
    }
}

add_action( 'tickera_order_created', 'tickera_order_created_email', 10, 5 );

/**
 * Bridge for Woocommerce Hook
 * @since 1.4.4
 *
 * Replace "tc_wb_allowed_tickets_access" with "tc_wb_maybe_send_attendee_order_completed_email".
 * @since 3.5.1.7
 *
 * Deprecated function "tc_maybe_send_order_paid_attendee_email".
 * @since 3.5.3.0
 */
tickera_add_action( 'tickera_wb_maybe_send_attendee_order_completed_email', 'tickera_maybe_send_order_paid_attendee_email', 10, 1, [ 'tc_wb_maybe_send_attendee_order_completed_email' ] );
if ( ! function_exists( 'tickera_maybe_send_order_paid_attendee_email' ) ) {

    function tickera_maybe_send_order_paid_attendee_email( $wc_order ) {
        $order_id = $wc_order->get_id();
        tickera_order_paid_attendee_email( $order_id );
    }
}

/**
 * Deprecated function "client_email_from_name".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_client_email_from_name' ) ) {

    function tickera_client_email_from_name() {
        $tickera_email_settings = get_option( 'tickera_email_setting', false );
        return ( isset( $tickera_email_settings[ 'client_order_from_name' ] ) && $tickera_email_settings[ 'client_order_from_name' ] ) ? $tickera_email_settings[ 'client_order_from_name' ] : get_option( 'blogname' );
    }
}

/**
 * Deprecated function "client_email_from_email".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_client_email_from_email' ) ) {

    function tickera_client_email_from_email() {
        $tickera_email_settings = get_option( 'tickera_email_setting', false );
        return ( isset( $tickera_email_settings[ 'client_order_from_email' ] ) && $tickera_email_settings[ 'client_order_from_email' ] ) ? $tickera_email_settings[ 'client_order_from_email' ] : get_option( 'admin_email' );
    }
}

/**
 * Deprecated function "attendee_email_from_name".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_attendee_email_from_name' ) ) {

    function tickera_attendee_email_from_name() {
        $tickera_email_settings = get_option( 'tickera_email_setting', false );
        return ( isset( $tickera_email_settings[ 'attendee_order_from_name' ] ) && $tickera_email_settings[ 'attendee_order_from_name' ] ) ? $tickera_email_settings[ 'attendee_order_from_name' ] : get_option( 'blogname' );
    }
}

/**
 * Deprecated function "attendee_email_from_email".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_attendee_email_from_email' ) ) {

    function tickera_attendee_email_from_email() {
        $tickera_email_settings = get_option( 'tickera_email_setting', false );
        return ( isset( $tickera_email_settings[ 'attendee_order_from_email' ] ) && $tickera_email_settings[ 'attendee_order_from_email' ] ) ? $tickera_email_settings[ 'attendee_order_from_email' ] : get_option( 'admin_email' );
    }
}

/**
 * Deprecated function "client_email_from_placed_name".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_client_email_from_placed_name' ) ) {

    function tickera_client_email_from_placed_name() {
        $tickera_email_settings = get_option( 'tickera_email_setting', false );
        return ( isset( $tickera_email_settings[ 'client_order_from_placed_name' ] ) && $tickera_email_settings[ 'client_order_from_placed_name' ] ) ? $tickera_email_settings[ 'client_order_from_placed_name' ] : get_option( 'blogname' );
    }
}

/**
 * Deprecated function "client_email_from_placed_email".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_client_email_from_placed_email' ) ) {

    function tickera_client_email_from_placed_email() {
        $tickera_email_settings = get_option( 'tickera_email_setting', false );
        return ( isset( $tickera_email_settings[ 'client_order_from_placed_email' ] ) && $tickera_email_settings[ 'client_order_from_placed_email' ] ) ? $tickera_email_settings[ 'client_order_from_placed_email' ] : get_option( 'admin_email' );
    }
}

/**
 * Deprecated function "admin_email_from_name".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_admin_email_from_name' ) ) {

    function tickera_admin_email_from_name() {
        $tickera_email_settings = get_option( 'tickera_email_setting', false );
        return ( isset( $tickera_email_settings[ 'admin_order_from_name' ] ) && $tickera_email_settings[ 'admin_order_from_name' ] ) ? $tickera_email_settings[ 'admin_order_from_name' ] : get_option( 'blogname' );
    }
}

/**
 * Deprecated function "admin_email_from_email".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_admin_email_from_email' ) ) {

    function tickera_admin_email_from_email() {
        $tickera_email_settings = get_option( 'tickera_email_setting', false );
        return ( isset( $tickera_email_settings[ 'admin_order_from_email' ] ) && $tickera_email_settings[ 'admin_order_from_email' ] ) ? $tickera_email_settings[ 'admin_order_from_email' ] : get_option( 'admin_email' );
    }
}

/**
 * Deprecated function "admin_email_from_placed_name".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_admin_email_from_placed_name' ) ) {

    function tickera_admin_email_from_placed_name() {
        $tickera_email_settings = get_option( 'tickera_email_setting', false );
        return ( isset( $tickera_email_settings[ 'admin_order_placed_from_name' ] ) && $tickera_email_settings[ 'admin_order_placed_from_name' ] ) ? $tickera_email_settings[ 'admin_order_placed_from_name' ] : get_option( 'blogname' );
    }
}

/**
 * Deprecated function "admin_email_from_placed_email".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_admin_email_from_placed_email' ) ) {

    function tickera_admin_email_from_placed_email() {
        $tickera_email_settings = get_option( 'tickera_email_setting', false );
        return ( isset( $tickera_email_settings[ 'admin_order_placed_from_email' ] ) && $tickera_email_settings[ 'admin_order_placed_from_email' ] ) ? $tickera_email_settings[ 'admin_order_placed_from_email' ] : get_option( 'admin_email' );
    }
}

/**
 * Deprecated function "admin_email_from_refunded_name".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_admin_email_from_refunded_name' ) ) {

    function tickera_admin_email_from_refunded_name() {
        $tickera_email_settings = get_option( 'tickera_email_setting', false );
        return ( isset( $tickera_email_settings[ 'admin_order_refunded_from_name' ] ) && $tickera_email_settings[ 'admin_order_refunded_from_name' ] ) ? $tickera_email_settings[ 'admin_order_refunded_from_name' ] : get_option( 'blogname' );
    }
}

/**
 * Deprecated function "admin_email_from_refunded_email".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_admin_email_from_refunded_email' ) ) {

    function tickera_admin_email_from_refunded_email() {
        $tickera_email_settings = get_option( 'tickera_email_setting', false );
        return ( isset( $tickera_email_settings[ 'admin_order_refunded_from_email' ] ) && $tickera_email_settings[ 'admin_order_refunded_from_email' ] ) ? $tickera_email_settings[ 'admin_order_refunded_from_email' ] : get_option( 'admin_email' );
    }
}

/**
 * Deprecated function "insert_string_attachment".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_email_insert_string_attachment' ) ) {

    function tickera_email_insert_string_attachment( $phpmailer ) {

        // The default attachment will fail since it's not an actual file.
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Ticket instance ID is used only to recover email attachment context.
        if ( '' !== $phpmailer->ErrorInfo && isset( $_POST[ 'ticket_instance_id' ] ) ) {

            $error_info = $phpmailer->ErrorInfo;
            $translations = $phpmailer->getTranslations();

            // See if there was an error while processing an email attachment
            if ( false !== stripos( $error_info, $translations[ 'file_access' ] ) ) {

                // Remove default error messages
                $attachment_string = str_replace( $translations[ 'file_access' ], '', $error_info );

                // The result will be the json encoded string that was attached as default
                $attachment = ( is_object( $attachment_string ) ) ? json_decode( $attachment_string ) : $attachment_string;

                // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Ticket instance ID is used only to recover email attachment context.
                if ( isset( $attachment ) && $attachment && isset( $_POST[ 'ticket_instance_id' ] ) ) {

                    // Retrieve Ticket Instance
                    // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Ticket instance ID is cast before loading the ticket instance.
                    $ticket_instance_id = (int) $_POST[ 'ticket_instance_id' ];
                    $ticket_instance = new \Tickera\TC_Ticket_Instance( $ticket_instance_id );
                    $ticket_code = tickera_apply_filters( 'tickera_pdf_ticket_name', $ticket_instance->details->ticket_code, $ticket_instance );

                    // Retrieve filename via post
                    $file_name = $ticket_code ? $ticket_code . '.pdf' : 'ticket.pdf';
                    unset( $_POST[ 'ticket_instance_id' ] );

                    try {
                        // Insert String as Attachment
                        $phpmailer->AddStringAttachment( $attachment_string, $file_name, 'base64', 'application/pdf' );
                    } catch ( phpmailerException $e ) {}
                }
            }
        }
    }
}

if ( ! function_exists( 'tickera_maybe_create_temporary_ticket_file' ) ) {

    function tickera_maybe_create_temporary_ticket_file( $ticket_id ) {

        try {

            $upload = wp_upload_dir();
            $upload_dir = $upload['basedir'];
            $wp_filesystem = \Tickera\TC::get_filesystem();

            // Create main directory
            $upload_dir = $upload_dir . '/tc-tmp/';
            if ( $wp_filesystem && ! $wp_filesystem->is_dir( $upload_dir ) ) {
                $wp_filesystem->mkdir( $upload_dir, 0755 );
                // Drop a protective .htaccess. This previously chmod'd a file that
                // was never created, raising a fileperms() "stat failed" warning
                // (which, with display_errors on, could abort PDF output with
                // "data already output"). Create the file first, then chmod it.
                $path = $upload_dir . '.htaccess';
                if ( ! $wp_filesystem->exists( $path ) ) {
                    $wp_filesystem->put_contents( $path, "Options -Indexes\nDeny from all\n", 0644 );
                }
            }

            $pdf_file_name = function( $file_name ) {
                $upload = wp_upload_dir();
                $upload_dir = $upload['basedir'];
                $upload_dir = $upload_dir . '/tc-tmp/';
                return $upload_dir . $file_name;
            };

            $pdf_save_option = function() { return 'F'; };
            $pdf_exit_after_output = function() { return false; };

            add_filter( 'tickera_pdf_ticket_name', $pdf_file_name );
            add_filter( 'tickera_change_tcpdf_save_option', $pdf_save_option );
            add_filter( 'tickera_exit_after_pdf_output', $pdf_exit_after_output );

            // Generate PDFs
            $ticket = new \Tickera\TC_Ticket_Templates();
            $ticket->generate_preview( $ticket_id );

            remove_filter( 'tickera_pdf_ticket_name', $pdf_file_name );
            remove_filter( 'tickera_change_tcpdf_save_option', $pdf_save_option );
            remove_filter( 'tickera_exit_after_pdf_output', $pdf_exit_after_output );

        } catch ( Exception $e ) {
            // We can't make a directory
        }
    }
}

if ( ! function_exists( 'tickera_mail' ) ) {

    function tickera_mail( $to, $subject, $message, $headers = [], $attach_ticket_ids = [] ) {

        $upload = wp_upload_dir();
        $upload_dir = $upload['basedir'];
        $attachments = [];

        // Process ticket attachments
        foreach ( $attach_ticket_ids as $ticket_id ) {

            // Create temporary ticket file
            tickera_maybe_create_temporary_ticket_file( $ticket_id );

            $ticket_code = get_post_meta( $ticket_id, 'ticket_code', true );
            $file_name = tickera_apply_filters( 'tickera_pdf_ticket_name', $ticket_code, $ticket_id );
            $attachments[] = $upload_dir . '/tc-tmp/' . $file_name . '.pdf';
        }

        // Send email
        @wp_mail( sanitize_email( $to ), sanitize_text_field( stripslashes( $subject ) ), wp_kses_post( stripcslashes( wpautop ( $message ) ) ), $headers, $attachments );

        // Remove temporary files
        foreach ( $attachments as $attachment ) {
            if ( file_exists( $attachment ) ) {
                wp_delete_file( $attachment );
            }
        }

        // Maybe remove temporary files via cron
        if ( ! wp_next_scheduled( 'tickera_maybe_remove_temporary_ticket_files' ) ) {
            wp_schedule_event( time(), 'hourly', 'tickera_maybe_remove_temporary_ticket_files' );
        }
    }
}

if ( ! function_exists( 'tickera_maybe_remove_temporary_ticket_files' ) ) {

    function tickera_maybe_remove_temporary_ticket_files() {

        $upload = wp_upload_dir();
        $upload_dir = $upload['basedir'];

        if ( is_dir( $upload_dir . '/tc-tmp/' ) ) {

            $files = glob( $upload_dir . '/tc-tmp/*.pdf' );
            $maxAge = 30 * 60; // 30 minutes

            foreach ( $files as $file ) {
                if ( is_file( $file ) && ( time() - filemtime( $file ) ) > $maxAge ) {
                    wp_delete_file( $file );
                }
            }
        }
    }
}

/**
 * Send email on paid orders
 * @param $order_id
 *
 * Deprecated function "tc_order_paid_attendee_email".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_order_paid_attendee_email' ) ) {

    function tickera_order_paid_attendee_email( $order_id ) {

        $settings = get_option( 'tickera_email_setting', false );
        $email_send_type = isset( $settings[ 'email_send_type' ] ) ? $settings[ 'email_send_type' ] : 'wp_mail';

        if ( isset( $settings[ 'attendee_send_message' ] ) && 'yes' == $settings[ 'attendee_send_message' ] ) {

            $mail_content_type = function() { return 'text/html'; };
            add_filter( 'wp_mail_content_type', $mail_content_type );
            add_filter( 'wp_mail_from', 'tickera_attendee_email_from_email', 999 );
            add_filter( 'wp_mail_from_name', 'tickera_attendee_email_from_name', 999 );

            $subject = isset( $settings[ 'attendee_order_subject' ] ) ? $settings[ 'attendee_order_subject' ] : __( 'Your Ticket is here!', 'tickera-event-ticketing-system' );
            $subject = tickera_apply_filters( 'tickera_attendee_order_completed_email_subject', $subject, $order_id );

            $default_message = __( 'Hello, <br /><br />You can download ticket for EVENT_NAME here DOWNLOAD_URL', 'tickera-event-ticketing-system' );
            $order = new \Tickera\TC_Order( $order_id );

            $tc_attendee_order_message = isset( $settings[ 'attendee_order_message' ] ) ? $settings[ 'attendee_order_message' ] : '';
            $tc_attendee_order_message = tickera_apply_filters( 'tickera_attendee_order_message', $tc_attendee_order_message, $order );

            $attendee_headers = '';
            $order_attendees = \Tickera\TC_Orders::get_tickets_ids( $order->details->ID );

            foreach ( $order_attendees as $order_attendee_id ) {

                $subject = tickera_apply_filters( 'tickera_attendee_order_completed_email_subject', $subject, $order_attendee_id );
                $ticket_meta = get_post_meta( $order_attendee_id );
                $ticket_type_id = isset( $ticket_meta[ 'ticket_type_id' ] ) ? reset( $ticket_meta[ 'ticket_type_id' ] ) : '';
                $ticket_type_name = get_the_title( $ticket_type_id );

                $ticket_code = isset( $ticket_meta[ 'ticket_code' ] ) ? reset( $ticket_meta[ 'ticket_code' ] ) : '';
                $ticket_code = strtoupper( $ticket_code );

                $event_id = isset( $ticket_meta[ 'event_id' ] ) ? reset( $ticket_meta[ 'event_id' ] ) : '';
                $event_id = (int) $event_id;

                $first_name = isset( $ticket_meta[ 'first_name' ] ) ? reset( $ticket_meta[ 'first_name' ] ) : '';
                $last_name = isset( $ticket_meta[ 'last_name' ] ) ? reset( $ticket_meta[ 'last_name' ] ) : '';
                $owner_email = isset( $ticket_meta[ 'owner_email' ] ) ? reset( $ticket_meta[ 'owner_email' ] ) : '';

                $event = new \Tickera\TC_Event( $event_id );
                $event_location = get_post_meta( $event_id, 'event_location', true );

                $message = isset( $tc_attendee_order_message ) ? $tc_attendee_order_message : $default_message;
                $placeholders = array( 'DOWNLOAD_LINK', 'DOWNLOAD_URL', 'TICKET_TYPE', 'TICKET_CODE','FIRST_NAME', 'LAST_NAME', 'EVENT_NAME', 'EVENT_LOCATION' );
                $placeholder_values = array( tickera_get_ticket_download_link( '', '', $order_attendee_id, true ), tickera_get_raw_ticket_download_link( '', '', $order_attendee_id, true ), $ticket_type_name, $ticket_code,$first_name, $last_name, $event->details->post_title, $event_location );

                if ( ! empty( $owner_email ) ) {

                    $enabled_attachment = ( isset( $settings[ 'attendee_attach_ticket' ] ) && 'yes' == $settings[ 'attendee_attach_ticket' ] ) ? true : false;
                    $placeholders = tickera_apply_filters( 'tickera_order_completed_attendee_email_placeholders', $placeholders );
                    $placeholder_values = tickera_apply_filters( 'tickera_order_completed_attendee_email_placeholder_values', $placeholder_values, $order_attendee_id, $order_id );
                    $message = str_replace( $placeholders, $placeholder_values, $message );

                    if ( $email_send_type == 'wp_mail' ) {

                        $attachments = $enabled_attachment ? [ $order_attendee_id ] : [];
                        $message = tickera_apply_filters( 'tickera_order_completed_attendee_email_message', wpautop( $message ) );
                        $attendee_headers = tickera_apply_filters( 'tickera_order_completed_attendee_email_headers', $attendee_headers );
                        tickera_mail( sanitize_email( $owner_email ), sanitize_text_field( stripslashes( $subject ) ), wp_kses_post( stripcslashes( wpautop ( $message ) ) ), $attendee_headers, $attachments );

                    } else {

                        $templates = new \Tickera\TC_Ticket_Templates();
                        $content = ( $enabled_attachment ) ? $templates->generate_preview( $order_attendee_id, false, false, false, true ) : '';

                        // Boundary
                        $semi_rand = md5( time() );
                        $mime_boundary = "==Multipart_Boundary_x{$semi_rand}x";

                        // Header for sender info
                        $headers = "From: " . tickera_attendee_email_from_email() . " <" . tickera_attendee_email_from_email() . ">\n" .
                            'Reply-To: ' . tickera_attendee_email_from_email() . "\n" .
                            'X-Mailer: PHP/' . phpversion();

                        // Headers for attachment
                        $headers .= "\nMIME-Version: 1.0\n" . "Content-Type: multipart/mixed;" . " boundary=\"{$mime_boundary}\"";

                        // Multipart boundary
                        $message = "--{$mime_boundary}\n" . "Content-Type: text/html; charset=\"UTF-8\"\n" .
                            "Content-Transfer-Encoding: 7bit\n\n" . $message . "\n\n";

                        // Attachment Content
                        $message .= "--{$mime_boundary}\n";
                        $message .= "Content-Type: application/octet-stream; name=\"" . $ticket_code . '.pdf' . "\"\n" .
                            "Content-Description: " . $ticket_code . '.pdf' . "\n" .
                            "Content-Disposition: attachment;" . " filename=\"" . $ticket_code . '.pdf' . "\";\n" .
                            "Content-Transfer-Encoding: base64;\n\n" . base64_encode( $content ) . "\n\n";
                        $message .= "--{$mime_boundary}--";

                        @mail( sanitize_email( $owner_email ), sanitize_text_field( stripslashes( $subject ) ), stripcslashes( wpautop( $message ) ), $headers );
                    }
                }
            }

            remove_filter( 'wp_mail_content_type', $mail_content_type );
            remove_filter( 'wp_mail_from', 'tickera_attendee_email_from_email', 999 );
            remove_filter( 'wp_mail_from_name', 'tickera_attendee_email_from_name', 999 );
        }
    }
}

/**
 * Send Email on Success Checkout
 *
 * @param $order_id
 * @param $status
 * @param bool $cart_contents
 * @param bool $cart_info
 * @param bool $payment_info
 * @param bool $send_email_to_admin
 *
 * Deprecated function "tc_order_created_email".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_order_created_email' ) ) {

    function tickera_order_created_email( $order_id, $status, $cart_contents = false, $cart_info = false, $payment_info = false, $send_email_to_admin = true ) {

        global $tc;

        $mail_content_type = function() { return 'text/html'; };
        add_filter( 'wp_mail_content_type', $mail_content_type );

        $settings = get_option( 'tickera_email_setting', false );
        $email_send_type = isset( $settings[ 'email_send_type' ] ) ? $settings[ 'email_send_type' ] : 'wp_mail';

        $order_id = strtoupper( $order_id );
        $order = new \Tickera\TC_Order( ( tickera_get_order_id_by_name( $order_id ) )->ID );
        $order_admin_url = admin_url( 'post.php?post=' . $order->details->ID . '&action=edit' );
        $order_status_url = $tc->tc_order_status_url( $order, $order->details->tc_order_date, '', false );

        if ( $cart_contents === false ) {
            $cart_contents = tickera_apply_filters( 'tickera_order_cart_contents', get_post_meta( $order->details->ID, 'tc_cart_contents', true ), $order->details->ID );
        }

        if ( $cart_info === false ) {
            $cart_info = tickera_apply_filters( 'tickera_order_cart_info', get_post_meta( $order->details->ID, 'tc_cart_info', true ), $order->details->ID );
        }

        if ( $payment_info === false ) {
            $payment_info = get_post_meta( $order->details->ID, 'tc_payment_info', true );
        }

        $buyer_data = $cart_info[ 'buyer_data' ];
        $buyer_name = $buyer_data[ 'first_name_post_meta' ] . ' ' . $buyer_data[ 'last_name_post_meta' ];

        // Temporary storage for event details
        $event_locations = [];
        $event_titles = [];

        $order_clients = \Tickera\TC_Orders::get_tickets_ids( $order->details->ID );
        foreach ( $order_clients as $order_client_id ) {

            $event_id = get_post_meta( $order_client_id, 'event_id', true );
            $event_title = get_the_title( $event_id );
            $event_location = get_post_meta( $event_id, 'event_location', true );

            // Store event title in temporary storage for later use
            if ( ! in_array( $event_title, $event_titles ) )
                $event_titles[] = $event_title;

            // Store event location in temporary storage for later use
            if ( ! in_array( $event_location, $event_locations ) )
                $event_locations[] = $event_location;
        }

        tickera_do_action( 'tickera_before_order_created_email', $order_id, $status, $cart_contents, $cart_info, $payment_info, $send_email_to_admin );

        if ( 'order_paid' == $status ) {

            /**
             * Send e-mail to the client
             */
            if ( ! isset( $settings[ 'client_send_message' ] ) || ( isset( $settings[ 'client_send_message' ] ) && 'yes' == $settings[ 'client_send_message' ] ) ) {

                add_filter( 'wp_mail_from', 'tickera_client_email_from_email', 999 );
                add_filter( 'wp_mail_from_name', 'tickera_client_email_from_name', 999 );

                $enabled_attachment = ( isset( $settings[ 'client_completed_attach_ticket' ] ) && 'yes' == $settings[ 'client_completed_attach_ticket' ] ) ? true : false;
                $subject = isset( $settings[ 'client_order_subject' ] ) ? $settings[ 'client_order_subject' ] : __( 'Order Completed', 'tickera-event-ticketing-system' );
                $subject = tickera_apply_filters( 'tickera_client_order_completed_email_subject', $subject, $order->details->ID );

                $default_message = __( 'Hello, <br /><br />Your order (ORDER_ID) totalling <strong>ORDER_TOTAL</strong> is completed. <br /><br />You can download your tickets here: DOWNLOAD_URL', 'tickera-event-ticketing-system' );
                $tc_client_order_message = isset( $settings[ 'client_order_message' ] ) ? $settings[ 'client_order_message' ] : $default_message;
                $tc_client_order_message = tickera_apply_filters( 'tickera_client_order_message', $tc_client_order_message, $order );

                $placeholders = array( 'ORDER_ID', 'ORDER_TOTAL', 'DOWNLOAD_URL', 'BUYER_NAME', 'ORDER_DETAILS', 'EVENT_NAME', 'EVENT_LOCATION' );
                $placeholder_values = array( $order_id, esc_html( apply_filters( 'tickera_cart_currency_and_format', $payment_info[ 'total' ] ) ), $order_status_url, $buyer_name, tickera_get_order_details_email( $order->details->ID, $order->details->tc_order_date, true, $status ), implode( ' | ', $event_titles ), implode( ' | ', $event_locations ) );

                $to = $buyer_data[ 'email_post_meta' ];
                $message = str_replace( tickera_apply_filters( 'tickera_order_completed_client_email_placeholders', $placeholders ), tickera_apply_filters( 'tickera_order_completed_client_email_placeholder_values', $placeholder_values ), $tc_client_order_message );

                if ( 'wp_mail' == $email_send_type ) {
                    $attachments = $enabled_attachment ? \Tickera\TC_Orders::get_tickets_ids( $order->details->ID ) : [];
                    tickera_mail( sanitize_email( $to ), sanitize_text_field( stripslashes( $subject ) ), wp_kses_post( tickera_apply_filters( 'tickera_order_completed_admin_email_message', stripcslashes( wpautop( $message ) ) ) ), tickera_apply_filters( 'tickera_order_completed_client_email_headers', '' ), $attachments );

                } else {
                    $headers = 'MIME-Version: 1.0' . "\r\n";
                    $headers .= 'Content-type: text/html; charset=UTF-8' . "\r\n";
                    $headers .= 'From: ' . tickera_client_email_from_email() . "\r\n";
                    $headers .= 'Reply-To: ' . tickera_client_email_from_email() . "\r\n";
                    $headers .= 'X-Mailer: PHP/' . phpversion();
                    @mail( sanitize_email( $to ), sanitize_text_field( stripslashes( $subject ) ), wp_kses_post( stripcslashes( wpautop( $message ) ) ), tickera_apply_filters( 'tickera_order_completed_client_email_headers', $headers ) );
                }

                remove_filter( 'wp_mail_from', 'tickera_client_email_from_email', 999 );
                remove_filter( 'wp_mail_from_name', 'tickera_client_email_from_name', 999 );
            }

            /**
             * Send e-mail to the attendees
             */
            tickera_order_paid_attendee_email( isset( $order->details->ID ) ? $order->details->ID : $order->details->ID );

            /**
             * Send e-mail to the admin
             */
            if ( ( ! isset( $settings[ 'admin_send_message' ] ) || ( isset( $settings[ 'admin_send_message' ] ) && 'yes' == $settings[ 'admin_send_message' ] ) ) && $send_email_to_admin ) {

                add_filter( 'wp_mail_from', 'tickera_admin_email_from_email', 999 );
                add_filter( 'wp_mail_from_name', 'tickera_admin_email_from_name', 999 );

                $enabled_attachment = ( isset( $settings[ 'admin_completed_attach_ticket' ] ) && 'yes' == $settings[ 'admin_completed_attach_ticket' ] ) ? true : false;
                $subject = isset( $settings[ 'admin_order_subject' ] ) ? $settings[ 'admin_order_subject' ] : __( 'New Order Completed', 'tickera-event-ticketing-system' );
                $subject = tickera_apply_filters( 'tickera_admin_order_completed_email_subject', $subject, $order->details->ID );

                $default_message = __( 'Hello, <br /><br />A new order (ORDER_ID) totalling <strong>ORDER_TOTAL</strong> has been placed. <br /><br />You can check the order details here: ORDER_ADMIN_URL', 'tickera-event-ticketing-system' );
                $message = isset( $settings[ 'admin_order_message' ] ) ? $settings[ 'admin_order_message' ] : $default_message;

                $placeholders = array( 'ORDER_ID', 'ORDER_TOTAL', 'ORDER_ADMIN_URL', 'BUYER_NAME', 'ORDER_DETAILS' );
                $placeholder_values = array( $order_id, esc_html( apply_filters( 'tickera_cart_currency_and_format', $payment_info[ 'total' ] ) ), $order_admin_url, $buyer_name, tickera_get_order_details_email( $order->details->ID, $order->details->tc_order_date, true, $status ) );

                if ( isset( $settings[ 'admin_order_to_email' ] )
                    && $settings[ 'admin_order_to_email' ] ) {

                    /**
                     * @since 3.5.2.3
                     */
                    $to = $settings[ 'admin_order_to_email' ];

                } elseif ( ! isset( $settings[ 'admin_order_to_email' ] )
                    && isset( $settings[ 'admin_order_from_email' ] )
                    && $settings[ 'admin_order_from_email' ] ) {

                    /**
                     * Fallback: Value from version 3.5.2.2
                     */
                    $to = $settings[ 'admin_order_from_email' ];

                } else {
                    $to = get_option('admin_email');
                }

                $message = str_replace( tickera_apply_filters( 'tickera_order_completed_admin_email_placeholders', $placeholders ), tickera_apply_filters( 'tickera_order_completed_admin_email_placeholder_values', $placeholder_values ), $message );

                // Preparing Cc:
                $ccs = explode( ',', $to );
                $temp_ccs = [];
                foreach ( $ccs as $cc ) {
                    $temp_ccs[] = sanitize_email( $cc );
                }
                $ccs = array_filter( $temp_ccs );
                $to = sanitize_email( reset( $ccs ) );
                array_shift( $ccs );

                if ( 'wp_mail' == $email_send_type ) {

                    $admin_headers = '';

                    if ( $ccs ) {
                        $admin_headers = 'Cc: ' . implode(', Cc: ', $ccs );
                        $admin_headers = explode( ', ', $admin_headers );
                    }

                    $attachments = $enabled_attachment ? \Tickera\TC_Orders::get_tickets_ids( $order->details->ID ) : [];
                    tickera_mail( $to, sanitize_text_field( stripslashes( $subject ) ), wp_kses_post( tickera_apply_filters( 'tickera_order_completed_admin_email_message', stripcslashes( wpautop( $message ) ) ) ), tickera_apply_filters( 'tickera_order_completed_admin_email_headers', $admin_headers ), $attachments );

                } else {

                    $headers = 'MIME-Version: 1.0' . "\r\n";
                    $headers .= 'Content-type: text/html; charset=UTF-8' . "\r\n";
                    $headers .= 'From: ' . tickera_admin_email_from_email() . "\r\n";
                    $headers .= 'Reply-To: ' . tickera_admin_email_from_email() . "\r\n";
                    $headers .= ( $ccs ) ? 'Cc: ' . implode( ', ', $ccs ) . "\r\n" : '';
                    $headers .= 'X-Mailer: PHP/' . phpversion();

                    @mail( $to, sanitize_text_field( stripslashes( $subject ) ), wp_kses_post( stripcslashes( wpautop( $message ) ) ), tickera_apply_filters( 'tickera_order_completed_admin_email_headers', $headers ) );
                }

                remove_filter( 'wp_mail_from', 'tickera_admin_email_from_email', 999 );
                remove_filter( 'wp_mail_from_name', 'tickera_admin_email_from_name', 999 );
            }
        }

        if ( 'order_received' == $status ) {

            /**
             * Send e-mail to the client when order is placed / pending
             */
            if ( ( isset( $settings[ 'client_send_placed_message' ] ) && 'yes' == $settings[ 'client_send_placed_message' ] ) ) {

                add_filter( 'wp_mail_from', 'tickera_client_email_from_placed_email', 999 );
                add_filter( 'wp_mail_from_name', 'tickera_client_email_from_placed_name', 999 );

                $subject = isset( $settings[ 'client_order_placed_subject' ] ) ? $settings[ 'client_order_placed_subject' ] : __( 'Order Placed', 'tickera-event-ticketing-system' );
                $subject = tickera_apply_filters( 'tickera_client_order_placed_email_subject', $subject, $order->details->ID );

                $default_message = __( 'Hello, <br /><br />Your order (ORDER_ID) totalling <strong>ORDER_TOTAL</strong> is placed. <br /><br />You can track your order status here: DOWNLOAD_URL', 'tickera-event-ticketing-system' );
                $message = isset( $settings[ 'client_order_placed_message' ] ) ? $settings[ 'client_order_placed_message' ] : $default_message;

                $placeholders = array( 'ORDER_ID', 'ORDER_TOTAL', 'DOWNLOAD_URL', 'BUYER_NAME', 'ORDER_DETAILS', 'EVENT_NAME', 'EVENT_LOCATION' );
                $placeholder_values = array( $order_id, esc_html( apply_filters( 'tickera_cart_currency_and_format', $payment_info[ 'total' ] ) ), $order_status_url, $buyer_name, tickera_get_order_details_email( $order->details->ID, $order->details->tc_order_date, true, $status ), implode( ' | ', $event_titles ), implode( ' | ', $event_locations ) );

                $to = $buyer_data[ 'email_post_meta' ];
                $message = str_replace( tickera_apply_filters( 'tickera_order_placed_client_email_placeholders', $placeholders ), tickera_apply_filters( 'tickera_order_placed_client_email_placeholder_values', $placeholder_values ), $message );

                if ( 'wp_mail' == $email_send_type ) {
                    tickera_mail( sanitize_email( $to ), sanitize_text_field( stripslashes( $subject ) ), wp_kses_post( tickera_apply_filters( 'tickera_order_placed_admin_email_message', stripcslashes( wpautop( $message ) ) ) ), tickera_apply_filters( 'tickera_order_placed_client_email_headers', '' ) );

                } else {
                    $headers = 'MIME-Version: 1.0' . "\r\n";
                    $headers .= 'Content-type: text/html; charset=UTF-8' . "\r\n";
                    $headers .= 'From: ' . tickera_client_email_from_placed_email() . "\r\n";
                    $headers .= 'Reply-To: ' . tickera_client_email_from_placed_email() . "\r\n";
                    $headers .= 'X-Mailer: PHP/' . phpversion();

                    @mail( sanitize_email( $to ), sanitize_text_field( stripslashes( $subject ) ), wp_kses_post( stripcslashes( wpautop( $message ) ) ), tickera_apply_filters( 'tickera_order_placed_client_email_headers', $headers ) );
                }

                remove_filter( 'wp_mail_from', 'tickera_client_email_from_placed_email', 999 );
                remove_filter( 'wp_mail_from_name', 'tickera_client_email_from_placed_name', 999 );
            }

            /**
             * Send e-mail to the admin when order is placed / pending
             */
            if ( ( isset( $settings[ 'admin_send_placed_message' ] ) && 'yes' == $settings[ 'admin_send_placed_message' ] ) ) {

                add_filter( 'wp_mail_from', 'tickera_admin_email_from_placed_email', 999 );
                add_filter( 'wp_mail_from_name', 'tickera_admin_email_from_placed_name', 999 );

                $subject = isset( $settings[ 'admin_order_placed_subject' ] ) ? $settings[ 'admin_order_placed_subject' ] : __( 'New Order Placed', 'tickera-event-ticketing-system' );
                $subject = tickera_apply_filters( 'tickera_admin_order_placed_email_subject', $subject, $order->details->ID );

                $default_message = __( 'Hello, <br /><br />A new order (ORDER_ID) totalling <strong>ORDER_TOTAL</strong> has been placed. <br /><br />You can check the order details here: ORDER_ADMIN_URL', 'tickera-event-ticketing-system' );
                $message = isset( $settings[ 'admin_order_placed_message' ] ) ? $settings[ 'admin_order_placed_message' ] : $default_message;

                $placeholders = array( 'ORDER_ID', 'ORDER_TOTAL', 'ORDER_ADMIN_URL', 'BUYER_NAME', 'ORDER_DETAILS' );
                $placeholder_values = array( $order_id, esc_html( apply_filters( 'tickera_cart_currency_and_format', $payment_info[ 'total' ] ) ), $order_admin_url, $buyer_name, tickera_get_order_details_email( $order->details->ID, $order->details->tc_order_date, true, $status ) );

                if ( isset( $settings[ 'admin_order_placed_to_email' ] )
                    && $settings[ 'admin_order_placed_to_email' ] ) {

                    /**
                     * @since 3.5.2.3
                     */
                    $to = $settings[ 'admin_order_placed_to_email' ];

                } elseif ( ! isset( $settings[ 'admin_order_placed_to_email' ] )
                    && isset( $settings[ 'admin_order_placed_from_email' ] )
                    && $settings[ 'admin_order_placed_from_email' ] ) {

                    /**
                     * Fallback: Value from version 3.5.2.2
                     */
                    $to = $settings[ 'admin_order_placed_from_email' ];

                } else {
                    $to = get_option('admin_email');
                }

                $message = str_replace( tickera_apply_filters( 'tickera_order_placed_admin_email_placeholders', $placeholders ), tickera_apply_filters( 'tickera_order_placed_admin_email_placeholder_values', $placeholder_values ), $message );

                // Preparing Cc:
                $ccs = explode( ',', $to );
                $temp_ccs = [];
                foreach ( $ccs as $cc ) {
                    $temp_ccs[] = sanitize_email( $cc );
                }
                $ccs = array_filter( $temp_ccs );
                $to = sanitize_email( reset( $ccs ) );
                array_shift( $ccs );

                if ( 'wp_mail' == $email_send_type ) {

                    $admin_headers = '';

                    if ( $ccs ) {
                        $admin_headers = 'Cc: ' . implode(', Cc: ', $ccs );
                        $admin_headers = explode( ', ', $admin_headers );
                    }

                    tickera_mail( $to, sanitize_text_field( stripslashes( $subject ) ), tickera_apply_filters( 'tickera_order_completed_admin_email_message', wp_kses_post( stripcslashes( wpautop( $message ) ) ) ), tickera_apply_filters( 'tickera_order_completed_admin_email_headers', $admin_headers ) );

                } else {

                    $headers = 'MIME-Version: 1.0' . "\r\n";
                    $headers .= 'Content-type: text/html; charset=UTF-8' . "\r\n";
                    $headers .= 'From: ' . tickera_admin_email_from_placed_email() . "\r\n";
                    $headers .= 'Reply-To: ' . tickera_admin_email_from_placed_email() . "\r\n";
                    $headers .= ( $ccs ) ? 'Cc: ' . implode( ', ', $ccs ) . "\r\n" : '';
                    $headers .= 'X-Mailer: PHP/' . phpversion();

                    @mail( $to, sanitize_text_field( stripslashes( $subject ) ), wp_kses_post( stripcslashes( wpautop( $message ) ) ), tickera_apply_filters( 'tickera_order_completed_admin_email_headers', $headers ) );
                }

                remove_filter( 'wp_mail_from', 'tickera_admin_email_from_placed_email', 999 );
                remove_filter( 'wp_mail_from_name', 'tickera_admin_email_from_placed_name', 999 );
            }
        }

        if ( 'order_refunded' == $status ) {

            /**
             * Send e-mail to the client when order is placed / pending
             */
            if ( ( isset( $settings[ 'client_send_refunded_message' ] ) && 'yes' == $settings[ 'client_send_refunded_message' ] ) ) {

                add_filter( 'wp_mail_from', 'tickera_client_email_from_placed_email', 999 );
                add_filter( 'wp_mail_from_name', 'tickera_client_email_from_placed_name', 999 );

                $subject = isset( $settings[ 'client_order_refunded_subject' ] ) ? $settings[ 'client_order_refunded_subject' ] : __( 'Order Refunded', 'tickera-event-ticketing-system' );
                $subject = tickera_apply_filters( 'tickera_client_order_refunded_email_subject', $subject, $order->details->ID );

                $default_message = __( 'Hello, <br /><br />Your order (ORDER_ID) totalling <strong>ORDER_TOTAL</strong> has been refunded. <br /><br />You can check your order details here DOWNLOAD_URL', 'tickera-event-ticketing-system' );
                $message = isset( $settings[ 'client_order_refunded_message' ] ) ? $settings[ 'client_order_refunded_message' ] : $default_message;

                $placeholders = array( 'ORDER_ID', 'ORDER_TOTAL', 'DOWNLOAD_URL', 'BUYER_NAME', 'ORDER_DETAILS', 'EVENT_NAME', 'EVENT_LOCATION' );
                $placeholder_values = array( $order_id, esc_html( apply_filters( 'tickera_cart_currency_and_format', $payment_info[ 'total' ] ) ), $order_status_url, $buyer_name, tickera_get_order_details_email( $order->details->ID, $order->details->tc_order_date, true, $status ), implode( ' | ', $event_titles ), implode( ' | ', $event_locations ) );

                $to = $buyer_data[ 'email_post_meta' ];
                $message = str_replace( tickera_apply_filters( 'tickera_order_refunded_client_email_placeholders', $placeholders ), tickera_apply_filters( 'tickera_order_refunded_client_email_placeholder_values', $placeholder_values ), $message );

                if ( 'wp_mail' == $email_send_type ) {
                    @wp_mail( sanitize_email( $to ), sanitize_text_field( stripslashes( $subject ) ), wp_kses_post( tickera_apply_filters( 'tickera_order_refunded_admin_email_message', stripcslashes( wpautop( $message ) ) ) ), tickera_apply_filters( 'tickera_order_refunded_client_email_headers', '' ) );

                } else {
                    $headers = 'MIME-Version: 1.0' . "\r\n";
                    $headers .= 'Content-type: text/html; charset=UTF-8' . "\r\n";
                    $headers .= 'From: ' . tickera_client_email_from_placed_email() . "\r\n";
                    $headers .= 'Reply-To: ' . tickera_client_email_from_placed_email() . "\r\n";
                    $headers .= 'X-Mailer: PHP/' . phpversion();

                    @mail( sanitize_email( $to ), sanitize_text_field( stripslashes( $subject ) ), wp_kses_post( stripcslashes( wpautop( $message ) ) ), tickera_apply_filters( 'tickera_order_refunded_client_email_headers', $headers ) );
                }

                remove_filter( 'wp_mail_from', 'tickera_client_email_from_placed_email', 999 );
                remove_filter( 'wp_mail_from_name', 'tickera_client_email_from_placed_name', 999 );
            }

            if ( ( isset( $settings[ 'admin_send_refunded_message' ] ) && 'yes' == $settings[ 'admin_send_refunded_message' ] ) ) {

                add_filter( 'wp_mail_from', 'tickera_admin_email_from_refunded_email', 999 );
                add_filter( 'wp_mail_from_name', 'tickera_admin_email_from_refunded_name', 999 );

                $subject = isset( $settings[ 'admin_order_refunded_subject' ] ) ? $settings[ 'admin_order_refunded_subject' ] : __( 'Order Refunded', 'tickera-event-ticketing-system' );
                $subject = tickera_apply_filters( 'tickera_admin_order_refunded_email_subject', $subject, $order->details->ID );

                $default_message = __( 'Hello, <br /><br />Your order (ORDER_ID) totalling <strong>ORDER_TOTAL</strong> was refunded. <br /><br />You can track your order status here: DOWNLOAD_URL', 'tickera-event-ticketing-system' );
                $message = isset( $settings[ 'admin_order_refunded_message' ] ) ? $settings[ 'admin_order_refunded_message' ] : $default_message;

                $placeholders = array( 'ORDER_ID', 'ORDER_TOTAL', 'ORDER_ADMIN_URL', 'BUYER_NAME', 'ORDER_DETAILS' );
                $placeholder_values = array( $order_id, esc_html( apply_filters( 'tickera_cart_currency_and_format', $payment_info[ 'total' ] ) ), $order_admin_url, $buyer_name, tickera_get_order_details_email( $order->details->ID, $order->details->tc_order_date, true, $status ) );

                $to = ( isset( $settings[ 'admin_order_refunded_to_email' ] ) && $settings[ 'admin_order_refunded_to_email' ] ) ? $settings[ 'admin_order_refunded_to_email' ] : get_option('admin_email');
                $message = str_replace( tickera_apply_filters( 'tickera_order_refunded_admin_email_placeholders', $placeholders ), tickera_apply_filters( 'tickera_order_refunded_admin_email_placeholder_values', $placeholder_values ), $message );

                // Preparing Cc:
                $ccs = explode( ',', $to );
                $temp_ccs = [];
                foreach ( $ccs as $cc ) {
                    $temp_ccs[] = sanitize_email( $cc );
                }
                $ccs = array_filter( $temp_ccs );
                $to = sanitize_email( reset( $ccs ) );
                array_shift( $ccs );

                if ( 'wp_mail' == $email_send_type ) {

                    $admin_headers = '';

                    if ( $ccs ) {
                        $admin_headers = 'Cc: ' . implode(', Cc: ', $ccs );
                        $admin_headers = explode( ', ', $admin_headers );
                    }

                    @wp_mail( $to, sanitize_text_field( stripslashes( $subject ) ), wp_kses_post( tickera_apply_filters( 'tickera_order_refunded_admin_email_message', stripcslashes( wpautop( $message ) ) ) ), tickera_apply_filters( 'tickera_order_refunded_admin_email_headers', $admin_headers ) );

                } else {
                    $headers = 'MIME-Version: 1.0' . "\r\n";
                    $headers .= 'Content-type: text/html; charset=UTF-8' . "\r\n";
                    $headers .= 'From: ' . tickera_admin_email_from_refunded_email() . "\r\n";
                    $headers .= 'Reply-To: ' . tickera_admin_email_from_refunded_email() . "\r\n";
                    $headers .= ( $ccs ) ? 'Cc: ' . implode( ', ', $ccs ) . "\r\n" : '';
                    $headers .= 'X-Mailer: PHP/' . phpversion();

                    @mail( $to, sanitize_text_field( stripslashes( $subject  ) ), wp_kses_post( stripcslashes( wpautop( $message ) ) ), tickera_apply_filters( 'tickera_order_refunded_admin_email_headers', $headers ) );
                }

                remove_filter( 'wp_mail_from', 'tickera_admin_email_from_refunded_email', 999 );
                remove_filter( 'wp_mail_from_name', 'tickera_admin_email_from_refunded_name', 999 );
            }
        }

        remove_filter( 'wp_mail_content_type', $mail_content_type );
        tickera_do_action( 'tickera_after_order_created_email', $order_id, $status, $cart_contents, $cart_info, $payment_info, $send_email_to_admin );
    }
}


if ( ! function_exists( 'tickera_minimum_total' ) ) {

    /**
     * Ensures that the total amount satisfies a minimum threshold, correcting small negative or close-to-zero values.
     *
     * @param float $total The total amount to validate.
     * @param float $epsilon The threshold for determining whether a number should be treated as zero. Default is 1e-10.
     * @return float The validated total, ensuring it is non-negative and not close to zero.
     */
    function tickera_minimum_total( $total, $epsilon = 1e-10 ) {

        if ( $total < 0 || abs( $total ) < $epsilon ) {
            return 0;
        }

        return $total;
    }
}


/**
 * Deprecated function "tc_get_delete_pending_orders_intervals".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_delete_pending_orders_intervals' ) ) {

    function tickera_get_delete_pending_orders_intervals( $field_name, $default_value = '', $field = [] ) {

        $tc_general_setting = get_option( 'tickera_general_setting', false );

        if ( isset( $tc_general_setting[ $field_name ] ) ) {
            $checked = $tc_general_setting[ $field_name ];

        } else {
            $checked = ( $default_value !== '' ) ? $default_value : '24';
        }
        ?>
        <select name="tickera_general_setting[<?php echo esc_html( $field_name ); ?>]">
            <?php
            $option_title = '';

            for ( $i = 1; $i <= 72; $i++ ) {

                $option_title = sprintf(
                /* translators: %s: A number of hours starting from 1 hour */
                    __( 'After %s hours', 'tickera-event-ticketing-system' ),
                    $i
                );

                if ( $i == 1 ) {
                    $option_title = sprintf(
                    /* translators: %s: A number of hours starting from 1 hour */
                        __( 'After %s hour', 'tickera-event-ticketing-system' ),
                        $i
                    );
                }
                ?>
                <option value="<?php echo esc_attr( $i ); ?>" <?php selected( $checked, $i, true ); ?>><?php echo esc_html( $option_title ); ?></option>
                <?php
            }
            ?>
            <?php tickera_do_action( 'tickera_get_delete_pending_orders_intervals_after' ); ?>
        </select>
        <p class="description"><?php echo wp_kses_post( __( '</br><strong>Important:</strong> Some payment gateways have long intervals of clearing payments (i.e. PayPal eCheck, Mollie) which may cause an order to be cancelled prior the payment is cleared. </br>For example, PayPal eCheck takes <strong>several working days</strong> to clear. In such cases, it is the best practice to leave this option disabled in order to avoid cancelation of the orders that were later fully paid.', 'tickera-event-ticketing-system' ) ); ?></p><?php
    }
}

/**
 * General purpose which retrieves yes/no values
 *
 * Deprecated function "tc_yes_no_email".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_yes_no_email' ) ) {

    function tickera_yes_no_email( $field_name, $default_value = '', $field = [] ) {
        $tickera_email_settings = get_option( 'tickera_email_setting', false );

        if ( isset( $tickera_email_settings[ $field_name ] ) ) {
            $checked = $tickera_email_settings[ $field_name ];

        } else {
            $checked = ( $default_value !== '' ) ? $default_value : 'no';
        }
        ?>
        <label>
            <input type="radio" class="<?php echo esc_attr( $field_name ); ?>" name="tickera_email_setting[<?php echo esc_attr( $field_name ); ?>]" value="yes" <?php checked( $checked, 'yes', true ); ?><?php echo esc_attr( ( isset( $field[ 'disabled' ] ) && $field[ 'disabled' ] ) ? ' disabled="disabled"' : '' ); ?>/><?php esc_html_e( 'Yes', 'tickera-event-ticketing-system' ); ?>
        </label>
        <label>
            <input type="radio" class="<?php echo esc_attr( $field_name ); ?>" name="tickera_email_setting[<?php echo esc_attr( $field_name ); ?>]" value="no" <?php checked( $checked, 'no', true ); ?> <?php echo esc_attr( ( isset( $field[ 'disabled' ] ) && $field[ 'disabled' ] ) ? ' disabled="disabled"' : '' ); ?>/><?php esc_html_e( 'No', 'tickera-event-ticketing-system' ); ?>
        </label>
        <?php
    }
}

/**
 * Deprecated function "extended_radio_button".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_extended_radio_button' ) ) {

    function tickera_extended_radio_button( $field_name, $values, $value = '' ) {

        if ( ! is_array( $values ) ) {
            $values = explode( ',', $values );
        }

        $html = '';

        foreach ( $values as $key => $val ) {

            $label = ucfirst( $val );
            $checked = ( $val == $value ) ? 'checked="checked"' : '';
            $html .= '<label>';
            $html .= '<input type="radio" class="' . esc_attr( $field_name ) . '" name="' . esc_attr( $field_name ) . '" value = "' . esc_attr( $val ) . '" ' . $checked . '/>' . $label;
            $html .= '</label>';
        }

        echo wp_kses_post( $html );
    }
}

/**
 * Deprecated function "tc_yes_no".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_yes_no' ) ) {

    function tickera_yes_no( $field_name, $default_value = '', $field = [] ) {

        global $tickera_general_settings;
        if ( isset( $tickera_general_settings[ $field_name ] ) ) {
            $checked = $tickera_general_settings[ $field_name ];

        } else {
            $checked = ( $default_value !== '' ) ? $default_value : 'no';
        }
        ?>
        <label>
            <input type="radio" class="<?php echo esc_attr( $field_name ); ?>" name="tickera_general_setting[<?php echo esc_attr( $field_name ); ?>]" value="yes" <?php checked( $checked, 'yes', true ); ?> /><?php esc_html_e( 'Yes', 'tickera-event-ticketing-system' ); ?>
        </label>
        <label>
            <input type="radio" class="<?php echo esc_attr( $field_name ); ?>" name="tickera_general_setting[<?php echo esc_attr( $field_name ); ?>]" value="no" <?php checked( $checked, 'no', true ); ?> /><?php esc_html_e( 'No', 'tickera-event-ticketing-system' ); ?>
        </label>
        <?php
    }
}

/**
 * Deprecated function "tc_get_client_order_message".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_client_order_message' ) ) {

    function tickera_get_client_order_message( $field_name, $default_value = '', $field = [] ) {

        global $tickera_email_settings;

        if ( isset( $tickera_email_settings[ $field_name ] ) ) {
            $value = $tickera_email_settings[ $field_name ];

        } else {
            $value = ( $default_value !== '' ) ? $default_value : '';
        }

        wp_editor( html_entity_decode( stripcslashes( esc_textarea( $value ) ) ), esc_attr( sanitize_key( $field_name ) ), array( 'textarea_name' => esc_attr( 'tickera_email_setting[' . $field_name . ']' ), 'textarea_rows' => 2 ) );
    }
}

/**
 * Deprecated function "tc_get_attendee_order_message".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_attendee_order_message' ) ) {

    function tickera_get_attendee_order_message( $field_name, $default_value = '', $field = [] ) {

        global $tickera_email_settings;

        if ( isset( $tickera_email_settings[ $field_name ] ) ) {
            $value = $tickera_email_settings[ $field_name ];

        } else {
            $value = ( $default_value !== '' ) ? $default_value : '';
        }

        wp_editor( html_entity_decode( stripcslashes( esc_textarea( $value ) ) ), esc_attr( sanitize_key( $field_name ) ), array( 'textarea_name' => esc_attr( 'tickera_email_setting[' . $field_name . ']' ), 'textarea_rows' => 2 ) );
    }
}

/**
 * Deprecated function "tc_get_admin_order_message".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_admin_order_message' ) ) {

    function tickera_get_admin_order_message( $field_name, $default_value = '', $field = [] ) {

        global $tickera_email_settings;

        if ( isset( $tickera_email_settings[ $field_name ] ) ) {
            $value = $tickera_email_settings[ $field_name ];

        } else {
            $value = ( $default_value !== '' ) ? $default_value : '';
        }

        wp_editor( html_entity_decode( stripcslashes( esc_textarea( $value ) ) ), esc_attr( sanitize_key( $field_name ) ), array( 'textarea_name' => esc_attr( 'tickera_email_setting[' . $field_name . ']' ), 'textarea_rows' => 2 ) );
    }
}

/**
 * Deprecated function "tc_email_send_type".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_email_send_type' ) ) {

    function tickera_email_send_type( $field_name, $default_value = '', $field = [] ) {

        global $tickera_email_settings;

        if ( isset( $tickera_email_settings[ $field_name ] ) ) {
            $checked = $tickera_email_settings[ $field_name ];

        } else {
            $checked = ( $default_value !== '' ) ? $default_value : 'wp_mail';
        }
        ?>
        <label>
            <input type="radio" name="tickera_email_setting[<?php echo esc_attr( $field_name ); ?>]" value="wp_mail" <?php checked( $checked, 'wp_mail', true ); ?> /><?php esc_html_e( 'WP Mail (default)', 'tickera-event-ticketing-system' ); ?>
        </label>
        <label>
            <input type="radio" name="tickera_email_setting[<?php echo esc_attr( $field_name ); ?>]" value="mail" <?php checked( $checked, 'mail', true ); ?> /><?php esc_html_e( 'PHP Mail', 'tickera-event-ticketing-system' ); ?>
        </label>
        <?php
    }
}

/**
 * Deprecated function "tc_global_fee_type".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_global_fee_type' ) ) {

    function tickera_global_fee_type( $field_name, $default_value = '', $field = [] ) {

        global $tickera_general_settings;
        $checked = ( isset( $tickera_general_settings[ $field_name ] ) )
            ? $tickera_general_settings[ $field_name ]
            : $default_value;
        ?>
        <label>
            <input type="radio" name="tickera_general_setting[<?php echo esc_attr( $field_name ); ?>]" value="percentage" <?php checked( $checked, 'percentage', true ); ?> /><?php esc_html_e( 'Percentage', 'tickera-event-ticketing-system' ); ?>
        </label>
        <label>
            <input type="radio" name="tickera_general_setting[<?php echo esc_attr( $field_name ); ?>]" value="fixed" <?php checked( $checked, 'fixed', true ); ?> /><?php esc_html_e( 'Fixed', 'tickera-event-ticketing-system' ); ?>
        </label>
        <?php
    }
}

/**
 * Deprecated function "tc_global_fee_scope".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_global_fee_scope' ) ) {

    function tickera_global_fee_scope( $field_name, $default_value = '', $field = [] ) {

        global $tickera_general_settings;

        $checked = ( isset( $tickera_general_settings[ $field_name ] ) )
            ? $tickera_general_settings[ $field_name ]
            : $default_value;
        ?>
        <label>
            <input type="radio" name="tickera_general_setting[<?php echo esc_attr( $field_name ); ?>]" value="ticket" <?php checked( $checked, 'ticket', true ); ?> /><?php esc_html_e( 'Ticket', 'tickera-event-ticketing-system' ); ?>
        </label>
        <label>
            <input type="radio" name="tickera_general_setting[<?php echo esc_attr( $field_name ); ?>]" value="order" <?php checked( $checked, 'order', true ); ?> /><?php esc_html_e( 'Order', 'tickera-event-ticketing-system' ); ?>
        </label>
        <?php
    }
}

/**
 * Deprecated function "tc_get_price_formats".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_price_formats' ) ) {

    function tickera_get_price_formats( $field_name, $default_value = '', $field = [] ) {

        global $tickera_general_settings;

        if ( isset( $tickera_general_settings[ $field_name ] ) ) {
            $checked = $tickera_general_settings[ $field_name ];

        } else {
            $checked = ( $default_value !== '' ) ? $default_value : 'us';
        }
        ?>
        <select name="tickera_general_setting[<?php echo esc_html( $field_name ); ?>]">
            <option value="us" <?php selected( $checked, 'us', true ); ?>><?php esc_html_e( '1,234.56', 'tickera-event-ticketing-system' ); ?></option>
            <option value="eu" <?php selected( $checked, 'eu', true ); ?>><?php esc_html_e( '1.234,56', 'tickera-event-ticketing-system' ); ?></option>
            <option value="french_comma" <?php selected( $checked, 'french_comma', true ); ?>><?php esc_html_e( '1 234,56', 'tickera-event-ticketing-system' ); ?></option>
            <option value="french_dot" <?php selected( $checked, 'french_dot', true ); ?>><?php esc_html_e( '1 234.56', 'tickera-event-ticketing-system' ); ?></option>
            <?php tickera_do_action( 'tickera_price_formats' ); ?>
        </select>
        <?php
    }
}

if ( ! function_exists( 'tickera_store_currency_code' ) ) {

    /**
     * Currency code of the store (Tickera settings), "USD" when none is set.
     *
     * @return string
     */
    function tickera_store_currency_code() {
        $s = get_option( 'tickera_general_setting', array() );
        return is_array( $s ) && ! empty( $s[ 'currencies' ] ) ? (string) $s[ 'currencies' ] : 'USD';
    }
}

if ( ! function_exists( 'tickera_shown_currency' ) ) {

    /**
     * What prices show next to the amount: the symbol when one is saved, otherwise the code.
     * Same rule as TC::get_cart_currency().
     *
     * @return string
     */
    function tickera_shown_currency() {
        $s = get_option( 'tickera_general_setting', array() );
        return is_array( $s ) && isset( $s[ 'currency_symbol' ] ) && '' !== (string) $s[ 'currency_symbol' ] ? (string) $s[ 'currency_symbol' ] : tickera_store_currency_code();
    }
}

if ( ! function_exists( 'tickera_currency_symbol_for' ) ) {

    /**
     * Usual symbol of a currency code (for suggestions only), or the code itself.
     *
     * @param string $code ISO code.
     * @return string
     */
    function tickera_currency_symbol_for( $code ) {
        $code = strtoupper( (string) $code );
        if ( function_exists( 'get_woocommerce_currency_symbols' ) ) {
            $all = get_woocommerce_currency_symbols();
            if ( isset( $all[ $code ] ) ) {
                return html_entity_decode( $all[ $code ], ENT_QUOTES, 'UTF-8' );
            }
        }
        $map = array(
            'USD' => '$', 'EUR' => '€', 'GBP' => '£', 'JPY' => '¥', 'CNY' => '¥', 'AUD' => '$', 'CAD' => '$', 'NZD' => '$',
            'CHF' => 'CHF', 'SEK' => 'kr', 'NOK' => 'kr', 'DKK' => 'kr', 'ISK' => 'kr', 'PLN' => 'zł', 'CZK' => 'Kč',
            'HUF' => 'Ft', 'RON' => 'lei', 'BGN' => 'лв.', 'RSD' => 'din', 'BAM' => 'KM', 'MKD' => 'ден', 'HRK' => 'kn',
            'TRY' => '₺', 'RUB' => '₽', 'UAH' => '₴', 'INR' => '₹', 'BRL' => 'R$', 'MXN' => '$', 'ZAR' => 'R', 'ILS' => '₪',
            'KRW' => '₩', 'SGD' => '$', 'HKD' => '$', 'THB' => '฿', 'PHP' => '₱', 'MYR' => 'RM', 'IDR' => 'Rp', 'AED' => 'د.إ',
            'SAR' => 'ر.س', 'NGN' => '₦', 'KES' => 'KSh', 'GHS' => '₵', 'EGP' => 'E£', 'ARS' => '$', 'CLP' => '$', 'COP' => '$',
        );
        return isset( $map[ $code ] ) ? $map[ $code ] : $code;
    }
}

if ( ! function_exists( 'tickera_currency_symbol_help' ) ) {

    /**
     * Help under the "Currency symbol" setting: what prices show now when it is empty.
     *
     * @return string
     */
    function tickera_currency_symbol_help() {
        $code = tickera_store_currency_code();
        /* translators: 1: currency code, 2: example symbol */
        return sprintf( __( 'Leave empty to show the code (%1$s) next to prices, or enter a symbol such as %2$s.', 'tickera-event-ticketing-system' ), $code, tickera_currency_symbol_for( $code ) );
    }
}

/**
 * Deprecated function "tc_get_currency_positions".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_currency_positions' ) ) {

    function tickera_get_currency_positions( $field_name, $default_value = '', $field = [] ) {
        global $tickera_general_settings;
        if ( isset( $tickera_general_settings[ $field_name ] ) ) {
            $checked = $tickera_general_settings[ $field_name ];
        } else {
            if ( $default_value !== '' ) {
                $checked = $default_value;
            } else {
                $checked = 'pre_nospace';
            }
        }

        // The symbol prices really show (the code when no symbol is saved), as TC::get_cart_currency().
        $symbol = tickera_shown_currency();
        ?>
        <select name="tickera_general_setting[<?php echo esc_html( $field_name ); ?>]">
            <option value="pre_space" <?php selected( $checked, 'pre_space', true ); ?>><?php echo esc_html( $symbol . ' 10' ); ?></option>
            <option value="pre_nospace" <?php selected( $checked, 'pre_nospace', true ); ?>><?php echo esc_html( $symbol . '10' ); ?></option>
            <option value="post_nospace" <?php selected( $checked, 'post_nospace', true ); ?>><?php echo esc_html( '10' . $symbol ); ?></option>
            <option value="post_space" <?php selected( $checked, 'post_space', true ); ?>><?php echo esc_html( '10 ' . $symbol ); ?></option>
            <?php tickera_do_action( 'tickera_currencies_position' ); ?>
        </select>
        <?php
    }
}

/**
 * Deprecated function "tc_get_global_currencies".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_global_currencies' ) ) {

    function tickera_get_global_currencies( $field_name, $default_value = '', $field = [] ) {
        global $tickera_general_settings;
        $settings = get_option( 'tickera_settings' );
        $currencies = $settings[ 'gateways' ][ 'currencies' ];

        ksort( $currencies );

        if ( isset( $tickera_general_settings[ $field_name ] ) ) {
            $checked = $tickera_general_settings[ $field_name ];
        } else {
            if ( $default_value !== '' ) {
                $checked = $default_value;
            } else {
                $checked = 'USD';
            }
        }
        ?>
        <select name="tickera_general_setting[<?php echo esc_html( $field_name ); ?>]">
            <?php foreach ( $currencies as $symbol => $title ) : ?>
                <option value="<?php echo esc_attr( $symbol ); ?>" <?php selected( $checked, $symbol, true ); ?>><?php echo esc_html( $title ); ?></option>
            <?php endforeach; ?>
        </select>
        <?php
    }
}

/**
 * Deprecated function "tc_global_admin_per_page".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_global_admin_per_page' ) ) {

    function tickera_global_admin_per_page( $value ) {
        global $tickera_general_settings;
        $settings = get_option( 'tickera_settings' );
        return isset( $tickera_general_settings[ 'global_admin_per_page' ] ) ? $tickera_general_settings[ 'global_admin_per_page' ] : $value;
    }
}

/**
 * Deprecated function "tc_get_global_admin_per_page".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_global_admin_per_page' ) ) {

    function tickera_get_global_admin_per_page( $field_name, $default_value = '', $field = [] ) {
        global $tickera_general_settings;

        $settings = get_option( 'tickera_settings' );
        $rows = array( 10, 15, 20, 25, 30, 35, 40, 45, 50, 55, 60, 65, 70, 75, 80, 85, 90, 95, 100 );

        if ( isset( $tickera_general_settings[ $field_name ] ) ) {
            $checked = $tickera_general_settings[ $field_name ];
        } else {
            if ( $default_value !== '' ) {
                $checked = $default_value;
            } else {
                $checked = '10';
            }
        }
        ?>
        <select name="tickera_general_setting[<?php echo esc_attr( $field_name ); ?>]">
            <?php foreach ( $rows as $row ) : ?>
                <option value="<?php echo esc_attr( $row ); ?>" <?php selected( $checked, $row, true ); ?>><?php echo esc_html( $row ); ?></option>
            <?php endforeach; ?>
        </select>
        <?php
    }
}

/**
 * Deprecated function "tc_save_page_ids".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_save_page_ids' ) ) {

    function tickera_save_page_ids() {

        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Settings page ID is cast before saving.
        if ( isset( $_POST[ 'tc_cart_page_id' ] ) ) {
            // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Settings page ID is cast before saving.
            update_option( 'tickera_cart_page_id', (int) $_POST[ 'tc_cart_page_id' ] );
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Settings page ID is cast before saving.
        if ( isset( $_POST[ 'tc_payment_page_id' ] ) ) {
            // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Settings page ID is cast before saving.
            update_option( 'tickera_payment_page_id', (int) $_POST[ 'tc_payment_page_id' ] );
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Settings page ID is cast before saving.
        if ( isset( $_POST[ 'tc_confirmation_page_id' ] ) ) {
            // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Settings page ID is cast before saving.
            update_option( 'tickera_confirmation_page_id', (int) $_POST[ 'tc_confirmation_page_id' ] );
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Settings page ID is cast before saving.
        if ( isset( $_POST[ 'tc_order_page_id' ] ) ) {
            // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Settings page ID is cast before saving.
            update_option( 'tickera_order_page_id', (int) $_POST[ 'tc_order_page_id' ] );
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Settings page ID is cast before saving.
        if ( isset( $_POST[ 'tc_process_payment_page_id' ] ) ) {
            // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Settings page ID is cast before saving.
            update_option( 'tickera_process_payment_page_id', (int) $_POST[ 'tc_process_payment_page_id' ] );
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Settings virtual page flag is cast before saving.
        if ( isset( $_POST[ 'tc_process_payment_use_virtual' ] ) ) {
            // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Settings virtual page flag is cast before saving.
            update_option( 'tickera_process_payment_use_virtual', (int) $_POST[ 'tc_process_payment_use_virtual' ] );
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Settings page ID is cast before saving.
        if ( isset( $_POST[ 'tc_ipn_page_id' ] ) ) {
            // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Settings page ID is cast before saving.
            update_option( 'tickera_ipn_page_id', (int) $_POST[ 'tc_ipn_page_id' ] );
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Settings virtual page flag is cast before saving.
        if ( isset( $_POST[ 'tc_ipn_use_virtual' ] ) ) {
            // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Settings virtual page flag is cast before saving.
            update_option( 'tickera_ipn_use_virtual', (int) $_POST[ 'tc_ipn_use_virtual' ] );
        }
    }
}

/**
 * Deprecated function "tc_get_cart_page_settings".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_cart_page_settings' ) ) {

    function tickera_get_cart_page_settings( $field_name, $default_value = '', $field = [] ) {

        $options = get_option( 'tickera_cart_page_id', -1 );

        wp_dropdown_pages( [
            'selected' => (int) $options,
            'echo' => 1,
            'name' => 'tc_cart_page_id',
        ]);
    }
}

/**
 * Deprecated function "tc_get_payment_page_settings".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_payment_page_settings' ) ) {

    function tickera_get_payment_page_settings( $field_name, $default_value = '', $field = [] ) {

        $option = get_option( 'tickera_payment_page_id', -1 );

        wp_dropdown_pages( [
            'selected' => (int) $option,
            'echo' => 1,
            'name' => 'tc_payment_page_id',
        ]);
    }
}

/**
 * Deprecated function "tc_get_confirmation_page_settings".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_confirmation_page_settings' ) ) {

    function tickera_get_confirmation_page_settings( $field_name, $default_value = '', $field = [] ) {

        wp_dropdown_pages( [
            'selected' => (int) get_option( 'tickera_confirmation_page_id', -1 ),
            'echo' => 1,
            'name' => 'tc_confirmation_page_id',
        ]);
    }
}

/**
 * Deprecated function "tc_get_process_payment_page_settings".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_process_payment_page_settings' ) ) {

    function tickera_get_process_payment_page_settings( $field_name, $default_value = '', $field = [] ) {

        wp_dropdown_pages( [
            'selected' => (int) get_option( 'tickera_process_payment_page_id', -1 ),
            'echo' => 1,
            'name' => 'tc_process_payment_page_id',
        ]);
    }
}

/**
 * Deprecated function "tc_get_ipn_page_settings".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_ipn_page_settings' ) ) {

    function tickera_get_ipn_page_settings( $field_name, $default_value = '', $field = [] ) {

        wp_dropdown_pages( [
            'selected' => (int) get_option( 'tickera_ipn_page_id', -1 ),
            'echo' => 1,
            'name' => 'tc_ipn_page_id',
        ]);
    }
}

/**
 * Deprecated function "tc_get_order_page_settings".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_order_page_settings' ) ) {

    function tickera_get_order_page_settings( $field_name, $default_value = '', $field = [] ) {

        wp_dropdown_pages( [
            'selected' => (int) get_option( 'tickera_order_page_id', -1 ),
            'echo' => 1,
            'name' => 'tc_order_page_id',
        ]);
    }
}

/**
 * Deprecated function "tc_get_pages_settings".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_pages_settings' ) ) {

    function tickera_get_pages_settings( $field_name, $default_value = '', $field = [] ) {
        global $tc;
        if ( get_option( 'tickera_needs_pages', 1 ) == 1 ) {
            $install_caption = __( 'Install', 'tickera-event-ticketing-system' );
            $install_desciption = '';
        } else {
            $install_caption = __( 'Re-install', 'tickera-event-ticketing-system' );
            $install_desciption = __( 'If you want to reinstall the pages, make sure to delete old ones first (even from the trash).', 'tickera-event-ticketing-system' );
        }
        ?>
        <p class="submit"><a href="<?php echo esc_url( wp_nonce_url( add_query_arg( 'install_tickera_pages', 'true', admin_url( 'edit.php?post_type=tc_events&page=tc_settings' ) ), 'install_tickera_pages' ) ); ?>" class="button-secondary"><?php echo esc_html( sprintf( /* translators: 1: Caption (Install or Re-install) 2: Tickera */ __( '%1$s %2$s Pages', 'tickera-event-ticketing-system' ), esc_html( $install_caption ), esc_html( $tc->title ) ) ); ?></a>
        </p>
        <p class="description"><?php echo esc_html( $install_desciption ); ?></p>
        <?php
    }
}

/**
 * Print years
 *
 * @param string $sel
 * @param bool $pfp
 * @return string
 *
 * Deprecated function "tc_years_dropdown".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_years_dropdown' ) ) {

    function tickera_years_dropdown( $sel = '', $pfp = false ) {

        $localDate = getdate();
        $minYear = $localDate[ "year" ];
        $maxYear = $minYear + 15;

        $output = "<option value=''>--</option>";
        for ( $i = $minYear; $i < $maxYear; $i++ ) {
            if ( $pfp ) {
                $output .= "<option value='" . esc_attr( substr( $i, 0, 4 ) ) . "'" . ( $sel == ( substr( $i, 0, 4 ) ) ? ' selected' : '' ) . ">" . esc_html( $i ) . "</option>";
            } else {
                $output .= "<option value='" . esc_attr( substr( $i, 2, 2 ) ) . "'" . ( $sel == ( substr( $i, 2, 2 ) ) ? ' selected' : '' ) . ">" . esc_html( $i ) . "</option>";
            }
        }
        return ( $output );
    }
}

/**
 * Deprecated function "tc_get_client_ip".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_client_ip' ) ) {

    function tickera_get_client_ip() {

        if ( isset( $_SERVER[ 'X-Real-IP' ] ) ) {
            return sanitize_text_field( wp_unslash( $_SERVER[ 'X-Real-IP' ] ) );

        } elseif ( isset( $_SERVER[ 'HTTP_X_FORWARDED_FOR' ] ) ) {

            /*
            * Proxy servers can send through this header like this: X-Forwarded-For: client1, proxy1, proxy2
            * Make sure we always only send through the first IP in the list which should always be the client IP.
            */
            return trim( current( explode( ',', sanitize_text_field( wp_unslash( $_SERVER[ 'HTTP_X_FORWARDED_FOR' ] ) ) ) ) );

        } elseif ( isset( $_SERVER[ 'REMOTE_ADDR' ] ) ) {
            return sanitize_text_field( wp_unslash( $_SERVER[ 'REMOTE_ADDR' ] ) );
        }

        return false;
    }
}

/**
 * Deprecated function "tc_get_client_info".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_client_info' ) ) {

    function tickera_get_client_info() {

        $ip_address = tickera_get_client_ip();
        $client_data = wp_remote_get( 'http://freegeoip.net/json/' . $ip_address, array( 'user-agent' => 'Tickera', 'sslverify' => false ) );

        if ( ! is_wp_error( $client_data ) ) {
            $client_data = json_decode( wp_remote_retrieve_body( $client_data ) );
        }

        return $client_data;
    }
}

/**
 * Deprecated function "tc_get_client_city".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_client_city' ) ) {

    function tickera_get_client_city() {
        $client_data = tickera_get_client_info();

        if ( isset( $client_data->city ) && ! empty( $client_data->city ) ) {
            return $client_data->city;
        } else {
            return '';
        }
    }
}

/**
 * Deprecated function "tc_get_client_zip".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_client_zip' ) ) {

    function tickera_get_client_zip() {
        $client_data = tickera_get_client_info();

        if ( isset( $client_data->zip_code ) && ! empty( $client_data->zip_code ) ) {
            return $client_data->zip_code;
        } else {
            return '';
        }
    }
}

/**
 * Deprecated function "tc_countries".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_countries' ) ) {

    function tickera_countries( $class = '', $name = '' ) {
        ob_start();

        $selected = 'US';

        $client_data = tickera_get_client_info();

        if ( isset( $client_data->country_code ) && ! empty( $client_data->country_code ) ) {
            $selected = $client_data->country_code;
        }

        $selected = tickera_apply_filters( 'tickera_default_selected_country', $selected );
        ?>
        <select class="<?php echo esc_attr( $class ); ?>" name="<?php echo esc_attr( $name ); ?>">
            <option value="AF" <?php selected( $selected, 'AF', true ); ?>><?php esc_html_e( 'Afghanistan', 'tickera-event-ticketing-system' ); ?></option>
            <option value="AX" <?php selected( $selected, 'AX', true ); ?>><?php esc_html_e( 'Åland Islands', 'tickera-event-ticketing-system' ); ?></option>
            <option value="AL" <?php selected( $selected, 'AL', true ); ?>><?php esc_html_e( 'Albania', 'tickera-event-ticketing-system' ); ?></option>
            <option value="DZ" <?php selected( $selected, 'DZ', true ); ?>><?php esc_html_e( 'Algeria', 'tickera-event-ticketing-system' ); ?></option>
            <option value="AS" <?php selected( $selected, 'AS', true ); ?>><?php esc_html_e( 'American Samoa', 'tickera-event-ticketing-system' ); ?></option>
            <option value="AD" <?php selected( $selected, 'AD', true ); ?>><?php esc_html_e( 'Andorra', 'tickera-event-ticketing-system' ); ?></option>
            <option value="AO" <?php selected( $selected, 'AO', true ); ?>><?php esc_html_e( 'Angola', 'tickera-event-ticketing-system' ); ?></option>
            <option value="AI" <?php selected( $selected, 'AI', true ); ?>><?php esc_html_e( 'Anguilla', 'tickera-event-ticketing-system' ); ?></option>
            <option value="AQ" <?php selected( $selected, 'AQ', true ); ?>><?php esc_html_e( 'Antarctica', 'tickera-event-ticketing-system' ); ?></option>
            <option value="AG" <?php selected( $selected, 'AG', true ); ?>><?php esc_html_e( 'Antigua and Barbuda', 'tickera-event-ticketing-system' ); ?></option>
            <option value="AR" <?php selected( $selected, 'AR', true ); ?>><?php esc_html_e( 'Argentina', 'tickera-event-ticketing-system' ); ?></option>
            <option value="AM" <?php selected( $selected, 'AM', true ); ?>><?php esc_html_e( 'Armenia', 'tickera-event-ticketing-system' ); ?></option>
            <option value="AW" <?php selected( $selected, 'AW', true ); ?>><?php esc_html_e( 'Aruba', 'tickera-event-ticketing-system' ); ?></option>
            <option value="AU" <?php selected( $selected, 'AU', true ); ?>><?php esc_html_e( 'Australia', 'tickera-event-ticketing-system' ); ?></option>
            <option value="AT" <?php selected( $selected, 'AT', true ); ?>><?php esc_html_e( 'Austria', 'tickera-event-ticketing-system' ); ?></option>
            <option value="AZ" <?php selected( $selected, 'AZ', true ); ?>><?php esc_html_e( 'Azerbaijan', 'tickera-event-ticketing-system' ); ?></option>
            <option value="BS" <?php selected( $selected, 'BS', true ); ?>><?php esc_html_e( 'Bahamas', 'tickera-event-ticketing-system' ); ?></option>
            <option value="BH" <?php selected( $selected, 'BH', true ); ?>><?php esc_html_e( 'Bahrain', 'tickera-event-ticketing-system' ); ?></option>
            <option value="BD" <?php selected( $selected, 'BD', true ); ?>><?php esc_html_e( 'Bangladesh', 'tickera-event-ticketing-system' ); ?></option>
            <option value="BB" <?php selected( $selected, 'BB', true ); ?>><?php esc_html_e( 'Barbados', 'tickera-event-ticketing-system' ); ?></option>
            <option value="BY" <?php selected( $selected, 'BY', true ); ?>><?php esc_html_e( 'Belarus', 'tickera-event-ticketing-system' ); ?></option>
            <option value="BE" <?php selected( $selected, 'BE', true ); ?>><?php esc_html_e( 'Belgium', 'tickera-event-ticketing-system' ); ?></option>
            <option value="BZ" <?php selected( $selected, 'BZ', true ); ?>><?php esc_html_e( 'Belize', 'tickera-event-ticketing-system' ); ?></option>
            <option value="BJ" <?php selected( $selected, 'BJ', true ); ?>><?php esc_html_e( 'Benin', 'tickera-event-ticketing-system' ); ?></option>
            <option value="BM" <?php selected( $selected, 'BM', true ); ?>><?php esc_html_e( 'Bermuda', 'tickera-event-ticketing-system' ); ?></option>
            <option value="BT" <?php selected( $selected, 'BT', true ); ?>><?php esc_html_e( 'Bhutan', 'tickera-event-ticketing-system' ); ?></option>
            <option value="BO" <?php selected( $selected, 'BO', true ); ?>><?php esc_html_e( 'Bolivia, Plurinational State of', 'tickera-event-ticketing-system' ); ?></option>
            <option value="BQ" <?php selected( $selected, 'BQ', true ); ?>><?php esc_html_e( 'Bonaire, Sint Eustatius and Saba', 'tickera-event-ticketing-system' ); ?></option>
            <option value="BA" <?php selected( $selected, 'BA', true ); ?>><?php esc_html_e( 'Bosnia and Herzegovina', 'tickera-event-ticketing-system' ); ?></option>
            <option value="BW" <?php selected( $selected, 'BW', true ); ?>><?php esc_html_e( 'Botswana', 'tickera-event-ticketing-system' ); ?></option>
            <option value="BV" <?php selected( $selected, 'BV', true ); ?>><?php esc_html_e( 'Bouvet Island', 'tickera-event-ticketing-system' ); ?></option>
            <option value="BR" <?php selected( $selected, 'BR', true ); ?>><?php esc_html_e( 'Brazil', 'tickera-event-ticketing-system' ); ?></option>
            <option value="IO" <?php selected( $selected, 'IO', true ); ?>><?php esc_html_e( 'British Indian Ocean Territory', 'tickera-event-ticketing-system' ); ?></option>
            <option value="BN" <?php selected( $selected, 'BN', true ); ?>><?php esc_html_e( 'Brunei Darussalam', 'tickera-event-ticketing-system' ); ?></option>
            <option value="BG" <?php selected( $selected, 'BG', true ); ?>><?php esc_html_e( 'Bulgaria', 'tickera-event-ticketing-system' ); ?></option>
            <option value="BF" <?php selected( $selected, 'BF', true ); ?>><?php esc_html_e( 'Burkina Faso', 'tickera-event-ticketing-system' ); ?></option>
            <option value="BI" <?php selected( $selected, 'BI', true ); ?>><?php esc_html_e( 'Burundi', 'tickera-event-ticketing-system' ); ?></option>
            <option value="KH" <?php selected( $selected, 'KH', true ); ?>><?php esc_html_e( 'Cambodia', 'tickera-event-ticketing-system' ); ?></option>
            <option value="CM" <?php selected( $selected, 'CM', true ); ?>><?php esc_html_e( 'Cameroon', 'tickera-event-ticketing-system' ); ?></option>
            <option value="CA" <?php selected( $selected, 'CA', true ); ?>><?php esc_html_e( 'Canada', 'tickera-event-ticketing-system' ); ?></option>
            <option value="CV" <?php selected( $selected, 'CV', true ); ?>><?php esc_html_e( 'Cape Verde', 'tickera-event-ticketing-system' ); ?></option>
            <option value="KY" <?php selected( $selected, 'KY', true ); ?>><?php esc_html_e( 'Cayman Islands', 'tickera-event-ticketing-system' ); ?></option>
            <option value="CF" <?php selected( $selected, 'CF', true ); ?>><?php esc_html_e( 'Central African Republic', 'tickera-event-ticketing-system' ); ?></option>
            <option value="TD" <?php selected( $selected, 'TD', true ); ?>><?php esc_html_e( 'Chad', 'tickera-event-ticketing-system' ); ?></option>
            <option value="CL" <?php selected( $selected, 'CL', true ); ?>><?php esc_html_e( 'Chile', 'tickera-event-ticketing-system' ); ?></option>
            <option value="CN" <?php selected( $selected, 'CN', true ); ?>><?php esc_html_e( 'China', 'tickera-event-ticketing-system' ); ?></option>
            <option value="CX" <?php selected( $selected, 'CX', true ); ?>><?php esc_html_e( 'Christmas Island', 'tickera-event-ticketing-system' ); ?></option>
            <option value="CC" <?php selected( $selected, 'CC', true ); ?>><?php esc_html_e( 'Cocos (Keeling) Islands', 'tickera-event-ticketing-system' ); ?></option>
            <option value="CO" <?php selected( $selected, 'CO', true ); ?>><?php esc_html_e( 'Colombia', 'tickera-event-ticketing-system' ); ?></option>
            <option value="KM" <?php selected( $selected, 'KM', true ); ?>><?php esc_html_e( 'Comoros', 'tickera-event-ticketing-system' ); ?></option>
            <option value="CG" <?php selected( $selected, 'CG', true ); ?>><?php esc_html_e( 'Congo', 'tickera-event-ticketing-system' ); ?></option>
            <option value="CD" <?php selected( $selected, 'CD', true ); ?>><?php esc_html_e( 'Congo, the Democratic Republic of the', 'tickera-event-ticketing-system' ); ?></option>
            <option value="CK" <?php selected( $selected, 'CK', true ); ?>><?php esc_html_e( 'Cook Islands', 'tickera-event-ticketing-system' ); ?></option>
            <option value="CR" <?php selected( $selected, 'CR', true ); ?>><?php esc_html_e( 'Costa Rica', 'tickera-event-ticketing-system' ); ?></option>
            <option value="CI" <?php selected( $selected, 'CI', true ); ?>><?php esc_html_e( "Côte d'Ivoire", 'tickera-event-ticketing-system' ); ?></option>
            <option value="HR" <?php selected( $selected, 'HR', true ); ?>><?php esc_html_e( 'Croatia', 'tickera-event-ticketing-system' ); ?></option>
            <option value="CU" <?php selected( $selected, 'CU', true ); ?>><?php esc_html_e( 'Cuba', 'tickera-event-ticketing-system' ); ?></option>
            <option value="CW" <?php selected( $selected, 'CW', true ); ?>><?php esc_html_e( 'Curaçao', 'tickera-event-ticketing-system' ); ?></option>
            <option value="CY" <?php selected( $selected, 'CY', true ); ?>><?php esc_html_e( 'Cyprus', 'tickera-event-ticketing-system' ); ?></option>
            <option value="CZ" <?php selected( $selected, 'CZ', true ); ?>><?php esc_html_e( 'Czech Republic', 'tickera-event-ticketing-system' ); ?></option>
            <option value="DK" <?php selected( $selected, 'DK', true ); ?>><?php esc_html_e( 'Denmark', 'tickera-event-ticketing-system' ); ?></option>
            <option value="DJ" <?php selected( $selected, 'DJ', true ); ?>><?php esc_html_e( 'Djibouti', 'tickera-event-ticketing-system' ); ?></option>
            <option value="DM" <?php selected( $selected, 'DM', true ); ?>><?php esc_html_e( 'Dominica', 'tickera-event-ticketing-system' ); ?></option>
            <option value="DO" <?php selected( $selected, 'DO', true ); ?>><?php esc_html_e( 'Dominican Republic', 'tickera-event-ticketing-system' ); ?></option>
            <option value="EC" <?php selected( $selected, 'EC', true ); ?>><?php esc_html_e( 'Ecuador', 'tickera-event-ticketing-system' ); ?></option>
            <option value="EG" <?php selected( $selected, 'EG', true ); ?>><?php esc_html_e( 'Egypt', 'tickera-event-ticketing-system' ); ?></option>
            <option value="SV" <?php selected( $selected, 'SV', true ); ?>><?php esc_html_e( 'El Salvador', 'tickera-event-ticketing-system' ); ?></option>
            <option value="GQ" <?php selected( $selected, 'GQ', true ); ?>><?php esc_html_e( 'Equatorial Guinea', 'tickera-event-ticketing-system' ); ?></option>
            <option value="ER" <?php selected( $selected, 'ER', true ); ?>><?php esc_html_e( 'Eritrea', 'tickera-event-ticketing-system' ); ?></option>
            <option value="EE" <?php selected( $selected, 'EE', true ); ?>><?php esc_html_e( 'Estonia', 'tickera-event-ticketing-system' ); ?></option>
            <option value="ET" <?php selected( $selected, 'ET', true ); ?>><?php esc_html_e( 'Ethiopia', 'tickera-event-ticketing-system' ); ?></option>
            <option value="FK" <?php selected( $selected, 'FK', true ); ?>><?php esc_html_e( 'Falkland Islands (Malvinas)', 'tickera-event-ticketing-system' ); ?></option>
            <option value="FO" <?php selected( $selected, 'FO', true ); ?>><?php esc_html_e( 'Faroe Islands', 'tickera-event-ticketing-system' ); ?></option>
            <option value="FJ" <?php selected( $selected, 'FJ', true ); ?>><?php esc_html_e( 'Fiji', 'tickera-event-ticketing-system' ); ?></option>
            <option value="FI" <?php selected( $selected, 'FI', true ); ?>><?php esc_html_e( 'Finland', 'tickera-event-ticketing-system' ); ?></option>
            <option value="FR" <?php selected( $selected, 'FR', true ); ?>><?php esc_html_e( 'France', 'tickera-event-ticketing-system' ); ?></option>
            <option value="GF" <?php selected( $selected, 'GF', true ); ?>><?php esc_html_e( 'French Guiana', 'tickera-event-ticketing-system' ); ?></option>
            <option value="PF" <?php selected( $selected, 'PF', true ); ?>><?php esc_html_e( 'French Polynesia', 'tickera-event-ticketing-system' ); ?></option>
            <option value="TF" <?php selected( $selected, 'TF', true ); ?>><?php esc_html_e( 'French Southern Territories', 'tickera-event-ticketing-system' ); ?></option>
            <option value="GA" <?php selected( $selected, 'GA', true ); ?>><?php esc_html_e( 'Gabon', 'tickera-event-ticketing-system' ); ?></option>
            <option value="GM" <?php selected( $selected, 'GM', true ); ?>><?php esc_html_e( 'Gambia', 'tickera-event-ticketing-system' ); ?></option>
            <option value="GE" <?php selected( $selected, 'GE', true ); ?>><?php esc_html_e( 'Georgia', 'tickera-event-ticketing-system' ); ?></option>
            <option value="DE" <?php selected( $selected, 'DE', true ); ?>><?php esc_html_e( 'Germany', 'tickera-event-ticketing-system' ); ?></option>
            <option value="GH" <?php selected( $selected, 'GH', true ); ?>><?php esc_html_e( 'Ghana', 'tickera-event-ticketing-system' ); ?></option>
            <option value="GI" <?php selected( $selected, 'GI', true ); ?>><?php esc_html_e( 'Gibraltar', 'tickera-event-ticketing-system' ); ?></option>
            <option value="GR" <?php selected( $selected, 'GR', true ); ?>><?php esc_html_e( 'Greece', 'tickera-event-ticketing-system' ); ?></option>
            <option value="GL" <?php selected( $selected, 'GL', true ); ?>><?php esc_html_e( 'Greenland', 'tickera-event-ticketing-system' ); ?></option>
            <option value="GD" <?php selected( $selected, 'GD', true ); ?>><?php esc_html_e( 'Grenada', 'tickera-event-ticketing-system' ); ?></option>
            <option value="GP" <?php selected( $selected, 'GP', true ); ?>><?php esc_html_e( 'Guadeloupe', 'tickera-event-ticketing-system' ); ?></option>
            <option value="GU" <?php selected( $selected, 'GU', true ); ?>><?php esc_html_e( 'Guam', 'tickera-event-ticketing-system' ); ?></option>
            <option value="GT" <?php selected( $selected, 'GT', true ); ?>><?php esc_html_e( 'Guatemala', 'tickera-event-ticketing-system' ); ?></option>
            <option value="GG" <?php selected( $selected, 'GG', true ); ?>><?php esc_html_e( 'Guernsey', 'tickera-event-ticketing-system' ); ?></option>
            <option value="GN" <?php selected( $selected, 'GN', true ); ?>><?php esc_html_e( 'Guinea', 'tickera-event-ticketing-system' ); ?></option>
            <option value="GW" <?php selected( $selected, 'GW', true ); ?>><?php esc_html_e( 'Guinea-Bissau', 'tickera-event-ticketing-system' ); ?></option>
            <option value="GY" <?php selected( $selected, 'GY', true ); ?>><?php esc_html_e( 'Guyana', 'tickera-event-ticketing-system' ); ?></option>
            <option value="HT" <?php selected( $selected, 'HT', true ); ?>><?php esc_html_e( 'Haiti', 'tickera-event-ticketing-system' ); ?></option>
            <option value="HM" <?php selected( $selected, 'HM', true ); ?>><?php esc_html_e( 'Heard Island and McDonald Islands', 'tickera-event-ticketing-system' ); ?></option>
            <option value="VA" <?php selected( $selected, 'VA', true ); ?>><?php esc_html_e( 'Holy See (Vatican City State)', 'tickera-event-ticketing-system' ); ?></option>
            <option value="HN" <?php selected( $selected, 'HN', true ); ?>><?php esc_html_e( 'Honduras', 'tickera-event-ticketing-system' ); ?></option>
            <option value="HK" <?php selected( $selected, 'HK', true ); ?>><?php esc_html_e( 'Hong Kong', 'tickera-event-ticketing-system' ); ?></option>
            <option value="HU" <?php selected( $selected, 'HU', true ); ?>><?php esc_html_e( 'Hungary', 'tickera-event-ticketing-system' ); ?></option>
            <option value="IS" <?php selected( $selected, 'IS', true ); ?>><?php esc_html_e( 'Iceland', 'tickera-event-ticketing-system' ); ?></option>
            <option value="IN" <?php selected( $selected, 'IN', true ); ?>><?php esc_html_e( 'India', 'tickera-event-ticketing-system' ); ?></option>
            <option value="ID" <?php selected( $selected, 'ID', true ); ?>><?php esc_html_e( 'Indonesia', 'tickera-event-ticketing-system' ); ?></option>
            <option value="IR" <?php selected( $selected, 'IR', true ); ?>><?php esc_html_e( 'Iran, Islamic Republic of', 'tickera-event-ticketing-system' ); ?></option>
            <option value="IQ" <?php selected( $selected, 'IQ', true ); ?>><?php esc_html_e( 'Iraq', 'tickera-event-ticketing-system' ); ?></option>
            <option value="IE" <?php selected( $selected, 'IE', true ); ?>><?php esc_html_e( 'Ireland', 'tickera-event-ticketing-system' ); ?></option>
            <option value="IM" <?php selected( $selected, 'IM', true ); ?>><?php esc_html_e( 'Isle of Man', 'tickera-event-ticketing-system' ); ?></option>
            <option value="IL" <?php selected( $selected, 'IL', true ); ?>><?php esc_html_e( 'Israel', 'tickera-event-ticketing-system' ); ?></option>
            <option value="IT" <?php selected( $selected, 'IT', true ); ?>><?php esc_html_e( 'Italy', 'tickera-event-ticketing-system' ); ?></option>
            <option value="JM" <?php selected( $selected, 'JM', true ); ?>><?php esc_html_e( 'Jamaica', 'tickera-event-ticketing-system' ); ?></option>
            <option value="JP" <?php selected( $selected, 'JP', true ); ?>><?php esc_html_e( 'Japan', 'tickera-event-ticketing-system' ); ?></option>
            <option value="JE" <?php selected( $selected, 'JE', true ); ?>><?php esc_html_e( 'Jersey', 'tickera-event-ticketing-system' ); ?></option>
            <option value="JO" <?php selected( $selected, 'JO', true ); ?>><?php esc_html_e( 'Jordan', 'tickera-event-ticketing-system' ); ?></option>
            <option value="KZ" <?php selected( $selected, 'KZ', true ); ?>><?php esc_html_e( 'Kazakhstan', 'tickera-event-ticketing-system' ); ?></option>
            <option value="KE" <?php selected( $selected, 'KE', true ); ?>><?php esc_html_e( 'Kenya', 'tickera-event-ticketing-system' ); ?></option>
            <option value="KI" <?php selected( $selected, 'KI', true ); ?>><?php esc_html_e( 'Kiribati', 'tickera-event-ticketing-system' ); ?></option>
            <option value="KP" <?php selected( $selected, 'KP', true ); ?>><?php esc_html_e( "Korea, Democratic People's Republic of", 'tickera-event-ticketing-system' ); ?></option>
            <option value="KR" <?php selected( $selected, 'KR', true ); ?>><?php esc_html_e( 'Korea, Republic of', 'tickera-event-ticketing-system' ); ?></option>
            <option value="KW" <?php selected( $selected, 'KW', true ); ?>><?php esc_html_e( 'Kuwait', 'tickera-event-ticketing-system' ); ?></option>
            <option value="KG" <?php selected( $selected, 'KG', true ); ?>><?php esc_html_e( 'Kyrgyzstan', 'tickera-event-ticketing-system' ); ?></option>
            <option value="LA" <?php selected( $selected, 'LA', true ); ?>><?php esc_html_e( "Lao People's Democratic Republic", 'tickera-event-ticketing-system' ); ?></option>
            <option value="LV" <?php selected( $selected, 'LV', true ); ?>><?php esc_html_e( 'Latvia', 'tickera-event-ticketing-system' ); ?></option>
            <option value="LB" <?php selected( $selected, 'LB', true ); ?>><?php esc_html_e( 'Lebanon', 'tickera-event-ticketing-system' ); ?></option>
            <option value="LS" <?php selected( $selected, 'LS', true ); ?>><?php esc_html_e( 'Lesotho', 'tickera-event-ticketing-system' ); ?></option>
            <option value="LR" <?php selected( $selected, 'LR', true ); ?>><?php esc_html_e( 'Liberia', 'tickera-event-ticketing-system' ); ?></option>
            <option value="LY" <?php selected( $selected, 'LY', true ); ?>><?php esc_html_e( 'Libya', 'tickera-event-ticketing-system' ); ?></option>
            <option value="LI" <?php selected( $selected, 'LI', true ); ?>><?php esc_html_e( 'Liechtenstein', 'tickera-event-ticketing-system' ); ?></option>
            <option value="LT" <?php selected( $selected, 'LT', true ); ?>><?php esc_html_e( 'Lithuania', 'tickera-event-ticketing-system' ); ?></option>
            <option value="LU" <?php selected( $selected, 'LU', true ); ?>><?php esc_html_e( 'Luxembourg', 'tickera-event-ticketing-system' ); ?></option>
            <option value="MO" <?php selected( $selected, 'MO', true ); ?>><?php esc_html_e( 'Macao', 'tickera-event-ticketing-system' ); ?></option>
            <option value="MK" <?php selected( $selected, 'MK', true ); ?>><?php esc_html_e( 'Macedonia, the former Yugoslav Republic of', 'tickera-event-ticketing-system' ); ?></option>
            <option value="MG" <?php selected( $selected, 'MG', true ); ?>><?php esc_html_e( 'Madagascar', 'tickera-event-ticketing-system' ); ?></option>
            <option value="MW" <?php selected( $selected, 'MW', true ); ?>><?php esc_html_e( 'Malawi', 'tickera-event-ticketing-system' ); ?></option>
            <option value="MY" <?php selected( $selected, 'MY', true ); ?>><?php esc_html_e( 'Malaysia', 'tickera-event-ticketing-system' ); ?></option>
            <option value="MV" <?php selected( $selected, 'MV', true ); ?>><?php esc_html_e( 'Maldives', 'tickera-event-ticketing-system' ); ?></option>
            <option value="ML" <?php selected( $selected, 'ML', true ); ?>><?php esc_html_e( 'Mali', 'tickera-event-ticketing-system' ); ?></option>
            <option value="MT" <?php selected( $selected, 'MT', true ); ?>><?php esc_html_e( 'Malta', 'tickera-event-ticketing-system' ); ?></option>
            <option value="MH" <?php selected( $selected, 'MH', true ); ?>><?php esc_html_e( 'Marshall Islands', 'tickera-event-ticketing-system' ); ?></option>
            <option value="MQ" <?php selected( $selected, 'MQ', true ); ?>><?php esc_html_e( 'Martinique', 'tickera-event-ticketing-system' ); ?></option>
            <option value="MR" <?php selected( $selected, 'MR', true ); ?>><?php esc_html_e( 'Mauritania', 'tickera-event-ticketing-system' ); ?></option>
            <option value="MU" <?php selected( $selected, 'MU', true ); ?>><?php esc_html_e( 'Mauritius', 'tickera-event-ticketing-system' ); ?></option>
            <option value="YT" <?php selected( $selected, 'YT', true ); ?>><?php esc_html_e( 'Mayotte', 'tickera-event-ticketing-system' ); ?></option>
            <option value="MX" <?php selected( $selected, 'MX', true ); ?>><?php esc_html_e( 'Mexico', 'tickera-event-ticketing-system' ); ?></option>
            <option value="FM" <?php selected( $selected, 'FM', true ); ?>><?php esc_html_e( 'Micronesia, Federated States of', 'tickera-event-ticketing-system' ); ?></option>
            <option value="MD" <?php selected( $selected, 'MD', true ); ?>><?php esc_html_e( 'Moldova, Republic of', 'tickera-event-ticketing-system' ); ?></option>
            <option value="MC" <?php selected( $selected, 'MC', true ); ?>><?php esc_html_e( 'Monaco', 'tickera-event-ticketing-system' ); ?></option>
            <option value="MN" <?php selected( $selected, 'MN', true ); ?>><?php esc_html_e( 'Mongolia', 'tickera-event-ticketing-system' ); ?></option>
            <option value="ME" <?php selected( $selected, 'ME', true ); ?>><?php esc_html_e( 'Montenegro', 'tickera-event-ticketing-system' ); ?></option>
            <option value="MS" <?php selected( $selected, 'MS', true ); ?>><?php esc_html_e( 'Montserrat', 'tickera-event-ticketing-system' ); ?></option>
            <option value="MA" <?php selected( $selected, 'MA', true ); ?>><?php esc_html_e( 'Morocco', 'tickera-event-ticketing-system' ); ?></option>
            <option value="MZ" <?php selected( $selected, 'MZ', true ); ?>><?php esc_html_e( 'Mozambique', 'tickera-event-ticketing-system' ); ?></option>
            <option value="MM" <?php selected( $selected, 'MM', true ); ?>><?php esc_html_e( 'Myanmar', 'tickera-event-ticketing-system' ); ?></option>
            <option value="NA" <?php selected( $selected, 'NA', true ); ?>><?php esc_html_e( 'Namibia', 'tickera-event-ticketing-system' ); ?></option>
            <option value="NR" <?php selected( $selected, 'NR', true ); ?>><?php esc_html_e( 'Nauru', 'tickera-event-ticketing-system' ); ?></option>
            <option value="NP" <?php selected( $selected, 'NP', true ); ?>><?php esc_html_e( 'Nepal', 'tickera-event-ticketing-system' ); ?></option>
            <option value="NL" <?php selected( $selected, 'NL', true ); ?>><?php esc_html_e( 'Netherlands', 'tickera-event-ticketing-system' ); ?></option>
            <option value="NC" <?php selected( $selected, 'NC', true ); ?>><?php esc_html_e( 'New Caledonia', 'tickera-event-ticketing-system' ); ?></option>
            <option value="NZ" <?php selected( $selected, 'NZ', true ); ?>><?php esc_html_e( 'New Zealand', 'tickera-event-ticketing-system' ); ?></option>
            <option value="NI" <?php selected( $selected, 'NI', true ); ?>><?php esc_html_e( 'Nicaragua', 'tickera-event-ticketing-system' ); ?></option>
            <option value="NE" <?php selected( $selected, 'NE', true ); ?>><?php esc_html_e( 'Niger', 'tickera-event-ticketing-system' ); ?></option>
            <option value="NG" <?php selected( $selected, 'NG', true ); ?>><?php esc_html_e( 'Nigeria', 'tickera-event-ticketing-system' ); ?></option>
            <option value="NU" <?php selected( $selected, 'NU', true ); ?>><?php esc_html_e( 'Niue', 'tickera-event-ticketing-system' ); ?></option>
            <option value="NF" <?php selected( $selected, 'NF', true ); ?>><?php esc_html_e( 'Norfolk Island', 'tickera-event-ticketing-system' ); ?></option>
            <option value="MP" <?php selected( $selected, 'MP', true ); ?>><?php esc_html_e( 'Northern Mariana Islands', 'tickera-event-ticketing-system' ); ?></option>
            <option value="NO" <?php selected( $selected, 'NO', true ); ?>><?php esc_html_e( 'Norway', 'tickera-event-ticketing-system' ); ?></option>
            <option value="OM" <?php selected( $selected, 'OM', true ); ?>><?php esc_html_e( 'Oman', 'tickera-event-ticketing-system' ); ?></option>
            <option value="PK" <?php selected( $selected, 'PK', true ); ?>><?php esc_html_e( 'Pakistan', 'tickera-event-ticketing-system' ); ?></option>
            <option value="PW" <?php selected( $selected, 'PW', true ); ?>><?php esc_html_e( 'Palau', 'tickera-event-ticketing-system' ); ?></option>
            <option value="PS" <?php selected( $selected, 'PS', true ); ?>><?php esc_html_e( 'Palestinian Territory, Occupied', 'tickera-event-ticketing-system' ); ?></option>
            <option value="PA" <?php selected( $selected, 'PA', true ); ?>><?php esc_html_e( 'Panama', 'tickera-event-ticketing-system' ); ?></option>
            <option value="PG" <?php selected( $selected, 'PG', true ); ?>><?php esc_html_e( 'Papua New Guinea', 'tickera-event-ticketing-system' ); ?></option>
            <option value="PY" <?php selected( $selected, 'PY', true ); ?>><?php esc_html_e( 'Paraguay', 'tickera-event-ticketing-system' ); ?></option>
            <option value="PE" <?php selected( $selected, 'PE', true ); ?>><?php esc_html_e( 'Peru', 'tickera-event-ticketing-system' ); ?></option>
            <option value="PH" <?php selected( $selected, 'PH', true ); ?>><?php esc_html_e( 'Philippines', 'tickera-event-ticketing-system' ); ?></option>
            <option value="PN" <?php selected( $selected, 'PN', true ); ?>><?php esc_html_e( 'Pitcairn', 'tickera-event-ticketing-system' ); ?></option>
            <option value="PL" <?php selected( $selected, 'PL', true ); ?>><?php esc_html_e( 'Poland', 'tickera-event-ticketing-system' ); ?></option>
            <option value="PT" <?php selected( $selected, 'PT', true ); ?>><?php esc_html_e( 'Portugal', 'tickera-event-ticketing-system' ); ?></option>
            <option value="PR" <?php selected( $selected, 'PR', true ); ?>><?php esc_html_e( 'Puerto Rico', 'tickera-event-ticketing-system' ); ?></option>
            <option value="QA" <?php selected( $selected, 'QA', true ); ?>><?php esc_html_e( 'Qatar', 'tickera-event-ticketing-system' ); ?></option>
            <option value="RE" <?php selected( $selected, 'RE', true ); ?>><?php esc_html_e( 'Réunion', 'tickera-event-ticketing-system' ); ?></option>
            <option value="RO" <?php selected( $selected, 'RO', true ); ?>><?php esc_html_e( 'Romania', 'tickera-event-ticketing-system' ); ?></option>
            <option value="RU" <?php selected( $selected, 'RU', true ); ?>><?php esc_html_e( 'Russian Federation', 'tickera-event-ticketing-system' ); ?></option>
            <option value="RW" <?php selected( $selected, 'RW', true ); ?>><?php esc_html_e( 'Rwanda', 'tickera-event-ticketing-system' ); ?></option>
            <option value="BL" <?php selected( $selected, 'BL', true ); ?>><?php esc_html_e( 'Saint Barthélemy', 'tickera-event-ticketing-system' ); ?></option>
            <option value="SH" <?php selected( $selected, 'SH', true ); ?>><?php esc_html_e( 'Saint Helena, Ascension and Tristan da Cunha', 'tickera-event-ticketing-system' ); ?></option>
            <option value="KN" <?php selected( $selected, 'KN', true ); ?>><?php esc_html_e( 'Saint Kitts and Nevis', 'tickera-event-ticketing-system' ); ?></option>
            <option value="LC" <?php selected( $selected, 'LC', true ); ?>><?php esc_html_e( 'Saint Lucia', 'tickera-event-ticketing-system' ); ?></option>
            <option value="MF" <?php selected( $selected, 'MF', true ); ?>><?php esc_html_e( 'Saint Martin (French part)', 'tickera-event-ticketing-system' ); ?></option>
            <option value="PM" <?php selected( $selected, 'PM', true ); ?>><?php esc_html_e( 'Saint Pierre and Miquelon', 'tickera-event-ticketing-system' ); ?></option>
            <option value="VC" <?php selected( $selected, 'VC', true ); ?>><?php esc_html_e( 'Saint Vincent and the Grenadines', 'tickera-event-ticketing-system' ); ?></option>
            <option value="WS" <?php selected( $selected, 'WS', true ); ?>><?php esc_html_e( 'Samoa', 'tickera-event-ticketing-system' ); ?></option>
            <option value="SM" <?php selected( $selected, 'SM', true ); ?>><?php esc_html_e( 'San Marino', 'tickera-event-ticketing-system' ); ?></option>
            <option value="ST" <?php selected( $selected, 'ST', true ); ?>><?php esc_html_e( 'Sao Tome and Principe', 'tickera-event-ticketing-system' ); ?></option>
            <option value="SA" <?php selected( $selected, 'SA', true ); ?>><?php esc_html_e( 'Saudi Arabia', 'tickera-event-ticketing-system' ); ?></option>
            <option value="SN" <?php selected( $selected, 'SN', true ); ?>><?php esc_html_e( 'Senegal', 'tickera-event-ticketing-system' ); ?></option>
            <option value="RS" <?php selected( $selected, 'RS', true ); ?>><?php esc_html_e( 'Serbia', 'tickera-event-ticketing-system' ); ?></option>
            <option value="SC" <?php selected( $selected, 'SC', true ); ?>><?php esc_html_e( 'Seychelles', 'tickera-event-ticketing-system' ); ?></option>
            <option value="SL" <?php selected( $selected, 'SL', true ); ?>><?php esc_html_e( 'Sierra Leone', 'tickera-event-ticketing-system' ); ?></option>
            <option value="SG" <?php selected( $selected, 'SG', true ); ?>><?php esc_html_e( 'Singapore', 'tickera-event-ticketing-system' ); ?></option>
            <option value="SX" <?php selected( $selected, 'SX', true ); ?>><?php esc_html_e( 'Sint Maarten (Dutch part)', 'tickera-event-ticketing-system' ); ?></option>
            <option value="SK" <?php selected( $selected, 'SK', true ); ?>><?php esc_html_e( 'Slovakia', 'tickera-event-ticketing-system' ); ?></option>
            <option value="SI" <?php selected( $selected, 'SI', true ); ?>><?php esc_html_e( 'Slovenia', 'tickera-event-ticketing-system' ); ?></option>
            <option value="SB" <?php selected( $selected, 'SB', true ); ?>><?php esc_html_e( 'Solomon Islands', 'tickera-event-ticketing-system' ); ?></option>
            <option value="SO" <?php selected( $selected, 'SO', true ); ?>><?php esc_html_e( 'Somalia', 'tickera-event-ticketing-system' ); ?></option>
            <option value="ZA" <?php selected( $selected, 'ZA', true ); ?>><?php esc_html_e( 'South Africa', 'tickera-event-ticketing-system' ); ?></option>
            <option value="GS" <?php selected( $selected, 'GS', true ); ?>><?php esc_html_e( 'South Georgia and the South Sandwich Islands', 'tickera-event-ticketing-system' ); ?></option>
            <option value="SS" <?php selected( $selected, 'SS', true ); ?>><?php esc_html_e( 'South Sudan', 'tickera-event-ticketing-system' ); ?></option>
            <option value="ES" <?php selected( $selected, 'ES', true ); ?>><?php esc_html_e( 'Spain', 'tickera-event-ticketing-system' ); ?></option>
            <option value="LK" <?php selected( $selected, 'LK', true ); ?>><?php esc_html_e( 'Sri Lanka', 'tickera-event-ticketing-system' ); ?></option>
            <option value="SD" <?php selected( $selected, 'SD', true ); ?>><?php esc_html_e( 'Sudan', 'tickera-event-ticketing-system' ); ?></option>
            <option value="SR" <?php selected( $selected, 'SR', true ); ?>><?php esc_html_e( 'Suriname', 'tickera-event-ticketing-system' ); ?></option>
            <option value="SJ" <?php selected( $selected, 'SJ', true ); ?>><?php esc_html_e( 'Svalbard and Jan Mayen', 'tickera-event-ticketing-system' ); ?></option>
            <option value="SZ" <?php selected( $selected, 'SZ', true ); ?>><?php esc_html_e( 'Swaziland', 'tickera-event-ticketing-system' ); ?></option>
            <option value="SE" <?php selected( $selected, 'SE', true ); ?>><?php esc_html_e( 'Sweden', 'tickera-event-ticketing-system' ); ?></option>
            <option value="CH" <?php selected( $selected, 'CH', true ); ?>><?php esc_html_e( 'Switzerland', 'tickera-event-ticketing-system' ); ?></option>
            <option value="SY" <?php selected( $selected, 'SY', true ); ?>><?php esc_html_e( 'Syrian Arab Republic', 'tickera-event-ticketing-system' ); ?></option>
            <option value="TW" <?php selected( $selected, 'TW', true ); ?>><?php esc_html_e( 'Taiwan, Province of China', 'tickera-event-ticketing-system' ); ?></option>
            <option value="TJ" <?php selected( $selected, 'TJ', true ); ?>><?php esc_html_e( 'Tajikistan', 'tickera-event-ticketing-system' ); ?></option>
            <option value="TZ" <?php selected( $selected, 'TZ', true ); ?>><?php esc_html_e( 'Tanzania, United Republic of', 'tickera-event-ticketing-system' ); ?></option>
            <option value="TH" <?php selected( $selected, 'TH', true ); ?>><?php esc_html_e( 'Thailand', 'tickera-event-ticketing-system' ); ?></option>
            <option value="TL" <?php selected( $selected, 'TL', true ); ?>><?php esc_html_e( 'Timor-Leste', 'tickera-event-ticketing-system' ); ?></option>
            <option value="TG" <?php selected( $selected, 'TG', true ); ?>><?php esc_html_e( 'Togo', 'tickera-event-ticketing-system' ); ?></option>
            <option value="TK" <?php selected( $selected, 'TK', true ); ?>><?php esc_html_e( 'Tokelau', 'tickera-event-ticketing-system' ); ?></option>
            <option value="TO" <?php selected( $selected, 'TO', true ); ?>><?php esc_html_e( 'Tonga', 'tickera-event-ticketing-system' ); ?></option>
            <option value="TT" <?php selected( $selected, 'TT', true ); ?>><?php esc_html_e( 'Trinidad and Tobago', 'tickera-event-ticketing-system' ); ?></option>
            <option value="TN" <?php selected( $selected, 'TN', true ); ?>><?php esc_html_e( 'Tunisia', 'tickera-event-ticketing-system' ); ?></option>
            <option value="TR" <?php selected( $selected, 'TR', true ); ?>><?php esc_html_e( 'Turkey', 'tickera-event-ticketing-system' ); ?></option>
            <option value="TM" <?php selected( $selected, 'TM', true ); ?>><?php esc_html_e( 'Turkmenistan', 'tickera-event-ticketing-system' ); ?></option>
            <option value="TC" <?php selected( $selected, 'TC', true ); ?>><?php esc_html_e( 'Turks and Caicos Islands', 'tickera-event-ticketing-system' ); ?></option>
            <option value="TV" <?php selected( $selected, 'TV', true ); ?>><?php esc_html_e( 'Tuvalu', 'tickera-event-ticketing-system' ); ?></option>
            <option value="UG" <?php selected( $selected, 'UG', true ); ?>><?php esc_html_e( 'Uganda', 'tickera-event-ticketing-system' ); ?></option>
            <option value="UA" <?php selected( $selected, 'UA', true ); ?>><?php esc_html_e( 'Ukraine', 'tickera-event-ticketing-system' ); ?></option>
            <option value="AE" <?php selected( $selected, 'AE', true ); ?>><?php esc_html_e( 'United Arab Emirates', 'tickera-event-ticketing-system' ); ?></option>
            <option value="GB" <?php selected( $selected, 'GB', true ); ?>><?php esc_html_e( 'United Kingdom', 'tickera-event-ticketing-system' ); ?></option>
            <option value="US" <?php selected( $selected, 'US', true ); ?>><?php esc_html_e( 'United States', 'tickera-event-ticketing-system' ); ?></option>
            <option value="UM" <?php selected( $selected, 'UM', true ); ?>><?php esc_html_e( 'United States Minor Outlying Islands', 'tickera-event-ticketing-system' ); ?></option>
            <option value="UY" <?php selected( $selected, 'UY', true ); ?>><?php esc_html_e( 'Uruguay', 'tickera-event-ticketing-system' ); ?></option>
            <option value="UZ" <?php selected( $selected, 'UZ', true ); ?>><?php esc_html_e( 'Uzbekistan', 'tickera-event-ticketing-system' ); ?></option>
            <option value="VU" <?php selected( $selected, 'VU', true ); ?>><?php esc_html_e( 'Vanuatu', 'tickera-event-ticketing-system' ); ?></option>
            <option value="VE" <?php selected( $selected, 'VE', true ); ?>><?php esc_html_e( 'Venezuela, Bolivarian Republic of', 'tickera-event-ticketing-system' ); ?></option>
            <option value="VN" <?php selected( $selected, 'VN', true ); ?>><?php esc_html_e( 'Viet Nam', 'tickera-event-ticketing-system' ); ?></option>
            <option value="VG" <?php selected( $selected, 'VG', true ); ?>><?php esc_html_e( 'Virgin Islands, British', 'tickera-event-ticketing-system' ); ?></option>
            <option value="VI" <?php selected( $selected, 'VI', true ); ?>><?php esc_html_e( 'Virgin Islands, U.S.', 'tickera-event-ticketing-system' ); ?></option>
            <option value="WF" <?php selected( $selected, 'WF', true ); ?>><?php esc_html_e( 'Wallis and Futuna', 'tickera-event-ticketing-system' ); ?></option>
            <option value="EH" <?php selected( $selected, 'EH', true ); ?>><?php esc_html_e( 'Western Sahara', 'tickera-event-ticketing-system' ); ?></option>
            <option value="YE" <?php selected( $selected, 'YE', true ); ?>><?php esc_html_e( 'Yemen', 'tickera-event-ticketing-system' ); ?></option>
            <option value="ZM" <?php selected( $selected, 'ZM', true ); ?>><?php esc_html_e( 'Zambia', 'tickera-event-ticketing-system' ); ?></option>
            <option value="ZW" <?php selected( $selected, 'ZW', true ); ?>><?php esc_html_e( 'Zimbabwe', 'tickera-event-ticketing-system' ); ?></option>
        </select>
        <?php
        return ob_get_clean();
    }
}


/**
 * Print months
 *
 * Deprecated function "tc_months_dropdown".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_months_dropdown' ) ) {

    function tickera_months_dropdown( $sel = '' ) {
        $output = "<option value=''>--</option>";
        $output .= "<option " . ( $sel == 1 ? ' selected' : '' ) . " value='01'>01 - " . esc_html__( 'Jan', 'tickera-event-ticketing-system' ) . "</option>";
        $output .= "<option " . ( $sel == 2 ? ' selected' : '' ) . "  value='02'>02 - " . esc_html__( 'Feb', 'tickera-event-ticketing-system' ) . "</option>";
        $output .= "<option " . ( $sel == 3 ? ' selected' : '' ) . "  value='03'>03 - " . esc_html__( 'Mar', 'tickera-event-ticketing-system' ) . "</option>";
        $output .= "<option " . ( $sel == 4 ? ' selected' : '' ) . "  value='04'>04 - " . esc_html__( 'Apr', 'tickera-event-ticketing-system' ) . "</option>";
        $output .= "<option " . ( $sel == 5 ? ' selected' : '' ) . "  value='05'>05 - " . esc_html__( 'May', 'tickera-event-ticketing-system' ) . "</option>";
        $output .= "<option " . ( $sel == 6 ? ' selected' : '' ) . "  value='06'>06 - " . esc_html__( 'Jun', 'tickera-event-ticketing-system' ) . "</option>";
        $output .= "<option " . ( $sel == 7 ? ' selected' : '' ) . "  value='07'>07 - " . esc_html__( 'Jul', 'tickera-event-ticketing-system' ) . "</option>";
        $output .= "<option " . ( $sel == 8 ? ' selected' : '' ) . "  value='08'>08 - " . esc_html__( 'Aug', 'tickera-event-ticketing-system' ) . "</option>";
        $output .= "<option " . ( $sel == 9 ? ' selected' : '' ) . "  value='09'>09 - " . esc_html__( 'Sep', 'tickera-event-ticketing-system' ) . "</option>";
        $output .= "<option " . ( $sel == 10 ? ' selected' : '' ) . "  value='10'>10 - " . esc_html__( 'Oct', 'tickera-event-ticketing-system' ) . "</option>";
        $output .= "<option " . ( $sel == 11 ? ' selected' : '' ) . "  value='11'>11 - " . esc_html__( 'Nov', 'tickera-event-ticketing-system' ) . "</option>";
        $output .= "<option " . ( $sel == 12 ? ' selected' : '' ) . "  value='12'>12 - " . esc_html__( 'Dec', 'tickera-event-ticketing-system' ) . "</option>";
        return ( $output );
    }
}

/**
 * Prevent search engines to index a page
 *
 * Deprecated function "tc_no_index_no_follow".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_no_index_no_follow' ) ) {

    function tickera_no_index_no_follow() { ?>
        <meta name='robots' content='noindex,nofollow'/>
    <?php }
}

/**
 * Deprecated function "tc_get_order_id_by_name".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_order_id_by_name' ) ) {

    function tickera_get_order_id_by_name( $slug ) {

        $slug = strtolower( $slug );
        $post = get_page_by_path( $slug, OBJECT, 'tc_orders' );

        if ( isset( $post ) && ! empty( $post ) ) {
            if ( $post->post_name === $slug ) {
                return $post;
            } else {
                return false;
            }
        } else {
            return false;
        }
    }
}

/**
 * Retrieve the status of an order
 *
 * @param string $field_name
 * @param string $post_id
 *
 * Deprecated function "tc_get_order_status".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_order_status' ) ) {

    function tickera_get_order_status( $field_name = '', $post_id = '' ) {

        $value = get_post_status( $post_id );
        $new_value = str_replace( '_', ' ', $value );

        switch ( $value ) {

            case 'order_fraud':
            case 'order_refunded':
                $color = "tc_order_fraud";
                break;

            case 'order_received':
                $color = "tc_order_received";
                break;

            case 'order_paid':
                $color = "tc_order_paid";
                break;

            case 'order_cancelled':
                $color = "tc_order_cancelled";
                break;

            default:
                $color = 'tc_order_received';
        }

        echo esc_html( sprintf(
        /* translators: 1: Order status color class identifier 2: Order status */
            __( '<span class="%1$s">%2$s</span>', 'tickera-event-ticketing-system' ),
            esc_attr( $color ),
            esc_html( $new_value )
        ) );
    }
}

/**
 * Deprecated function "tc_get_order_front_link".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_order_front_link' ) ) {

    function tickera_get_order_front_link( $field_name = '', $post_id = '' ) {
        global $tc, $wp;
        $order = new \Tickera\TC_Order( $post_id );
        echo wp_kses_post( $tc->tc_order_status_url( $order, $order->details->tc_order_date, __( 'Order details page', 'tickera-event-ticketing-system' ) ) );
    }
}

/**
 * Generate a selection field for Order Status
 *
 * @param string $field_name
 * @param string $post_id
 *
 * Deprecated function "tc_get_order_status_select".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_order_status_select' ) ) {

    function tickera_get_order_status_select( $field_name = '', $post_id = '' ) {
        $value = get_post_status( $post_id ); ?>
        <select class="order_status_change" name="order_status_change">
            <?php foreach ( tickera_get_order_statuses() as $order_status => $order_status_label ) : ?>
                <option value="<?php echo esc_attr( $order_status ); ?>" <?php selected( $value, $order_status, true ); ?>><?php echo esc_html( $order_status_label ); ?></option>
            <?php endforeach; ?>
            <?php if ( $value == 'trash' ) { ?>
                <option value='trash' <?php selected( $value, 'trash', true ); ?>><?php esc_html_e( 'Trash', 'tickera-event-ticketing-system' ); ?></option>
            <?php } ?>
        </select>
        <?php
    }
}

/**
 * Deprecated function "tc_get_order_customer".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_order_customer' ) ) {

    function tickera_get_order_customer( $field_name = '', $post_id = '' ) {
        $value = get_post_meta( $post_id, $field_name, true );
        $order = new \Tickera\TC_Order( $post_id );
        $author_id = $order->details->post_author;

        $first_name = ( isset( $value[ 'buyer_data' ] ) && isset( $value[ 'buyer_data' ][ 'first_name_post_meta' ] ) ) ? $value[ 'buyer_data' ][ 'first_name_post_meta' ] : '';
        $last_name = ( isset( $value[ 'buyer_data' ] ) && isset( $value[ 'buyer_data' ][ 'last_name_post_meta' ] ) ) ? $value[ 'buyer_data' ][ 'last_name_post_meta' ] : '';
        ?>
        <input type="text" name="customer_first_name" id="tc_order_details_customer_first_name" placeholder="<?php esc_attr_e( 'First Name', 'tickera-event-ticketing-system' ); ?>" value="<?php echo esc_attr( $first_name ); ?>"/>
        <input type="text" name="customer_last_name" id="tc_order_details_customer_last_name" placeholder="<?php esc_attr_e( 'Last Name', 'tickera-event-ticketing-system' ); ?>" value="<?php echo esc_attr( $last_name ); ?>"/>
        <?php
    }
}

/**
 * Deprecated function "tc_get_order_customer_email".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_order_customer_email' ) ) {

    function tickera_get_order_customer_email( $field_name = '', $post_id = '' ) {
        $value = get_post_meta( $post_id, $field_name, true );
        $customer_email = isset( $value[ 'buyer_data' ][ 'email_post_meta' ] ) ? $value[ 'buyer_data' ][ 'email_post_meta' ] : '';
        ?>
        <input type="text" name="customer_email" id="tc_order_details_customer_email" value="<?php echo esc_attr( $customer_email ); ?>"/>
        <?php
    }
}

/**
 * Deprecated function "tc_get_ticket_instance_event".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_ticket_instance_event' ) ) {

    function tickera_get_ticket_instance_event( $field_name, $field_id, $ticket_instance_id, $echo = true ) {

        $ticket_instance_event_id = get_post_meta( $ticket_instance_id, 'event_id', true );
        if ( ! empty( $ticket_instance_event_id ) ) {
            $event_id = $ticket_instance_event_id;
        } else {
            $ticket_type_id = get_post_meta( $ticket_instance_id, 'ticket_type_id', true );
            $ticket_type = new \Tickera\TC_Ticket( $ticket_type_id );
            $event_id = $ticket_type->get_ticket_event( tickera_apply_filters( 'tickera_ticket_type_id', $ticket_type_id ) );
        }
        if ( ! empty( $event_id ) ) {
            $event = new \Tickera\TC_Event( $event_id );
            $value = $event->details->post_title;

        } else {
            $value = __( 'N/A', 'tickera-event-ticketing-system' );
        }

        if ( ! $echo ) {
            return $value;

        } else {
            echo esc_html( $value );
        }
    }
}

/**
 * Render event name with link.
 *
 * @param $field_name
 * @param $field_id
 * @param $ticket_instance_id
 *
 * Instead of rendering the ticket type's event, render registered event from the tickets instances.
 * @since 3.5.1.8
 *
 * Deprecated function "tc_get_ticket_instance_event_front".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_ticket_instance_event_front' ) ) {

    function tickera_get_ticket_instance_event_front( $field_name, $field_id, $ticket_instance_id ) {
        $event_id = get_post_meta( $ticket_instance_id, 'event_id', true );
        if ( ! empty( $event_id ) && get_post( $event_id ) ) {
            $event = new \Tickera\TC_Event( $event_id );
            echo wp_kses_post( '<a href="' . esc_url( tickera_apply_filters( 'tickera_email_event_permalink', get_the_permalink( $event->details->ID ), $event_id, $ticket_instance_id ) ) . '">' . esc_html( $event->details->post_title ) . '</a>' );
            tickera_do_action( 'tickera_after_event_title_table_front_event_permalink', $event_id, (int) $ticket_instance_id );
        } else {
            esc_html_e( 'N/A', 'tickera-event-ticketing-system' );
        }
    }
}

/**
 * Deprecated function "tc_get_ticket_instance_type".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_ticket_instance_type' ) ) {

    function tickera_get_ticket_instance_type( $field_name, $field_id, $ticket_instance_id ) {
        $ticket_type_id = get_post_meta( $ticket_instance_id, 'ticket_type_id', true );
        $ticket_type = new \Tickera\TC_Ticket( $ticket_type_id );

        if ( isset( $ticket_type->details->post_title ) ) {
            $ticket_type_title = $ticket_type->details->post_title;

        } else {
            $ticket_type_title = sprintf( /* translators: %d: Ticket type Post ID. */ __( 'Missing Ticket Type ID %d', 'tickera-event-ticketing-system' ), (int) $ticket_type_id );
        }

        $ticket_type_title = tickera_apply_filters( 'tickera_checkout_owner_info_ticket_title', $ticket_type_title, $ticket_type_id, array(), $ticket_instance_id );
        echo wp_kses_post( $ticket_type_title );
    }
}

/**
 * Deprecated function "tc_get_ticket_download_link".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_ticket_download_link' ) ) {

    function tickera_get_ticket_download_link( $field_name, $field_id, $ticket_id, $return = false ) {
        global $tc, $wp;

        $tickera_general_settings = get_option( 'tickera_general_setting', false );
        $use_order_details_pretty_links = isset( $tickera_general_settings[ 'use_order_details_pretty_links' ] ) ? $tickera_general_settings[ 'use_order_details_pretty_links' ] : 'yes';

        $ticket = new \Tickera\TC_Ticket( $ticket_id );
        $order = new \Tickera\TC_Order( $ticket->details->post_parent );

        if ( $use_order_details_pretty_links == 'yes' ) {
            $order_key = isset( $wp->query_vars[ 'tc_order_key' ] ) ? sanitize_text_field( $wp->query_vars[ 'tc_order_key' ] ) : strtotime( $order->details->post_date );
            $download_url = tickera_apply_filters( 'tickera_download_ticket_url_front', trailingslashit( $tc->get_order_slug( true ) ) . $order->details->post_title . '/' . $order_key . '/?download_ticket=' . $ticket_id . '&order_key=' . $order_key . '&nonce=' . wp_hash( $ticket_id . $order_key ), $order_key, $ticket_id );

            if ( $return ) {
                return tickera_apply_filters( 'tickera_download_ticket_url_front_link', '<a href="' . esc_url( $download_url ) . '">' . esc_html__( 'Download', 'tickera-event-ticketing-system' ) . '</a>', $ticket_id, $ticket->details->post_parent, $download_url );
            } else {
                echo wp_kses_post( tickera_apply_filters( 'tickera_download_ticket_url_front_link', '<a href="' . esc_url( $download_url ) . '">' . esc_html__( 'Download', 'tickera-event-ticketing-system' ) . '</a>', $ticket_id, $ticket->details->post_parent, $download_url ) );
            }

        } else {

            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public order key is sanitized before building the ticket download URL.
            $order_key = isset( $_GET[ 'tc_order_key' ] ) ? sanitize_key( wp_unslash( $_GET[ 'tc_order_key' ] ) ) : strtotime( $order->details->post_date );
            $download_url = str_replace( ' ', '', tickera_apply_filters( 'tickera_download_ticket_url_front', trailingslashit( $tc->get_order_slug( true ) ) . '?tc_order=' . $order->details->post_title . '&tc_order_key=' . $order_key . '&download_ticket=' . $ticket_id . '&order_key=' . $order_key . '&nonce=' . wp_hash( $ticket_id . $order_key ), $order_key, $ticket_id ) );

            if ( $return ) {
                return tickera_apply_filters( 'tickera_download_ticket_url_front_link', '<a href="' . esc_url( $download_url ) . '">' . esc_html__( 'Download', 'tickera-event-ticketing-system' ) . '</a>', $ticket_id, $ticket->details->post_parent, $download_url );
            } else {
                echo wp_kses_post( tickera_apply_filters( 'tickera_download_ticket_url_front_link', '<a href="' . esc_url( $download_url ) . '">' . esc_html__( 'Download', 'tickera-event-ticketing-system' ) . '</a>', $ticket_id, $ticket->details->post_parent, $download_url ) );
            }
        }
    }
}

/**
 * Deprecated function "tc_get_raw_ticket_download_link".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_raw_ticket_download_link' ) ) {

    function tickera_get_raw_ticket_download_link( $field_name, $field_id, $ticket_id, $return = false ) {

        global $tc, $wp;

        $tickera_general_settings = get_option( 'tickera_general_setting', false );
        $use_order_details_pretty_links = isset( $tickera_general_settings[ 'use_order_details_pretty_links' ] ) ? $tickera_general_settings[ 'use_order_details_pretty_links' ] : 'yes';

        $ticket = new \Tickera\TC_Ticket( $ticket_id );
        $order = new \Tickera\TC_Order( $ticket->details->post_parent );

        if ( $use_order_details_pretty_links == 'yes' ) {

            $order_key = isset( $wp->query_vars[ 'tc_order_key' ] ) ? sanitize_text_field( $wp->query_vars[ 'tc_order_key' ] ) : strtotime( $order->details->post_date );
            $download_url = tickera_apply_filters( 'tickera_download_ticket_url_front', trailingslashit( $tc->get_order_slug( true ) ) . $order->details->post_title . '/' . $order_key . '/?download_ticket=' . $ticket_id . '&order_key=' . $order_key . '&nonce=' . wp_hash( $ticket_id . $order_key ), $order_key, $ticket_id );

            if ( $return ) {
                return tickera_apply_filters( 'tickera_download_ticket_url_front_link', $download_url, $ticket_id, $ticket->details->post_parent );

            } else {
                echo esc_html( tickera_apply_filters( 'tickera_download_ticket_url_front_link', $download_url, $ticket_id, $ticket->details->post_parent ) );
            }

        } else {

            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public order key is sanitized before building the raw ticket download URL.
            $order_key = isset( $_GET[ 'tc_order_key' ] ) ? sanitize_key( wp_unslash( $_GET[ 'tc_order_key' ] ) ) : strtotime( $order->details->post_date );
            $download_url = str_replace( ' ', '', tickera_apply_filters( 'tickera_download_ticket_url_front', trailingslashit( $tc->get_order_slug( true ) ) . '?tc_order=' . $order->details->post_title . '&tc_order_key=' . $order_key . '&download_ticket=' . $ticket_id . '&order_key=' . $order_key . '&nonce=' . wp_hash( $ticket_id . $order_key ), $order_key, $ticket_id ) );

            if ( $return ) {
                return tickera_apply_filters( 'tickera_download_ticket_url_front_link', $download_url, $ticket_id, $ticket->details->post_parent );

            } else {
                echo esc_html( tickera_apply_filters( 'tickera_download_ticket_url_front_link', $download_url, $ticket_id, $ticket->details->post_parent ) );
            }
        }
    }
}

/**
 * Render the placeholder TICKET_TABLES
 *
 * @param string $order_id
 * @param string $order_key
 * @return string
 *
 * Deprecated function "tc_get_tickets_table_email".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_tickets_table_email' ) ) {

    function tickera_get_tickets_table_email( $order_id = '', $order_key = '' ) {

        ob_start();

        $order = new \Tickera\TC_Order( $order_id );
        $order_is_paid = ( 'order_paid' == $order->details->post_status ) ? true : false;
        $order_is_paid = tickera_apply_filters( 'tickera_order_is_paid', $order_is_paid, $order_id );

        if ( $order_is_paid ) {

            $orders = new \Tickera\TC_Orders();

            // Collect all published tickets
            $tickets = get_posts( [
                'posts_per_page' => -1,
                'orderby' => 'post_date',
                'order' => 'ASC',
                'post_type' => 'tc_tickets_instances',
                'post_parent' => $order->details->ID,
            ] );

            // Collect and merge trashed cancelled tickets onto the previous collection.
            $tickets = array_merge( $tickets, get_posts( [
                'posts_per_page' => -1,
                'orderby' => 'post_date',
                'order' => 'ASC',
                'post_type' => 'tc_tickets_instances',
                'post_status' => [ 'trash' ],
                'post_parent' => $order->details->ID,
                // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Must resolve the existing posts and meta.
                'meta_query' => [ [ 'key' => '_cancelled_order', 'compare' => 'EXISTS' ]
                ]
            ] ) );

            $columns = tickera_apply_filters( 'tickera_ticket_table_email_columns', $orders->get_owner_info_fields_front() );

            $style = '';
            $style_css_table = 'cellspacing="0" cellpadding="6" style="width: 100%; font-family: Helvetica, Roboto, Arial, sans-serif;" border="1"';
            $style_css_tr = '';
            $style_css_td = '';

            if ( $tickets ) :
                tickera_do_action( 'tickera_tickets_table_email_before_table', $order_id, $tickets, $columns );
                ?>
            <table class="td" <?php echo wp_kses_post( tickera_apply_filters( 'tickera_style_css_table', $style_css_table ) ); ?>>
                <tr <?php echo wp_kses_post( tickera_apply_filters( 'tickera_style_css_tr', $style_css_tr ) ); ?>>
                    <?php foreach ( $columns as $column ) : ?>
                        <?php tickera_do_action( 'tickera_tickets_table_email_column_title_before_' . $column[ 'id' ] ); ?>
                        <th class="td" <?php echo wp_kses_post( tickera_apply_filters( 'tickera_style_css_th', $style_css_tr ) ); ?>><?php echo esc_html( $column[ 'field_title' ] ); ?></th>
                        <?php tickera_do_action( 'tickera_tickets_table_email_column_title_after_' . $column[ 'id' ] ); ?>
                    <?php endforeach; ?>
                </tr>
                <?php foreach ( $tickets as $ticket ) :
                $style = ( ' class="alternate"' == $style ) ? '' : ' class="alternate"'; ?>
                <tr <?php echo wp_kses( $style, [ 'class' => [] ] ); ?> <?php echo wp_kses_post( tickera_apply_filters( 'tickera_style_css_tr', $style_css_tr ) ); ?>>
                    <?php foreach ( $columns as $column ) : ?>
                        <?php tickera_do_action( 'tickera_tickets_table_email_column_value_before_' . $column[ 'id' ], $ticket ); ?>
                        <td class="td" <?php echo wp_kses_post( tickera_apply_filters( 'tickera_style_css_td', $style_css_td ) ); ?>>
                            <?php if ( 'function' == $column[ 'field_type' ] ) {
                                call_user_func( $column[ 'function' ], $column[ 'field_name' ], ( isset( $column[ 'field_id' ] ) ? $column[ 'field_id' ] : '' ), $ticket->ID );
                            } else {
                                if ( 'post_meta' == $column[ 'post_field_type' ] ) {
                                    echo esc_html( get_post_meta( $ticket->ID, $column[ 'field_name' ], true ) );

                                } elseif ( 'ID' == $column[ 'post_field_type' ] ) {
                                    echo esc_html( $ticket->ID );
                                }
                            }
                            ?>
                        </td>
                        <?php tickera_do_action( 'tickera_tickets_table_email_column_value_after_' . $column[ 'id' ], $ticket ); ?>
                    <?php endforeach; ?>
                </tr>
                <?php tickera_do_action( 'tickera_tickets_table_email_additional_row', $ticket ); ?>
            <?php endforeach; ?>
                </table><?php
                tickera_do_action( 'tickera_tickets_table_email_after_table', $order_id, $tickets, $columns );
            endif;
        }

        return wpautop( ob_get_clean(), true );
    }
}

/**
 * Generate order details template for mailing
 *
 * @param string $order_id
 * @param string $order_key
 * @param bool $return
 * @param $status
 * @return string
 *
 * Deprecated function "tc_get_order_details_email".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_order_details_email' ) ) {

    function tickera_get_order_details_email( $order_id, $order_key, $return, $status ) {
        global $tc;

        if ( $return ) {
            ob_start();
        }

        $tickera_general_settings = get_option( 'tickera_general_setting', false );

        $order = new \Tickera\TC_Order( $order_id );

        if ( empty( $order_key ) ) {
            $order_key = strtotime( $order->details->post_date );
        }

        if ( isset( $status ) ) {
            if ( $status == 'order_paid' ) {
                $order->details->post_status = $status;
            }
        }

        // Key must match order creation date for security reasons
        if ( $order->details->tc_order_date == $order_key || strtotime( $order->details->post_date ) == $order_key ) {

            switch ( $order->details->post_status ) {

                case 'order_received':
                    $order_status = __( 'Pending Payment', 'tickera-event-ticketing-system' );
                    break;

                case 'order_fraud':
                    $order_status = __( 'Under Review', 'tickera-event-ticketing-system' );
                    break;

                case 'order_paid':
                    $order_status = __( 'Payment Completed', 'tickera-event-ticketing-system' );
                    break;

                case 'trash':
                    $order_status = __( 'Order Deleted', 'tickera-event-ticketing-system' );
                    break;

                case 'order_cancelled':
                    $order_status = __( 'Order Cancelled', 'tickera-event-ticketing-system' );
                    break;

                case 'order_refunded':
                    $order_status = __( 'Order Refunded', 'tickera-event-ticketing-system' );
                    break;

                default:
                    $order_status = $order->details->post_status;
            }

            $fees_total = sanitize_text_field( apply_filters( 'tickera_cart_currency_and_format', $order->details->tc_payment_info[ 'fees_total' ] ) );
            $tax_total = sanitize_text_field( apply_filters( 'tickera_cart_currency_and_format', $order->details->tc_payment_info[ 'tax_total' ] ) );
            $subtotal = sanitize_text_field( apply_filters( 'tickera_cart_currency_and_format', $order->details->tc_payment_info[ 'subtotal' ] ) );
            $total = sanitize_text_field( apply_filters( 'tickera_cart_currency_and_format', $order->details->tc_payment_info[ 'total' ] ) );

            $transaction_id = isset( $order->details->tc_payment_info[ 'transaction_id' ] ) ? sanitize_text_field( $order->details->tc_payment_info[ 'transaction_id' ] ) : '';
            $order_id = strtoupper( $order->details->post_name );
            $order_date = $payment_date = tickera_apply_filters( 'tickera_order_date', tickera_format_date( $order->details->tc_order_date, true ) );

            $tc_style_email_label = '';
            $tc_style_email_label_span = '';

            tickera_do_action( 'tickera_get_order_details_email_labels_before', $order_id );

            if ( tickera_apply_filters( 'tickera_get_order_details_email_show_order', true, $order_id ) == true ) { ?>
                <label <?php echo wp_kses_post( tickera_apply_filters( 'tickera_style_email_label', $tc_style_email_label ) ); ?>>
                    <span <?php echo wp_kses_post( tickera_apply_filters( 'tickera_style_email_label_span', $tc_style_email_label_span ) ); ?> class="order_details_title"><?php esc_html_e( 'Order: ', 'tickera-event-ticketing-system' ); ?></span> <?php echo esc_html( $order_id ); ?>
                </label>
            <?php } ?>
            <?php if ( tickera_apply_filters( 'tickera_get_order_details_email_show_order_date', true, $order_id ) == true ) { ?>
                <label <?php echo wp_kses_post( tickera_apply_filters( 'tickera_style_email_label', $tc_style_email_label ) ); ?>>
                    <span <?php echo wp_kses_post( tickera_apply_filters( 'tickera_style_email_label_span', $tc_style_email_label_span ) ); ?> class="order_details_title"><?php esc_html_e( 'Order date: ', 'tickera-event-ticketing-system' ); ?></span> <?php echo esc_html( $order_date ); ?>
                </label>
            <?php } ?>
            <?php if ( tickera_apply_filters( 'tickera_get_order_details_email_show_order_status', true, $order_id ) == true ) { ?>
                <label <?php echo wp_kses_post( tickera_apply_filters( 'tickera_style_email_label', $tc_style_email_label ) ); ?>>
                    <span <?php echo wp_kses_post( tickera_apply_filters( 'tickera_style_email_label_span', $tc_style_email_label_span ) ); ?> class="order_details_title"><?php esc_html_e( 'Order status: ', 'tickera-event-ticketing-system' ); ?></span> <?php echo esc_html( $order_status ); ?>
                </label>
            <?php } ?>
            <?php if ( tickera_apply_filters( 'tickera_get_order_details_email_show_transaction_id', true, $order_id ) == true ) { ?>
                <?php if ( isset( $transaction_id ) && $transaction_id !== '' ) { ?>
                    <label <?php echo wp_kses_post( tickera_apply_filters( 'tickera_style_email_label', $tc_style_email_label ) ); ?>>
                        <span <?php echo wp_kses_post( tickera_apply_filters( 'tickera_style_email_label', $tc_style_email_label_span ) ); ?> class="order_details_title"><?php esc_html_e( 'Transaction ID: ', 'tickera-event-ticketing-system' ); ?></span> <?php echo esc_html( $transaction_id ); ?>
                    </label>
                <?php } ?>
            <?php } ?>
            <?php if ( tickera_apply_filters( 'tickera_get_order_details_email_show_subtitle', true, $order_id ) == true ) { ?>
                <label <?php echo wp_kses_post( tickera_apply_filters( 'tickera_style_email_label', $tc_style_email_label ) ); ?>>
                    <span <?php echo wp_kses_post( tickera_apply_filters( 'tickera_style_email_label_span', $tc_style_email_label_span ) ); ?> class="order_details_title"><?php esc_html_e( 'Subtotal: ', 'tickera-event-ticketing-system' ); ?></span> <?php echo esc_html( $subtotal ); ?>
                </label>
            <?php } ?>
            <?php if ( tickera_apply_filters( 'tickera_get_order_details_email_show_fees', true, $order_id ) == true ) { ?>
                <?php if ( ! isset( $tickera_general_settings[ 'show_fees' ] ) || isset( $tickera_general_settings[ 'show_fees' ] ) && $tickera_general_settings[ 'show_fees' ] == 'yes' ) { ?>
                    <label <?php echo wp_kses_post( tickera_apply_filters( 'tickera_style_email_label', $tc_style_email_label ) ); ?>>
                        <span <?php echo wp_kses_post( tickera_apply_filters( 'tickera_style_email_label_span', $tc_style_email_label_span ) ); ?> class="order_details_title"><?php echo esc_html( @$tickera_general_settings[ 'fees_label' ] ); ?></span> <?php echo esc_html( $fees_total ); ?>
                    </label>
                <?php } ?>
            <?php } ?>
            <?php if ( tickera_apply_filters( 'tickera_get_order_details_email_show_tax', true, $order_id ) == true ) { ?>
                <?php if ( ! isset( $tickera_general_settings[ 'show_tax_rate' ] ) || isset( $tickera_general_settings[ 'show_tax_rate' ] ) && $tickera_general_settings[ 'show_tax_rate' ] == 'yes' ) { ?>
                    <label <?php echo wp_kses_post( tickera_apply_filters( 'tickera_style_email_label', $tc_style_email_label ) ); ?>>
                        <span <?php echo wp_kses_post( tickera_apply_filters( 'tickera_style_email_label_span', $tc_style_email_label_span ) ); ?> class="order_details_title"><?php echo esc_html( @$tickera_general_settings[ 'tax_label' ] ); ?></span> <?php echo esc_html( $tax_total ); ?>
                    </label>
                <?php } ?>
            <?php } ?>
            <?php if ( tickera_apply_filters( 'tickera_get_order_details_email_show_total', true, $order_id ) == true ) { ?>
                <label <?php echo wp_kses_post( tickera_apply_filters( 'tickera_style_email_label', $tc_style_email_label ) ); ?>>
                    <span <?php echo wp_kses_post( tickera_apply_filters( 'tickera_style_email_label_span', $tc_style_email_label_span ) ); ?> class="order_details_title"><?php esc_html_e( 'Total: ', 'tickera-event-ticketing-system' ); ?></span> <?php echo esc_html( $total ); ?>
                </label>
                <?php
            }
            tickera_do_action( 'tickera_get_order_details_email_tickets_table_before', $order_id );

            if ( tickera_apply_filters( 'tickera_get_order_details_email_show_tickets_table', true, $order_id ) == true ) { ?>
                <?php
                if ( 'order_paid' == $order->details->post_status ) {

                    $orders = new \Tickera\TC_Orders();

                    $tickets = get_posts( [
                        'posts_per_page' => -1,
                        'orderby' => 'post_date',
                        'order' => 'ASC',
                        'post_type' => 'tc_tickets_instances',
                        'post_parent' => (int) $order->details->ID
                    ]);

                    $columns = tickera_apply_filters( 'tickera_ticket_table_email_columns', $orders->get_owner_info_fields_front() );
                    $style = '';

                    $style_css_table = 'cellspacing="0" cellpadding="6" style="width: 100%; font-family: Helvetica, Roboto, Arial, sans-serif;" border="1"';
                    $style_css_tr = '';
                    $style_css_td = '';
                    ?>
                    <table class="order-details widefat shadow-table" <?php echo wp_kses_post( tickera_apply_filters( 'tickera_style_css_table', $style_css_table ) ); ?>>
                        <tr <?php echo wp_kses_post( tickera_apply_filters( 'tickera_style_css_tr', $style_css_tr ) ); ?>>
                            <?php foreach ( $columns as $column ) { ?>
                                <?php tickera_do_action( 'tickera_order_details_email_column_title_before_' . $column[ 'id' ] ); ?>
                                <th <?php echo wp_kses_post( tickera_apply_filters( 'tickera_style_css_th', $style_css_td ) ); ?>><?php echo esc_html( $column[ 'field_title' ] ); ?></th>
                                <?php tickera_do_action( 'tickera_order_details_email_column_title_after_' . $column[ 'id' ] ); ?>
                            <?php } ?>
                        </tr>
                        <?php
                        foreach ( $tickets as $ticket ) {
                            $style = ( ' class="alternate"' == $style ) ? '' : ' class="alternate"'; ?>
                            <tr <?php echo wp_kses_post( $style ); ?> <?php echo wp_kses_post( tickera_apply_filters( 'tickera_style_css_tr', $style_css_tr ) ); ?>>
                                <?php foreach ( $columns as $column ) { ?>
                                    <?php tickera_do_action( 'tickera_order_details_email_column_value_before_' . $column[ 'id' ], $ticket ); ?>
                                    <td <?php echo wp_kses_post( tickera_apply_filters( 'tickera_style_css_td', $style_css_td ) ); ?>>
                                        <?php
                                        if ( $column[ 'field_type' ] == 'function' ) {
                                            call_user_func( $column[ 'function' ], $column[ 'field_name' ], ( isset( $column[ 'field_id' ] ) ? $column[ 'field_id' ] : '' ), $ticket->ID );
                                        } else {
                                            if ( $column[ 'post_field_type' ] == 'post_meta' ) {
                                                echo esc_html( get_post_meta( $ticket->ID, $column[ 'field_name' ], true ) );
                                            }
                                            if ( $column[ 'post_field_type' ] == 'ID' ) {
                                                echo esc_html( $ticket->ID );
                                            }
                                        }
                                        ?>
                                    </td>
                                    <?php tickera_do_action( 'tickera_order_details_email_column_value_after_' . $column[ 'id' ], $ticket ); ?>
                                <?php }
                                ?>
                            </tr>
                            <?php tickera_do_action( 'tickera_order_details_email_additional_row', $ticket ); ?>
                            <?php
                        } ?>
                    </table>
                    <?php
                }
            }
            tickera_do_action( 'tickera_get_order_details_email_tickets_table_after', $order_id );
        }

        if ( $return ) {
            return wpautop( ob_get_clean(), true );
        }
    }
}

/**
 * Render Order Detail Table in Frontend
 *
 * @param $order_id
 * @param bool $return
 * @return string
 *
 * Deprecated function "tc_order_details_table_front".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_order_details_table_front' ) ) {

    function tickera_order_details_table_front( $order_id, $return = false ) {

        if ( $return ) {
            ob_start();
        }

        $order = new \Tickera\TC_Order( $order_id );
        $order_is_paid = ( 'order_paid' == $order->details->post_status ) ? true : false;
        $order_is_paid = tickera_apply_filters( 'tickera_order_is_paid', $order_is_paid, $order_id );

        if ( true == $order_is_paid ) {

            $tickets = get_posts( [
                    'posts_per_page' => -1,
                    'orderby' => 'post_date',
                    'order' => 'ASC',
                    'post_type' => 'tc_tickets_instances',
                    'post_parent' => $order->details->ID
                ]
            );

            $style = '';
            $orders = new \Tickera\TC_Orders();
            $columns = tickera_apply_filters( 'tickera_front_ticket_table_columns', $orders->get_owner_info_fields_front() );
            $classes = tickera_apply_filters( 'tickera_order_details_table_front_classes', 'order-details widefat shadow-table' );

            if ( tickera_apply_filters( 'tickera_order_details_table_front_show_tickets_header', true ) == true ) {
                echo wp_kses_post( '<h2>' . __( 'Tickets', 'tickera-event-ticketing-system' ) . '</h2>' );
            }

            tickera_do_action( 'tickera_order_details_table_front_before_table', $order_id, $tickets, $columns, $classes );
            ?>
        <table class="<?php echo esc_attr( $classes ); ?>">
            <tr>
                <?php foreach ( $columns as $column ) : ?>
                    <?php tickera_do_action( 'tickera_order_details_table_front_column_title_before_' . $column[ 'id' ] ); ?>
                    <th><?php echo esc_html( $column[ 'field_title' ] ); ?></th>
                    <?php tickera_do_action( 'tickera_order_details_table_front_column_title_after_' . $column[ 'id' ] ); ?>
                <?php endforeach; ?>
            </tr>
            <?php foreach ( $tickets as $ticket ) : ?>
                <?php $style = ( ' class="alternate"' == $style ) ? '' : ' class="alternate"'; ?>
                <tr <?php echo wp_kses_post( sanitize_text_field( $style ) ); ?>>
                    <?php foreach ( $columns as $column ) : ?>
                        <?php tickera_do_action( 'tickera_order_details_table_front_column_value_before_' . $column[ 'id' ], $ticket ); ?>
                        <td data-column="<?php echo esc_attr( $column[ 'field_title' ] ); ?>"><?php
                            if ( 'function' == $column[ 'field_type' ] ) {
                                $array_of_arguments = array();
                                $array_of_arguments[] = $column[ 'field_name' ];
                                $array_of_arguments[] = ( isset( $column[ 'field_id' ] ) ? $column[ 'field_id' ] : '' );
                                $array_of_arguments[] = $ticket->ID;
                                call_user_func_array( $column[ 'function' ], $array_of_arguments );

                            } else {

                                if ( 'post_meta' == $column[ 'post_field_type' ] ) {
                                    echo esc_html( get_post_meta( $ticket->ID, $column[ 'field_name' ], true ) );

                                } elseif ( 'ID' == $column[ 'post_field_type' ] ) {
                                    echo esc_html( $ticket->ID );
                                }
                            }
                            ?></td>
                        <?php tickera_do_action( 'tickera_order_details_table_front_column_value_after_' . $column[ 'id' ], $ticket ); ?>
                    <?php endforeach; ?>
                </tr>
                <?php tickera_do_action( 'tickera_order_details_table_front_additional_row', $ticket ); ?>
            <?php endforeach; ?>
            </table><?php
            tickera_do_action( 'tickera_order_details_table_front_after_table', $order_id, $tickets, $columns, $classes );
        }

        if ( $return ) {
            return wpautop( ob_get_clean(), true );
        }
    }
}

/**
 * Render order details in Frontend
 *
 * @param string $order_id
 * @param string $order_key
 * @param bool $return
 * @return string
 *
 * Deprecated function "tc_get_order_details_front".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_order_details_front' ) ) {

    function tickera_get_order_details_front( $order_id = '', $order_key = '', $return = false ) {

        if ( $return ) {
            ob_start();
        }

        $tickera_general_settings = get_option( 'tickera_general_setting', false );

        $order = new \Tickera\TC_Order( $order_id );
        $init_order_id = $order_id;

        // Key must match order creation date for security reasons
        if ( $order->details->tc_order_date == $order_key ) {

            switch ( $order->details->post_status ) {

                case 'order_received':
                    $order_status = __( 'Pending Payment', 'tickera-event-ticketing-system' );
                    break;

                case 'order_fraud':
                    $order_status = __( 'Under Review', 'tickera-event-ticketing-system' );
                    break;

                case 'order_paid':
                    $order_status = __( 'Payment Completed', 'tickera-event-ticketing-system' );
                    break;

                case 'trash':
                    $order_status = __( 'Order Deleted', 'tickera-event-ticketing-system' );
                    break;

                case 'order_cancelled':
                    $order_status = __( 'Order Cancelled', 'tickera-event-ticketing-system' );
                    break;

                case 'order_refunded':
                    $order_status = __( 'Order Refunded', 'tickera-event-ticketing-system' );
                    break;

                default:
                    $order_status = $order->details->post_status;
            }

            $fees_total = sanitize_text_field( apply_filters( 'tickera_cart_currency_and_format', $order->details->tc_payment_info[ 'fees_total' ] ) );
            $tax_total = sanitize_text_field( apply_filters( 'tickera_cart_currency_and_format', $order->details->tc_payment_info[ 'tax_total' ] ) );
            $subtotal = sanitize_text_field( apply_filters( 'tickera_cart_currency_and_format', $order->details->tc_payment_info[ 'subtotal' ] ) );
            $total = sanitize_text_field( apply_filters( 'tickera_cart_currency_and_format', $order->details->tc_payment_info[ 'total' ] ) );

            $transaction_id = isset( $order->details->tc_payment_info[ 'transaction_id' ] ) ? sanitize_text_field( $order->details->tc_payment_info[ 'transaction_id' ] ) : '';
            $order_id = strtoupper( $order->details->post_name );
            $order_date = $payment_date = tickera_apply_filters( 'tickera_order_date', tickera_format_date( $order->details->tc_order_date, true ) );

            $discounts = new \Tickera\TC_Discounts();
            $discount_total = $discounts->get_discount_total_by_order( $order->details->ID );
            ?>
            <label id="order_title"><span class="order_details_title"><?php esc_html_e( 'Order: ', 'tickera-event-ticketing-system' ); ?></span> <?php echo esc_html( $order_id ); ?></label>
            <label id="order_date"><span class="order_details_title"><?php esc_html_e( 'Order date: ', 'tickera-event-ticketing-system' ); ?></span> <?php echo esc_html( $order_date ); ?></label>
            <label id="order_status"><span class="order_details_title"><?php esc_html_e( 'Order status: ', 'tickera-event-ticketing-system' ); ?></span> <?php echo esc_html( $order_status ); ?></label>
            <label id="order_subtotal"><span class="order_details_title"><?php esc_html_e( 'Subtotal: ', 'tickera-event-ticketing-system' ); ?></span> <?php echo esc_html( $subtotal ); ?></label>
            <?php if ( $discount_total !== 0 ) : ?>
                <?php $order_discount_code = get_post_meta( $order->details->ID, 'tc_discount_code', true ); ?>
                <label id="order_discount" class="tc_order_details_discount_value"><span class="order_details_title"><?php esc_html_e( 'Discount: ', 'tickera-event-ticketing-system' ); ?></span> <?php echo esc_html( tickera_get_order_discount_info( '', $order->details->ID ) ); ?></label>
                <label id="order_discount_code" class="tc_order_details_discount_code"><span class="order_details_title"><?php esc_html_e( 'Discount code: ', 'tickera-event-ticketing-system' ); ?></span> <?php echo esc_html( $order_discount_code ); ?></label>
            <?php endif; ?>
            <?php if ( ! isset( $tickera_general_settings[ 'show_fees' ] ) || isset( $tickera_general_settings[ 'show_fees' ] ) && 'yes' == $tickera_general_settings[ 'show_fees' ] ) : ?>
                <label id="order_fees"><span class="order_details_title"><?php echo esc_html( isset( $tickera_general_settings[ 'fees_label' ] ) ? $tickera_general_settings[ 'fees_label' ] : __( 'Fees', 'tickera-event-ticketing-system' ) ); ?></span> <?php echo esc_html( $fees_total ); ?></label>
            <?php endif; ?>
            <?php if ( ! isset( $tickera_general_settings[ 'show_tax_rate' ] ) || isset( $tickera_general_settings[ 'show_tax_rate' ] ) && 'yes' == $tickera_general_settings[ 'show_tax_rate' ] ) : ?>
                <label id="order_tax_rate"><span class="order_details_title"><?php echo esc_html( isset( $tickera_general_settings[ 'tax_label' ] ) ? $tickera_general_settings[ 'tax_label' ] : __( 'Tax', 'tickera-event-ticketing-system' ) ); ?></span> <?php echo esc_html( $tax_total ); ?></label>
            <?php endif; ?>
            <hr/>
            <label id="order_total"><span class="order_details_title"><?php esc_html_e( 'Total: ', 'tickera-event-ticketing-system' ); ?></span> <?php echo esc_html( $total ); ?></label>
            <?php

            // Print Tickets Table if the return value is true.
            tickera_order_details_table_front( $init_order_id, ! $return );

        } else {
            esc_html_e( "You don't have required permissions to access this page.", 'tickera-event-ticketing-system' );
        }

        tickera_do_action( 'tickera_after_order_details', $order_id );

        if ( $return ) {
            return wpautop( ob_get_clean(), true );
        }
    }
}

/**
 * Generate Tables for Order details
 * @param $order_id
 *
 * Deprecated function "tc_get_order_details_buyer_custom_fields".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_order_details_buyer_custom_fields' ) ) {

    function tickera_get_order_details_buyer_custom_fields( $order_id ) {

        $orders = new \Tickera\TC_Orders();
        $fields = \Tickera\TC_Orders::get_order_fields();
        $order = new \Tickera\TC_Order( (int) $order_id );
        $post_id = (int) $order_id;
        ?>

        <p class="form-field form-field-wide">
        <h4><?php esc_html_e( 'Buyer Extras', 'tickera-event-ticketing-system' ); ?></h4>

        <table class="order-table">
            <tbody>
            <?php foreach ( $fields as $field ) { ?>
                <?php if ( $orders->is_valid_order_field_type( $field[ 'field_type' ] ) ) { ?>

                    <tr valign="top">
                        <?php if ( $field[ 'field_type' ] !== 'separator' ) { ?>
                            <th scope="row"><label for="<?php echo esc_attr( $field[ 'field_name' ] ); ?>"><?php echo esc_html( $field[ 'field_title' ] ); ?></label>
                            </th>
                        <?php } ?>
                        <td <?php echo esc_attr( $field[ 'field_type' ] == 'separator' ? 'colspan="2"' : '' ); ?>>
                            <?php
                            tickera_do_action( 'tickera_before_orders_field_type_check' );
                            if ( $field[ 'field_type' ] == 'ID' ) {
                                echo esc_html( $order->details->{$field[ 'post_field_type' ]} );
                            }

                            if ( $field[ 'field_type' ] == 'function' ) {
                                $array_of_arguments = array();
                                $array_of_arguments[] = $field[ 'field_name' ];
                                if ( isset( $post_id ) ) {
                                    $array_of_arguments[] = $post_id;
                                }
                                if ( isset( $field[ 'id' ] ) ) {
                                    $array_of_arguments[] = $field[ 'id' ];
                                }

                                call_user_func_array( $field[ 'function' ], $array_of_arguments );
                            }
                            ?>
                            <?php if ( $field[ 'field_type' ] == 'text' ) { ?>
                                <input type="text" class="regular-<?php echo esc_attr( $field[ 'field_type' ] ); ?>"
                                       value="<?php
                                       if ( isset( $order ) ) {
                                       if ( $field[ 'post_field_type' ] == 'post_meta' ) {
                                           echo esc_attr( isset( $order->details->{$field[ 'field_name' ]} ) ? $order->details->{$field[ 'field_name' ]} : '' );
                                       } else {
                                           echo esc_attr( $order->details->{$field[ 'post_field_type' ]} );
                                       } ?>" id="<?php echo esc_attr( $field[ 'field_name' ] );
                                } ?>" name="<?php echo esc_attr( $field[ 'field_name' ] . '_' . $field[ 'post_field_type' ] ); ?>">
                            <?php } ?>
                            <?php if ( $field[ 'field_type' ] == 'separator' ) { ?>
                                <hr/>
                            <?php } ?>
                            <?php tickera_do_action( 'tickera_after_orders_field_type_check' ); ?>
                        </td>
                    </tr>
                    <?php
                }
            }
            tickera_do_action( 'tickera_after_order_details_fields' );
            ?>
            </tbody>
        </table>
        </p>
        <?php
    }
}

/**
 * Generates Table for Ticket Instance(s) and contents
 * @param string $field_name
 * @param string $post_id
 *
 * Deprecated function "tc_get_order_event".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_order_event' ) ) {

    function tickera_get_order_event( $field_name = '', $post_id = '' ) {

        $order_status = get_post_status( $post_id );
        $order_status = $order_status == 'trash' ? 'trash' : 'publish';
        $orders = new \Tickera\TC_Orders();

        $user_id = get_current_user_id();
        $order_id = get_the_title( $post_id );

        $cart_contents = tickera_apply_filters( 'tickera_order_cart_contents', get_post_meta( $post_id, 'tc_cart_contents', true ), $post_id );
        $cart_info = tickera_apply_filters( 'tickera_order_cart_info', get_post_meta( $post_id, 'tc_cart_info', true ), $post_id );

        $owner_data = isset( $cart_info[ 'owner_data' ] ) ? $cart_info[ 'owner_data' ] : array();
        $tickets = is_array( $cart_contents ) ? count( $cart_contents ) : 0;

        $args = array(
            'posts_per_page' => -1,
            'orderby' => 'post_date',
            'order' => 'ASC',
            'post_type' => 'tc_tickets_instances',
            'post_status' => $order_status, //array( 'trash', 'publish' ),
            'post_parent' => $post_id
        );

        $tickets = get_posts( $args );
        $columns = $orders->get_owner_info_fields();
        $columns = tickera_apply_filters( 'tickera_order_details_owner_columns', $columns );
        $style = '';
        ?>
        <table class="order-details widefat shadow-table">
            <tr>
                <?php
                foreach ( $columns as $column ) { ?>
                    <th><?php echo esc_html( $column[ 'field_title' ] ); ?></th>
                <?php } ?>
            </tr>
            <?php
            $ticket_summary_fields = [ 'ticket_subtotal', 'ticket_discount', 'ticket_fee', 'ticket_tax', 'ticket_total' ];
            foreach ( $tickets as $ticket ) {
                $style = ( ' class="alternate"' == $style ) ? '' : ' class="alternate"';  ?>
                <tr <?php echo wp_kses( $style, [ 'class' => [] ] ); ?>>
                    <?php foreach ( $columns as $column ) { ?>
                        <td class="<?php echo esc_attr( $column[ 'field_name' ] ); ?>"
                            data-id="<?php echo esc_attr( $column[ 'field_name' ] == 'ID' ? (int) $ticket->ID : '' ); ?>">
                            <?php
                            if ( $column[ 'field_type' ] == 'function' ) {
                                call_user_func( $column[ 'function' ], $column[ 'field_name' ], ( isset( $column[ 'field_id' ] ) ? $column[ 'field_id' ] : '' ), $ticket->ID );

                            } else {
                                if ( $column[ 'post_field_type' ] == 'post_meta' ) {
                                    $value = get_post_meta( $ticket->ID, $column[ 'field_name' ], true );

                                    if ( in_array( $column[ 'field_name' ], $ticket_summary_fields ) ) {
                                        $value = esc_html( apply_filters( 'tickera_cart_currency_and_format', $value ) );
                                    }

                                    if ( empty( $value ) ) {
                                        echo esc_html( '-' );
                                    } else {
                                        echo esc_html( $value );
                                    }
                                }
                                if ( $column[ 'post_field_type' ] == 'ID' ) {
                                    echo esc_html( $ticket->ID );
                                }
                            }
                            ?>
                        </td>
                    <?php }
                    ?>
                </tr>
                <?php
            }
            ?>
        </table>
        <?php if ( count( $tickets ) == 0 && is_array( $cart_contents ) && count( $cart_contents ) > 0 ) { ?>
            <div class="tc_order_tickets_warning">
            <?php esc_html_e( 'We can\'t find any ticket associated with this order. It seems that attendee info / ticket is deleted.', 'tickera-event-ticketing-system' ); ?>
            </div><?php
        }
    }
}

/**
 * Deprecated function "tc_get_order_date".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_order_date' ) ) {

    function tickera_get_order_date( $field_name = '', $post_id = '' ) {
        $value = get_post_meta( $post_id, $field_name, true );
        echo esc_html( tickera_format_date( $value ) );
    }
}

/**
 * Deprecated function "tc_get_order_tickets_info".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_order_tickets_info' ) ) {
    function tickera_get_order_tickets_info( $field_name = '', $post_id = '' ) {}
}

if ( ! function_exists( 'tickera_is_payment_gateway_active' ) ) {

    function tickera_is_payment_gateway_active( string $gateway_name ) {

        $settings = get_option( 'tickera_settings' );
        $active_gateways = isset( $settings[ 'gateways' ] ) ? $settings[ 'gateways' ][ 'active' ] : [];

        if ( in_array( $gateway_name, $active_gateways ) ) {
            return true;
        }

        return false;
    }
}

if ( ! function_exists( 'tickera_get_order_payment_plugin_name' ) ) {

    function tickera_get_order_payment_plugin_name( string $order_title, $order_id = '') {

        if ( ! $order_id ) {
            $order = tickera_get_order_id_by_name( $order_title );
            $order_id = $order && isset( $order->ID ) ? $order->ID : null;
        }
                
        if ( $order_id ) {
            $order = new \Tickera\TC_Order( $order_id );
            $cart_info = $order->details->tc_cart_info;
            $gateway = isset( $cart_info ) ? $cart_info[ 'gateway' ] : '';
            return $gateway;
        }

        return '';
    }
}

/**
 * Deprecated function "tc_get_order_gateway".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_order_gateway' ) ) {

    function tickera_get_order_gateway( $field_name = '', $post_id = '' ) {
        $order = new \Tickera\TC_Order( $post_id );
        echo esc_html( $order->details->tc_cart_info[ 'gateway_admin_name' ] );
    }
}

/**
 * Deprecated function "tc_get_order_transaction_id".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_order_transaction_id' ) ) {

    function tickera_get_order_transaction_id( $field_name = '', $post_id = '' ) {
        $order = new \Tickera\TC_Order( $post_id );
        echo esc_html( $order->details->tc_payment_info[ 'transaction_id' ] );
    }
}

/**
 * Deprecated function "tc_get_order_discount_info".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_order_discount_info' ) ) {

    function tickera_get_order_discount_info( $field_name = '', $post_id = '' ) {
        $discounts = new \Tickera\TC_Discounts();
        $discount_total = $discounts->get_discount_total_by_order( $post_id );
        echo esc_html( ( $discount_total > 0 ) ? esc_html( apply_filters( 'tickera_cart_currency_and_format', $discount_total ) ) : '-' );
    }
}

/**
 * Deprecated function "tc_get_order_total".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_order_total' ) ) {

    function tickera_get_order_total( $field_name = '', $post_id = '' ) {
        global $tc;
        $order = new \Tickera\TC_Order( $post_id );
        echo esc_html( apply_filters( 'tickera_cart_currency_and_format', $order->details->tc_payment_info[ 'total' ] ) );
    }
}

/**
 * Deprecated function "tc_get_order_subtotal".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_order_subtotal' ) ) {

    function tickera_get_order_subtotal( $field_name = '', $post_id = '' ) {
        global $tc;
        $order = new \Tickera\TC_Order( $post_id );
        $payment_info = isset( $order->details->tc_payment_info ) ? $order->details->tc_payment_info : [];
        echo esc_html( apply_filters( 'tickera_cart_currency_and_format', ( isset( $payment_info ) ? $payment_info[ 'subtotal' ] : '' ) ) );
    }
}

/**
 * Deprecated function "tc_get_order_fees_total".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_order_fees_total' ) ) {

    function tickera_get_order_fees_total( $field_name = '', $post_id = '' ) {
        global $tc;
        $order = new \Tickera\TC_Order( $post_id );
        echo esc_html( apply_filters( 'tickera_cart_currency_and_format', $order->details->tc_payment_info[ 'fees_total' ] ) );
    }
}

/**
 * Deprecated function "tc_get_order_tax_total".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_order_tax_total' ) ) {

    function tickera_get_order_tax_total( $field_name = '', $post_id = '' ) {
        global $tc;
        $order = new \Tickera\TC_Order( $post_id );
        echo esc_html( apply_filters( 'tickera_cart_currency_and_format', $order->details->tc_payment_info[ 'tax_total' ] ) );
    }
}

/**
 * Deprecated function "tc_resend_order_confirmation_email".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_resend_order_confirmation_email' ) ) {

    function tickera_resend_order_confirmation_email( $field_name = '', $post_id = '' ) {
        if ( get_post_status( $post_id ) == 'order_paid' ) {
            global $tc;
            echo wp_kses_post( '<a href="#" id="tc_order_resend_confirmation_email">' . esc_html__( 'Resend order confirmation e-mail', 'tickera-event-ticketing-system' ) . '</a>' );
        }
    }
}

/**
 * Deprecated function "tc_order_ipn_messages".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_order_ipn_messages' ) ) {

    function tickera_order_ipn_messages( $field_name = '', $post_id = '' ) {

        $notes = \Tickera\TC_Order::get_order_notes( $post_id );
        if ( isset( $notes ) && isset( $notes[ 'tc_order_notes' ] ) && count( $notes[ 'tc_order_notes' ] ) > 0 ) {
            ?>
            <div class="tc_order_notes_title"><?php esc_html_e( 'Order Notes:', 'tickera-event-ticketing-system' ); ?></div>
            <ul class="tc_order_notes">
                <?php
                foreach ( $notes[ 'tc_order_notes' ] as $note ) {
                    ?>
                    <li rel="<?php echo esc_attr( absint( $note[ 'id' ] ) ); ?>" class="note">
                        <div class="note_content">
                            <?php echo wp_kses_post( wpautop( wptexturize( $note[ 'note' ] ) ) ); ?>
                        </div>
                        <p class="meta">
                            <abbr class="exact-date" title="<?php echo esc_attr( $note[ 'created_at' ] ); ?>"><?php echo esc_html( $note[ 'note_author' ] ); ?>, <?php echo esc_html( $note[ 'created_at' ] ); ?></abbr>
                        </p>
                    </li>
                    <?php
                }
                ?>
            </ul><!--tc_order_notes-->
            <?php
        }
    }
}

/**
 * Deprecated function "tc_get_order_download_tickets_link".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_order_download_tickets_link' ) ) {
    function tickera_get_order_download_tickets_link( $field_name = '', $post_id = '' ) {}
}

/**
 * Deprecated function "tc_get_ticket_type_form_field".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_ticket_type_form_field' ) ) {

    function tickera_get_ticket_type_form_field( $field_name, $field_type, $ticket_type_id, $ticket_type_count ) { ?>
        <div class="tc-hidden"><input type="hidden" name="owner_data_<?php echo esc_attr( $field_name . '_' . $field_type ); ?>[<?php echo esc_attr( (int) $ticket_type_id ); ?>][]" value="<?php echo esc_attr( (int) $ticket_type_id ); ?>"/></div>
    <?php }
}

/**
 * Render ticket fees drop down field in better ticket types
 * Admin Dashboard: Tickera Ticket Types
 *
 * @param string $field_name
 * @param string $post_id
 *
 * Deprecated function "tc_get_ticket_fee_type".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_ticket_fee_type' ) ) {

    function tickera_get_ticket_fee_type( $field_name = '', $post_id = '' ) {
        $currently_selected = ( $post_id !== '' ) ? get_post_meta( $post_id, $field_name, true ) : ''; ?>
    <select name="<?php echo esc_attr( $field_name ); ?>_post_meta">
        <option value="fixed" <?php selected( $currently_selected, 'fixed', true ); ?>><?php esc_html_e( 'Fixed', 'tickera-event-ticketing-system' ); ?></option>
        <option value="percentage" <?php selected( $currently_selected, 'percentage', true ); ?>><?php esc_html_e( 'Percentage', 'tickera-event-ticketing-system' ); ?></option>
        </select><?php
    }
}

/**
 * Event dates in Post metabox.
 * Previously in publish section.
 *
 * @param string $field_name
 * @param string $post_id
 * @param string $field
 * @since 3.5.1.2
 *
 * Deprecated function "tc_get_event_dates_fields".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_event_dates_fields' ) ) {

    function tickera_get_event_dates_fields( $field_name = '', $post_id = '', $field = '' ) {
        $event = new \Tickera\TC_Event( $post_id );
        $start = isset( $event->details ) ? $event->details->event_date_time : '';
        $end = isset( $event->details ) ? $event->details->event_end_date_time : '';
        ?>
        <label class="tc-metabox-field event_date_time">
            <div>
                <span><?php esc_html_e( 'Start date & time', 'tickera-event-ticketing-system' ); ?></span>
                <input type="text" class="regular-text" value="<?php echo esc_attr( $start ); ?>" id="event_date_time" name="event_date_time_post_meta" placeholder="">
            </div>
        </label>
        <br/>
        <label class="tc-metabox-field event_end_date_time">
            <div>
                <span><?php esc_html_e( 'End date & time', 'tickera-event-ticketing-system' ); ?></span>
                <input type="text" class="regular-text" value="<?php echo esc_attr( $end ); ?>" id="event_end_date_time" name="event_end_date_time_post_meta" placeholder="">
            </div>
        </label>
    <?php }
}

/**
 * Event Misc in Post metabox.
 * Previously in publish section.
 *
 * Fields:
 * Show tickets automatically
 * Hide event after expiration
 *
 * @param string $field_name
 * @param string $post_id
 * @param string $field
 * @since 3.5.1.2
 *
 * Deprecated function "tc_get_event_misc_fields".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_event_misc_fields' ) ) {

    function tickera_get_event_misc_fields( $field_name = '', $post_id = '', $field = '' ) {
        $show_tickets_automatically = (int) get_post_meta( $post_id, 'show_tickets_automatically', true );
        $hide_event_after_expiration = (int) get_post_meta( $post_id, 'hide_event_after_expiration', true );
        ?>
        <label class="tc-metabox-field" for="show_tickets_automatically">
            <input type="checkbox" id="show_tickets_automatically" name="show_tickets_automatically_post_meta" value="1" <?php checked( $show_tickets_automatically, true, true ); ?> />
            <span><?php esc_html_e( 'Show tickets automatically', 'tickera-event-ticketing-system' ); ?></span>
        </label>
        <br/>
        <label class="tc-metabox-field" for="hide_event_after_expiration">
            <input type="checkbox" id="hide_event_after_expiration" name="hide_event_after_expiration_post_meta" value="1" <?php checked( $hide_event_after_expiration, true, true ); ?> />
            <?php esc_html_e( 'Hide event after expiration', 'tickera-event-ticketing-system' ); ?>
        </label>
    <?php }
}

/**
 * Deprecated function "get_limit_checkins_fields".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_limit_checkins_fields' ) ) {

    function tickera_get_limit_checkins_fields( $field_name = '', $post_id = '' ) {

        $enable = get_post_meta( $post_id, tickera_apply_filters( 'tickera_checkins_time_basis_field_name', $field_name, false, $post_id ), true );
        $enable = ( $enable ) ? sanitize_key( $enable ) : 'no';

        $time_basis = get_post_meta( $post_id, tickera_apply_filters( 'tickera_checkins_time_basis_type_field_name', 'checkins_time_basis_type', false, $post_id ), true );
        $time_basis = ( $time_basis ) ? $time_basis : 'hour';

        $calendar_basis = get_post_meta( $post_id, tickera_apply_filters( 'tickera_checkins_time_calendar_basis_field_name', 'checkins_time_calendar_basis', false, $post_id ), true );
        $calendar_basis = $calendar_basis ? $calendar_basis : 'no';

        $allowed_checkin = get_post_meta( $post_id, tickera_apply_filters( 'tickera_allowed_checkins_per_time_basis_field_name', 'allowed_checkins_per_time_basis', false, $post_id ), true );
        ?>
        <label><input type="radio" name="<?php echo esc_attr( $field_name ) . '_post_meta'; ?>" class="<?php echo esc_attr( $field_name ) . '_post_meta'; ?> has_conditional" value="yes" <?php checked( $enable, 'yes', true ); ?>/><?php esc_html_e( 'Yes', 'tickera-event-ticketing-system' ); ?></label>
        <label><input type="radio" name="<?php echo esc_attr( $field_name ) . '_post_meta'; ?>" class="<?php echo esc_attr( $field_name ) . '_post_meta'; ?> has_conditional" value="no" <?php checked( $enable, 'no', true ); ?>/><?php esc_html_e( 'No', 'tickera-event-ticketing-system' ); ?></label><br/>
        <label class="tc_conditional" data-condition-field_name="<?php echo esc_attr( $field_name ) . '_post_meta'; ?>" data-condition-field_type="radio" data-condition-value="no" data-condition-action="hide">
            <br/>
            <input type="number" id="allowed_checkins_per_time_basis_field" name="allowed_checkins_per_time_basis_post_meta" value="<?php echo esc_attr( $allowed_checkin ); ?>" number="true" placeholder="<?php esc_html_e( 'Unlimited', 'tickera-event-ticketing-system' ); ?>"/>
            <span><?php esc_html_e( 'Check-ins per: ', 'tickera-event-ticketing-system' ); ?></span>
            <select name="checkins_time_basis_type_post_meta" class="checkins_time_basis_type_post_meta has_conditional">
                <option value="hour" <?php selected( $time_basis, 'hour', true ); ?>><?php esc_html_e( 'Hour', 'tickera-event-ticketing-system' ); ?></option>
                <option value="day" <?php selected( $time_basis, 'day', true ); ?>><?php esc_html_e( 'Day', 'tickera-event-ticketing-system' ); ?></option>
                <option value="week" <?php selected( $time_basis, 'week', true ); ?>><?php esc_html_e( 'Week', 'tickera-event-ticketing-system' ); ?></option>
                <option value="month" <?php selected( $time_basis, 'month', true ); ?>><?php esc_html_e( 'Month', 'tickera-event-ticketing-system' ); ?></option>
            </select>
            <select name="checkins_time_calendar_basis_post_meta" class="tc_conditional" data-condition-field_name="checkins_time_basis_type_post_meta" data-condition-field_type="select" data-condition-value="hour" data-condition-action="hide">
                <option value="no" <?php selected( $calendar_basis, 'no', true ); ?>><?php esc_html_e( '24 hours basis', 'tickera-event-ticketing-system' ); ?></option>
                <option value="yes" <?php selected( $calendar_basis, 'yes', true ); ?>><?php esc_html_e( 'Calendar day basis (resets at midnight)', 'tickera-event-ticketing-system' ); ?></option>
            </select>
        </label>
    <?php }
}

/**
 * Render fields for ticket selling dates.
 * Admin Dashboard > Tickera > Ticket Types
 * @param string $field_name
 * @param string $post_id
 *
 * Deprecated function "tc_get_ticket_availability_dates".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_ticket_availability_dates' ) ) {

    function tickera_get_ticket_availability_dates( $field_name = '', $post_id = '' ) {

        if ( $post_id !== '' ) {

            // ticket_availability ( Could be open_ended, range )
            $currently_selected = get_post_meta( $post_id, $field_name, true );
            if ( empty( $currently_selected ) )
                $currently_selected = 'open_ended';

            $from_date = get_post_meta( $post_id, '_ticket_availability_from_date', true );
            $to_date = get_post_meta( $post_id, '_ticket_availability_to_date', true );

        } else {

            $currently_selected = 'open_ended';
            $from_date = '';
            $to_date = '';
        } ?>
        <label><input type="radio" name="_ticket_availability_post_meta" value="open_ended" <?php checked( $currently_selected, 'open_ended', true ); ?> /><?php esc_html_e( 'Open-ended', 'tickera-event-ticketing-system' ); ?></label><br/><br/>
        <label><input type="radio" name="_ticket_availability_post_meta" value="range" <?php checked( $currently_selected, 'range', true ); ?> /><?php esc_html_e( 'During selected date range', 'tickera-event-ticketing-system' ); ?></label><br/><br/>
        <label><?php esc_html_e( 'From', 'tickera-event-ticketing-system' ); ?> <input type="text" value="<?php echo esc_attr( $from_date ); ?>" name="_ticket_availability_from_date_post_meta" class="tc_date_field"/></label>
        <label><?php esc_html_e( 'To', 'tickera-event-ticketing-system' ); ?> <input type="text" value="<?php echo esc_attr( $to_date ); ?>" name="_ticket_availability_to_date_post_meta" class="tc_date_field"/></label><?php
    }
}

/**
 * Render fields for ticket's available checkin dates.
 * Admin Dashboard: Tickera Ticket Types
 * @param string $field_name
 * @param string $post_id
 *
 * Deprecated function "tc_get_ticket_checkin_availability_dates".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_ticket_checkin_availability_dates' ) ) {

    function tickera_get_ticket_checkin_availability_dates( $field_name = '', $post_id = '' ) {

        if ( $post_id !== '' ) {

            // ticket_checkin_availability ( Could be open_ended, range )
            $currently_selected = get_post_meta( $post_id, $field_name, true );
            if ( empty( $currently_selected ) ) {
                $currently_selected = 'open_ended';
            }

            $from_date = get_post_meta( $post_id, '_ticket_checkin_availability_from_date', true );
            $to_date = get_post_meta( $post_id, '_ticket_checkin_availability_to_date', true );

        } else {
            $currently_selected = 'open_ended';
            $from_date = '';
            $to_date = '';
        }

        $days_selected = get_post_meta( $post_id, '_time_after_order_days', true );
        $hours_selected = get_post_meta( $post_id, '_time_after_order_hours', true );
        $minutes_selected = get_post_meta( $post_id, '_time_after_order_minutes', true );
        $days_selected_after_checkin = get_post_meta( $post_id, '_time_after_first_checkin_days', true );
        $hours_selected_after_checkin = get_post_meta( $post_id, '_time_after_first_checkin_hours', true );
        $minutes_selected_after_checkin = get_post_meta( $post_id, '_time_after_first_checkin_minutes', true ); ?>

        <label><input type="radio" name="_ticket_checkin_availability_post_meta" value="open_ended" <?php checked( $currently_selected, 'open_ended', true ); ?> /><?php esc_html_e( 'Open-ended', 'tickera-event-ticketing-system' ); ?></label><br/><br/>
        <label><input type="radio" name="_ticket_checkin_availability_post_meta" value="range" <?php checked( $currently_selected, 'range', true ); ?> /><?php esc_html_e( 'During selected date range', 'tickera-event-ticketing-system' ); ?></label><br/><br/>
        <label><?php esc_html_e( 'From', 'tickera-event-ticketing-system' ); ?> <input type="text" value="<?php echo esc_attr( $from_date ); ?>" name="_ticket_checkin_availability_from_date_post_meta" class="tc_date_field"/></label>
        <label><?php esc_html_e( 'To', 'tickera-event-ticketing-system' ); ?> <input type="text" value="<?php echo esc_attr( $to_date ); ?>" name="_ticket_checkin_availability_to_date_post_meta" class="tc_date_field"/></label><br/><br/>
        <label><input type="radio" name="_ticket_checkin_availability_post_meta" value="time_after_order" <?php checked( $currently_selected, 'time_after_order', true ); ?> /><?php esc_html_e( 'Within the following time after order is placed', 'tickera-event-ticketing-system' ); ?></label><br/><br/>
        <label><?php esc_html_e( 'Days', 'tickera-event-ticketing-system' ); ?>
            <select name="_time_after_order_days_post_meta" id="time_after_order_days">
                <?php for ( $day = tickera_apply_filters( 'tickera_ticket_checkin_availability_time_after_order_day_min', 0 ); $day <= tickera_apply_filters( 'tickera_ticket_checkin_availability_time_after_order_day_max', 365 ); $day++ ) { ?>
                    <option value="<?php echo esc_attr( $day ); ?>" <?php selected( $day, $days_selected, true ); ?>><?php echo esc_html( $day ); ?></option>
                <?php } ?>
            </select>
        </label>
        <label>
            <?php esc_html_e( 'Hours', 'tickera-event-ticketing-system' ); ?>
            <select name="_time_after_order_hours_post_meta" id="time_after_order_hours">
                <?php for ( $hour = tickera_apply_filters( 'tickera_ticket_checkin_availability_time_after_order_hour_min', 0 ); $hour <= tickera_apply_filters( 'tickera_ticket_checkin_availability_time_after_order_hour_max', 24 ); $hour++ ) { ?>
                    <option value="<?php echo esc_attr( $hour ); ?>" <?php selected( $hour, $hours_selected, true ); ?>><?php echo esc_html( $hour ); ?></option>
                <?php } ?>
            </select>
        </label>
        <label>
            <?php esc_html_e( 'Minutes', 'tickera-event-ticketing-system' ); ?>
            <select name="_time_after_order_minutes_post_meta" id="time_after_order_minutes">
                <?php for ( $minute = tickera_apply_filters( 'tickera_ticket_checkin_availability_time_after_order_minute_min', 0 ); $minute <= tickera_apply_filters( 'tickera_ticket_checkin_availability_time_after_order_minute_max', 60 ); $minute++ ) { ?>
                    <option value="<?php echo esc_attr( $minute ); ?>" <?php selected( $minute, $minutes_selected, true ); ?>><?php echo esc_html( $minute ); ?></option>
                <?php } ?>
            </select>
        </label><br/><br/>
        <label><input type="radio" name="_ticket_checkin_availability_post_meta" value="time_after_first_checkin" <?php checked( $currently_selected, 'time_after_first_checkin', true ); ?> /><?php esc_html_e( 'Within the following time after first check-in', 'tickera-event-ticketing-system' ); ?></label><br/><br/>
        <label>
            <?php esc_html_e( 'Days', 'tickera-event-ticketing-system' ); ?>
            <select name="_time_after_first_checkin_days_post_meta" id="time_after_first_checkin_days">
                <?php for ( $day = tickera_apply_filters( 'tickera_ticket_checkin_availability_time_after_first_checkin_day_min', 0 ); $day <= tickera_apply_filters( 'tickera_ticket_checkin_availability_time_after_first_checkin_day_max', 365 ); $day++ ) { ?>
                    <option value="<?php echo esc_attr( $day ); ?>" <?php selected( $day, $days_selected_after_checkin, true ); ?>><?php echo esc_html( $day ); ?></option>
                <?php } ?>
            </select>
        </label>
        <label>
            <?php esc_html_e( 'Hours', 'tickera-event-ticketing-system' ); ?>
            <select name="_time_after_first_checkin_hours_post_meta" id="time_after_first_checkin_hours">G
                <?php for ( $hour = tickera_apply_filters( 'tickera_ticket_checkin_availability_time_after_first_checkin_hour_min', 0 ); $hour <= tickera_apply_filters( 'tickera_ticket_checkin_availability_time_after_first_checkin_hour_max', 24 ); $hour++ ) { ?>
                    <option value="<?php echo esc_attr( $hour ); ?>" <?php selected( $hour, $hours_selected_after_checkin, true ); ?>><?php echo esc_html( $hour ); ?></option>
                <?php } ?>
            </select>
        </label>
        <label>
            <?php esc_html_e( 'Minutes', 'tickera-event-ticketing-system' ); ?>
            <select name="_time_after_first_checkin_minutes_post_meta" id="time_after_first_checkin_minutes">
                <?php for ( $minute = tickera_apply_filters( 'tickera_ticket_checkin_availability_time_after_first_checkin_minute_min', 0 ); $minute <= tickera_apply_filters( 'tickera_ticket_checkin_availability_time_after_first_checkin_minute_max', 60 ); $minute++ ) { ?>
                    <option value="<?php echo esc_attr( $minute ); ?>" <?php selected( $minute, $minutes_selected_after_checkin, true ); ?>><?php echo esc_html( $minute ); ?></option>
                <?php } ?>
            </select>
        </label><br/><br/>
        <label><input type="radio" name="_ticket_checkin_availability_post_meta" value="upon_event_starts" <?php checked( $currently_selected, 'upon_event_starts', true ); ?> /><?php esc_html_e( 'When the event starts', 'tickera-event-ticketing-system' ); ?></label><br/><br/><?php
    }
}

/**
 * Render field for Ticket's check-out availability.
 * Admin Dashboard: Tickera Ticket Types
 * @param string $field_name
 * @param string $post_id
 *
 * Deprecated function "tc_get_ticket_allow_checkouts".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_ticket_allow_checkouts' ) ) {

    function tickera_get_ticket_allow_checkouts( $field_name = '', $post_id = '' ) {
        $currently_selected = ( $post_id !== '' ) ? get_post_meta( $post_id, $field_name, true ) : 'no';
        $currently_selected = ( $currently_selected ) ? $currently_selected : 'no'; ?>
        <label for="<?php echo esc_attr( $field_name ); ?>"><input type="radio" id="<?php echo esc_attr( $field_name ); ?>" name="<?php echo esc_attr( $field_name ); ?>_post_meta" value="yes" <?php checked( $currently_selected, 'yes', true ); ?>/><?php esc_html_e( 'Yes', 'tickera-event-ticketing-system' ) ?></label>
    <label for="<?php echo esc_attr( $field_name ); ?>"><input type="radio" id="<?php echo esc_attr( $field_name ); ?>" name="<?php echo esc_attr( $field_name ); ?>_post_meta" value="no" <?php checked( $currently_selected, 'no', true ); ?>/><?php esc_html_e( 'No', 'tickera-event-ticketing-system' ) ?></label><?php
    }
}

/**
 * Deprecated function "tc_get_ticket_templates_array".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_ticket_templates_array' ) ) {

    function tickera_get_ticket_templates_array() {

        $ticket_templates = array();
        $wp_templates_search = new \Tickera\TC_Templates_Search( '', '', -1 );

        foreach ( $wp_templates_search->get_results() as $template ) {
            $template_obj = new \Tickera\TC_Event( $template->ID );
            $template_object = $template_obj->details;
            $ticket_templates[ $template_object->ID ] = $template_object->post_title;
        }

        return $ticket_templates;
    }
}

/**
 * Render ticket's template dropdown field in better ticket types.
 * Admin Dashboard: Tickera Ticket Types
 * @param string $field_name
 * @param string $post_id
 *
 * Deprecated function "tc_get_ticket_templates".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_ticket_templates' ) ) {

    function tickera_get_ticket_templates( $field_name = '', $post_id = '' ) {

        $wp_templates_search = new \Tickera\TC_Templates_Search( '', '', -1 );
        $currently_selected = ( $post_id !== '' ) ? get_post_meta( $post_id, $field_name, true ) : ''; ?>
        <select name="<?php echo esc_attr( $field_name ); ?>_post_meta">
            <?php foreach ( $wp_templates_search->get_results() as $template ) {
                $template_obj = new \Tickera\TC_Event( $template->ID );
                $template_object = $template_obj->details; ?>
                <option value="<?php echo esc_attr( (int) $template_object->ID ); ?>" <?php selected( $currently_selected, $template_object->ID, true ); ?>><?php echo esc_html( $template_object->post_title ); ?></option>
            <?php } ?>
        </select>
        <?php // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Admin ticket ID is cast before loading ticket template preview context. ?>
        <?php if ( isset( $_GET[ 'ID' ] ) ) {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Admin ticket ID is cast before loading ticket details.
            $ticket = new \Tickera\TC_Ticket( (int) $_GET[ 'ID' ] );
            $template_id = $ticket->details->ticket_template; ?>
            <a class="ticket_preview_link" target="_blank"
               <?php // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Admin ticket ID is cast before building preview URL. ?>
               href="<?php echo esc_url( tickera_apply_filters( 'tickera_ticket_preview_link', admin_url( 'edit.php?post_type=tc_events&page=tc_ticket_templates&action=preview&ticket_type_id=' . (int) $_GET[ 'ID' ] ) . '&template_id=' . $template_id ) ); ?>"><?php esc_html_e( 'Preview', 'tickera-event-ticketing-system' ); ?></a>
        <?php }
    }
}

/**
 * Render Events Drop Down
 * @param string $field_name
 * @param string $post_id
 * @param bool $multi_select
 *
 * Deprecated function "tc_get_api_keys_events".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_api_keys_events' ) ) {

    function tickera_get_api_keys_events( $field_name = '', $post_id = '', $multi_select = false ) {

        $multi_select = ( $multi_select ) ? 'multiple' : '';
        $placeholder = ( $multi_select ) ? __( 'Choose any events', 'tickera-event-ticketing-system' ) : '';

        $wp_events_search =  new \Tickera\TC_Events_Search( '', '', -1 );
        $terms = get_terms( [ 'taxonomy' => 'event_category', 'hide_empty' => false ] );

        $selected = ( $post_id !== '' ) ? (array) get_post_meta( $post_id, $field_name, true ) : [];

        /*
         * Identify if dynamic field
         * Convert selected values with the latest format
         */
        $currently_selected = ( ! is_array( reset( $selected ) ) ) ? [ 'all' => $selected ] : $selected;
        $current_event_ids = reset( $currently_selected );
        $current_term_id = array_keys( $currently_selected )[ 0 ];
        ?>
        <!-- Event Category Field -->
        <select id="tc-event-category-field" class="regular-text dynamic-field-parent">
            <option value="all" <?php selected( $current_term_id, 'all', true ); ?>><?php esc_html_e( 'All Event Categories', 'tickera-event-ticketing-system' ); ?></option>
            <?php foreach ( $terms as $term ) : ?>
                <option value="<?php echo esc_attr( (int) $term->term_id ); ?>" <?php selected( $current_term_id, (int) $term->term_id, true ); ?>><?php echo esc_html( $term->name ); ?></option>
            <?php endforeach; ?>
        </select>
        <br/>
        <!-- Event Name Field -->
        <select id="tc-event-name-field" class="regular-text dynamic-field-child" name="<?php echo esc_attr( $field_name ); ?>_post_meta[<?php echo esc_attr( $current_term_id ); ?>][]" data-placeholder="<?php echo esc_attr( $placeholder ); ?>" <?php echo esc_attr( $multi_select ); ?>>
            <option value="all" <?php selected( true, ( ! $current_event_ids || in_array( 'all', $current_event_ids ) ), true ); ?>><?php esc_html_e( 'All Events', 'tickera-event-ticketing-system' ); ?></option>
            <?php foreach ( $wp_events_search->get_results() as $event ) : ?>
                <?php
                $event_terms = get_the_terms( $event->ID, 'event_category' );
                $event_title = get_the_title( $event->ID );

                if ( 'all' == $current_term_id ) : ?>
                    <option value="<?php echo esc_attr( (int) $event->ID ); ?>" <?php selected( true, ( in_array( $event->ID, $current_event_ids ) && ! in_array( 'all', $current_event_ids ) ), true ); ?>><?php echo esc_html( $event_title ); ?></option>

                <?php else :
                    foreach ( (array) $event_terms as &$term ) {
                        if ( isset( $term->term_id ) && $current_term_id == $term->term_id ) : ?>
                            <option value="<?php echo esc_attr( (int) $event->ID ); ?>" <?php selected( true, ( in_array( $event->ID, $current_event_ids ) && ! in_array( 'all', $current_event_ids ) ), true ); ?>><?php echo esc_html( $event->post_title ); ?></option><?php
                            break;
                        endif;
                    }
                endif; ?>
            <?php endforeach; ?>
        </select>
        <?php
    }
}

/**
 * Deprecated function "tc_api_get_site_url".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_api_get_site_url' ) ) {

    function tickera_api_get_site_url( $field_name = '', $post_id = '' ) {
        echo wp_kses_post( '<a href="' . esc_url( trailingslashit( site_url() ) ) . '">' . trailingslashit( site_url() ) . '</a>' );
    }
}

/**
 * Deprecated function "tc_ticket_limit_types".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_ticket_limit_types' ) ) {

    function tickera_ticket_limit_types( $field_name = '', $post_id = '' ) {
        if ( $post_id !== '' ) {
            $currently_selected = get_post_meta( $post_id, $field_name, true );
        } else {
            $currently_selected = '';
        }
        ?>
        <select name="<?php echo esc_attr( $field_name ); ?>_post_meta" id="tickets_limit_type">
            <option value="ticket_level" <?php selected( $currently_selected, 'ticket_level', true ); ?>><?php echo esc_html__( 'Ticket Type', 'tickera-event-ticketing-system' ); ?></option>
            <option value="event_level" <?php selected( $currently_selected, 'event_level', true ); ?>><?php echo esc_html__( 'Event', 'tickera-event-ticketing-system' ); ?></option>
        </select>
        <?php
    }
}

/**
 * Deprecated function "tc_get_quantity_sold".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_quantity_sold' ) ) {

    function tickera_get_quantity_sold( $field_name = '', $post_id = '' ) {
        return $post_id;
    }
}

/**
 * Collect a list of events in an array
 * @param string $field_name
 * @param string $post_id
 * @return array
 *
 * Deprecated function "tc_get_events_array".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_events_array' ) ) {

    function tickera_get_events_array( $field_name = '', $post_id = '' ) {

        $events = array();
        $wp_events_search = new \Tickera\TC_Events_Search( '', '', '-1' );

        foreach ( $wp_events_search->get_results() as $event ) {
            $event_obj = new \Tickera\TC_Event( $event->ID );
            $event_object = $event_obj->details;
            $events[ $event_object->ID ] = tickera_apply_filters( 'tickera_event_select_name', $event_object->post_title, $event_object->ID );
        }

        return $events;
    }
}

/**
 * Generate a dropdown menu with a list of events
 * @param string $field_name
 * @param string $post_id
 *
 * Deprecated function "tc_get_events".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_events' ) ) {

    function tickera_get_events( $field_name = '', $post_id = '' ) {
        $wp_events_search =  new \Tickera\TC_Events_Search( '', '', '-1' );
        if ( $post_id !== '' ) {
            $currently_selected = get_post_meta( $post_id, $field_name, true );
        } else {
            $currently_selected = '';
        }

        $disable_if_selected = tickera_apply_filters( 'tickera_disable_event_selection_for_ticket_types_if_selected_already', false, $post_id, $currently_selected );
        ?>
        <select name="<?php echo esc_attr( $field_name ); ?>_post_meta" <?php echo esc_attr( $disable_if_selected ? 'disabled="disabled"' : '' ); ?>>
            <?php foreach ( $wp_events_search->get_results() as $event ) {
                $event_obj = new \Tickera\TC_Event( $event->ID );
                $event_object = $event_obj->details; ?>
                <option value="<?php echo esc_attr( (int) $event_object->ID ); ?>" <?php selected( $currently_selected, $event_object->ID, true ); ?>><?php echo esc_html( tickera_apply_filters( 'tickera_event_select_name', $event_object->post_title, $event_object->ID ) ); ?></option>
            <?php } ?>
        </select>
        <?php
    }
}

/**
 * Get Event Level Dropdown Option (Used in Tickera Admin Event Page)
 * @param string $field_name
 * @param $post_id
 *
 * Deprecated function "tc_get_event_limit_level_option".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_event_limit_level_option' ) ) {

    function tickera_get_event_limit_level_option( $field_name, $post_id ) {

        $field_name = esc_attr( $field_name );
        $post_meta = get_post_meta( $post_id );
        $limit_level_type = isset( $post_meta[ 'limit_level' ] ) ? (int) $post_meta[ 'limit_level' ][0] : 0;

        $limit_level_value = ''; // Unlimited as default
        if ( isset( $post_meta[ 'limit_level_value' ] ) && '' != $post_meta[ 'limit_level_value' ][0] ) {
            $limit_level_value = (int) $post_meta[ 'limit_level_value' ][0];
        } ?>
        <label for="<?php echo esc_attr( $field_name ); ?>_0">
            <input type="radio" id="<?php echo esc_attr( $field_name ); ?>_0" class="<?php echo esc_attr( $field_name ); ?>_post_meta has_conditional" name="<?php echo esc_attr( $field_name ); ?>_post_meta" value = "0" <?php checked( $limit_level_type, 0, true ); ?>/><?php esc_html_e( 'Per ticket type (Default)', 'tickera-event-ticketing-system' ); ?>
        </label><br><br>
        <label for="<?php echo esc_attr( $field_name ); ?>_1">
            <input type="radio" id="<?php echo esc_attr( $field_name ); ?>_1" class="<?php echo esc_attr( $field_name ); ?>_post_meta has_conditional" name="<?php echo esc_attr( $field_name ); ?>_post_meta" value = "1" <?php checked( $limit_level_type, 1, true ); ?>/><?php esc_html_e( 'Per event', 'tickera-event-ticketing-system' ); ?>
        </label><br><br>
        <input type="text" name="<?php echo esc_attr( $field_name ); ?>_value_post_meta" id="<?php echo esc_attr( $field_name ); ?>" class="regular-text tc_conditional" value="<?php echo esc_attr( $limit_level_value ); ?>" placeholder="<?php echo ( ! $limit_level_value ) ? esc_html__( 'Unlimited', 'tickera-event-ticketing-system' ) : ''; ?>" data-condition-field_name="<?php echo esc_attr( $field_name ); ?>_post_meta" data-condition-field_type="radio" data-condition-value="0" data-condition-action="hide" number="true" />
    <?php }
}

/**
 * Get tickets drop down (used in the discount codes admin page)
 * @param string $field_name
 * @param string $post_id
 * @param string $checked
 * @param string $field
 *
 * Deprecated function "tc_get_ticket_types".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_ticket_types' ) ) {

    function tickera_get_ticket_types( $field_name = '', $post_id = '' ) {
        $wp_tickets_search = new \Tickera\TC_Tickets_Search( '', '', -1, 'publish' );
        if ( $post_id !== '' ) {
            $currently_selected = get_post_meta( $post_id, $field_name, true );
            $currently_selected = explode( ',', $currently_selected );
        } else {
            $currently_selected = '';
        }
        ?>
        <select name="<?php echo esc_attr( $field_name ); ?>_post_meta[]" multiple="true" id="tc_ticket_types">
            <option value="" <?php echo esc_attr( is_array( $currently_selected ) && count( $currently_selected ) == 1 && in_array( '', $currently_selected ) ) || ! is_array( $currently_selected ) ? 'selected' : ''; ?>><?php esc_html_e( 'All', 'tickera-event-ticketing-system' ); ?></option>
            <?php foreach ( $wp_tickets_search->get_results() as $ticket ) {
                $ticket_obj = new \Tickera\TC_Ticket( $ticket->ID );
                $ticket_object = $ticket_obj->details;
                $event_id = $ticket_object->event_name;
                $event_obj = new \Tickera\TC_Event( $event_id );
                ?>
                <option value="<?php echo esc_attr( (int) $ticket_object->ID ); ?>" <?php echo esc_attr( is_array( $currently_selected ) && in_array( $ticket_object->ID, $currently_selected ) ? 'selected' : '' ); ?>><?php echo esc_html( $ticket_object->post_title . ' (' . $event_obj->details->post_title . ')' ); ?></option>
            <?php } ?>
        </select>
        <?php
    }
}

/**
 * Generate a dropdown menu with a list of users' roles.
 * @param string $field_name
 * @param string $post_id
 *
 * Deprecated function "tc_get_user_roles".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_user_roles' ) ) {

    function tickera_get_user_roles( $field_name = '', $post_id = '' ) {

        $user_roles_object = new WP_Roles();

        if ( $post_id !== '' ) {
            $currently_selected = get_post_meta( $post_id, $field_name, true );
            $currently_selected = explode( ',', $currently_selected );
        } else {
            $currently_selected = '';
        }
        ?>

        <select name="<?php echo esc_attr( $field_name ); ?>_post_meta[]" multiple="true" id="tc_ticket_types">
            <option value="" <?php echo esc_attr( is_array( $currently_selected ) && count( $currently_selected ) == 1 && in_array( '', $currently_selected ) ) || ! is_array( $currently_selected ) ? 'selected' : ''; ?>><?php esc_html_e( 'All', 'tickera-event-ticketing-system' ); ?></option>
            <?php foreach ( $user_roles_object->roles as $key => $value ) : ?>
                <option value="<?php echo esc_attr( $key ) ?>" <?php echo esc_attr( is_array( $currently_selected ) && in_array( $key, $currently_selected ) ? 'selected' : '' ); ?>><?php echo esc_html( $value[ 'name' ] ); ?></option>
            <?php endforeach; ?>
        </select>
        <?php // Open PHP for succeeding source codes
    }
}

/**
 * Deprecated function "tc_get_discount_types".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_discount_types' ) ) {

    function tickera_get_discount_types( $field_name = '', $post_id = '' ) {
        if ( $post_id !== '' ) {
            $currently_selected = get_post_meta( $post_id, $field_name, true );
        } else {
            $currently_selected = '';
        }
        ?>
        <select name="<?php echo esc_attr( $field_name ); ?>_post_meta" class="postform" id="<?php echo esc_attr( $field_name ); ?>">
            <option value="1" <?php selected( $currently_selected, '1', true ); ?>><?php esc_html_e( 'Fixed Amount', 'tickera-event-ticketing-system' ); ?></option>
            <option value="2" <?php selected( $currently_selected, '2', true ); ?>><?php esc_html_e( 'Percentage (%)', 'tickera-event-ticketing-system' ); ?></option>
        </select>
        <?php
    }
}

/**
 * Deprecated function "search_array".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_search_array' ) ) {

    function tickera_search_array( $array, $key, $value ) {
        $results = array();

        if ( is_array( $array ) ) {
            if ( isset( $array[ $key ] ) && $array[ $key ] == $value )
                $results[] = $array;

            foreach ( $array as $subarray )
                $results = array_merge( $results, tickera_search_array( $subarray, $key, $value ) );
        }

        return $results;
    }
}

/**
 * Update Cart Widget Contents
 *
 * Deprecated function "tc_update_widget_cart".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_update_widget_cart' ) ) {

    function tickera_update_widget_cart() {

        global $tc;

        if ( isset( $_POST[ 'nonce' ] ) && wp_verify_nonce( sanitize_key( wp_unslash( $_POST['nonce'] ) ), 'tc_ajax_nonce' ) ) {

            $cart_contents = $tc->get_cart_cookie();

            if ( ! empty( $cart_contents ) ) {

                $tc_cart_list = '';

                foreach ( $cart_contents as $ticket_type => $ordered_count ) {
                    $ticket = new \Tickera\TC_Ticket( $ticket_type );
                    $tc_cart_list .= "<li id='tc_ticket_type_'" . esc_attr( $ticket_type ) . ">" . wp_kses_post( tickera_apply_filters( 'tickera_cart_widget_item', ( $ordered_count . ' x ' . $ticket->details->post_title . ' (' . apply_filters( 'tickera_cart_currency_and_format', tickera_get_ticket_price( $ticket->details->ID ) * $ordered_count ) . ')' ), $ordered_count, $ticket->details->post_title, tickera_get_ticket_price( $ticket->details->ID ) ) ) . "</li>";
                }

                echo wp_kses_post( $tc_cart_list );

            } else {
                tickera_do_action( 'tickera_cart_before_empty' ); ?>
                <span class='tc_empty_cart'><?php esc_html_e( 'The cart is empty', 'tickera-event-ticketing-system' ); ?></span><?php
                tickera_do_action( 'tickera_cart_after_empty' );
            }
        }
        ?>
        <div class='tc-clearfix'></div>
        <?php
        exit;
    }
}

/**
 * Deprecated function "tc_post_fields".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_post_fields' ) ) {

    function tickera_post_fields() {
        return array(
            'ID',
            'post_author',
            'post_date',
            'post_date_gmt',
            'post_content',
            'post_title',
            'post_excerpt',
            'post_status',
            'comment_status',
            'ping_status',
            'post_password',
            'post_name',
            'to_ping',
            'pinged',
            'post_modified',
            'post_modified_gmt',
            'post_content_filtered',
            'post_parent',
            'guid',
            'menu_order',
            'post_type',
            'post_mime_type',
            'comment_count'
        );
    }
}

/**
 * Deprecated function "tc_get_post_meta_all".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_post_meta_all' ) ) {

    function tickera_get_post_meta_all( $post_id ) {
        $data = [];
        $metas = get_post_meta( $post_id );
        foreach ( $metas as $key => $value ) {
            $data[ $key ] = is_array( $value ) ? $value[ 0 ] : $value;
        };
        return $data;
    }
}

/**
 * Deprecated function "tc_get_post_meta_all_old".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_get_post_meta_all_old' ) ) {

    function tickera_get_post_meta_all_old( $post_id ) {
        $data = [];
        $metas = get_post_meta( (int) $post_id );

        foreach ( $metas as $key => $value ) {
            $data[ $key ] = is_array( $value ) ? reset( $value ) : $value;
        }

        return $data;
    }
}

/**
 * Deprecated function "tc_hex2rgb".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_hex2rgb' ) ) {

    function tickera_hex2rgb( $hex ) {
        $hex = str_replace( "#", "", $hex );

        if ( strlen( $hex ) == 3 ) {
            $r = hexdec( substr( $hex, 0, 1 ) . substr( $hex, 0, 1 ) );
            $g = hexdec( substr( $hex, 1, 1 ) . substr( $hex, 1, 1 ) );
            $b = hexdec( substr( $hex, 2, 1 ) . substr( $hex, 2, 1 ) );
        } else {
            $r = hexdec( substr( $hex, 0, 2 ) );
            $g = hexdec( substr( $hex, 2, 2 ) );
            $b = hexdec( substr( $hex, 4, 2 ) );
        }
        $rgb = array( $r, $g, $b );
        return $rgb; // returns an array with the rgb values
    }
}

/**
 * Deprecated function "json_encode".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_json_encode' ) ) {

    function tickera_json_encode( $a = false ) {
        if ( is_null( $a ) )
            return 'null';
        if ( $a === false )
            return 'false';
        if ( $a === true )
            return 'true';
        if ( is_scalar( $a ) ) {
            if ( is_float( $a ) ) {
                return floatval( str_replace( ",", ".", strval( $a ) ) );
            }

            if ( is_string( $a ) ) {
                static $jsonReplaces = array( array( "\\", "/", "\n", "\t", "\r", "\b", "\f", '"' ), array( '\\\\', '\\/', '\\n', '\\t', '\\r', '\\b', '\\f', '\"' ) );
                return '"' . str_replace( $jsonReplaces[ 0 ], $jsonReplaces[ 1 ], $a ) . '"';
            } else
                return $a;
        }
        $isList = true;
        for ( $i = 0, reset( $a ); $i < count( $a ); $i++, next( $a ) ) {
            if ( key( $a ) !== $i ) {
                $isList = false;
                break;
            }
        }
        $result = array();
        if ( $isList ) {
            foreach ( $a as $v )
                $result[] = json_encode( $v );
            return '[' . join( ',', $result ) . ']';
        } else {
            foreach ( $a as $k => $v )
                $result[] = json_encode( $k ) . ':' . json_encode( $v );
            return '{' . join( ',', $result ) . '}';
        }
    }
}

/**
 * Deprecated function "ticket_code_to_id".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_ticket_code_to_id' ) ) {

    function tickera_ticket_code_to_id( $ticket_code ) {

        $result = get_posts( array(
            'posts_per_page' => 1,
            // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Must resolve the existing posts and meta.
            'meta_key' => 'ticket_code',
            // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Must resolve the existing posts and meta.
            'meta_value' => $ticket_code,
            'post_type' => 'tc_tickets_instances'
        ) );

        if ( isset( $result[ 0 ] ) ) {
            return $result[ 0 ]->ID;
        } else {
            return false;
        }
    }
}

/**
 * Deprecated function "tc_checkout_step_url".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_checkout_step_url' ) ) {

    function tickera_checkout_step_url( $checkout_step ) {
        return tickera_apply_filters( 'tickera_checkout_step_url', trailingslashit( home_url() ) . trailingslashit( $checkout_step ) );
    }
}

/**
 * Check if the tcpdf throws image error and if it does change the url
 * @param $image_url
 * @return false|string
 *
 * Deprecated function "tc_ticket_template_image_url".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_ticket_template_image_url' ) ) {

    function tickera_ticket_template_image_url( $image_url ) {

        if ( ! $image_url ) {
            return false;
        }

        $imsize = @getimagesize( $image_url );

        if ( $imsize === FALSE || defined( 'TC_FULLSIZE_PATH' ) ) {
            $img_id = attachment_url_to_postid( $image_url );
            return get_attached_file( $img_id );

        } else {
            return $image_url;
        }
    }
}

/**
 * Deprecated function "tc_current_url".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_current_url' ) ) {

    function tickera_current_url() {
        $pageURL = 'http';
        if ( isset( $_SERVER[ "HTTPS" ] ) && sanitize_text_field( wp_unslash( $_SERVER[ "HTTPS" ] ) ) == "on" ) {
            $pageURL .= "s";
        }
        $pageURL .= "://";
        if ( isset( $_SERVER[ "SERVER_PORT" ] ) && sanitize_text_field( wp_unslash( $_SERVER[ "SERVER_PORT" ] ) ) != "80" ) {
            $pageURL .= ( isset( $_SERVER[ "SERVER_NAME" ] ) ? sanitize_text_field( wp_unslash( $_SERVER[ "SERVER_NAME" ] ) ) : '' ) . ":" . sanitize_text_field( wp_unslash( $_SERVER[ "SERVER_PORT" ] ) ) . ( isset( $_SERVER[ "REQUEST_URI" ] ) ? sanitize_text_field( wp_unslash( $_SERVER[ "REQUEST_URI" ] ) ) : '' );
        } else {
            $pageURL .= ( isset( $_SERVER[ "SERVER_NAME" ] ) ? sanitize_text_field( wp_unslash( $_SERVER[ "SERVER_NAME" ] ) ) : '' ) . ( isset( $_SERVER[ "REQUEST_URI" ] ) ? sanitize_text_field( wp_unslash( $_SERVER[ "REQUEST_URI" ] ) ) : '' );
        }
        return $pageURL;
    }
}

/**
 * Deprecated function "tc_write_log".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_write_log' ) ) {

    function tickera_write_log( $log ) {
        if ( true === WP_DEBUG ) {
            if ( is_array( $log ) || is_object( $log ) ) {

                // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log, WordPress.PHP.DevelopmentFunctions.error_log_print_r
                error_log( print_r( $log, true ) );
            } else {

                // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                error_log( $log );
            }
        }
    }
}

/**
 * Deprecated function "tc_iw_is_pr".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_iw_is_pr' ) ) {

    function tickera_iw_is_pr() {

        global $tickera_gateway_plugins;

        if ( tickera_is_pr_only() ) {
            return true;
        }

        return ( $tickera_gateway_plugins && count( $tickera_gateway_plugins ) < 10 ) ? false : true;
    }
}

/**
 * Check if Tickera is white-labeled
 *
 * Deprecated function "tc_iw_is_wl".
 * @since 3.5.3.0
 */
if ( ! function_exists( 'tickera_iw_is_wl' ) ) {

    function tickera_iw_is_wl() {
        global $tc;
        if ( $tc->title == 'Tickera' ) {
            return false;
        } else {
            return true;
        }
    }
}

/**
 * Collection of Order Statuses
 * @since 3.5.4.5
 */
if ( ! function_exists( 'tickera_get_order_statuses' ) ) {

    function tickera_get_order_statuses() {

        $order_statuses = [
            'order_received'    => _x( 'Order Received', 'Order status', 'tickera-event-ticketing-system' ),
            'order_paid' => _x( 'Order Paid', 'Order status', 'tickera-event-ticketing-system' ),
            'order_cancelled'    => _x( 'Order Cancelled', 'Order status', 'tickera-event-ticketing-system' ),
            'order_fraud'  => _x( 'Order Fraud', 'Order status', 'tickera-event-ticketing-system' ),
            'order_refunded'  => _x( 'Order Refunded', 'Order status', 'tickera-event-ticketing-system' ),
        ];

        return tickera_apply_filters( 'tickera_order_statuses', $order_statuses );
    }
}

/**
 * Retrieves posts based on the specified criteria.
 *
 * This function allows fetching posts from the database using specified arguments,
 * including post type, status, sorting options, and metadata filtering.
 *
 * @param array $args {
 *     Optional. Arguments to filter the posts retrieval. Default values are used if not set.
 *
 * @type string $post_status The status of the posts to retrieve. Default 'publish'.
 * @type string $post_type The type of the posts to retrieve. Default 'post'.
 * @type string $order_by The column by which to order the results. Default 'post_date'.
 * @type string $order The order direction ('ASC' or 'DESC'). Default 'DESC'.
 * @type string|array $fields The specific fields to select. Default '*'.
 * @type bool $meta Whether to include metadata in the query. Default false.
 * @type int $post_parent Optional post parent ID to filter by. Default not set.
 * }
 * @return array An array of resulting posts satisfying the query conditions.
 */
if ( ! function_exists( 'tickera_get_posts' ) ) {

    function tickera_get_posts( $args = [] ) {

        $default = [
            'post_status' => 'publish',
            'post_type' => 'post',
            'order_by' => 'post_date',
            'order' => 'DESC',
            'fields' => '*',
            'meta' => false
        ];

        // Initialization of required arguments
        $args = array_merge( $default, $args );

        $query_args = [
            'post_status' => sanitize_key( $args['post_status'] ),
            'post_type' => sanitize_key( $args['post_type'] ),
            'orderby' => sanitize_key( $args['order_by'] ),
            'order' => strtoupper( $args['order'] ) === 'ASC' ? 'ASC' : 'DESC',
            'posts_per_page' => -1,
            'no_found_rows' => true,
            'update_post_meta_cache' => (bool) $args[ 'meta' ],
            'update_post_term_cache' => false,
        ];

        // Post Parent
        if ( isset( $args[ 'post_parent' ] ) ) {
            $query_args[ 'post_parent' ] = (int) $args[ 'post_parent' ];
        }

        $posts = get_posts( $query_args );

        if ( '*' === $args[ 'fields' ] ) {
            return $posts;
        }

        $fields = is_array( $args[ 'fields' ] ) ? $args[ 'fields' ] : [ $args[ 'fields' ] ];
        $fields = array_map( 'sanitize_key', $fields );

        return array_map( function ( $post ) use ( $fields ) {
            $post_data = new stdClass();

            foreach ( $fields as $field ) {
                if ( isset( $post->{$field} ) ) {
                    $post_data->{$field} = $post->{$field};
                }
            }

            return $post_data;
        }, $posts );
    }
}

require_once( "wizard-functions.php" );
require_once( "internal-hooks.php" );

if ( ! function_exists( 'tickera_api_keys_early_actions' ) ) {

    /**
     * Settings > API Access: delete one key or several BEFORE the page is printed, then
     * redirect back to the list. Done while printing, the redirect failed with
     * "Cannot modify header information - headers already sent" (bulk delete), and the
     * address kept "action=delete", so a reload ran the delete again.
     */
    function tickera_api_keys_early_actions() {
        // phpcs:disable WordPress.Security.NonceVerification -- Nonces are checked below, per action.
        global $tc;
        $page = isset( $_GET[ 'page' ] ) ? sanitize_key( wp_unslash( $_GET[ 'page' ] ) ) : '';
        $tab = isset( $_GET[ 'tab' ] ) ? sanitize_key( wp_unslash( $_GET[ 'tab' ] ) ) : '';
        $settings_page = ( is_object( $tc ) && isset( $tc->name ) ? $tc->name : 'tc' ) . '_settings';

        if ( $settings_page !== $page || 'api' !== $tab ) {
            return;
        }

        $single = isset( $_GET[ 'action' ], $_GET[ 'ID' ] ) && 'delete' === sanitize_key( wp_unslash( $_GET[ 'action' ] ) ) && ! isset( $_POST[ '_wpnonce' ] );
        $bulk = isset( $_POST[ 'tc_bulk_api_keys_request' ] );

        if ( ! $single && ! $bulk ) {
            return;
        }

        if ( ! current_user_can( 'manage_options' ) && ! current_user_can( 'manage_api_settings_cap' ) ) {
            return; // The page itself says "Access Denied".
        }

        $can_delete = current_user_can( 'manage_options' ) || current_user_can( 'delete_api_key_cap' );
        $back = array(
            'post_type' => 'tc_events',
            'page' => $page,
            'tab' => $tab,
        );

        if ( $single ) {
            $id = absint( $_GET[ 'ID' ] );
            check_admin_referer( 'delete_' . $id );

            if ( isset( $_GET[ 'page_num' ] ) ) {
                $back[ 'page_num' ] = max( 1, absint( $_GET[ 'page_num' ] ) );
            }

            if ( ! $can_delete ) {
                $back[ 'tc_api_keys_bulk_error' ] = 'permission';

            } else {
                $post = get_post( $id );
                $ok = $post && 'tc_api_keys' === $post->post_type && ( new \Tickera\TC_API_Key( $id ) )->delete_api_key( true );
                $back[ $ok ? 'tc_api_keys_bulk_deleted' : 'tc_api_keys_bulk_failed' ] = 1;
            }

        } else {
            check_admin_referer( 'tickera_bulk_delete_api_keys', 'tc_bulk_api_keys_nonce' );
            $page_num = isset( $_POST[ 'page_num' ] ) ? max( 1, absint( wp_unslash( $_POST[ 'page_num' ] ) ) ) : 1;
            $search = isset( $_POST[ 's' ] ) ? sanitize_text_field( wp_unslash( $_POST[ 's' ] ) ) : '';
            $action = isset( $_POST[ 'bulk_action' ] ) ? sanitize_key( wp_unslash( $_POST[ 'bulk_action' ] ) ) : '';
            $ids = isset( $_POST[ 'api_key_ids' ] ) ? array_values( array_unique( array_filter( array_map( 'absint', (array) wp_unslash( $_POST[ 'api_key_ids' ] ) ) ) ) ) : array();
            $back[ 'page_num' ] = $page_num;

            if ( '' !== $search ) {
                $back[ 's' ] = $search;
            }

            if ( ! $can_delete ) {
                $back[ 'tc_api_keys_bulk_error' ] = 'permission';

            } elseif ( 'delete' !== $action || ! $ids ) {
                $back[ 'tc_api_keys_bulk_error' ] = 'no_selection';

            } else {
                $deleted = 0;
                $failed = 0;

                foreach ( $ids as $id ) {
                    $post = get_post( $id );

                    if ( $post && 'tc_api_keys' === $post->post_type && ( new \Tickera\TC_API_Key( $id ) )->delete_api_key( true ) ) {
                        $deleted++;

                    } else {
                        $failed++;
                    }
                }

                // If the last page became empty, go to the nearest page that still has keys.
                $remaining = new \Tickera\TC_API_Keys_Search( $search, 1 );
                $back[ 'page_num' ] = min( $page_num, max( 1, (int) ceil( $remaining->get_count_of_all() / max( 1, $remaining->per_page ) ) ) );
                $back[ 'tc_api_keys_bulk_deleted' ] = $deleted;

                if ( $failed ) {
                    $back[ 'tc_api_keys_bulk_failed' ] = $failed;
                }
            }
        }

        wp_safe_redirect( add_query_arg( $back, admin_url( 'edit.php' ) ) );
        exit;
        // phpcs:enable WordPress.Security.NonceVerification
    }
}

if ( ! function_exists( 'tickera_recalculate_cart_totals' ) ) {

    /**
     * Recalculate the cart totals (subtotal, discount, fees, tax and final total) from the given
     * cart contents and store them in the session. Runs the same hooks the cart and payment
     * summary use, so ticket fees, taxes, discount codes and add-on total filters apply as usual.
     *
     * @param array $cart_contents Ticket type ID => quantity.
     * @return float|false Fresh final total, or false when the cart contents can not be priced.
     */
    function tickera_recalculate_cart_totals( $cart_contents ) {

        global $tc, $tickera_total_fees, $tickera_tax_value, $tickera_subtotal_value;

        if ( ! is_array( $cart_contents ) || empty( $cart_contents ) ) {
            return false;
        }

        $contents = [];
        $subtotal = 0;

        foreach ( $cart_contents as $ticket_type_id => $quantity ) {

            $ticket_type_id = absint( $ticket_type_id );
            $quantity = absint( $quantity );

            if ( ! $ticket_type_id || ! $quantity || ! in_array( get_post_type( $ticket_type_id ), [ 'tc_tickets', 'product' ], true ) ) {
                return false;
            }

            $contents[ $ticket_type_id ] = $quantity;
            $subtotal = $subtotal + ( (float) tickera_get_ticket_price( $ticket_type_id ) * $quantity );
        }

        $tickera_total_fees = 0;
        $tickera_tax_value = 0;
        $tickera_subtotal_value = 0;

        /*
         * These hooks print the fee and tax summary rows when the cart or payment summary is
         * displayed. Buffer their output, only the values they store in the session are needed.
         */
        ob_start();

        foreach ( $contents as $ticket_type_id => $quantity ) {

            $tickera_subtotal_value = $tickera_subtotal_value + ( (float) tickera_get_ticket_price( $ticket_type_id ) * $quantity );
            tickera_do_action( 'tickera_cart_col_value_before_total_price', $ticket_type_id, $quantity, tickera_get_ticket_price( $ticket_type_id ) );
        }

        $discount_code = $tc->session->get( 'tc_discount_code' );
        $tickera_discount = new \Tickera\TC_Discounts();
        $tickera_discount->discounted_cart_total( $subtotal, $discount_code ? sanitize_text_field( $discount_code ) : '' );

        tickera_do_action( 'tickera_cart_col_value_before_total_price_subtotal', tickera_apply_filters( 'tickera_cart_subtotal', $subtotal ) );
        tickera_do_action( 'tickera_cart_col_value_before_total_price_discount', tickera_apply_filters( 'tickera_cart_discount', 0 ) );
        tickera_do_action( 'tickera_cart_col_value_before_total_price_total', tickera_apply_filters( 'tickera_cart_total', $subtotal ) );
        $total = (float) tickera_apply_filters( 'tickera_cart_total', $subtotal );

        ob_end_clean();

        $session = $tc->session->get();
        $session[ 'cart_info' ][ 'total' ] = $total;
        $tc->session->set( 'cart_info', $session[ 'cart_info' ] );
        $tc->session->set( 'tc_cart_total', $total );

        return $total;
    }
}

    /**
     * Keep the indexed checked-in flag of a ticket in step with its tc_checkins records.
     *
     * The Attendees & Tickets summary counted checked-in attendees with a LIKE over the
     * serialized tc_checkins meta value, which no index can narrow down on a site with hundreds
     * of thousands of tickets. A ticket holding a Pass record now also carries the meta
     * _tc_checked_in = 1 and the summary counts that key instead.
     *
     * @param int        $ticket_id Ticket instance ID.
     * @param array|null $records   The tc_checkins records, when the caller already has them.
     * @return bool True when the ticket is checked in.
     */
    function tickera_checked_in_flag_sync( $ticket_id, $records = null ) {
        $ticket_id = (int) $ticket_id;
        if ( ! $ticket_id ) {
            return false;
        }
        if ( null === $records ) {
            $records = get_post_meta( $ticket_id, 'tc_checkins', true );
        }
        $in = false;
        foreach ( (array) $records as $record ) {
            if ( tickera_checkin_record_is_pass( $record ) ) {
                $in = true;
                break;
            }
        }
        if ( $in ) {
            update_post_meta( $ticket_id, '_tc_checked_in', '1' );
        } else {
            delete_post_meta( $ticket_id, '_tc_checked_in' );
        }
        return $in;
    }

    /**
     * True when one tc_checkins record is a passed check-in.
     *
     * @param mixed $record One record of the tc_checkins list.
     * @return bool
     */
    function tickera_checkin_record_is_pass( $record ) {
        $pass = (string) tickera_apply_filters( 'tickera_checkin_status_name', 'Pass' );
        return is_array( $record ) && isset( $record['status'] ) && $pass === (string) $record['status'];
    }

    /**
     * State of the checked-in flag backfill: array( 'last' => int, 'done' => bool, 'pass' => string ).
     * A missing option means the flags have not been built for this site yet (upgraded sites).
     *
     * @return array
     */
    function tickera_checked_in_flags_state() {
        global $wpdb;
        $pass  = (string) tickera_apply_filters( 'tickera_checkin_status_name', 'Pass' );
        $state = get_option( 'tickera_checked_in_flags', null );
        if ( ! is_array( $state ) ) {
            $state  = array( 'last' => 0, 'done' => false, 'pass' => $pass );
            $exists = (int) $wpdb->get_var( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'tc_tickets_instances' AND post_status NOT IN ( 'auto-draft', 'inherit' ) LIMIT 1" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One indexed lookup, only on sites whose flag state is unknown.
            if ( ! $exists ) {
                // A site without ticket instances has nothing to backfill.
                $state['done'] = true;
            }
            update_option( 'tickera_checked_in_flags', $state, false );
            return $state;
        }
        if ( isset( $state['pass'] ) && $state['pass'] !== $pass ) {
            // The status name changed: every flag has to be rebuilt for the new value.
            $state = array( 'last' => 0, 'done' => false, 'pass' => $pass );
            update_option( 'tickera_checked_in_flags', $state, false );
        }
        return array(
            'last' => isset( $state['last'] ) ? (int) $state['last'] : 0,
            'done' => ! empty( $state['done'] ),
            'pass' => isset( $state['pass'] ) ? (string) $state['pass'] : $pass,
        );
    }

    /**
     * True when every ticket on the site has its checked-in flag in place.
     *
     * @return bool
     */
    function tickera_checked_in_flags_ready() {
        $state = tickera_checked_in_flags_state();
        return ! empty( $state['done'] );
    }

    /**
     * Throw the backfill state away so the next call rebuilds the flags from the records.
     */
    function tickera_checked_in_flags_reset() {
        delete_option( 'tickera_checked_in_flags' );
    }

    /**
     * Put the checked-in flag right on the next batch of tickets, in ID order.
     *
     * @param int $limit How many tickets to take in this batch.
     * @return int Number of tickets in the batch (0 when the backfill is done).
     */
    function tickera_checked_in_flags_backfill_batch( $limit = 1000 ) {
        global $wpdb;
        $state = tickera_checked_in_flags_state();
        if ( $state['done'] ) {
            return 0;
        }
        $limit = max( 1, (int) $limit );
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Batched upgrade walk over the ticket instance IDs.
        $ids = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'tc_tickets_instances' AND post_status NOT IN ( 'auto-draft', 'inherit' ) AND ID > %d ORDER BY ID ASC LIMIT %d", $state['last'], $limit ) );
        if ( empty( $ids ) ) {
            $state['done'] = true;
            update_option( 'tickera_checked_in_flags', $state, false );
            return 0;
        }
        $ids     = array_map( 'intval', $ids );
        $ids_sql = implode( ',', $ids );
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Integers only.
        $rows = $wpdb->get_results( "SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = 'tc_checkins' AND post_id IN ( {$ids_sql} )" );
        $meta = array();
        foreach ( (array) $rows as $row ) {
            $meta[ (int) $row->post_id ] = maybe_unserialize( $row->meta_value );
        }
        $in = array();
        foreach ( $ids as $id ) {
            if ( empty( $meta[ $id ] ) ) {
                continue;
            }
            foreach ( (array) $meta[ $id ] as $record ) {
                if ( tickera_checkin_record_is_pass( $record ) ) {
                    $in[] = $id;
                    break;
                }
            }
        }
        // Take the old flags of the batch away first, then write one for each ticket that passed.
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Integers only.
        $wpdb->query( "DELETE pm FROM {$wpdb->postmeta} pm WHERE pm.meta_key = '_tc_checked_in' AND pm.post_id IN ( {$ids_sql} )" );
        $in_sql = implode( ',', $in );
        if ( $in_sql ) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Integers only.
            $wpdb->query( "INSERT INTO {$wpdb->postmeta} ( post_id, meta_key, meta_value ) SELECT p.ID, '_tc_checked_in', '1' FROM {$wpdb->posts} p WHERE p.ID IN ( {$in_sql} )" );
        }
        foreach ( $ids as $id ) {
            wp_cache_delete( $id, 'post_meta' );
        }
        $state['last'] = (int) end( $ids );
        if ( count( $ids ) < $limit ) {
            $state['done'] = true;
        }
        update_option( 'tickera_checked_in_flags', $state, false );
        return count( $ids );
    }

add_action( 'admin_init', 'tickera_api_keys_early_actions' );
