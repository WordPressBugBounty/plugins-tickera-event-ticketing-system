( function( $ ) {

    const { sprintf, _n } = wp.i18n;

    /**
     * Ticket Templates
     * @type {any[]}
     */
    var ticket_classes = new Array(),
        parent_id = 0;

    $( document ).ready( function( $ ) {

        /**
         * Provides additional focus functionality.
         * This method can be used to enhance or customize the behavior of the
         * focus event on selected elements in the DOM.
         */
        $.fn.tcFocus = function () {
            return this.each(function () {
                var $element = $(this);
                $( '.tc-focus' ).removeClass( 'tc-focus' );
                $element.addClass( 'tc-focus' );
            });
        };

        /**
         * Initialize Conditional Fields
         */
        tc_admin.init_conditional();

        /**
         * Initialize Dynamic Fields
         */
        tc_admin.init_dynamic_fields();

        /**
         * Initialize Chosen Fields
         */
        $( '.tc_chosen' ).each( function() {
            tc_admin.chosen( $( this ) );
            tc_admin.fix_chosen( $( this ) );
        });

        /**
         * Process Bulk Deletion of Tickets
         * Tickera > Settings > Delete Info
         * @since 3.5.2.3
         */
        $('#tc_dl_delete_btn').on( 'click', function() {
            var eventIds = $( '#tc_dl_event_ids' ).val() || [];

            if ( ! eventIds.length ) {
                alert( tc_vars.select_event_message );
                return;
            }

            let confirmAction = confirm( tc_vars.confirm_action_message );

            if ( confirmAction ) {
                tc_dl.start( eventIds, $( 'input[name="delete_orders"]:checked' ).val() );
            }
        });

        /**
         * Process Bulk Removal of Check-ins
         * Tickera > Settings > Delete Info
         */
        $( '#tc_remove_checkins_btn' ).on( 'click', function() {
            var eventIds = $( '#tc_remove_checkins_event_ids' ).val() || [];

            if ( ! eventIds.length ) {
                alert( tc_vars.select_event_message );
                return;
            }

            tc_checkin_removal.start(
                eventIds,
                $( '#tc_remove_checkins_date_from' ).val(),
                $( '#tc_remove_checkins_date_to' ).val()
            );
        });

        $( 'body' ).on( 'keyup change keydown', '#tc_options_search_val', function() {

            var searched_option = $( this ).val();

            if ( searched_option == '' ) {
                $( ".form-table tr" ).show();

            } else {

                try {
                    var search_key_match = new RegExp( searched_option, 'i' );

                } catch ( e ) {
                    var search_key_match = '';
                }

                $( ".form-table label" ).each( function() {

                    if ( ( $( this ).html().match( search_key_match ) ) ) {
                        $( this ).parent().parent().show();

                    } else {
                        $( this ).parent().parent().hide();
                    }
                } );
            }
        } );

        $( ".post-type-tc_tickets #post, .post-type-tc_events #post" ).validate( { ignore: '[id^="acf"], #us_portfolio_settings input' } );
        $( "#tc-general-settings, #tc_ticket_type_form, #tc_discount_code_form, .tc_form_validation_required" ).validate( {
            rules: {
                field: {
                    number: true
                },
                field: {
                    required: true
                }
            }
        } );

        if ( $( '#discount_type' ).length && $( '#discount_value' ).length ) {
            tc_check_discount_code_type();
            $( '#discount_type' ).change( function() {
                tc_check_discount_code_type();
            } );
        }

        function tc_check_discount_code_type() {

            if ( $( '#discount_type' ).length && $( '#discount_value' ).length ) {

                if ( $( "#discount_type option:selected" ).val() == '3' ) {
                    $( 'tr.discount_availability' ).hide();

                } else {
                    $( 'tr.discount_availability' ).show();
                }
            }
        }

        $( '.tc_tooltip' ).tooltip( {
            content: function() {
                return $( this ).prop( 'title' );
            },
            show: null,
            close: function( event, ui ) {
                ui.tooltip.hover(
                    function() {
                        $( this ).stop( true ).fadeTo( 100, 1 );
                    },
                    function() {
                        $( this ).fadeOut( "100", function() {
                            $( this ).remove();
                        } )
                    }
                );
            }
        } );

        /**
         * Toggle Controls
         * @type {number}
         */
        var tc_event_id = 0,
            tc_ticket_id = 0,
            tc_event_status = 'publish',
            tc_ticket_status = 'publish';

        var tc_toggle = {

            init: function() {
                $( 'body' ).addClass( 'tctgl' );
                this.attachHandlers( '.tctgl .tc-control' );
            },

            tc_controls: {

                $tc_toggle_init: function( selector ) {

                    $( selector ).click( function() {

                        let toggleData = $( this ).find( '.tc-toggle-data' ).serialize(),
                            toggleValue = $( this ).find( '.tc-toggle-value' );

                        if ( toggleData ) {

                            $( this ).toggleClass( 'tc-on' );

                            let toggleParams = new URLSearchParams( toggleData );
                            toggleParams = Object.fromEntries( toggleParams );

                            /**
                             * Allow processing of ajax request in toggle switch.
                             * Requires:
                             *      input field
                             *          type: hidden
                             *          class: tc-toggle-data
                             *          name: action
                             *          value: {callback_function}
                             *
                             * @since 3.5.1.2
                             */
                            if ( typeof toggleParams[ 'action' ] !== 'undefined' ) {
                                $.post( tc_vars.ajaxUrl, toggleParams );
                            }

                        } else if ( toggleValue.length > 0 ) {

                            /**
                             * Update toggle switch value on change.
                             * Trigger change to ensure the event is fired.
                             * Requires:
                             *      input field
                             *          type: hidden
                             *          class: tc-toggle-value
                             *          name: {field_name}
                             *          value: {field_value}
                             *
                             * @since 3.5.1.2
                             */
                            $( this ).toggleClass( 'tc-on' );

                            if ( $( this ).hasClass( 'tc-on' ) ) {
                                toggleValue.val( 'yes' ).trigger( 'change' );

                            } else {
                                toggleValue.val( 'no' ).trigger( 'change' );
                            }

                        } else {

                            /**
                             * Default function of a toggle switch
                             *
                             * @type {jQuery|undefined}
                             */
                            tc_event_id = $( this ).attr( 'event_id' );
                            tc_ticket_id = $( this ).attr( 'ticket_id' );

                            if ( $( this ).hasClass( 'tc-on' ) ) {
                                $( this ).removeClass( 'tc-on' );
                                tc_event_status = 'private';
                                tc_ticket_status = 'private';

                            } else {
                                $( this ).addClass( 'tc-on' );
                                tc_event_status = 'publish';
                                tc_ticket_status = 'publish';
                            }

                            var attr = $( this ).attr( 'event_id' );

                            if ( typeof attr !== typeof undefined && attr !== false ) {

                                // Event toggle
                                $.post(
                                    tc_vars.ajaxUrl, {
                                        action: 'change_event_status',
                                        event_status: tc_event_status,
                                        event_id: tc_event_id,
                                        nonce: tc_vars.ajaxNonce
                                    }
                                );

                            } else {
                                $.post(
                                    tc_vars.ajaxUrl, {
                                        action: 'change_ticket_status',
                                        ticket_status: tc_ticket_status,
                                        ticket_id: tc_ticket_id,
                                        nonce: tc_vars.ajaxNonce
                                    }
                                );
                            }
                        }
                    } );
                }
            },

            attachHandlers: function( selector ) {
                this.tc_controls.$tc_toggle_init( selector );
            }
        };

        tc_toggle.init();

        $( document ).on( 'change', 'input.tc_active_gateways', function() {

            var currently_selected_gateway_name = $( this ).val();

            if ( $( this ).is( ':checked' ) ) {
                $( '#' + currently_selected_gateway_name ).show( 200 );

            } else {
                $( '#' + currently_selected_gateway_name ).hide( 200 );
            }
        } );

        if ( tc_vars.animated_transitions ) {
            $( ".tc_wrap" ).fadeTo( 250, 1 );
            $( ".tc_wrap #message" ).delay( 2000 ).slideUp( 250 );

        } else {
            $( ".tc_wrap" ).fadeTo( 0, 1 );
        }

        $( document ).on( 'click', '.tc_delete_link', function( event ) {
            tc_delete( event );
        } );

        var $api_keys_bulk_form = $( '#tc-api-keys-bulk-form' );

        if ( $api_keys_bulk_form.length ) {
            var $api_keys_bulk_action = $api_keys_bulk_form.find( '#tc-api-keys-bulk-action' ),
                $api_keys_select_all = $api_keys_bulk_form.closest( '.postbox' ).find( '.tc-api-keys-select-all' ),
                $api_key_checkboxes = $api_keys_bulk_form.closest( '.postbox' ).find( '.tc-api-key-select' );

            function tc_update_api_keys_bulk_action() {
                var selected_count = $api_key_checkboxes.filter( ':checked' ).length,
                    checkbox_count = $api_key_checkboxes.length;

                $api_keys_select_all.prop( 'checked', 0 < checkbox_count && selected_count === checkbox_count );
                $api_keys_select_all.prop( 'indeterminate', 0 < selected_count && selected_count < checkbox_count );
            }

            $api_keys_select_all.on( 'change', function() {
                $api_key_checkboxes.prop( 'checked', $( this ).prop( 'checked' ) );
                tc_update_api_keys_bulk_action();
            } );

            $api_keys_bulk_action.add( $api_key_checkboxes ).on( 'change', tc_update_api_keys_bulk_action );

            $api_keys_bulk_form.on( 'submit', function( event ) {
                var selected_count = $api_key_checkboxes.filter( ':checked' ).length;

                if ( 'delete' === $api_keys_bulk_action.val() && 0 < selected_count ) {
                    var confirmation_message = 1 === selected_count
                        ? tc_vars.bulk_delete_api_key_confirmation_message
                        : tc_vars.bulk_delete_api_keys_confirmation_message;

                    if ( ! confirm( sprintf( confirmation_message, selected_count ) ) ) {
                        event.preventDefault();
                        return false;
                    }
                }
            } );

            tc_update_api_keys_bulk_action();
        }

        var $discounts_bulk_form = $( '#tc-discounts-bulk-form' );

        if ( $discounts_bulk_form.length ) {
            var $discounts_bulk_action = $discounts_bulk_form.find( '#tc-discounts-bulk-action' ),
                $discounts_select_all = $discounts_bulk_form.closest( '.tc-discount-codes' ).find( '.tc-discounts-select-all' ),
                $discount_checkboxes = $discounts_bulk_form.closest( '.tc-discount-codes' ).find( '.tc-discount-select' );

            function tc_update_discounts_bulk_action() {
                var selected_count = $discount_checkboxes.filter( ':checked' ).length,
                    checkbox_count = $discount_checkboxes.length;

                $discounts_select_all.prop( 'checked', 0 < checkbox_count && selected_count === checkbox_count );
                $discounts_select_all.prop( 'indeterminate', 0 < selected_count && selected_count < checkbox_count );
            }

            $discounts_select_all.on( 'change', function() {
                $discount_checkboxes.prop( 'checked', $( this ).prop( 'checked' ) );
                tc_update_discounts_bulk_action();
            } );

            $discounts_bulk_action.add( $discount_checkboxes ).on( 'change', tc_update_discounts_bulk_action );

            $discounts_bulk_form.on( 'submit', function( event ) {
                var selected_count = $discount_checkboxes.filter( ':checked' ).length;

                if ( 'delete' === $discounts_bulk_action.val() && 0 < selected_count ) {
                    var confirmation_message = 1 === selected_count
                        ? tc_vars.bulk_delete_discount_confirmation_message
                        : tc_vars.bulk_delete_discounts_confirmation_message;

                    if ( ! confirm( sprintf( confirmation_message, selected_count ) ) ) {
                        event.preventDefault();
                        return false;
                    }
                }
            } );

            tc_update_discounts_bulk_action();
        }

        function tc_delete_confirmed() {
            return confirm( tc_vars.delete_confirmation_message );
        }

        function tc_delete( event ) {

            if ( tc_delete_confirmed() ) {
                return true;

            } else {
                event.preventDefault()
                return false;
            }
        }

        $( '.file_url_button' ).click( function() {
            var target_url_field = $( this ).prevAll( ".file_url:first" );
            wp.media.editor.send.attachment = function( props, attachment ) {
                $( target_url_field ).val( attachment.url );
                $( target_url_field ).trigger( 'change' );
            };
            wp.media.editor.open( this );
            return false;
        } );

        $( '.tc-color-picker' ).wpColorPicker();
        $( "ul.sortables" ).sortable( {
            connectWith: 'ul',
            forcePlaceholderSize: true,
            receive: function( template, ui ) {
                tc_admin.update_li();
                $( ".rows ul li" ).last().addClass( "last_child" );
            },
            stop: function( template, ui ) {
                tc_admin.update_li();
            }
        } );

        if ( $( '#ticket_elements' ).length ) {
            tc_admin.update_li();
            tc_admin.tc_fix_template_elements_sizes();
        }

        $( '.close-this' ).click( function( event ) {
            event.preventDefault();
            $( this ).closest( '.ui-state-default' ).removeClass('drop-area').appendTo( '#ticket_elements' ).focus();
            tc_admin.update_li();
            tc_admin.tc_fix_template_elements_sizes();
        } );

        $( '#tc_order_resend_confirmation_email' ).on( 'click', function( event ) {

            event.preventDefault();

            var new_status = $( '.order_status_change' ).val();
            var order_id = $( '#order_id' ).val();

            $( this ).hide();
            $( this ).after( '<span id="tc_resending">' + tc_vars.order_confirmation_email_resending_message + '</a>' );

            $.post( tc_vars.ajaxUrl, {
                action: "change_order_status",
                order_id: order_id,
                new_status: new_status,
                nonce: tc_vars.ajaxNonce
            }, function( data ) {

                if ( data != 'error' ) {
                    $( '.tc_wrap .message_placeholder' ).html( '' );
                    $( '.tc_wrap .message_placeholder' ).append( '<div id="message" class="updated fade"><p>' + tc_vars.order_confirmation_email_resent_message + '</p></div>' );
                    $( ".tc_wrap .message_placeholder" ).show( 250 );
                    $( ".tc_wrap .message_placeholder" ).delay( 2000 ).slideUp( 250 );
                    $( '#tc_resending' ).addClass( 'tc-success' ).text( tc_vars.order_confirmation_email_resent_message );

                } else {
                    $( '#tc_resending' ).addClass( 'tc-error' ).text( tc_vars.order_confirmation_email_failed_message );
                }

                $( this ).fadeTo( "fast", 1 );
            } );
        } );

        /**
         * Payment Gateway Image Switch
         */
        $( ".tc_active_gateways" ).each( function() {

            if ( this.checked ) {
                $( this ).closest( '.image-check-wrap' ).toggleClass( 'active-gateway' );
            }

            $( this ).change( function() {

                tc_admin.fix_chosen();

                if ( this.checked ) {
                    $( this ).closest( '.image-check-wrap' ).toggleClass( 'active-gateway' );

                } else {
                    $( this ).closest( '.image-check-wrap' ).toggleClass( 'active-gateway' );
                }
            } );
        } )

        if ( $( '#tickets_limit_type' ).val() == 'event_level' ) {
            $( '#event_ticket_limit' ).parent().parent().show();

        } else {
            $( '#event_ticket_limit' ).parent().parent().hide();
        }

        $( '#tickets_limit_type' ).on( 'change', function() {
            if ( $( '#tickets_limit_type' ).val() == 'event_level' ) {
                $( '#event_ticket_limit' ).parent().parent().show();

            } else {
                $( '#event_ticket_limit' ).parent().parent().hide();
            }
        } );

        tc_admin.chosen( $( '.tc_wrap select:not(.tc-regular-select)' ) );

        /**
         * INLINE EDIT
         * @param replaceWith
         * @param connectWith
         */
        $.fn.inlineEdit = function( replaceWith, connectWith ) {
            tc_admin.inlineEdit( $( this ), replaceWith, connectWith );
        };

        /**
         * INLINE CHOSEN EDIT
         * @param replaceWith
         * @param connectWith
         */
        $.fn.inlineChosenEdit = function( replaceWith, connectWith ) {
            tc_admin.inlineChosenEdit( $( this ), replaceWith, connectWith );
        };

        /**
         * Better Order: Update Ticket Instances Metabox
         * @type {$|HTMLElement}
         */
        let replaceWithInput = $( '<input name="temp" class="tc_temp_value" type="text" />' ),
            replaceWithOption = $( '<select class="ticket_type_id_chosen"></select>' ),
            connectWith = $( 'input[name="hiddenField"]' );

        if ( $( '#order-details-tc-metabox-wrapper .order-details tr td.ticket_type_id:first' ).length ) {
            tc_admin.inlineChosenEdit( $( '#order-details-tc-metabox-wrapper .order-details tr td.ticket_type_id:first' ), replaceWithOption, connectWith );
        }

        if (  $( 'td.first_name' ).length ) {
            tc_admin.inlineEdit( $( 'td.first_name' ), replaceWithInput, connectWith );
        }

        if (  $( 'td.last_name' ).length ) {
            tc_admin.inlineEdit( $( 'td.last_name' ), replaceWithInput, connectWith );
        }

        if (  $( 'td.owner_email' ).length ) {
            tc_admin.inlineEdit( $( 'td.owner_email' ), replaceWithInput, connectWith );
        }

        /**
         * Better Order: Update Temporary fields on keyup
         */
        $( ".tc_temp_value" ).on( 'keyup', function( e ) {
            if ( e.keyCode == 13 ) {
                $( this ).blur();
            }
            e.preventDefault();
        } );

        $( document ).ready( function() {

            if ( tc_vars.tc_check_page == 'tc_settings' ) {
                $( ".nav-tab-wrapper" ).sticky( {
                    topSpacing: 30,
                    bottomSpacing: 50
                } );
            }
        } );

        $( window ).resize( function() {
            tc_page_names_width();
        } );

        // JS for trash confirmation
        $( document ).ready( function( $ ) {

            $( document ).on( 'click', '.post-type-tc_tickets a.submitdelete', function( e ) {

                e.preventDefault();

                var href = $( this ).attr( 'href' );
                splt_hrf = href.split( '=' );
                splt_hrf = splt_hrf[ 1 ].split( '&' );
                id = splt_hrf[ 0 ];

                $.post( tc_vars.ajaxUrl, {
                    action: "tickera_trash_post_before",
                    trash_id: id,
                    btn_action: 'trash',
                    nonce: tc_vars.ajaxNonce
                }, function( data ) {

                    var sold = data;

                    if ( sold > 0 ) {

                        sold = parseInt(sold, 10);

                        let message = sprintf(
                            _n(
                                'Are you sure you want to delete this Ticket Type? You have %s ticket sold for some of the selected ticket types',
                                'Are you sure you want to delete this Ticket Type? You have %s tickets sold for some of the selected ticket types',
                                sold,
                                'tickera-event-ticketing-system'
                            ),
                            sold
                        )

                        var r = confirm( message );

                        if ( r ) {
                            window.location = href;
                        }

                    } else {
                        window.location = href;
                    }
                } );
            } );

            $( document ).on( 'click', '.post-type-tc_tickets #doaction', function( e ) {

                if ( $( '#bulk-action-selector-top' ).val() == 'trash' ) {

                    e.preventDefault();

                    if ( $( 'input[name="post[]"]:checked' ).length > 0 ) {

                        var tids = [];

                        $.each( $( 'input[name="post[]"]:checked' ), function() {
                            tids.push( $( this ).val() );
                        } );

                        $.post( tc_vars.ajaxUrl, {
                            action: "tickera_trash_post_before",
                            multi_trash_id: tids,
                            btn_action: 'multi_trash',
                            nonce: tc_vars.ajaxNonce
                        }, function( data ) {

                            var sold = data;

                            if ( sold > 0 ) {

                                var r = confirm( tc_vars.multi_check_tickets_trash_message );

                                if ( !r ) {
                                    e.preventDefault();

                                } else {
                                    $( '#doaction' ).unbind( e );
                                    $( '#doaction' ).click();
                                }

                            } else {
                                $( '#doaction' ).unbind( e );
                                $( '#doaction' ).click();
                            }
                        } );
                    }
                }
            } );
        } );

        function tc_page_names_width() {
            $( '.tc_wrap .nav-tab-wrapper ul' ).width( $( '.tc_wrap .nav-tab-wrapper' ).width() );
        }

        tc_page_names_width();

        /**
         * =======================================================================
         * Events Filter - Chosen Field with initial 10 values.
         * Search functionality to be handled by ajax request.
         *
         * Tickera > Ticket Types
         * Tickera > Attendees & Tickets
         * Shortcode Builder
         * =======================================================================
         */
        $( 'select.tc-event-filter' ).chosen({
            width: '200px'
        });

        $( 'select.tc-event-filter ~ .chosen-container .chosen-search' ).prepend( '<div class="tc-loader"></div>' );
        $( 'select.tc-event-filter ~ .chosen-container .chosen-search input' ).attr( 'placeholder', tc_vars.please_enter_at_least_3_characters );

        window.tc_searching_event_filter = false;
        $( 'select.tc-event-filter ~ .chosen-container .chosen-search input' ).on( 'keyup', function() {
            let keyword = $( this ).val();
            if ( ! window.searching_event_filter && keyword.length >= 3 ) {
                tc_admin.debounce( function() {
                    $( '.tc-loader' ).show();
                    window.tc_searching_event_filter = true;
                    $.post( tc_vars.ajaxUrl, {
                        action: 'search_event_filter',
                        s: keyword,
                        nonce: tc_vars.ajaxNonce
                    }, function( response ) {
                        window.tc_searching_event_filter = false;
                        if ( response.count ) {
                            $( 'select.tc-event-filter' ).empty().append( response.options_html ).trigger( 'chosen:updated' )
                        }
                        $( '.tc-loader' ).hide();
                    } );
                }, 1000 )
            }
        } );

        /**
         * =======================================================================
         * Ticket Types Filter - Chosen Field with initial 10 values.
         * Search functionality to be handled by ajax request.
         *
         * Shortcode Builder
         * =======================================================================
         */
        $( 'select.tc-ticket-type-filter' ).chosen({
            width: '200px'
        });

        $( 'select.tc-ticket-type-filter ~ .chosen-container .chosen-search' ).prepend( '<div class="tc-loader"></div>' );
        $( 'select.tc-ticket-type-filter ~ .chosen-container .chosen-search input' ).attr( 'placeholder', tc_vars.please_enter_at_least_3_characters );

        window.tc_searching_ticket_type_filter = false;
        $( 'select.tc-ticket-type-filter ~ .chosen-container .chosen-search input' ).on( 'keyup', function() {
            let keyword = $( this ).val();
            if ( ! window.searching_ticket_type_filter && keyword.length >= 3 ) {
                tc_admin.debounce( function() {
                    $( '.tc-loader' ).show();
                    window.tc_searching_ticket_type_filter = true;
                    $.post( tc_vars.ajaxUrl, {
                        action: 'search_ticket_type_filter',
                        s: keyword,
                        nonce: tc_vars.ajaxNonce
                    }, function( response ) {
                        window.tc_searching_ticket_type_filter = false;
                        if ( response.count ) {
                            $( 'select.tc-ticket-type-filter' ).empty().append( response.options_html ).trigger( 'chosen:updated' )
                        }
                        $( '.tc-loader' ).hide();
                    } );
                }, 1000 )
            }
        } );

        /**
         * =======================================================================
         * API Key - Event Category/Name Fields
         * Dynamically Update a Chosen Fields
         * =======================================================================
         */
        $( '#tc-event-category-field' ).chosen().change( function() {

            let event_name = $( '#tc-event-name-field' ),
                category_value = this.value;

            // Clear all options
            event_name.empty();

            // Temporary Disable Event Field
            event_name.prop( 'disabled', true ).trigger( 'chosen:updated' );

            $.post( tc_vars.ajaxUrl, {
                action: 'change_apikey_event_category',
                event_term_category: this.value,
                nonce: tc_vars.ajaxNonce
            }, function( response ) {

                if ( 'object' === typeof response ) {

                    // Update select name
                    let new_event_name = event_name.attr( 'name' ).split( '[' )[ 0 ];
                    $( '#tc-event-name-field' ).attr( 'name', new_event_name + '[' + category_value + ']' + '[]' );

                    // Insert new options
                    event_name.append( '<option value="all" selected>All Events</option>' );
                    $.each( response, function( index, value ) {
                        event_name.append( '<option value=' + index + '>' + value + '</option>' );
                    } );

                    // Enable and update event field with chosen
                    $( '#tc-event-name-field' ).prop( 'disabled', false ).trigger( 'chosen:updated' );
                }
            } );
        } );

        /**
         * =======================================================================
         * Export Attendees PDF
         * Settings > Export PDF
         * =======================================================================
         */
        $( '#export_event_data' ).on( 'click', function( event ) {
            event.preventDefault();
            tc_export_pdf.export();
        });

        /**
         * =======================================================================
         * API Access - Accordion
         * Settings > API Access
         * =======================================================================
         */
        tc_admin.settings_accordion({
            form: $( '#poststuff.tc-api-form' ),
            actions: $( '#poststuff.tc-api-actions' ),
            add: $( '#poststuff.tc-api-actions #add_new_api_key' ),
            cancel: $( '#poststuff.tc-api-form #cancel_add_edit' )
        });

        /**
         * =======================================================================
         * Discount Codes - Accordion
         * Tickera > Discount Codes
         * =======================================================================
         */
        tc_admin.settings_accordion({
            form: $( '#poststuff.tc-discount-form' ),
            actions: $( '#poststuff.tc-discount-actions' ),
            add: $( '#poststuff.tc-discount-actions #add_new_discount_code' ),
            cancel: $( '#poststuff.tc-discount-form #cancel_add_edit' )
        });

        /**
         * =======================================================================
         * Handles left and right arrow keys to move around fields.
         * Tickera > Settings
         * =======================================================================
         */
        $( document ).on( 'keydown', '.tc_wrap:not(#ticket_templates):not(.tc_forms_wrap), #sticky-wrapper', function( e ) {

            let container = $( this ),
                fields = container.find('input, select, textarea, a, .wp-editor-wrap button.insert-media, .wp-editor-wrap button.wp-switch-editor, div.image-check-wrap:not(.auto)').filter(':visible:not([disabled]):not([type="hidden"]):not(.tc-hidden-important):not(.tc_tooltip):not(.chosen-single)');

            tc_admin.keyboard_navigation( container, fields, e );
        } );

        /**
         * =======================================================================
         * Handles left and right arrow keys to move around fields.
         * Tickera > Ticket Templates
         * =======================================================================
         */
        let ticketTemplatesDropListMovable = false;
        $( document ).on( 'keydown', '.tc_wrap#ticket_templates', function( e ) {

            let container = $( this ),
                fields = container.find('input, select, textarea, a, li.ui-state-default').filter(':visible:not([disabled]):not([type="hidden"]):not(.tc-hidden-important):not(.tc_tooltip):not(.chosen-single)');

            let currentField = container.find( ':focus' );

            // Select the first field if there's no currently focused field.
            if ( ! currentField.length ) {
                currentField = $( fields[0] );
                $( fields[0] ).focus();
            }

            if ( currentField.hasClass( 'ui-state-default' ) && ! currentField.hasClass( 'drop-area' ) && e.keyCode == 13 ) {

                /*
                 * Handles Tickera > Ticket Templates
                 * Inserting of elements onto the drop area
                 */
                e.preventDefault();
                let elementContainer = $('.ticket-elements-drop-area #row_1');
                elementContainer.append(currentField);
                elementContainer.find(' > :last-child').focus();
                tc_admin.update_li();
                tc_admin.tc_fix_template_elements_sizes();

            } else if ( currentField.hasClass( 'ui-state-default' ) && currentField.hasClass( 'drop-area' ) && ticketTemplatesDropListMovable === true ) {

                e.preventDefault();

                switch ( e.keyCode ) {

                    case 37: // Left arrow key
                        if ( 'li' == $( currentField ).prev().prop( 'tagName' ).toLowerCase() ) {
                            currentField.insertBefore( currentField.prev() ).focus();
                            tc_admin.update_li();
                            tc_admin.tc_fix_template_elements_sizes();
                        }
                        break;

                    case 39: // Right arrow key
                        if ( $( currentField ).next().length > 0 && 'li' == $( currentField ).next().prop( 'tagName' ).toLowerCase() ) {
                            currentField.insertAfter( currentField.next() ).focus();
                            tc_admin.update_li();
                            tc_admin.tc_fix_template_elements_sizes();
                        }
                        break;

                    case 38: // Up arrow key
                        currentField.closest( 'ul' ).prev().append( currentField );
                        currentField.focus();
                        tc_admin.update_li();
                        tc_admin.tc_fix_template_elements_sizes();
                        break;

                    case 40: // Down arrow key
                        if ( currentField.closest( 'ul' ).next().length > 0 && 'ul' == currentField.closest( 'ul' ).next().prop( 'tagName' ).toLowerCase() ) {
                            currentField.closest( 'ul' ).next().append( currentField );
                            currentField.focus();
                            tc_admin.update_li();
                            tc_admin.tc_fix_template_elements_sizes();
                        }
                        break;

                    case 13: // Enter key
                    case 27: // Esc key
                        ticketTemplatesDropListMovable = false;
                        break;

                    case 8: // Delete key

                        /*
                         * Handles Tickera > Ticket Templates
                         * Removing of elements
                         */
                        currentField.removeClass( 'drop-area' ).appendTo( '#ticket_elements' );
                        tc_admin.update_li();
                        tc_admin.tc_fix_template_elements_sizes();
                        currentField.focus();
                        ticketTemplatesDropListMovable = false;
                        break;

                    default:
                        tc_admin.keyboard_navigation( container, fields, e );
                }

            } else if ( currentField.hasClass( 'ui-state-default' ) && currentField.hasClass( 'drop-area' ) && ticketTemplatesDropListMovable === false ) {

                e.preventDefault();

                switch ( e.keyCode ) {

                    case 13: // Enter key
                        ticketTemplatesDropListMovable = true;
                        break;

                    case 8: // Delete key

                        /*
                         * Handles Tickera > Ticket Templates
                         * Removing of elements
                         */
                        currentField.removeClass( 'drop-area' ).appendTo( '#ticket_elements' );
                        tc_admin.update_li();
                        tc_admin.tc_fix_template_elements_sizes();
                        currentField.focus();
                        ticketTemplatesDropListMovable = false;
                        break;

                    default:
                        tc_admin.keyboard_navigation( container, fields, e );
                }

            } else {
                tc_admin.keyboard_navigation( container, fields, e );
            }
        } );
    } );

    /**
     * Handles Ticket Templates Thickbox close
     */
    $( document ).on( 'click', '#tc_tb_close', function( e ) {
        e.preventDefault();
        tb_remove();
    } );

    /**
     * Handles Ticket Templates Thickbox Apply
     */
    $( document ).on( 'click', '#tc_tb_apply', function( e ) {

        e.preventDefault();
        let fieldToUpdate = $( '.ticket-elements-drop-area .tc-active' );

        $( '.tc-thickbox' ).find( 'input, select' ).each( function() {

            let value = $( this ).val(),
                fieldName = $( this ).attr( 'name' );

            if ( $( this ).hasClass( 'tc-color-picker' ) ) {
                fieldToUpdate.find( '[name="' + fieldName + '"]' ).wpColorPicker( 'color', value ).trigger('change');

            } else {
                fieldToUpdate.find( '[name="' + fieldName + '"]' ).val( value ).trigger('chosen:updated');
            }
        });
    } );

    /**
     * Admin dashboard
     */
    $( '#wpbody-content' ).ready( function() {
        $( '.tc-admin-notice' ).show();
    } );

    const tc_export_pdf = {

        export: async function( page ) {

            page = ( typeof page !== 'undefined' ) ? page : 1;

            let eventId = $( 'select[name="tc_export_event_data"]' ).val(),
                exportDataButton = $( '#export_event_data' ),
                progressBar = exportDataButton.closest( 'form' ).find( '.tc-progress-bar' ),
                nonce = tc_vars.ajaxNonce;

            await $.post( tc_vars.ajaxUrl, { action: 'prepare_export_data', event_id: eventId, page: page, nonce: nonce }, function( response ) {

                if ( typeof response !== 'undefined' && response.success ) {
                    tc_export_pdf.export( response.page );
                    progressBar.progressbar( { value: response.progress } ).show();
                    exportDataButton.hide();

                } else {
                    exportDataButton.closest( 'form' ).submit();
                    progressBar.progressbar( { value: 0 } ).hide();
                    exportDataButton.show();
                }
            } )
        }
    }

    window.tc_admin = {

        /**
         * Delays the process
         */
        debounce: ( function() {
            let timer = 0;
            return function( callback, ms ) {
                clearTimeout( timer );
                timer = setTimeout( callback, ms );
            };
        })(),

        settings_accordion: function( attr ) {

            let form = {
                container: attr.form,
                actions: attr.actions,
                containerHeight: attr.form.outerHeight(),
                actionsHeight: attr.actions.outerHeight()
            };

            // Insert identifiers
            form.container.addClass( 'tc-accordion' );
            form.actions.addClass( 'tc-accordion tc-accordion-actions' );

            // Show action container as default. Set initial container max-height.
            if ( form.container.length && form.actions.length ) {
                form.container.css( { 'max-height': 0, 'display': 'block' } );
                form.actions.css( { 'max-height': form.actionsHeight } );
            }

            // Edit
            if ( form.container.hasClass( 'tc-edit' ) ) {
                form.container.css( { 'max-height': 'inherit' } );
                form.actions.css( 'max-height', 0 );
            }

            // Add
            attr.add.on( 'click', function( e ) {
                e.preventDefault();
                form.container.css( { 'max-height': form.containerHeight } );
                form.actions.css( 'max-height', 0 );

                setTimeout( function() {
                    form.container.css( { 'max-height': 'inherit' } );
                }, 500 );
            });

            // Cancel
            attr.cancel.on( 'click', function( e ) {
                e.preventDefault();
                form.containerHeight = form.container.outerHeight();
                form.container.css( 'max-height', form.containerHeight );

                setTimeout( function() {
                    form.container.css( 'max-height', 0 );
                    form.actions.css( 'max-height', form.actionsHeight );
                }, 100 );
            });
        },

        chosen: function( element ) {
            element.not( '.tc-regular-select' ).chosen( {
                disable_search_threshold: 5,
                allow_single_deselect: false
            } );
        },

        /**
         * Fix chosen container's styles (e.g width) after values are updated.
         *
         * @param element
         * @since 3.5.1.1
         */
        fix_chosen: function( element ) {

            if ( typeof element !== 'undefined' ) {
                element = element.not( '.tc-regular-select' );
                element.css( { 'width': '25em', 'display': 'block' } ).chosen( { disable_search_threshold: 5, allow_single_deselect: false } );
                element.css( 'display', 'none' );
                element.next( '.chosen-container' ).css( { 'width': '100%', 'max-width': '25em', 'min-width': '1em' } );

            } else {
                $( '.tc_wrap select:not(.tc-regular-select)' ).css( { 'width': '25em', 'display': 'block' } ).chosen( { disable_search_threshold: 5, allow_single_deselect: false } );
                $( '.tc_wrap select:not(.tc-regular-select)' ).css( 'display', 'none' );
                $( '.tc_wrap .chosen-container' ).css( { 'width': '100%', 'max-width': '25em', 'min-width': '1em' } );
            }
        },

        destroy_chosen: function( element ) {
            element.chosen( 'destroy' );
        },

        /**
         * Initialize dynamic fields
         */
        init_dynamic_fields: function() {

            $( '.tc-dynamic-fields' ).each( function() {

                let childField = $( this ),
                    childFieldContainer = childField.closest( 'div' ),
                    childFieldParentContainer = childField.closest( '.inside' ),
                    parentField = childField.data( 'dynamic-field-name' ),
                    fieldFunction = childField.data( 'dynamic-field-function' );

                $( '[name="' + parentField + '"]' ).on( 'change', function() {

                    // Disable enter key/submit until ajax responses.
                    $( this ).on( 'keypress', function( e ) {
                        if ( 13 === e.keyCode ) {
                            e.preventDefault();
                        }
                    } );

                    // Disable Save/Update button until ajax responses
                    $( 'input[name="save"]' ).prop( 'disabled', true );

                    // Disable target field until ajax responses
                    childFieldParentContainer.addClass( 'tc-disable' );

                    $.post( tc_vars.ajaxUrl, { action: 'get_' + fieldFunction + '_ajax', value: $( this ).val() }, function( response ) {

                        if ( typeof response !== 'undefined' ) {

                            /**
                             * Disable field
                             */
                            if ( typeof response.disable !== 'undefined' && response.disable ) {
                                childFieldContainer.addClass( 'tc-disable' );

                            } else {
                                childFieldContainer.removeClass( 'tc-disable' );
                            }

                            /**
                             * Refresh field with new values
                             */
                            childField.html( response.value );

                        } else {
                            childField.empty();
                        }

                        // Enable Save/Update button
                        $( 'input[name="save"]' ).prop( 'disabled', false );

                        // Enable target field
                        childFieldParentContainer.removeClass( 'tc-disable' );
                    });
                });
            });
        },

        /**
         * Initialize Conditionals
         */
        init_conditional: function () {

            $( '.tc_conditional' ).each( function() {
                tc_admin.conditions( $( this ) );
            } );

            $( document ).on( 'change', '.has_conditional', function() {

                $( '.tc_conditional' ).each( function() {
                    tc_admin.conditions( $( this ) );
                } );
            } );
        },

        /**
         * Check if the field has a condition and execute the action based on its values.
         *
         * @param obj
         */
        conditions: function ( obj ) {

            let field_name = obj.attr( 'data-condition-field_name' ),
                selected_value;

            if ( !$( '.' + field_name ).hasClass( 'has_conditional' ) ) {
                $( '.' + field_name ).addClass( 'has_conditional' );
            }

            let field_type = obj.attr( 'data-condition-field_type' ),
                value = obj.attr( 'data-condition-value' ),
                action = obj.attr( 'data-condition-action' );

            switch ( field_type ) {

                case 'radio':
                    selected_value = $( '.' + field_name + ':checked' ).val();
                    break;

                case 'checkbox':
                    selected_value = $( '.' + field_name ).is( ':checked' );
                    break;

                case 'text':
                case 'textarea':
                    selected_value = $( '.' + field_name ).val();
                    break;

                case 'select':
                    selected_value = $( '.' + field_name + ' option:selected' ).val();
                    break;

                default:
                    selected_value = '';
            }

            if ( value == selected_value ) {

                if ( 'hide' == action ) {
                    obj.hide().attr( 'disabled', true );
                    $( '#' + obj.attr( 'id' ) + '-error' ).remove();

                } else if ( 'show' == action ) {
                    obj.show().attr( 'disabled', false );
                }

            } else {

                if ( 'hide' == action ) {
                    obj.show().attr( 'disabled', false );

                } else if ( 'show' == action ) {
                    obj.hide().attr( 'disabled', true );
                    $( '#' + obj.attr( 'id' ) + '-error' ).remove();
                }
            }

            tc_admin.fix_chosen();
        },

        /**
         * Initialize Chosen
         * @param elem
         * @param dataSource
         */
        initialize_chosen: function( elem, dataSource ) {

            for ( let i = 0; i < dataSource.length; i++ ) {
                elem.append( '<option value="' + dataSource[ i ].id + '">' + dataSource[ i ].text + '</option>' );
            }

            $( ".order-details select" ).chosen( {
                disable_search_threshold: 5,
                allow_single_deselect: false
            } );
        },

        inlineChosenEdit:function( elem, replaceWith, connectWith ) {

            let clicked;

            elem.hover( function() {
                    $( this ).addClass( 'inline_hover' );
                }, function() {
                    $( this ).removeClass( 'inline_hover' );
                }
            );

            elem.click( function() {

                if ( !$( this ).hasClass( 'inline_clicked' ) ) {

                    clicked = $( this );

                    // Leave a mark on input
                    $( this ).addClass( 'inline_clicked' );

                    // Collect Related Ticket Types
                    let ticket_instance_id = $( this ).siblings( '.ID' ).attr( 'data-id' );
                    $.post( tc_vars.ajaxUrl, {
                        action: 'get_ticket_type_instances',
                        tc_ticket_instance_id: ticket_instance_id,
                        nonce: tc_vars.ajaxNonce
                    }, function( response ) {
                        if ( !response.error ) {
                            clicked.hide().after( replaceWith );
                            tc_admin.initialize_chosen( replaceWith, response );
                        } else {
                            replaceWith = '<td>' + response.error + '</td>';
                            clicked.hide().after( replaceWith );
                        }
                    } );

                    // Update Attendee Information
                    replaceWith.on( 'change', function() {

                        // Remove a mark to an input
                        clicked.removeClass( 'inline_clicked' );

                        let select_chosen = $( this ).find( ':selected' );

                        if ( select_chosen.val() != "" ) {
                            connectWith.val( select_chosen.val() ).change();
                            clicked.text( select_chosen.text() );
                        }

                        clicked.text( select_chosen.text() );

                        var ticket_id = $( this ).parent( 'tr' ).find( '.ID' );
                        ticket_id = ticket_id.attr( 'data-id' );

                        tc_admin.save_attendee_info( ticket_id, $( this ).prev().attr( 'class' ), select_chosen.val() );

                        $( this ).chosen( 'destroy' ).empty().remove();
                        clicked.show();
                    } );
                }
            } );
        },

        inlineEdit:function ( elem, replaceWith, connectWith ) {

            let clicked;

            elem.hover( function() {
                $( this ).addClass( 'inline_hover' );

            }, function() {
                $( this ).removeClass( 'inline_hover' );
            } );

            elem.click( function() {

                if ( !$( this ).hasClass( 'inline_clicked' ) ) {

                    clicked = $( this );

                    // Leave a mark on input
                    $( this ).addClass( 'inline_clicked' );

                    let orig_val = $( this ).html();
                    $( replaceWith ).val( $.trim( orig_val ) );

                    $( this ).hide();
                    $( this ).after( replaceWith );
                    replaceWith.focus();

                    /* Update Attendee Information */
                    $( replaceWith ).blur( function() {

                        // Remove a mark of an input
                        clicked.removeClass( 'inline_clicked' );

                        if ( clicked.val() != "" ) {
                            connectWith.val( $( this ).val() ).change();
                            clicked.text( $( this ).val() );
                        }

                        clicked.text( $( this ).val() );

                        var ticket_id = $( this ).parent( 'tr' ).find( '.ID' );
                        ticket_id = ticket_id.attr( 'data-id' );

                        tc_admin.save_attendee_info( ticket_id, $( this ).prev().attr( 'class' ), $( this ).val() );

                        $( this ).remove();
                        clicked.show();

                    } );
                }
            } );
        },

        save_attendee_info: function( ticket_id, meta_name, meta_value ) {
            $.post( tc_vars.ajaxUrl, {
                action: 'save_attendee_info',
                post_id: ticket_id,
                meta_name: meta_name,
                meta_value: meta_value,
                nonce: tc_vars.ajaxNonce
            } );
        },

        tb_show: function( id, args ) {

            tc_admin.tb_remove();

            let title = ( typeof args.title !== 'undefined' && args.title ) ? args.title : '',
                content = ( typeof args.content !== 'undefined' && args.content ) ? args.content : '',
                modalHtml = '' +
                '<div id="' + id + '_modal' + '" style="display:none;" class="tc-thickbox">' +
                '<div class="inner-wrap">' +
                ( title ? '<p class="tc-tb-title">' + title + '</p>' : '' );

            modalHtml += '<div class="tc-tb-content">' + content + '</div>';

            let actions = ( typeof args.actions !== 'undefined' ) ? args.actions : null;
            if ( actions ) {
                modalHtml += '<div class="tc-tb-actions">';
                Object.values( actions ).forEach( function( action ) {
                    let actionName = ( typeof action.name !== 'undefined' ) ? action.name : '',
                        actionLabel = ( typeof action.label !== 'undefined' ) ? action.label : '',
                        actionClass = ( typeof action.class !== 'undefined' ) ? action.class : '';
                    modalHtml += '<a href="#" class="' + actionClass + '" id="' + actionName + '">' + actionLabel + '</a>';
                })

                modalHtml += '</div>';
            }

            modalHtml += '</div></div>';

            let width = ( typeof args.styles.dimension.width !== 'undefined' ) ? args.styles.dimension.width : 0,
                height = ( typeof args.styles.dimension.height !== 'undefined' ) ? args.styles.dimension.height : 0,
                url = '#TB_inline?width=' + width + '&height=' + height + '&inlineId=' + id + '_modal';

            $( '#' + id ).append( modalHtml );
            tb_show( args.title, url );
            $( '#TB_window' ).addClass('tc-thickbox');

            let field = typeof args.field !== 'undefined' ? args.field : null;
            field.addClass( 'tc-active' );

            if ( field ) {
                $( 'body' ).on( 'thickbox:removed', function() {
                    field.removeClass( 'tc-active' );
                    field.focus();
                } );
            }

            // Fix chosen fields
            $( '.tc-thickbox' ).find( 'select' ).each( function() {
                $( this ).chosen( 'destroy' ).chosen( 'destroy' );
                $( this ).next( '.chosen-container' ).remove();
                $( this ).next( '.chosen-container' ).remove();
                $( this ).chosen().chosen();
            });

            // Fix color picker
            $( '.tc-thickbox' ).find( '.tc-color-picker' ).each( function() {

                let field = $( this ),
                    fieldContainer = field.closest( '.wp-picker-container' );

                field.insertAfter( fieldContainer ).hide();
                fieldContainer.remove();

                field.show();
                field.wpColorPicker();
            });
        },

        tb_remove: function() {
            tb_remove();
            $( '.tc-thickbox' ).remove();
        },

        /**
         * =======================================================================
         * Handles left and right arrow keys to move around fields.
         * =======================================================================
         */
        keyboard_navigation: function( container, fields, event ) {

            let currentField = container.find( ':focus' );

            // Select the first field if there's no currently focused field.
            if ( ! currentField.length ) {
                currentField = $( fields[0] );
                $( fields[0] ).focus();
            }

            let currentFieldElementType = $( currentField ).prop( 'tagName' ).toLowerCase(),
                currentFieldType = $( currentField ).attr( 'type' ),
                index = $( fields ).index( currentField );

            if ( ( currentFieldElementType === 'input' && currentFieldType.includes( 'text' ) ) || currentFieldElementType === 'textarea' ) {

                let caretPlacement = $(currentField).prop('selectionStart'),
                    fieldValueLength = $(currentField).val().length;

                if (event.keyCode == 37 && caretPlacement === 0) {
                    $(fields[index - 1]).focus();

                } else if (event.keyCode == 39 && caretPlacement === fieldValueLength) {
                    $(fields[index + 1]).focus();
                }

            } else if ( currentFieldElementType === 'input' && currentFieldType.includes( 'checkbox' ) && event.keyCode == 13 ) {

                if (currentField.prop('checked')) {
                    currentField.prop('checked', false).trigger('change');

                } else {
                    currentField.prop('checked', true).trigger('change');
                }

            } else if ( currentFieldElementType === 'input' && currentFieldType.includes( 'radio' ) ) {

                event.preventDefault();

                switch (event.keyCode) {

                    case 37: // Left arrow key
                        $(fields[index - 1]).focus();
                        break;

                    case 39: // Right arrow key
                        $(fields[index + 1]).focus();
                        break;

                    case 13: // Enter key
                        currentField.prop('checked', true).trigger('change');
                        break;
                }

            } else {

                switch ( event.keyCode ) {

                    case 37: // Left arrow key
                        $( fields[ index - 1 ] ).focus();
                        break;

                    case 39: // Right arrow key
                        $( fields[ index + 1 ] ).focus();
                        break;

                    case 13: // Enter key

                        // Handles Tickera > Settings > Payment Gateways
                        if ( currentFieldElementType === 'div' || currentField.hasClass( 'image-check-wrap' ) ) {
                            currentField.toggleClass( 'active-gateway' );

                            if ( currentField.hasClass( 'active-gateway' ) ) {
                                currentField.find( 'input.tc_active_gateways' ).prop( 'checked', true );

                            } else {
                                currentField.find( 'input.tc_active_gateways' ).prop( 'checked', false );
                            }
                        }

                    case 9: // Tab key

                        /*
                         * Handles Tickera > Settings > Sticky Sidebar
                         * Move to tc_wrap on tab
                         */
                        if ( $( currentField ).closest( '#sticky-wrapper' ).length ) {
                            event.preventDefault();
                            $( '.tc_wrap' ).trigger( 'keydown' );
                        }
                        break;
                }
            }

            // Move back to from tc_wrap to sticky sidebar if it exists
            if ( index === 0 ) {

                if ( container.closest( '.tc_wrap' ).length
                    && container.closest( '.tc_outside_wrap' ).find( '#sticky-wrapper' ).length
                    && event.keyCode === 37
                ) {
                    event.preventDefault();
                    $( '#sticky-wrapper' ).trigger( 'keydown' );
                }
            }

            // Identifying the currently focused field whether it is the first or last field

        },

        update_li: function() {

            var children_num = 0,
                current_child_num = 0;

            $( ".rows ul" ).each( function() {

                // Empty the array
                ticket_classes.length = 0;

                children_num = $( this ).children( 'li' ).length;
                $( this ).children( 'li' ).removeClass();
                $( this ).children( 'li' ).addClass( "ui-state-default" );
                $( this ).children( 'li' ).addClass( "drop-area cols cols_" + children_num );
                $( this ).children( 'li' ).last().addClass( "last_child" );
                $( this ).children( 'li' ).attr( 'tabindex', 0 );
                $( this ).find( 'li' ).each( function( index, element ) {

                    if ( $.inArray( $( this ).attr( 'data-class' ), ticket_classes ) == -1 ) {
                        ticket_classes.push( $( this ).attr( 'data-class' ) );
                    }
                } );

                $( this ).find( '.rows_classes' ).val( ticket_classes.join() );
            } );
            tc_admin.tc_fix_template_elements_sizes();

            $( ".rows ul li" ).last().addClass( "last_child" );
            $( ".tc_wrap select:not(.tc-regular-select)" ).css( 'width', '25em' );
            $( ".tc_wrap select:not(.tc-regular-select)" ).css( 'display', 'block' );
            $( ".tc_wrap select:not(.tc-regular-select)" ).chosen( { disable_search_threshold: 5 } );
            $( ".tc_wrap select:not(.tc-regular-select)" ).css( 'display', 'none' );
            $( ".tc_wrap .chosen-container" ).css( 'width', '100%' );
            $( ".tc_wrap .chosen-container" ).css( 'max-width', '25em' );
            $( ".tc_wrap .chosen-container" ).css( 'min-width', '1em' );
        },

        tc_fix_template_elements_sizes: function() {

            $( ".rows ul" ).each( function() {

                var maxHeight = -1;

                $( this ).find( 'li' ).each( function() {
                    $( this ).removeAttr( "style" );
                    maxHeight = maxHeight > $( this ).height() ? maxHeight : $( this ).height();
                } );

                $( this ).find( 'li' ).each( function() {
                    $( this ).height( maxHeight );
                } );
            } );
        }
    }

    /**
     * Process Bulk Deletion of Tickets
     * Tickera > Settings > Delete Info
     * @type {{process_delete: ((function(*, *): Promise<void>)|*), loading: Window.tc_dl.loading}}
     * @since 3.5.2.3
     */
    function tc_delete_info_toggle_controls( disabled ) {
        var $controls = $( '#tc_delete_info' ).find( 'select, input, button' );
        $controls.prop( 'disabled', disabled );
        $controls.filter( 'select' ).trigger( 'chosen:updated' );
    }

    function tc_delete_info_error_message( xhr ) {
        if ( xhr && xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message ) {
            return xhr.responseJSON.data.message;
        }
        return tc_vars.something_went_wrong;
    }

    window.tc_dl = {

        state: null,

        start: function( eventIds, deleteOrders ) {
            this.state = {
                eventIds: eventIds.slice( 0 ),
                deleteOrders: deleteOrders === 'yes' ? 'yes' : 'no',
                deleted: 0
            };
            $( '.tc_dl_notice' ).removeClass( 'tc-dl-error' ).addClass( 'tc-dl-notice' ).text( sprintf( tc_vars.tickets_removed_message, 0 ) );
            tc_delete_info_toggle_controls( true );
            this.loading( true );
            this.process_delete();
        },

        loading: function( loading ) {
            $( '.tc-delete-tickets-loader' ).css( 'display', loading ? 'inline-block' : 'none' );
        },

        process_delete: function() {
            var self = this;

            $.ajax( {
                type: 'POST',
                dataType: 'json',
                url: tc_vars.ajaxUrl,
                data: {
                    action: 'tc_delete_tickets',
                    nonce: tc_vars.ajaxNonce,
                    event_ids: self.state.eventIds,
                    delete_orders: self.state.deleteOrders
                }
            } ).done( function( response ) {
                if ( ! response || ! response.success || ! response.data ) {
                    self.fail( tc_vars.something_went_wrong );
                    return;
                }

                self.state.deleted += parseInt( response.data.deleted, 10 ) || 0;
                $( '.tc_dl_notice' ).removeClass( 'tc-dl-error' ).addClass( 'tc-dl-notice' ).text( sprintf( tc_vars.tickets_removed_message, self.state.deleted ) );

                if ( response.data.completed ) {
                    self.finish();
                } else if ( ( parseInt( response.data.processed, 10 ) || 0 ) > 0 ) {
                    self.process_delete();
                } else {
                    self.fail( tc_vars.something_went_wrong );
                }
            } ).fail( function( xhr ) {
                var data = xhr && xhr.responseJSON ? xhr.responseJSON.data : null;
                if ( data ) {
                    self.state.deleted += parseInt( data.deleted, 10 ) || 0;
                }
                self.fail( tc_delete_info_error_message( xhr ) );
            } );
        },

        finish: function() {
            this.loading( false );
            tc_delete_info_toggle_controls( false );
            this.state = null;
        },

        fail: function( message ) {
            var progress = this.state ? sprintf( tc_vars.tickets_removed_message, this.state.deleted ) + ' ' : '';
            $( '.tc_dl_notice' ).removeClass( 'tc-dl-notice' ).addClass( 'tc-dl-error' ).text( progress + message );
            this.finish();
        }
    };

    window.tc_checkin_removal = {

        state: null,

        start: function( eventIds, dateFrom, dateTo ) {
            this.state = {
                eventIds: eventIds.slice( 0 ),
                dateFrom: dateFrom,
                dateTo: dateTo,
                tickets: 0,
                checkins: 0,
                checkouts: 0
            };
            $( '.tc_remove_checkins_notice' ).removeClass( 'tc-dl-error' ).addClass( 'tc-dl-notice' ).text( tc_vars.checkins_preview_message );
            tc_delete_info_toggle_controls( true );
            this.loading( true );
            this.preview();
        },

        loading: function( loading ) {
            $( '.tc-remove-checkins-loader' ).css( 'display', loading ? 'inline-block' : 'none' );
        },

        update_notice: function() {
            $( '.tc_remove_checkins_notice' ).removeClass( 'tc-dl-error' ).addClass( 'tc-dl-notice' ).text(
                sprintf( tc_vars.checkins_removed_message, this.state.tickets, this.state.checkins, this.state.checkouts )
            );
        },

        add_batch: function( data ) {
            this.state.tickets += parseInt( data.tickets_updated, 10 ) || 0;
            this.state.checkins += parseInt( data.checkins_removed, 10 ) || 0;
            this.state.checkouts += parseInt( data.checkouts_removed, 10 ) || 0;
        },

        preview: function() {
            var self = this;

            $.ajax( {
                type: 'POST',
                dataType: 'json',
                url: tc_vars.ajaxUrl,
                data: {
                    action: 'tc_remove_event_checkins',
                    nonce: tc_vars.ajaxNonce,
                    preview: 'yes',
                    event_ids: self.state.eventIds,
                    date_from: self.state.dateFrom,
                    date_to: self.state.dateTo
                }
            } ).done( function( response ) {
                if ( ! response || ! response.success || ! response.data || ! response.data.preview ) {
                    self.fail( tc_vars.something_went_wrong );
                    return;
                }

                var matched = parseInt( response.data.matched_tickets, 10 ) || 0;
                if ( ! matched ) {
                    $( '.tc_remove_checkins_notice' ).removeClass( 'tc-dl-error' ).addClass( 'tc-dl-notice' ).text( tc_vars.checkins_no_matches_message );
                    self.finish();
                    return;
                }

                var message = sprintf(
                    matched === 1 ? tc_vars.remove_checkins_one_confirmation_message : tc_vars.remove_checkins_many_confirmation_message,
                    matched
                );

                if ( confirm( message ) ) {
                    self.update_notice();
                    self.process_delete();
                } else {
                    $( '.tc_remove_checkins_notice' ).removeClass( 'tc-dl-error' ).addClass( 'tc-dl-notice' ).text( tc_vars.checkins_cancelled_message );
                    self.finish();
                }
            } ).fail( function( xhr ) {
                self.fail( tc_delete_info_error_message( xhr ) );
            } );
        },

        process_delete: function() {
            var self = this;

            $.ajax( {
                type: 'POST',
                dataType: 'json',
                url: tc_vars.ajaxUrl,
                data: {
                    action: 'tc_remove_event_checkins',
                    nonce: tc_vars.ajaxNonce,
                    event_ids: self.state.eventIds,
                    date_from: self.state.dateFrom,
                    date_to: self.state.dateTo
                }
            } ).done( function( response ) {
                if ( ! response || ! response.success || ! response.data ) {
                    self.fail( tc_vars.something_went_wrong );
                    return;
                }

                self.add_batch( response.data );
                self.update_notice();

                if ( response.data.completed ) {
                    self.finish();
                } else if ( ( parseInt( response.data.processed, 10 ) || 0 ) > 0 ) {
                    self.process_delete();
                } else {
                    self.fail( tc_vars.something_went_wrong );
                }
            } ).fail( function( xhr ) {
                var data = xhr && xhr.responseJSON ? xhr.responseJSON.data : null;
                if ( data ) {
                    self.add_batch( data );
                }
                self.fail( tc_delete_info_error_message( xhr ) );
            } );
        },

        finish: function() {
            this.loading( false );
            tc_delete_info_toggle_controls( false );
            this.state = null;
        },

        fail: function( message ) {
            var progress = '';
            if ( this.state ) {
                progress = sprintf( tc_vars.checkins_removed_message, this.state.tickets, this.state.checkins, this.state.checkouts ) + ' ';
            }
            $( '.tc_remove_checkins_notice' ).removeClass( 'tc-dl-notice' ).addClass( 'tc-dl-error' ).text( progress + message );
            this.finish();
        }
    };

    setTimeout(function(){
      jQuery('.tc-notice-bridge .notice-dismiss').click(function(){
        jQuery.ajax({
           type : "post",
           dataType : "json",
           url : tc_vars.ajaxUrl,
           data : {action: "tc_remove_notification"},
           success: function(response) {
           }
        });
      });

      /*
     * ThemeTick promotion on Appearance > Themes ("Unlock 40% discount", CLAIM MY 40% OFF).
     * Switched off. The code below stays for the next promotion: set tc_theme_promo to true.
     */
    var tc_theme_promo = false;

    if(tc_theme_promo && tc_vars.check_for_cookie == ''){
        jQuery(".themes-php .themes").prepend("<div class='theme themetick-adv'><button type='button' class='notice-dismiss'><span class='screen-reader-text'>Dismiss this notice.</span></button>"
        +"<div class='theme-screenshot'><img src='"+tc_vars.plugin_uri+"/images/themetick-background-themes.png' /></div>"
        +"<div class='theme-text'><h3>Unlock 40% discount on Themetick Themes!</h3>"
        +"<p>Elevate your website's aesthetics and functionality with specially crafted themes, "
        +"designed to integrate seamlessly with Tickera.<br/>"
        +"<br />Use discount code: <strong>W4PTCK0</strong></p>"
        +"</div>"
    		+"<div class='theme-actions-themetick theme-id-container'>"
  			+"<a target='_blank' class='button button-primary customize load-customize hide-if-no-customize' href='https://themetick.com/'>CLAIM MY 40% OFF</a>"
        +"</div>"
        +"</div>");

        setTimeout( function() {
            $( '.themetick-adv' ).addClass( 'visible' );
        }, 300 );

        jQuery('.themetick-adv .notice-dismiss').click(function(){
          jQuery('.themetick-adv').remove();
          jQuery.ajax({
             type : "post",
             dataType : "json",
             url : tc_vars.ajaxUrl,
             data : {action: "tc_remove_notification_theme"},
             success: function(response) {
             }
          });
        });
      }
    },500);

} )( jQuery );
