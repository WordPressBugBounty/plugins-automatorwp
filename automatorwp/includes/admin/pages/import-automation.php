<?php
/**
 * Import Automation Page
 *
 * @package     AutomatorWP\Admin\Import_Automation
 * @author      AutomatorWP <contact@automatorwp.com>, Ruben Garcia <rubengcdev@gmail.com>
 * @since       1.0.0
 */
// Exit if accessed directly
if( !defined( 'ABSPATH' ) ) exit;

function automatorwp_hide_import_automation_page( $submenu_file ) {

    // Hide the submenu
    remove_submenu_page( 'automatorwp', 'automatorwp_import_automation' );

    return $submenu_file;
}
add_filter( 'submenu_file', 'automatorwp_hide_import_automation_page' );

/**
 * Check if a decoded option value contains potentially dangerous payloads
 *
 * @since  1.0.0
 *
 * @param mixed $value The value to inspect
 *
 * @return bool True if dangerous payload is detected, false otherwise
 */
function automatorwp_import_automation_contains_dangerous_payload( $value ) {

    if( is_array( $value ) ) {
        foreach( $value as $key => $sub_value ) {
            if( automatorwp_import_automation_contains_dangerous_payload( $key ) || automatorwp_import_automation_contains_dangerous_payload( $sub_value ) ) {
                return true;
            }
        }

        return false;
    }

    if( is_object( $value ) ) {
        return true;
    }

    if( ! is_scalar( $value ) && ! is_null( $value ) ) {
        return true;
    }

    $str = (string) $value;

    // Reject null bytes
    if( strpos( $str, "\0" ) !== false ) {
        return true;
    }

    $patterns = array(
        '/<script\b/i',
        '/<\/script\b/i',
        '/<iframe\b/i',
        '/<object\b/i',
        '/<embed\b/i',
        '/<svg\b[^>]*\bon[a-z]+\s*=/i',
        '/javascript\s*:/i',
        '/vbscript\s*:/i',
        '/data\s*:\s*text\/html/i',
        '/<[^>]+?\bon[a-z]+\s*=/i',
    );

    foreach( $patterns as $pattern ) {
        if( preg_match( $pattern, $str ) ) {
            return true;
        }
    }

    return false;

}

/**
 * Recursively sanitize an imported option value based on field type
 *
 * @since  1.0.0
 *
 * @param mixed  $value      The option value
 * @param string $field_type The CMB2 field type
 *
 * @return mixed
 */
function automatorwp_import_automation_sanitize_option_value( $value, $field_type ) {

    if( is_array( $value ) ) {
        $sanitized = array();

        foreach( $value as $key => $sub_value ) {
            $clean_key = ( is_int( $key ) || ctype_digit( (string) $key ) ) ? absint( $key ) : sanitize_text_field( (string) $key );
            $sanitized[$clean_key] = automatorwp_import_automation_sanitize_option_value( $sub_value, $field_type );
        }

        return $sanitized;
    }

    $str = (string) $value;

    if( in_array( $field_type, array( 'textarea', 'textarea_small', 'textarea_code', 'wysiwyg' ), true ) ) {
        return wp_kses_post( $str );
    }

    return sanitize_text_field( $str );

}

/**
 * Recursively replace old item ID tag prefixes in imported option values
 *
 * @since  1.0.0
 *
 * @param mixed $value        The option value
 * @param array $replacements Associative map of old tag prefixes => new tag prefixes
 *
 * @return mixed
 */
function automatorwp_import_automation_replace_tags_recursive( $value, $replacements ) {

    if( empty( $replacements ) ) {
        return $value;
    }

    if( is_array( $value ) ) {
        foreach( $value as $key => $sub_value ) {
            $value[$key] = automatorwp_import_automation_replace_tags_recursive( $sub_value, $replacements );
        }

        return $value;
    }

    if( is_string( $value ) ) {
        return strtr( $value, $replacements );
    }

    return $value;

}

/**
 * Resolve item type args including filter options when item type is filter
 *
 * @since  1.0.0
 *
 * @param string $type       The trigger or action type slug
 * @param string $item_type  The item kind ('trigger'|'action')
 * @param string $filter_key Optional filter slug when $type === 'filter'
 *
 * @return array|false
 */
function automatorwp_import_automation_get_item_type_args( $type, $item_type, $filter_key = '' ) {

    if( $item_type === 'trigger' ) {
        $type_args = automatorwp_get_trigger( $type );
    } else {
        $type_args = automatorwp_get_action( $type );
    }

    if( ! $type_args ) {
        return false;
    }

    if( $type === 'filter' && ! empty( $filter_key ) ) {
        $filter_args = automatorwp_get_filter( $filter_key );

        if( $filter_args ) {
            if( isset( $type_args['edit_label'], $filter_args['edit_label'] ) ) {
                $type_args['edit_label'] .= ' ' . $filter_args['edit_label'];
            }

            if( isset( $type_args['log_label'], $filter_args['log_label'] ) ) {
                $type_args['log_label'] .= ' ' . $filter_args['log_label'];
            }

            $base_options = ( isset( $type_args['options'] ) && is_array( $type_args['options'] ) ) ? $type_args['options'] : array();
            $filter_options = ( isset( $filter_args['options'] ) && is_array( $filter_args['options'] ) ) ? $filter_args['options'] : array();
            $type_args['options'] = array_merge( $base_options, $filter_options );
            $type_args['_filter_args'] = $filter_args;
        }
    }

    return $type_args;

}

/**
 * Parse and strictly validate an automation import URL request
 *
 * @since  1.0.0
 *
 * @param array $request Raw query parameters
 *
 * @return array|WP_Error Validated automation data or WP_Error on invalid/malformed/suspicious input
 */
