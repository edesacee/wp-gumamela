<?php
defined( 'ABSPATH' ) || exit;

class GMML_AdminHooks {
    private $admin_menu;

    public function __construct() {
        $this->admin_menu = new GMML_Admin_Menu();

        add_action( 'admin_menu', [ $this, 'register_admin_menu' ] );
        add_filter(
            'plugin_action_links_' . plugin_basename( dirname( __DIR__ ) . '/gumamela.php' ),
            [ $this, 'add_setup_link' ]
        );
        add_action( 'save_post', [ $this, 'update_my_true_modified_date' ], 11, 2 );  

        add_action( 'save_post', ['GMML_Helpers', '__mark_site_updated'] );
        add_action( 'delete_post', ['GMML_Helpers', '__mark_site_updated'] );
        add_action( 'updated_option',   [ $this, 'optionUpdated' ]);      
    }

    public function add_setup_link( $links ) {
        $links[] = sprintf(
            '<a href="%s">%s</a>',
            esc_url( admin_url( 'admin.php?page=gumamela-connector' ) ),
            esc_html__( 'Get Started', 'gumamela' )
        );

        return $links;
    }

    public function optionUpdated( $option_name ) {
        if ( strpos( $option_name, 'rank_math' ) !== false || strpos( $option_name, 'wpseo' ) !== false ) {
            GMML_Helpers::__mark_site_updated('update_option');
        }
    }

    public function update_my_true_modified_date( $post_id, $post ) {
        // Guard rails: skip autosaves and revisions
        if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) ) {
            return;
        }

        // Save the absolute true current GMT time right now
        update_post_meta( $post_id, '_gmml_true_modified_gmt', current_time( 'mysql', 1 ) );
    }

    public function register_admin_menu() {
        $current_screen = get_current_screen();
        $active_seo_plugins = GMML_Helpers::__getActiveSeoPlugin();
        $supported_seo_plugins = GMML_Helpers::__getSupportedSeoPlugins();
        $total_active_plugins = count($active_seo_plugins);

        foreach ($supported_seo_plugins as $plugin) {
            $plugin_links[] = '<a href="' . admin_url('plugin-install.php?tab=search&type=term&s=' . urlencode($plugin)) . '">' . esc_html($plugin) . '</a>';
        }
        $supported_seo_plugins_link = implode(', ', $plugin_links);
        $add_error_notice = false;

        if (!array_intersect($supported_seo_plugins, $active_seo_plugins) || $total_active_plugins === 0 || $total_active_plugins > 1) {
            $add_error_notice = true;
        }

        $hook_suffix = add_menu_page(
            __('Gumamela', 'gumamela'),
            __('Gumamela', 'gumamela') . ($add_error_notice ? ' <span style="color: red;">⚠️</span>' : ''),
            'manage_options',
            'gumamela-connector',
            [ $this->admin_menu, 'gumamela_connector_admin_page' ]
        );

        // Run the notice removal only when this specific page loads
        add_action( 'in_admin_header', function() use ( $hook_suffix ) {
            $screen = get_current_screen();
            if ( $screen && $screen->id === $hook_suffix ) {
                remove_all_actions( 'admin_notices' );
                remove_all_actions( 'all_admin_notices' );
                remove_all_actions( 'user_admin_notices' );
                remove_all_actions( 'network_admin_notices' );
            }
        }, 99 );        
    }
}