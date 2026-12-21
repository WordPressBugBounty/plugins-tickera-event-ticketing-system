<?php

if (!defined('ABSPATH'))
    exit; // Exit if accessed directly

function tickera_get_event_recurrence_fields($field_name, $field_id) {
    global $post;
    $event_recurrence_type = get_post_meta($post->ID, 'event_recurrence_type', true);
    $event_recurrence_interval = get_post_meta($post->ID, 'event_recurrence_interval', true);
    $event_recurrence_end_date = get_post_meta($post->ID, 'event_recurrence_end_date', true);
    $event_recurrence_days = get_post_meta($post->ID, 'event_recurrence_days', true);
    $event_recurrence_day_of_month = get_post_meta($post->ID, 'event_recurrence_day_of_month', true);
    ?>
    <div class="event_recurrence_fields">
        <label>
            <input type="checkbox" name="event_recurrence_enabled" id="event_recurrence_enabled" <?php checked(get_post_meta($post->ID, 'event_recurrence_enabled', true), '1'); ?> />
            <?php _e('Enable Recurring Event', 'tickera-event-ticketing-system'); ?>
        </label>
        
        <div id="recurrence_settings" style="display: none;">
            <div class="recurrence_type">
                <label><?php _e('Recurrence Type:', 'tickera-event-ticketing-system'); ?></label>
                <select name="event_recurrence_type" id="event_recurrence_type">
                    <option value="daily" <?php selected($event_recurrence_type, 'daily'); ?>><?php _e('Daily', 'tickera-event-ticketing-system'); ?></option>
                    <option value="weekly" <?php selected($event_recurrence_type, 'weekly'); ?>><?php _e('Weekly', 'tickera-event-ticketing-system'); ?></option>
                    <option value="monthly" <?php selected($event_recurrence_type, 'monthly'); ?>><?php _e('Monthly', 'tickera-event-ticketing-system'); ?></option>
                    <option value="yearly" <?php selected($event_recurrence_type, 'yearly'); ?>><?php _e('Yearly', 'tickera-event-ticketing-system'); ?></option>
                </select>
            </div>
            
            <div class="recurrence_interval">
                <label><?php _e('Repeat Every:', 'tickera-event-ticketing-system'); ?></label>
                <input type="number" name="event_recurrence_interval" id="event_recurrence_interval" value="<?php echo esc_attr($event_recurrence_interval); ?>" min="1" />
                <span id="interval_unit"><?php _e('day(s)', 'tickera-event-ticketing-system'); ?></span>
            </div>
            
            <div class="recurrence_days" style="display: none;">
                <label><?php _e('Repeat On:', 'tickera-event-ticketing-system'); ?></label>
                <div class="weekdays">
                    <?php
                    $days = array('monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday');
                    $selected_days = explode(',', $event_recurrence_days);
                    foreach ($days as $day) {
                        ?>
                        <label>
                            <input type="checkbox" name="event_recurrence_days[]" value="<?php echo $day; ?>" <?php checked(in_array($day, $selected_days)); ?> />
                            <?php _e(ucfirst($day), 'tickera-event-ticketing-system'); ?>
                        </label>
                        <?php
                    }
                    ?>
                </div>
            </div>
            
            <div class="recurrence_day_of_month" style="display: none;">
                <label><?php _e('Day of Month:', 'tickera-event-ticketing-system'); ?></label>
                <input type="number" name="event_recurrence_day_of_month" id="event_recurrence_day_of_month" value="<?php echo esc_attr($event_recurrence_day_of_month); ?>" min="1" max="31" />
            </div>
            
            <div class="recurrence_end_date">
                <label><?php _e('End Date:', 'tickera-event-ticketing-system'); ?></label>
                <input type="text" name="event_recurrence_end_date" id="event_recurrence_end_date" value="<?php echo esc_attr($event_recurrence_end_date); ?>" class="datepicker" />
            </div>
        </div>
    </div>
    
    <script type="text/javascript">
    jQuery(document).ready(function($) {
        function toggleRecurrenceSettings() {
            if ($('#event_recurrence_enabled').is(':checked')) {
                $('#recurrence_settings').show();
            } else {
                $('#recurrence_settings').hide();
            }
        }
        
        function updateIntervalUnit() {
            var type = $('#event_recurrence_type').val();
            var unit = '';
            switch(type) {
                case 'daily':
                    unit = '<?php _e('day(s)', 'tickera-event-ticketing-system'); ?>';
                    break;
                case 'weekly':
                    unit = '<?php _e('week(s)', 'tickera-event-ticketing-system'); ?>';
                    break;
                case 'monthly':
                    unit = '<?php _e('month(s)', 'tickera-event-ticketing-system'); ?>';
                    break;
                case 'yearly':
                    unit = '<?php _e('year(s)', 'tickera-event-ticketing-system'); ?>';
                    break;
            }
            $('#interval_unit').text(unit);
        }
        
        function toggleRecurrenceOptions() {
            var type = $('#event_recurrence_type').val();
            $('.recurrence_days, .recurrence_day_of_month').hide();
            if (type === 'weekly') {
                $('.recurrence_days').show();
            } else if (type === 'monthly') {
                $('.recurrence_day_of_month').show();
            }
        }
        
        $('#event_recurrence_enabled').on('change', toggleRecurrenceSettings);
        $('#event_recurrence_type').on('change', function() {
            updateIntervalUnit();
            toggleRecurrenceOptions();
        });
        
        toggleRecurrenceSettings();
        updateIntervalUnit();
        toggleRecurrenceOptions();
    });
    </script>
    <?php
}

function tickera_save_recurring_event_meta($post_id) {
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }
    
    $recurrence_enabled = isset($_POST['event_recurrence_enabled']) ? '1' : '0';
    update_post_meta($post_id, 'event_recurrence_enabled', $recurrence_enabled);
    
    if ($recurrence_enabled === '1') {
        $fields = array(
            'event_recurrence_type',
            'event_recurrence_interval',
            'event_recurrence_end_date',
            'event_recurrence_day_of_month'
        );
        
        foreach ($fields as $field) {
            if (isset($_POST[$field])) {
                update_post_meta($post_id, $field, sanitize_text_field($_POST[$field]));
            }
        }
        
        if (isset($_POST['event_recurrence_days'])) {
            $days = is_array($_POST['event_recurrence_days']) ? $_POST['event_recurrence_days'] : array();
            update_post_meta($post_id, 'event_recurrence_days', implode(',', $days));
        }
    }
}
add_action('save_post_tc_events', 'tickera_save_recurring_event_meta'); 