function automatorwp_parse_import_automation_from_url( $request ) {

    $reexport_message = __( 'Please export the automation again and try with the new URL.', 'automatorwp' );

    if( ! is_array( $request ) || empty( $request ) ) {
        return new WP_Error( 'empty_request', __( 'No automation data found in this URL.', 'automatorwp' ) . ' ' . $reexport_message );
    }

    if( isset( $request['page'] ) ) {
        if( ! is_scalar( $request['page'] ) || (string) $request['page'] !== 'automatorwp_import_automation' ) {
            return new WP_Error( 'invalid_page', __( 'Invalid import page parameter detected.', 'automatorwp' ) . ' ' . $reexport_message );
        }

        unset( $request['page'] );
    }

    if( empty( $request ) ) {
        return new WP_Error( 'empty_request', __( 'No automation data found in this URL.', 'automatorwp' ) . ' ' . $reexport_message );
    }

    $allowed_root_keys = array( 'ti', 'ty', 's', 'tu', 'tim' );

    // Strict validation of every parameter key and scalar value shape
    foreach( $request as $key => $value ) {
        if( ! is_string( $key ) || ! is_scalar( $value ) ) {
            return new WP_Error( 'invalid_parameter', __( 'Invalid or malformed parameters detected in the URL.', 'automatorwp' ) . ' ' . $reexport_message );
        }

        if( strpos( $key, "\0" ) !== false || strpos( (string) $value, "\0" ) !== false ) {
            return new WP_Error( 'invalid_parameter', __( 'Invalid or malformed parameters detected in the URL.', 'automatorwp' ) . ' ' . $reexport_message );
        }

        if( ! in_array( $key, $allowed_root_keys, true ) && ! preg_match( '/^[ta]-\d+-(?:i|t|o-[a-zA-Z0-9_]+)$/', $key ) ) {
            return new WP_Error( 'invalid_parameter', __( 'Invalid or unexpected parameters detected in the URL.', 'automatorwp' ) . ' ' . $reexport_message );
        }
    }

    // Validate automation title
    $title = '';
    if( isset( $request['ti'] ) ) {
        $raw_title = (string) $request['ti'];

        if( strlen( $raw_title ) > 500 || wp_strip_all_tags( $raw_title ) !== $raw_title || automatorwp_import_automation_contains_dangerous_payload( $raw_title ) ) {
            return new WP_Error( 'invalid_title', __( 'The automation title in this URL is invalid or malformed.', 'automatorwp' ) . ' ' . $reexport_message );
        }

        $title = sanitize_text_field( $raw_title );
    }

    // Validate automation type
    $type = 'user';
    if( isset( $request['ty'] ) ) {
        $raw_type = (string) $request['ty'];

        if( ! preg_match( '/^[a-z0-9_-]+$/', $raw_type ) || ! array_key_exists( $raw_type, automatorwp_get_automation_types() ) ) {
            return new WP_Error( 'invalid_type', __( 'The automation type in this URL is invalid.', 'automatorwp' ) . ' ' . $reexport_message );
        }

        $type = $raw_type;
    }

    // Validate sequential flag
    $sequential = 0;
    if( isset( $request['s'] ) ) {
        $raw_sequential = (string) $request['s'];

        if( ! in_array( $raw_sequential, array( '0', '1' ), true ) ) {
            return new WP_Error( 'invalid_sequential', __( 'Invalid sequential parameter detected in the URL.', 'automatorwp' ) . ' ' . $reexport_message );
        }

        $sequential = absint( $raw_sequential );
    }

    // Validate times per user
    $times_per_user = 1;
    if( isset( $request['tu'] ) ) {
        $raw_times_per_user = (string) $request['tu'];

        if( ! preg_match( '/^\d+$/', $raw_times_per_user ) ) {
            return new WP_Error( 'invalid_times_per_user', __( 'Invalid times per user parameter detected in the URL.', 'automatorwp' ) . ' ' . $reexport_message );
        }

        $times_per_user = absint( $raw_times_per_user );
    }

    // Validate total times
    $times = 0;
    if( isset( $request['tim'] ) ) {
        $raw_times = (string) $request['tim'];

        if( ! preg_match( '/^\d+$/', $raw_times ) ) {
            return new WP_Error( 'invalid_times', __( 'Invalid total times parameter detected in the URL.', 'automatorwp' ) . ' ' . $reexport_message );
        }

        $times = absint( $raw_times );
    }

    // Extract triggers and actions
    $received_triggers = automatorwp_get_array_from_export_url( $request, 't' );
    $received_actions  = automatorwp_get_array_from_export_url( $request, 'a' );

    ksort( $received_triggers, SORT_NUMERIC );
    ksort( $received_actions, SORT_NUMERIC );

    if( empty( $received_triggers ) && empty( $received_actions ) ) {
        return new WP_Error( 'no_items', __( 'No triggers or actions found in this URL.', 'automatorwp' ) . ' ' . $reexport_message );
    }

    $validated_items = array(
        'trigger' => array(),
        'action'  => array(),
    );

    $item_groups = array(
        'trigger' => $received_triggers,
        'action'  => $received_actions,
    );

    foreach( $item_groups as $item_type => $items ) {

        foreach( $items as $item ) {

            if( ! is_array( $item ) ) {
                return new WP_Error( 'invalid_item', __( 'Malformed trigger or action data found in this URL.', 'automatorwp' ) . ' ' . $reexport_message );
            }

            // Item type slug is required and strictly formatted
            if( ! isset( $item['t'] ) || ! is_scalar( $item['t'] ) || (string) $item['t'] === '' || ! preg_match( '/^[a-z0-9_-]+$/', (string) $item['t'] ) ) {
                return new WP_Error( 'invalid_item_type', __( 'Invalid trigger or action type found in this URL.', 'automatorwp' ) . ' ' . $reexport_message );
            }

            $item_type_slug = (string) $item['t'];

            // Optional item ID must be a non-negative integer
            $item_id = 0;
            if( isset( $item['i'] ) ) {
                if( ! is_scalar( $item['i'] ) || ! preg_match( '/^\d+$/', (string) $item['i'] ) ) {
                    return new WP_Error( 'invalid_item_id', __( 'Invalid trigger or action ID found in this URL.', 'automatorwp' ) . ' ' . $reexport_message );
                }

                $item_id = absint( $item['i'] );
            }

            // Optional options array
            $raw_options = array();
            if( isset( $item['o'] ) ) {
                if( ! is_array( $item['o'] ) ) {
                    return new WP_Error( 'invalid_options', __( 'Invalid option format found in this URL.', 'automatorwp' ) . ' ' . $reexport_message );
                }

                $raw_options = $item['o'];
            }

            // Resolve filter slug if this item is a filter
            $filter_key = '';
            if( $item_type_slug === 'filter' && isset( $raw_options['filter'] ) ) {
                if( ! is_scalar( $raw_options['filter'] ) ) {
                    return new WP_Error( 'invalid_filter', __( 'Invalid filter parameter found in this URL.', 'automatorwp' ) . ' ' . $reexport_message );
                }

                $filter_key = urldecode( (string) $raw_options['filter'] );

                if( ! preg_match( '/^[a-z0-9_-]+$/', $filter_key ) ) {
                    return new WP_Error( 'invalid_filter', __( 'Invalid filter parameter found in this URL.', 'automatorwp' ) . ' ' . $reexport_message );
                }
            }

            $type_args = automatorwp_import_automation_get_item_type_args( $item_type_slug, $item_type, $filter_key );

            $fields = array();
            if( $type_args && isset( $type_args['options'] ) && is_array( $type_args['options'] ) ) {
                foreach( $type_args['options'] as $option_args ) {
                    if( isset( $option_args['fields'] ) && is_array( $option_args['fields'] ) ) {
                        $fields = array_merge( $option_args['fields'], $fields );
                    }
                }
            }

            // Determine whether strict field-key allowlist applies
            $check_fields_allowlist = (bool) $type_args;
            if( $item_type_slug === 'filter' && $filter_key !== '' && ! automatorwp_get_filter( $filter_key ) ) {
                // Filter integration not active on this site; skip strict filter-field allowlist check
                $check_fields_allowlist = false;
            }

            $validated_options = array();

            foreach( $raw_options as $raw_meta_key => $raw_meta_value ) {

                if( ! is_string( $raw_meta_key ) || ! is_scalar( $raw_meta_value ) ) {
                    return new WP_Error( 'invalid_option', __( 'Invalid option data found in this URL.', 'automatorwp' ) . ' ' . $reexport_message );
                }

                $meta_key = sanitize_key( $raw_meta_key );

                if( $meta_key === '' || $meta_key !== strtolower( $raw_meta_key ) ) {
                    return new WP_Error( 'invalid_option_key', __( 'Invalid option key found in this URL.', 'automatorwp' ) . ' ' . $reexport_message );
                }

                if( $check_fields_allowlist && ! isset( $fields[$meta_key] ) ) {
                    return new WP_Error( 'unknown_option_key', __( 'Unexpected option key detected in this URL.', 'automatorwp' ) . ' ' . $reexport_message );
                }

                $decoded = urldecode( (string) $raw_meta_value );

                if( strpos( $decoded, "\0" ) !== false ) {
                    return new WP_Error( 'invalid_option_value', __( 'Invalid option value detected in this URL.', 'automatorwp' ) . ' ' . $reexport_message );
                }

                // Safely parse serialized option values and reject PHP objects or corrupted/truncated payloads
                if( is_serialized( $decoded ) ) {
                    if( preg_match( '/(?:^|;)[OC]:\d+:"/', $decoded ) ) {
                        return new WP_Error( 'invalid_serialized_object', __( 'Unsafe serialized data detected in this URL.', 'automatorwp' ) . ' ' . $reexport_message );
                    }

                    $unserialized = @unserialize( $decoded, array( 'allowed_classes' => false ) );

                    if( $unserialized === false && $decoded !== 'b:0;' ) {
                        return new WP_Error( 'corrupted_serialized_data', __( 'Corrupted option data detected in this URL.', 'automatorwp' ) . ' ' . $reexport_message );
                    }

                    $parsed_value = $unserialized;
                } elseif( preg_match( '/^(?:a:\d+:\{|[OC]:\d+:")/', trim( $decoded ) ) ) {
                    return new WP_Error( 'corrupted_serialized_data', __( 'Corrupted option data detected in this URL.', 'automatorwp' ) . ' ' . $reexport_message );
                } else {
                    $parsed_value = $decoded;
                }

                if( automatorwp_import_automation_contains_dangerous_payload( $parsed_value ) ) {
                    return new WP_Error( 'dangerous_payload', __( 'Potentially unsafe data detected in this URL.', 'automatorwp' ) . ' ' . $reexport_message );
                }

                $field_type = ( isset( $fields[$meta_key]['type'] ) ? $fields[$meta_key]['type'] : 'text' );
                $validated_options[$meta_key] = automatorwp_import_automation_sanitize_option_value( $parsed_value, $field_type );

            }

            $validated_items[$item_type][] = array(
                'i' => $item_id,
                't' => $item_type_slug,
                'o' => $validated_options,
            );

        }

    }

    if( empty( $validated_items['trigger'] ) && empty( $validated_items['action'] ) ) {
        return new WP_Error( 'no_items', __( 'No triggers or actions found in this URL.', 'automatorwp' ) . ' ' . $reexport_message );
    }

    return array(
        'automation' => array(
            'title'          => $title,
            'type'           => $type,
            'sequential'     => $sequential,
            'times_per_user' => $times_per_user,
            'times'          => $times,
        ),
        'triggers' => $validated_items['trigger'],
        'actions'  => $validated_items['action'],
    );

}

