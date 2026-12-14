<?php
defined( 'ABSPATH' ) || exit;

class GMML_ResetData {
    private const GMML_BATCH_SIZE    = 200; // Safe limit that will not cause a timeout

    public function __construct() {
        $class_name = __CLASS__;
        
        add_action( 'activated_plugin', [$class_name, '__gmml_catch_plugin_activation'], 10, 2 );
        add_action( 'deactivated_plugin', [$class_name, '__gmml_catch_plugin_deactivation'], 10, 2 );
        add_action( 'admin_init', [$class_name, '__gmml_process_seo_queue_after_redirect'] );
        add_action( 'admin_init', [$class_name, '__gmml_redirect_after_activation'] );
        add_action( 'gmml_process_seo_batch_action', [$class_name, '__gmml_run_chunked_seo_update'] );        
    }

    public static function __gmml_catch_plugin_deactivation( $plugin, $network_deactivate ) {
        set_transient( 'gmml_trigger_seo_queue', true, 60 );
        GMML_Helpers::__mark_site_updated('deactivated_plugin');
    }

    public static function __gmml_catch_plugin_activation( $plugin, $network_activate ) {
        set_transient( 'gmml_trigger_seo_queue', true, 60 );
        GMML_Helpers::__mark_site_updated('activated_plugin');

        if (
            ! $network_activate
            && plugin_basename( dirname( __DIR__ ) . '/gumamela.php' ) === $plugin
        ) {
            set_transient( 'gmml_activation_redirect_' . get_current_user_id(), true, MINUTE_IN_SECONDS );
        }
    }

    public static function __gmml_redirect_after_activation() {
        $transient_key = 'gmml_activation_redirect_' . get_current_user_id();
        if ( ! get_transient( $transient_key ) ) {
            return;
        }

        delete_transient( $transient_key );

        if (
            is_network_admin()
            || wp_doing_ajax()
            || isset( $_GET['activate-multi'] )
            || ! current_user_can( 'manage_options' )
        ) {
            return;
        }

        wp_safe_redirect( admin_url( 'admin.php?page=gumamela-connector' ) );
        exit;
    }

    public static function __gmml_process_seo_queue_after_redirect() {
        // Check if our temporary flag exists
        if ( get_transient( 'gmml_trigger_seo_queue' ) ) {
            delete_transient( 'gmml_trigger_seo_queue' );
            self::__gmml_initiate_seo_queue('none');
        }
    }

    public static function __gmml_initiate_seo_queue( $plugin ) {
        if ( function_exists( 'as_enqueue_async_action' ) ) {
            as_enqueue_async_action( 'gmml_process_seo_batch_action', array( 'offset' => 0 ) ); 
            update_option( 'gmml_refresh_type', 'as_enqueue_async_action' );   
        }
        else {
            // Fallback to standard WP Cron if Action Scheduler isn't ready yet
            wp_schedule_single_event( time() + 5, 'gmml_process_seo_batch_action', array( 'offset' => 0 ) );
            update_option( 'gmml_refresh_type', 'wp_schedule_single_event' );   
        }

        update_option( 'gmml_refresh_status', 'in-progress' );
        GMML_Helpers::__mark_site_updated('plugin_activated');
    }

    // Processes a safe batch of posts, then schedules the next batch if more remain.
    public static function __gmml_run_chunked_seo_update( $offset ) {
        global $wpdb;

        // 1. Get a distinct list of Post IDs that still have this meta key
        // We target IDs directly so we can process them sequentially
        $batch_size = (int) self::GMML_BATCH_SIZE;
        $offset_int = (int) $offset;

        $post_ids = $wpdb->get_col( $wpdb->prepare(
            "SELECT DISTINCT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_key != '' LIMIT %d OFFSET %d",
            '_gmml_rankmath',
            $batch_size,
            $offset_int
        ) );

        if ( empty( $post_ids ) ) {
            update_option( 'gmml_refresh_status', 'done' );
            return;
        }

        $empty_array_serialized = serialize( array() );
        
        // Format IDs for SQL "IN (...)" clause safely
        $id_placeholders = implode( ',', array_fill( 0, count( $post_ids ), '%d' ) );
        
        $query = $wpdb->prepare("UPDATE {$wpdb->postmeta} SET meta_value = %s WHERE meta_key = %s AND post_id IN ($id_placeholders)", array_merge( array( '', '_gmml_rankmath' ), $post_ids ));

        $wpdb->query( $query );

        update_option( 'gmml_refresh_status2', $query );

        foreach ( $post_ids as $post_id ) {
            clean_post_cache( $post_id );
        }

        // 4. Schedule the next batch with a fresh offset
        $next_offset = $offset + self::GMML_BATCH_SIZE;

        if ( function_exists( 'as_enqueue_async_action' ) ) {
            as_enqueue_async_action( 'gmml_process_seo_batch_action', array( 'offset' => $next_offset ) );
        } else {
            wp_schedule_single_event( time() + 5, 'gmml_process_seo_batch_action', array( 'offset' => $next_offset ) );
        }
    }
}
