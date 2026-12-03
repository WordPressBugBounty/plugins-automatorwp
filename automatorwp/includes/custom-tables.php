<?php
/**
 * Custom Tables
 *
 * @package     AutomatorWP\Custom_Tables
 * @author      AutomatorWP <contact@automatorwp.com>, Ruben Garcia <rubengcdev@gmail.com>
 * @since       1.0.0
 */
// Exit if accessed directly
if( !defined( 'ABSPATH' ) ) exit;

// Custom Tables
require_once AUTOMATORWP_DIR . 'includes/custom-tables/automations.php';
require_once AUTOMATORWP_DIR . 'includes/custom-tables/triggers.php';
require_once AUTOMATORWP_DIR . 'includes/custom-tables/actions.php';
require_once AUTOMATORWP_DIR . 'includes/custom-tables/logs.php';

/**
 * Register all custom database Tables
 *
 * @since   1.0.0
 *
 * @return void
 */
function automatorwp_register_custom_tables() {

    // Automations
    ct_register_table( 'automatorwp_automations', array(
        'show_ui' => true,
        'show_in_rest' => true,
        'rest_base' => 'automatorwp-automations',
        'version' => 4,
        'capability' => automatorwp_get_manager_capability(),
        'supports' => array( 'meta' ),
        'views' => array(
            'list' => array(
                'parent_slug' => 'automatorwp',
                'priority' => 10,
            ),
        ),
        'schema' => array(
            'id' => array(
                'type' => 'bigint',
                'length' => '20',
                'auto_increment' => true,
                'primary_key' => true,
            ),
            'title' => array(
                'type' => 'text',
            ),
            'type' => array(
                'type' => 'text',
            ),
            'user_id' => array(
                'type' => 'bigint',
                'length' => '20',
                'key' => true,
            ),
            'sequential' => array(
                'type' => 'tinyint',
                'length' => '1',
                'default' => '0',
            ),
            'times_per_user' => array(
                'type' => 'int',
                'length' => '11',
                'default' => '1',
            ),
            'times' => array(
                'type' => 'int',
                'length' => '11',
                'default' => '0',
            ),
            'status' => array(
                'type' => 'varchar',
                'length' => '50',
            ),
            'date' => array(
                'type' => 'datetime',
                'default' => '0000-00-00 00:00:00'
            ),
            'expiration' => array(
                'type' => 'datetime',
                'default' => '0000-00-00 00:00:00'
            ),
        ),
    ) );

    // Triggers
    ct_register_table( 'automatorwp_triggers', array(
        'show_ui' => false,
        'show_in_rest' => true,
        'rest_base' => 'automatorwp-triggers',
        'version' => 2,
        'capability' => automatorwp_get_manager_capability(),
        'supports' => array( 'meta' ),
        'schema' => array(
            'id' => array(
                'type' => 'bigint',
                'length' => '20',
                'auto_increment' => true,
                'primary_key' => true,
            ),
            'automation_id' => array(
                'type' => 'bigint',
                'length' => '20',
                'key' => true,
            ),
            'title' => array(
                'type' => 'text',
            ),
            'type' => array(
                'type' => 'text',
            ),
            'status' => array(
                'type' => 'varchar',
                'length' => '50',
            ),
            'position' => array(
                'type' => 'int',
                'length' => '11',
                'default' => '0',
            ),
            'date' => array(
                'type' => 'datetime',
                'default' => '0000-00-00 00:00:00'
            ),
        ),
    ) );

    // Actions
    ct_register_table( 'automatorwp_actions', array(
        'show_ui' => false,
        'show_in_rest' => true,
        'rest_base' => 'automatorwp-actions',
        'version' => 2,
        'capability' => automatorwp_get_manager_capability(),
        'supports' => array( 'meta' ),
        'schema' => array(
            'id' => array(
                'type' => 'bigint',
                'length' => '20',
                'auto_increment' => true,
                'primary_key' => true,
            ),
            'automation_id' => array(
                'type' => 'bigint',
                'length' => '20',
                'key' => true,
            ),
            'title' => array(
                'type' => 'text',
            ),
            'type' => array(
                'type' => 'text',
            ),
            'status' => array(
                'type' => 'varchar',
                'length' => '50',
            ),
            'position' => array(
                'type' => 'int',
                'length' => '11',
                'default' => '0',
            ),
            'date' => array(
                'type' => 'datetime',
                'default' => '0000-00-00 00:00:00'
            ),
        ),
    ) );

    // Logs
    ct_register_table( 'automatorwp_logs', array(
        'show_ui' => true,
        'show_in_rest' => true,
        'rest_base' => 'automatorwp-logs',
        'version' => 2,
        'capability' => automatorwp_get_manager_capability(),
        'supports' => array( 'meta' ),
        'views' => array(
            'list' => array(
                'parent_slug' => 'automatorwp',
                'priority' => 10,
            ),
            'add' => false,
        ),
        'schema' => array(
            'id' => array(
                'type' => 'bigint',
                'length' => '20',
                'auto_increment' => true,
                'primary_key' => true,
            ),
            'title' => array(
                'type' => 'text',
            ),
            'type' => array(
                'type' => 'text',
            ),
            'object_id' => array(
                'type' => 'bigint',
                'length' => '20',
                'key' => true,
            ),
            'user_id' => array(
                'type' => 'bigint',
                'length' => '20',
                'key' => true,
            ),
            'post_id' => array(
                'type' => 'bigint',
                'length' => '20',
                'key' => true,
            ),
            'date' => array(
                'type' => 'datetime',
                'default' => '0000-00-00 00:00:00'
            ),
        ),
    ) );

}
add_action( 'ct_init', 'automatorwp_register_custom_tables' );

