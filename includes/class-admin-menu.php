<?php
defined( 'ABSPATH' ) || exit;

class GMML_Admin_Menu {
    public function __construct() {
        add_action('init', [$this, 'setup']);
    }

    public function gumamela_connector_admin_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        $seo_plugins = self::getSEOPlugins();
        $count_seo_plugins = count($seo_plugins);

        $last_modified_post = get_lastpostmodified('gmt', 'article');
        $last_modified_page = get_lastpostmodified('gmt', 'page');
        $active_seo_plugins = GMML_Helpers::__getActiveSeoPlugin();
        $supported_seo_plugins = GMML_Helpers::__getSupportedSeoPlugins();
        $total_active_plugins = count($active_seo_plugins);

        echo '<div class="wrap">';
        echo '<h1>' . esc_html__('Gumamela', 'gumamela') . '</h1>';
        
        foreach ($supported_seo_plugins as $plugin) {
            $plugin_links[] = '<a href="' . admin_url('plugin-install.php?tab=search&type=term&s=' . urlencode($plugin)) . '">' . esc_html($plugin) . '</a>';
        }

        $supported_seo_plugins_link = implode(', ', $plugin_links);
        $supported_plugin_passed = true;
        $only_one_seo_plugin_active = true;
        
        if (!array_intersect($supported_seo_plugins, $active_seo_plugins)) {
            $supported_plugin_passed = false;
        }

        if ($total_active_plugins === 0) {
            $supported_plugin_passed = false;
        }

        if ($total_active_plugins > 1) {  
            $only_one_seo_plugin_active = false;
        }

        $added_to_gumamela = get_option('gumamela_added_to_account', true);

        if ($supported_plugin_passed && $only_one_seo_plugin_active) { ?>
            <div><p><?php echo esc_html__('Gumamela configuration is complete.', 'gumamela') ?> 🎉</p></div>
            <h2>&#9989; <?php echo esc_html__('SEO Plugin:', 'gumamela') . ' ' . esc_html(implode(', ', $active_seo_plugins)); ?></h2>
            <?php

            if (get_option('gmml_refresh_status') === 'in-progress') {
                echo '<h2>&#9989; ' . esc_html__('SEO data: Being updated.', 'gumamela') . '</h2>';
            }
            else {
                echo '<h2>&#9989; ' . esc_html__('SEO data: Ready!', 'gumamela') . '</h2>';
            }
        }
        else {
        ?>
        <ul>
            <li><?php echo ($supported_plugin_passed ? '&#9989;' : '&#10060;') . esc_html__('Supported SEO Plugin', 'gumamela') ?></li>
            <li><?php echo ($only_one_seo_plugin_active ? '&#9989;' : '&#10060') . esc_html__('Only One SEO Plugin Active', 'gumamela') ?></li>
        </ul>
        <?php
        }

        echo '</div>';
    }

    public static function getSEOPlugins() {
        require_once ABSPATH . 'wp-admin/includes/plugin.php';

        $plugins = get_plugins();
        $known_seo_plugins = array(
            'aioseo' => array(
                'name' => 'All in One SEO (AIOSEO)',
                'file' => 'all-in-one-seo-pack/all_in_one_seo_pack.php',
            ),
            'yoast' => array(
                'name' => 'Yoast SEO',
                'file' => 'wordpress-seo/wp-seo.php',
            ),
            'rank_math' => array(
                'name' => 'Rank Math SEO',
                'file' => 'seo-by-rank-math/rank-math.php',
            ),
        );

        $plugin_status = array();
        foreach ( $known_seo_plugins as $key => $seo_plugin ) {
            $file = $seo_plugin['file'];
            $installed = isset( $plugins[ $file ] );
            $active = $installed && (
                is_plugin_active( $file )
                || ( is_multisite() && is_plugin_active_for_network( $file ) )
            );

            if ($active) {
                $plugin_status[ $key ] = array(
                    'name'      => $seo_plugin['name'],
                    'installed' => $installed,
                    'active'    => $active,
                );
            }
        }
        
        $other_seo_plugins = array();
        // foreach ( $plugins as $file => $plugin ) {
        //     if ( in_array( $file, array_column( $known_seo_plugins, 'file' ), true ) ) {
        //         continue;
        //     }

        //     $plugin_details = $plugin['Name'] . ' ' . $plugin['Description'];
        //     if ( stripos( $plugin_details, 'seo' ) === false ) {
        //         continue;
        //     }

        //     $active = is_plugin_active( $file )
        //         || ( is_multisite() && is_plugin_active_for_network( $file ) );

        //     $other_seo_plugins[] = array(
        //         'name'   => $plugin['Name'],
        //         'active' => $active,
        //     );
        // }

        return $plugin_status;
    }

    public function setup() {
        if (!get_option('gumcon_setup_completed')) {
            // Perform one-time setup tasks here
            update_option('gumcon_setup_completed', true);
        }
    }
}