/**
 * Format an imported option value safely for read-only preview display
 *
 * @since  1.0.0
 *
 * @param mixed $value Option value
 * @param array $field Optional field configuration
 *
 * @return string Plain text formatted value (must be escaped on output)
 */
function automatorwp_import_automation_format_option_value( $value, $field = array() ) {

    if( is_bool( $value ) ) {
        return $value ? __( 'Yes', 'automatorwp' ) : __( 'No', 'automatorwp' );
    }

    if( is_array( $value ) ) {
        $parts = array();
        $has_static_options = ( isset( $field['options'] ) && is_array( $field['options'] ) );

        foreach( $value as $sub_key => $sub_val ) {
            if( is_array( $sub_val ) ) {
                $formatted_sub = automatorwp_import_automation_format_option_value( $sub_val );
                $parts[] = is_string( $sub_key ) ? "{$sub_key}: {$formatted_sub}" : $formatted_sub;
            } else {
                $val_str = (string) $sub_val;

                if( $has_static_options ) {
                    $found = automatorwp_get_array_key_value( $val_str, $field['options'] );
                    if( $found !== null && $found !== false && $found !== '' ) {
                        $val_str = (string) $found;
                    }
                }

                $parts[] = ( is_string( $sub_key ) && ! ctype_digit( $sub_key ) ) ? "{$sub_key}: {$val_str}" : $val_str;
            }
        }

        $and = __( '&', 'automatorwp' );
        $text = automatorwp_implode_array( ', ', " {$and} ", $parts );
    } else {
        $text = (string) $value;

        if( isset( $field['options'] ) && is_array( $field['options'] ) ) {
            $found = automatorwp_get_array_key_value( $text, $field['options'] );
            if( $found !== null && $found !== false && $found !== '' ) {
                $text = (string) $found;
            }
        }

        $text = trim( wp_strip_all_tags( $text ) );
    }

    if( strlen( $text ) > 200 ) {
        $text = substr( $text, 0, 197 ) . '...';
    }

    return $text;

}