// Bakcward compatibility
function automatorwp_custom_table_where( $query_vars, $field_id, $table_field = '', $field_type = 'string', $single_operator = '=', $array_operator = 'IN' ) {
    ct_build_where( $query_vars, $field_id, $table_field, $field_type, $single_operator, $array_operator );
}

/**
 * CT labels
 *
 * @since 1.0.0
 *
 * @param array $labels
 *
 * @return array
 */
function automatorwp_custom_table_labels( $labels ) {
    return array_merge( $labels, array(
        // translators: %1$s: Singular
        'name' => '%1$s',
        // translators: %1$s: Singular
        'singular_name' => '%1$s',
        // translators: %2$s: Plural
        'plural_name' => '%2$s',
        'add_new' => __('Add New', 'automatorwp'),
        // translators: %1$s: Singular
        'add_new_item' => __('Add New %1$s', 'automatorwp'),
        // translators: %1$s: Singular
        'edit_item' => __('Edit %1$s', 'automatorwp'),
        // translators: %1$s: Singular
        'new_item' => __('New %1$s', 'automatorwp'),
        // translators: %1$s: Singular
        'view_item' => __('View %1$s', 'automatorwp'),
        // translators: %2$s: Plural
        'view_items' => __('View %2$s', 'automatorwp'),
        // translators: %2$s: Plural
        'search_items' => __( 'Search %2$s', 'automatorwp' ),
        // translators: %2$s: Plural
        'not_found' => __( 'No %2$s found.', 'automatorwp' ),
        // translators: %2$s: Plural
        'not_found_in_trash' => __( 'No %2$s found in Trash.', 'automatorwp' ),
        // translators: %1$s: Singular
        'parent_item_colon' => __( 'Parent %1$s:', 'automatorwp' ),
        // translators: %2$s: Plural
        'all_items' => __( 'All %2$s', 'automatorwp' ),
        // translators: %1$s: Singular
        'archives' => __( '%1$s Archives', 'automatorwp' ),
        // translators: %1$s: Singular
        'attributes' => __( '%1$s Attributes', 'automatorwp' ),
        // translators: %1$s: Singular
        'insert_into_item' => __( 'Insert into %1$s', 'automatorwp' ),
        // translators: %1$s: Singular
        'uploaded_to_this_item' => __( 'Uploaded to this %1$s', 'automatorwp' ),
        'featured_image' => __( 'Featured Image', 'automatorwp' ),
        'set_featured_image' => __( 'Set featured image', 'automatorwp' ),
        'remove_featured_image' => __( 'Remove featured image', 'automatorwp' ),
        'use_featured_image' => __( 'Use as featured image', 'automatorwp' ),
        // translators: %2$s: Plural
        'filter_items_list' => __( 'Filter %2$s list', 'automatorwp' ),
        // translators: %2$s: Plural
        'items_list_navigation' => __( '%2$s list navigation', 'automatorwp' ),
        // translators: %2$s: Plural
        'items_list' => __( '%2$s list', 'automatorwp' ),

        // -- COMMON --

        'add' => __('Add', 'automatorwp'),
        'edit' => __('Edit', 'automatorwp'),
        'update' => __('Update', 'automatorwp'),
        'save' => __('Save', 'automatorwp'),
        'save_changes' => __('Save Changes', 'automatorwp'),
        'delete_permanently' => __('Delete Permanently', 'automatorwp'),
        'undo' => __('Undo', 'automatorwp'),
        'all' => __('All', 'automatorwp'),
        /* translators: This is a comma-separated list of very common words that should be excluded from a search,
         * like a, an, and the. These are usually called "stopwords". You should not simply translate these individual
         * words into your language. Instead, look for and provide commonly accepted stopwords in your language.
         */
        'stopwords' => _x( 'about,an,are,as,at,be,by,com,for,from,how,in,is,it,of,on,or,that,the,this,to,was,what,when,where,who,will,with,www', 'Comma-separated list of search stopwords in your language', 'automatorwp' ),
        'meta_name' => _x( 'Name', 'meta name', 'automatorwp' ),
        'meta_value' => _x( 'Value', 'meta value', 'automatorwp' ),
        'add_meta' => __( 'Add Custom Field', 'automatorwp' ),
        'add_meta_title' => __( 'Add New Custom Field:', 'automatorwp' ),
        'add_meta_select' => __( '&mdash; Select &mdash;', 'automatorwp' ),
        'add_meta_enter_new' => __( 'Enter New', 'automatorwp' ),
        'add_meta_cancel' => __( 'Cancel', 'automatorwp' ),

        // -- VIEWS --

        // translators: %2$s: Plural
        'list_page_title' => '%2$s',
        // translators: %2$s: Plural
        'list_menu_title' => __( 'All %2$s', 'automatorwp' ),
        'list_columns' => __( 'Columns', 'automatorwp' ),
        'list_items_per_page' => __( 'Number of items per page:', 'automatorwp' ),
        'list_pagination' => __( 'Pagination', 'automatorwp' ),
        'list_show_more_details' => __( 'Show more details', 'automatorwp' ),
        'add_page_title' => __( 'Add New', 'automatorwp' ),
        'add_menu_title' => __( 'Add New', 'automatorwp' ),
        // translators: %1$s: Singular
        'edit_page_title' => __( 'Edit %1$s', 'automatorwp' ),
        // translators: %1$s: Singular
        'edit_menu_title' => __( 'Edit %1$s', 'automatorwp' ),
        'edit_screen_elements' => __( 'Screen elements', 'automatorwp' ),
        'edit_screen_elements_1' => __( 'Some screen elements can be shown or hidden by using the checkboxes.', 'automatorwp' ),
        'edit_screen_elements_2' => __( 'Expand or collapse the elements by clicking on their headings, and arrange them by dragging their headings or by clicking on the up and down arrows.', 'automatorwp' ),
        'edit_layout' => __( 'Layout', 'automatorwp' ),


        // -- MESSAGES --

        'action_not_allowed' => __( 'Sorry, you are not allowed to perform this action.', 'automatorwp'  ),
        'invalid_object_type' => __( 'Invalid object type.', 'automatorwp' ),
        'invalid_object_id' => __( 'Invalid object ID.', 'automatorwp' ),
        'invalid_ct_table' => __( 'Invalid CT Table object.', 'automatorwp' ),
        'could_not_update_object' => __( 'Could not update object in the database.', 'automatorwp' ),
        'could_not_create_draft' => __( 'Unable to create the draft item.', 'automatorwp' ),
        // translators: %2$s: Plural
        'add_item_not_allowed' => __( 'Sorry, you are not allowed to add new %2$s.', 'automatorwp' ),
        // translators: %1$s: Singular
        'edit_item_not_allowed' => __( 'Sorry, you are not allowed to edit this %1$s.', 'automatorwp' ),
        // translators: %2$s: Plural
        'edit_items_not_allowed' => __( 'Sorry, you are not allowed to edit %2$s.', 'automatorwp' ),
        // translators: %1$s: Singular
        'edit_item_deleted' => __( 'You attempted to edit a %1$s that doesn&#8217;t exist. Perhaps it was deleted?', 'automatorwp' ),
        // translators: %1$s: Singular
        'delete_item_not_allowed' => __( 'Sorry, you are not allowed to delete this %1$s.', 'automatorwp' ),
        // translators: %2$s: Plural
        'delete_items_not_allowed' => __( 'Sorry, you are not allowed to delete %2$s.', 'automatorwp' ),
        // translators: %s: Singular
        'delete_item_confirm' => __( "Are you sure you want to delete this %s?\\n\\nClick \\'Cancel\\' to go back, \\'OK\\' to confirm the delete.", 'automatorwp' ),

        // -- TEXTS --

        // translators: %s: Singular %d: ID
        'select_item' => __( 'Select %1$s #%2$d', 'automatorwp' ),
        // translators: %s: Singular %d: ID
        'item_locked' => __( '&#8220;%1$s #%2$d&#8221; is locked', 'automatorwp' ),

        // -- ERROR --

        // translators: %1$s: Singular
        'insert_error' => __( 'Could not insert %1$s into the database', 'automatorwp' ),
        // translators: %s: Singular
        'update_error' => __( '%s could not be updated.', 'automatorwp' ),
        // translators: %s: Singular
        'update_success' => __( '%s updated successfully.', 'automatorwp' ),
        // translators: %1$s: Singular
        'delete_error' => __( 'The %1$s cannot be deleted.', 'automatorwp' ),

        // -- REST API --

        'rest_id_desc' => __( 'Unique identifier for the object.', 'automatorwp' ),
        'rest_offset_desc' => __( 'Offset the result set by a specific number of items.', 'automatorwp' ),
        'rest_order_desc' => __( 'Order sort attribute ascending or descending.', 'automatorwp' ),
        'rest_orderby_desc' => __( 'Sort collection by object attribute.', 'automatorwp' ),
        'rest_force_desc' => __( 'Whether to bypass trash and force deletion.', 'automatorwp' ),

        'rest_meta_database_error' => __( 'Could not update meta value in database.', 'automatorwp' ),
        'rest_no_search_term_defined' => __( 'You need to define a search term to order by relevance.', 'automatorwp' ),
        'rest_orderby_include_missing_include' => __( 'You need to define an include parameter to order by include.', 'automatorwp' ),
        'rest_item_invalid_page_number' => __( 'The page number requested is larger than the number of pages available.', 'automatorwp' ),
        'rest_item_invalid_id' => __( 'Invalid item ID.', 'automatorwp' ),
        'rest_forbidden_context' => __( 'Sorry, you are not allowed to edit this item.', 'automatorwp' ),
        'rest_item_exists' => __( 'Cannot create existing item.', 'automatorwp' ),
        'rest_cannot_create' => __( 'Sorry, you are not allowed to create items as this user.', 'automatorwp' ),
        'rest_cannot_edit' => __( 'Sorry, you are not allowed to edit this item.', 'automatorwp' ),
        'rest_cannot_delete' => __( 'Sorry, you are not allowed to delete this item.', 'automatorwp' ),
        'rest_user_cannot_delete' => __( 'Sorry, you are not allowed to delete this item.', 'automatorwp' ),
        'rest_already_trashed' => __( 'The item has already been deleted.', 'automatorwp' ),
    ) );
}
add_filter( 'ct_default_table_labels', 'automatorwp_custom_table_labels' );

/**
 * CT parametrized labels
 *
 * @since 1.0.0
 *
 * @param array $labels
 *
 * @return array
 */
function automatorwp_custom_table_parametrized_labels( $labels ) {
    return array_merge( $labels, array(
        // translators: %s: count
        'edit_columns_singular' => __( '%s column', 'automatorwp' ),
        // translators: %s: count
        'edit_columns_plural' => __( '%s columns', 'automatorwp' ),

        // translators: %s: field name
        'list_edit_field' => __( 'Edit &#8220;%s&#8221;', 'automatorwp' ),

        /* translators: %s: custom field key */
        'rest_cannot_update_meta' => __( 'Sorry, you are not allowed to edit the %s custom field.', 'automatorwp' ),
        /* translators: %s: force=true */
        'rest_trash_not_supported' => __( "The item does not support trashing. Set '%s' to delete.", 'automatorwp' ),

        // translators: %s: count
        'bulk_added_singular' => __( '%s item added.', 'automatorwp' ),
        // translators: %s: count
        'bulk_added_plural' => __( '%s items added.', 'automatorwp' ),
        // translators: %s: count
        'bulk_updated_singular' => __( '%s item updated.', 'automatorwp' ),
        // translators: %s: count
        'bulk_updated_plural' => __( '%s items updated.', 'automatorwp' ),
        // translators: %s: count
        'bulk_locked_singular' => __( '%s item not updated, somebody is editing it.', 'automatorwp' ),
        // translators: %s: count
        'bulk_locked_plural' => __( '%s items not updated, somebody is editing them.', 'automatorwp' ),
        // translators: %s: count
        'bulk_deleted_singular' => __( '%s item permanently deleted.', 'automatorwp' ),
        // translators: %s: count
        'bulk_deleted_plural' => __( '%s items permanently deleted.', 'automatorwp' ),
        // translators: %s: count
        'bulk_trashed_singular' => __( '%s item moved to the Trash.', 'automatorwp' ),
        // translators: %s: count
        'bulk_trashed_plural' => __( '%s items moved to the Trash.', 'automatorwp' ),
        // translators: %s: count
        'bulk_untrashed_singular' => __( '%s item restored from the Trash.', 'automatorwp' ),
        // translators: %s: count
        'bulk_untrashed_plural' => __( '%s items restored from the Trash.', 'automatorwp' ),
    ) );
}
add_filter( 'ct_parametrized_table_labels', 'automatorwp_custom_table_parametrized_labels' );