/**
 * Parse a read-only preview label for an imported trigger or action
 *
 * @since  1.0.0
 *
 * @param array  $item      Validated item data
 * @param string $item_type 'trigger'|'action'
 * @param array  $type_args Registered trigger/action type args
 *
 * @return string Safe HTML label for preview
 */
function automatorwp_import_automation_parse_item_label( $item, $item_type, $type_args ) {

    $label = '';

    if( ! empty( $type_args['edit_label'] ) ) {
        $label = $type_args['edit_label'];
    } elseif( ! empty( $type_args['label'] ) ) {
        $label = $type_args['label'];
    } else {
        $label = $item['t'];
    }

    $escaped_label = esc_html( $label );
    $options = ( isset( $type_args['options'] ) && is_array( $type_args['options'] ) ) ? $type_args['options'] : array();
    $item_options = ( isset( $item['o'] ) && is_array( $item['o'] ) ) ? $item['o'] : array();

    $replacements = array();

    foreach( $options as $option => $option_args ) {
        $field_id = ( isset( $option_args['from'] ) ? $option_args['from'] : '' );
        $field = ( $field_id !== '' && isset( $option_args['fields'][$field_id] ) ) ? $option_args['fields'][$field_id] : array();

        $value = '';

        if( $field_id !== '' && array_key_exists( $field_id, $item_options ) ) {
            $value = $item_options[$field_id];
        } elseif( isset( $field['default'] ) && $field['default'] !== '' ) {
            $value = $field['default'];
        } elseif( isset( $option_args['default'] ) && $option_args['default'] !== '' ) {
            $value = $option_args['default'];
        }

        if( $item['t'] === 'filter' && $option === 'filter' && isset( $type_args['_filter_args']['label'] ) ) {
            $display_value = $type_args['_filter_args']['label'];
        } else {
            $display_value = automatorwp_import_automation_format_option_value( $value, $field );
        }

        if( $display_value === '' ) {
            $display_value = $option;
        }

        $replacements['{' . $option . '}'] = '<span class="automatorwp-import-automation-option">' . esc_html( $display_value ) . '</span>';
    }

    if( ! empty( $replacements ) ) {
        $escaped_label = str_replace( array_keys( $replacements ), array_values( $replacements ), $escaped_label );
    }

    return $escaped_label;

}

/**
 * Render a single trigger or action card in the import preview
 *
 * @since  1.0.0
 *
 * @param array  $item             Validated item data
 * @param string $item_type        'trigger'|'action'
 * @param array  $automation       Validated automation summary
 * @param int    $position_counter Reference to display position counter
 */
function automatorwp_import_automation_render_item( $item, $item_type, $automation, &$position_counter ) {

    $filter_key = ( $item['t'] === 'filter' && isset( $item['o']['filter'] ) && is_string( $item['o']['filter'] ) ) ? $item['o']['filter'] : '';
    $type_args = automatorwp_import_automation_get_item_type_args( $item['t'], $item_type, $filter_key );
    $integration = ( $type_args && isset( $type_args['integration'] ) ) ? automatorwp_get_integration( $type_args['integration'] ) : false;

    // Missing integration / unknown trigger or action on this site
    if( ! $type_args || ! $integration ) {
        $warning_message = ( $item_type === 'trigger' )
            ? __( 'This trigger requires a plugin or integration that is not currently active on this site.', 'automatorwp' )
            : __( 'This action requires a plugin or integration that is not currently active on this site.', 'automatorwp' );
        ?>
        <div class="automatorwp-automation-item automatorwp-no-grab automatorwp-automation-missing-integration-item automatorwp-<?php echo esc_attr( $item_type ); ?>">
            <div class="automatorwp-automation-item-details">
                <div class="automatorwp-integration-icon">
                    <img src="<?php echo esc_url( AUTOMATORWP_URL . 'assets/img/integration-missing.svg' ); ?>" alt="<?php echo esc_attr__( 'Missing plugin', 'automatorwp' ); ?>">
                </div>
            </div>
            <div class="automatorwp-automation-item-content">
                <div class="automatorwp-integration-label"><?php esc_html_e( 'Missing plugin', 'automatorwp' ); ?></div>
                <div class="automatorwp-automation-item-label"><?php echo esc_html( $item['t'] ); ?></div>
                <div class="automatorwp-notice-warning"><?php echo esc_html( $warning_message ); ?></div>
            </div>
        </div>
        <?php
        return;
    }

    if( $item_type === 'action' && $item['t'] === 'automatorwp_anonymous_user' ) {
        $integration['icon'] = AUTOMATORWP_URL . 'assets/img/automatorwp-anonymous.svg';
    }

    $classes = array(
        'automatorwp-automation-item',
        'automatorwp-no-grab',
        'automatorwp-' . $item_type,
        'automatorwp-' . $item_type . '-' . str_replace( '_', '-', $item['t'] ),
    );

    if( $item['t'] === 'filter' ) {
        $classes[] = 'automatorwp-automation-item-filter';
    }

    // Collect fields metadata for readable option labels
    $fields = array();
    if( isset( $type_args['options'] ) && is_array( $type_args['options'] ) ) {
        foreach( $type_args['options'] as $option_args ) {
            if( isset( $option_args['fields'] ) && is_array( $option_args['fields'] ) ) {
                $fields = array_merge( $option_args['fields'], $fields );
            }
        }
    }

    $show_position = ( $item_type === 'trigger' && ! empty( $automation['sequential'] ) && $item['t'] !== 'filter' );
    if( $item['t'] !== 'filter' ) {
        $position_counter++;
    }
    ?>
    <div class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>">
        <div class="automatorwp-automation-item-details">
            <div class="automatorwp-integration-icon">
                <img src="<?php echo esc_url( $integration['icon'] ); ?>" title="<?php echo esc_attr( $integration['label'] ); ?>" alt="<?php echo esc_attr( $integration['label'] ); ?>">
            </div>
        </div>

        <div class="automatorwp-automation-item-content">
            <div class="automatorwp-integration-label"><?php echo esc_html( $integration['label'] ); ?></div>

            <?php if( $show_position ) : ?>
                <div class="automatorwp-automation-item-position"><?php echo absint( $position_counter ); ?>.</div>
            <?php endif; ?>

            <div class="automatorwp-automation-item-label"><?php echo automatorwp_import_automation_parse_item_label( $item, $item_type, $type_args ); ?></div>

            <?php if( ! empty( $item['o'] ) ) : ?>
                <div class="automatorwp-import-automation-item-options">
                    <?php foreach( $item['o'] as $meta_key => $meta_value ) :
                        $field = isset( $fields[$meta_key] ) ? $fields[$meta_key] : array();
                        $field_label = isset( $field['name'] ) ? rtrim( trim( $field['name'] ), ':' ) : $meta_key;
                        $formatted_value = automatorwp_import_automation_format_option_value( $meta_value, $field );
                        ?>
                        <div class="automatorwp-import-automation-item-option-row">
                            <span class="automatorwp-import-automation-item-option-key"><?php echo esc_html( $field_label ); ?>:</span>
                            <span class="automatorwp-import-automation-item-option-value"><?php echo esc_html( $formatted_value !== '' ? $formatted_value : __( '(empty)', 'automatorwp' ) ); ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <?php

}

/**
 * Import Automation page
 *
 * @since  1.0.0
 *
 * @return void
 */
function automatorwp_import_automation_page() {

    if( ! current_user_can( automatorwp_get_manager_capability() ) ) {
        wp_die( esc_html__( 'You\'re not allowed to perform this action.', 'automatorwp' ) );
    }

    $raw_request = wp_unslash( $_GET );
    $parsed = automatorwp_parse_import_automation_from_url( $raw_request );

    if( is_wp_error( $parsed ) ) {
        ?>
        <div class="wrap automatorwp-import-automation-wrap">
            <div class="automatorwp-import-automation-icon">
                <img src="<?php echo esc_url( AUTOMATORWP_URL . 'assets/img/automatorwp-logo-error.svg' ); ?>" class="automatorwp-import-automation-icon-error" alt="<?php echo esc_attr__( 'Error', 'automatorwp' ); ?>"/>
            </div>

            <div class="automatorwp-import-automation-text automatorwp-import-automation-error">
                <?php esc_html_e( 'Invalid automation data', 'automatorwp' ); ?>
            </div>

            <div class="automatorwp-import-automation-error-box">
                <div class="automatorwp-notice-error">
                    <?php echo esc_html( $parsed->get_error_message() ); ?>
                </div>
                <p>
                    <a href="<?php echo esc_url( ct_get_list_link( 'automatorwp_automations' ) ); ?>" class="button button-secondary">
                        <?php esc_html_e( 'Back to Automations', 'automatorwp' ); ?>
                    </a>
                </p>
            </div>
        </div>
        <?php
        return;
    }

    $automation = $parsed['automation'];
    $triggers   = $parsed['triggers'];
    $actions    = $parsed['actions'];
    $types      = automatorwp_get_automation_types();
    $type_args  = isset( $types[$automation['type']] ) ? $types[$automation['type']] : array();
    $type_label = isset( $type_args['label'] ) ? $type_args['label'] : $automation['type'];
    $type_icon  = isset( $type_args['image'] ) ? $type_args['image'] : AUTOMATORWP_URL . 'assets/img/automatorwp-logo.svg';

    $trigger_position = 0;
    $action_position  = 0;
    ?>
    <div class="wrap automatorwp-import-automation-wrap">

        <div class="automatorwp-import-automation-preview">

            <div class="automatorwp-import-automation-header">
                <img src="<?php echo esc_url( AUTOMATORWP_URL . 'assets/img/automatorwp-logo.svg' ); ?>" alt="AutomatorWP" class="automatorwp-import-automation-header-logo" />
                <h1><?php esc_html_e( 'Import Automation', 'automatorwp' ); ?></h1>
                <p><?php esc_html_e( 'Review the automation details below before importing it into your site.', 'automatorwp' ); ?></p>
            </div>

            <div class="automatorwp-import-automation-summary">
                <div class="automatorwp-import-automation-summary-title">
                    <span class="automatorwp-import-automation-summary-label"><?php esc_html_e( 'Automation:', 'automatorwp' ); ?></span>
                    <strong><?php echo esc_html( ! empty( $automation['title'] ) ? $automation['title'] : __( '(No title)', 'automatorwp' ) ); ?></strong>
                </div>

                <div class="automatorwp-import-automation-meta">
                    <div class="automatorwp-import-automation-meta-item">
                        <span class="automatorwp-import-automation-meta-label"><?php esc_html_e( 'Type:', 'automatorwp' ); ?></span>
                        <span class="automatorwp-import-automation-type-badge">
                            <img src="<?php echo esc_url( $type_icon ); ?>" alt="<?php echo esc_attr( $type_label ); ?>" />
                            <?php echo esc_html( $type_label ); ?>
                        </span>
                    </div>

                    <div class="automatorwp-import-automation-meta-item">
                        <span class="automatorwp-import-automation-meta-label"><?php esc_html_e( 'Sequential:', 'automatorwp' ); ?></span>
                        <span><?php echo $automation['sequential'] ? esc_html__( 'Yes', 'automatorwp' ) : esc_html__( 'No', 'automatorwp' ); ?></span>
                    </div>

                    <div class="automatorwp-import-automation-meta-item">
                        <span class="automatorwp-import-automation-meta-label"><?php esc_html_e( 'Times per user:', 'automatorwp' ); ?></span>
                        <span><?php echo ( $automation['times_per_user'] === 0 ) ? esc_html__( 'Unlimited', 'automatorwp' ) : esc_html( (string) $automation['times_per_user'] ); ?></span>
                    </div>

                    <div class="automatorwp-import-automation-meta-item">
                        <span class="automatorwp-import-automation-meta-label"><?php esc_html_e( 'Total times:', 'automatorwp' ); ?></span>
                        <span><?php echo ( $automation['times'] === 0 ) ? esc_html__( 'Unlimited', 'automatorwp' ) : esc_html( (string) $automation['times'] ); ?></span>
                    </div>

                    <div class="automatorwp-import-automation-meta-item">
                        <span class="automatorwp-import-automation-meta-label"><?php esc_html_e( 'Status after import:', 'automatorwp' ); ?></span>
                        <span><?php esc_html_e( 'Inactive', 'automatorwp' ); ?></span>
                    </div>
                </div>
            </div>

            <div class="automatorwp-import-automation-columns">

                <div class="automatorwp-import-automation-column automatorwp-import-automation-triggers">
                    <div class="automatorwp-title"><?php esc_html_e( 'Triggers', 'automatorwp' ); ?></div>
                    <div class="automatorwp-subtitle"><?php esc_html_e( 'When this happens...', 'automatorwp' ); ?></div>

                    <div class="automatorwp-automation-items automatorwp-triggers">
                        <?php if( ! empty( $triggers ) ) : ?>
                            <?php foreach( $triggers as $trigger ) : ?>
                                <?php automatorwp_import_automation_render_item( $trigger, 'trigger', $automation, $trigger_position ); ?>
                            <?php endforeach; ?>
                        <?php else : ?>
                            <div class="automatorwp-notice-info"><?php esc_html_e( 'No triggers included.', 'automatorwp' ); ?></div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="automatorwp-import-automation-column automatorwp-import-automation-actions">
                    <div class="automatorwp-title"><?php esc_html_e( 'Actions', 'automatorwp' ); ?></div>
                    <div class="automatorwp-subtitle"><?php esc_html_e( 'Do this...', 'automatorwp' ); ?></div>

                    <div class="automatorwp-automation-items automatorwp-actions">
                        <?php if( ! empty( $actions ) ) : ?>
                            <?php foreach( $actions as $action ) : ?>
                                <?php automatorwp_import_automation_render_item( $action, 'action', $automation, $action_position ); ?>
                            <?php endforeach; ?>
                        <?php else : ?>
                            <div class="automatorwp-notice-info"><?php esc_html_e( 'No actions included.', 'automatorwp' ); ?></div>
                        <?php endif; ?>
                    </div>
                </div>

            </div>

            <div class="automatorwp-import-automation-actions-bar">
                <button type="button" id="automatorwp-import-automation-button" class="button button-primary button-hero automatorwp-import-automation-button">
                    <?php esc_html_e( 'Import this automation', 'automatorwp' ); ?>
                </button>
                <a href="<?php echo esc_url( ct_get_list_link( 'automatorwp_automations' ) ); ?>" class="button button-secondary button-hero automatorwp-import-automation-cancel">
                    <?php esc_html_e( 'Cancel', 'automatorwp' ); ?>
                </a>
            </div>

        </div>

        <div class="automatorwp-import-automation-status" style="display: none;">
            <div class="automatorwp-import-automation-text"><?php esc_html_e( 'Importing automation...', 'automatorwp' ); ?></div>
            <div class="automatorwp-import-automation-icon">
                <img src="<?php echo esc_url( AUTOMATORWP_URL . 'assets/img/automatorwp-logo.svg' ); ?>" class="automatorwp-import-automation-icon-default" alt="<?php echo esc_attr__( 'Importing', 'automatorwp' ); ?>"/>
                <img src="<?php echo esc_url( AUTOMATORWP_URL . 'assets/img/automatorwp-logo-success.svg' ); ?>" class="automatorwp-import-automation-icon-success" style="display: none" alt="<?php echo esc_attr__( 'Success', 'automatorwp' ); ?>"/>
                <img src="<?php echo esc_url( AUTOMATORWP_URL . 'assets/img/automatorwp-logo-error.svg' ); ?>" class="automatorwp-import-automation-icon-error" style="display: none" alt="<?php echo esc_attr__( 'Error', 'automatorwp' ); ?>"/>
            </div>
            <div class="automatorwp-import-automation-loader">
                <div class="automatorwp-import-automation-loader-background"></div>
                <div class="automatorwp-import-automation-loader-icon"></div>
            </div>
        </div>

    </div>
    <?php
}

/**
 * Get automation export URL through ajax
 *
 * @since   1.0.0
 */
function automatorwp_ajax_get_automation_export_url() {
    // Security check, forces to die if not security passed
    check_ajax_referer( 'automatorwp_admin', 'nonce' );

    // Permissions check
    if( ! current_user_can( automatorwp_get_manager_capability() ) ) {
        wp_send_json_error( __( 'You\'re not allowed to perform this action.', 'automatorwp' ) );
    }

    $automation_id = ( isset( $_REQUEST['automation_id'] ) ? absint( $_REQUEST['automation_id'] ) : 0 );

    // Bail if automation ID not provided
    if( $automation_id === 0 ) {
        wp_send_json_error( __( 'Invalid automation ID.', 'automatorwp' ) );
    }

    $url = automatorwp_get_automation_export_url( $automation_id );

    wp_send_json_success( $url );

}
add_action( 'wp_ajax_automatorwp_get_automation_export_url', 'automatorwp_ajax_get_automation_export_url' );

/**
 * Import an automation from URL through ajax
 *
 * @since   1.0.0
 */
function automatorwp_ajax_import_automation_from_url() {

    global $wpdb;

    // Security check, forces to die if not security passed
    check_ajax_referer( 'automatorwp_admin', 'nonce' );

    // Permissions check
    if( ! current_user_can( automatorwp_get_manager_capability() ) ) {
        wp_send_json_error( __( 'You\'re not allowed to perform this action.', 'automatorwp' ) );
    }

    if( ! isset( $_REQUEST['request'] ) || ! is_string( $_REQUEST['request'] ) ) {
        wp_send_json_error( __( 'Invalid automation import request. Please export the automation again and try with the new URL.', 'automatorwp' ) );
    }

    $raw_request = ltrim( wp_unslash( $_REQUEST['request'] ), '?' );
    $request = array();

    // Parse the given request
    parse_str( $raw_request, $request );

    $parsed = automatorwp_parse_import_automation_from_url( $request );

    if( is_wp_error( $parsed ) ) {
        wp_send_json_error( $parsed->get_error_message() );
    }

    $automation_data = $parsed['automation'];
    $triggers        = $parsed['triggers'];
    $actions         = $parsed['actions'];

    // All done!

    ct_setup_table( 'automatorwp_automations' );

    // Create the new automation
    $automation = array(
        'title'             => $automation_data['title'] . ( ! empty( $automation_data['title'] ) ? ' ' : '' ) . __( '(Imported)', 'automatorwp' ),
        'type'              => $automation_data['type'],
        'sequential'        => $automation_data['sequential'],
        'times_per_user'    => $automation_data['times_per_user'],
        'times'             => $automation_data['times'],
        'status'            => 'inactive',
        'date'              => date( 'Y-m-d H:i:s', current_time( 'timestamp' ) ),
    );

    $new_automation_id = ct_insert_object( $automation );

    ct_reset_setup_table();

    // Bail if could not create the automation
    if( ! $new_automation_id ) {
        wp_send_json_error( __( 'Could not create the automation from this URL.', 'automatorwp' ) );
    }

    $automation['id'] = $new_automation_id;

    // Lets insert the triggers and actions
    $item_types = array( 'trigger', 'action' );
    $ids = array(
        'trigger' => array(),
        'action'  => array(),
    );
    $replacements = array();
    $new_triggers = array();
    $new_actions = array();

    // Loop items to insert them
    foreach( $item_types as $item_type ) {

        if( $item_type === 'trigger' ) {
            $items = &$triggers;
        } else {
            $items = &$actions;
        }

        ct_setup_table( "automatorwp_{$item_type}s" );

        foreach( $items as $i => $item ) {

            // Create the new trigger or action
            $new_item = array(
                'automation_id' => $new_automation_id,
                'title'         => '',
                'type'          => sanitize_text_field( $item['t'] ),
                'status'        => 'active',
                'position'      => absint( $i ),
                'date'          => date( 'Y-m-d H:i:s', current_time( 'timestamp' ) ),
            );

            $new_item_id = ct_insert_object( $new_item );

            if( $new_item_id ) {

                if( isset( $item['i'] ) && absint( $item['i'] ) !== 0 ) {
                    $old_id = absint( $item['i'] );

                    // Update old ids and replacements to be used on metas
                    $ids[$item_type][$old_id] = $new_item_id;

                    if( $item_type === 'trigger' ) {
                        $replacements['{' . $old_id . ':'] = '{' . $new_item_id . ':';
                        $replacements['{t:' . $old_id . ':'] = '{t:' . $new_item_id . ':';
                    } else {
                        $replacements['{a:' . $old_id . ':'] = '{a:' . $new_item_id . ':';
                    }
                } else {
                    // Ensure item ID
                    $items[$i]['i'] = $new_item_id;
                    $ids[$item_type][$new_item_id] = $new_item_id;
                }

                $new_item['id'] = $new_item_id;
                $item_id = absint( $items[$i]['i'] );

                if( $item_type === 'trigger' ) {
                    $new_triggers[$item_id] = $new_item;
                } else {
                    $new_actions[$item_id] = $new_item;
                }

            }

        }

        ct_reset_setup_table();

    }
    unset( $items );

    // Loop items again to update their metas
    foreach( $item_types as $item_type ) {

        if( $item_type === 'trigger' ) {
            $items = $triggers;
        } else {
            $items = $actions;
        }

        $ct_table = ct_setup_table( "automatorwp_{$item_type}s" );
        $metas = array();

        foreach( $items as $i => $item ) {

            // Skip items without metas
            if( ! isset( $item['o'] ) || ! is_array( $item['o'] ) ) {
                continue;
            }

            $item_id = absint( $item['i'] );

            // Skip items without an ID
            if( ! isset( $ids[$item_type][$item_id] ) ) {
                continue;
            }

            $type = sanitize_text_field( $item['t'] );
            $filter_key = ( $type === 'filter' && isset( $item['o']['filter'] ) && is_string( $item['o']['filter'] ) ) ? $item['o']['filter'] : '';
            $object = automatorwp_import_automation_get_item_type_args( $type, $item_type, $filter_key );

            $fields = array();

            // Merge all object fields to check them later
            if( $object && isset( $object['options'] ) && is_array( $object['options'] ) ) {
                foreach( $object['options'] as $option => $option_args ) {
                    if( isset( $option_args['fields'] ) && is_array( $option_args['fields'] ) ) {
                        $fields = array_merge( $option_args['fields'], $fields );
                    }
                }
            }

            foreach ( $item['o'] as $meta_key => $meta_value ) {

                /**
                 * Filter to exclude a meta on export this item through URL
                 * $item_type: trigger | action
                 * $type: The trigger or action type
                 * $meta_key: The meta key
                 *
                 * @since  1.0.0
                 *
                 * @param bool $exclude
                 *
                 * @return bool
                 */
                $exclude = apply_filters( "automatorwp_export_url_{$item_type}_{$type}_meta_{$meta_key}_excluded", false );

                // Skip if meta gets excluded on export through URL
                if( $exclude ) {
                    continue;
                }

                // KEY
                $meta_key = sanitize_key( $meta_key );

                // Skip if this meta key is not an object field
                if( ! isset( $fields[$meta_key] ) ) {
                    continue;
                }

                // Replace metas with old IDs with the new ones before serializing
                if( ! empty( $replacements ) ) {
                    $meta_value = automatorwp_import_automation_replace_tags_recursive( $meta_value, $replacements );
                }

                $meta_value = sanitize_meta( $meta_key, $meta_value, $ct_table->name );
                $meta_value = maybe_serialize( $meta_value );

                // Prepare for the upcoming insert
                $metas[] = $wpdb->prepare( '%d, %s, %s', array( $ids[$item_type][$item_id], $meta_key, $meta_value ) );
            }

        }

        if( count( $metas ) ) {
            $metas = implode( '), (', $metas );

            // Run a single query to insert all metas instead of insert them one-by-one
            $wpdb->query( "INSERT INTO {$ct_table->meta->db->table_name} (id, meta_key, meta_value) VALUES ({$metas})" );
        }

        ct_reset_setup_table();

    }

    // Loop items again to update their titles
    foreach( $item_types as $item_type ) {

        if( $item_type === 'trigger' ) {
            $items = $triggers;
        } else {
            $items = $actions;
        }

        ct_setup_table( "automatorwp_{$item_type}s" );

        foreach( $items as $i => $item ) {

            $item_id = absint( $item['i'] );

            // Skip items without an ID
            if( ! isset( $ids[$item_type][$item_id] ) ) {
                continue;
            }

            if( $item_type === 'trigger' ) {
                $object = (object) $new_triggers[$item_id];
            } else {
                $object = (object) $new_actions[$item_id];
            }

            // Update the item title
            ct_update_object( array(
                'id' => $ids[$item_type][$item_id],
                'title' => automatorwp_parse_automation_item_edit_label( $object, $item_type, 'view' )
            ) );

        }

        ct_reset_setup_table();

    }

    wp_send_json_success( array(
        'message' => __( 'Automation imported successfully! Redirecting...', 'automatorwp' ),
        'redirect_url' => ct_get_edit_link( 'automatorwp_automations', $new_automation_id ),
    ) );

}
add_action( 'wp_ajax_automatorwp_import_automation_from_url', 'automatorwp_ajax_import_automation_from_url' );
