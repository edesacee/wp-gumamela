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
        $search_engines_discouraged = '0' === (string) get_option( 'blog_public', 1 );

        echo '<div class="wrap">';
        echo '<h1>' . esc_html__('Gumamela', 'gumamela') . '</h1>';

        echo '<h2 class="nav-tab-wrapper gumamela-connector-tabs">';
        echo '<a href="#gumamela-site-audit" class="nav-tab gumamela-connector-tab nav-tab-active" id="gumamela-site-audit-tab" role="tab" aria-controls="gumamela-site-audit" aria-selected="true" tabindex="0">' . esc_html__( 'Site Audit', 'gumamela' ) . '</a>';
        echo '<a href="#gumamela-setup-connection" class="nav-tab gumamela-connector-tab" id="gumamela-setup-connection-tab" role="tab" aria-controls="gumamela-setup-connection" aria-selected="false" tabindex="0">' . esc_html__( 'Setup & Connection', 'gumamela' ) . '</a>';
        echo '</h2>';
        echo '<section id="gumamela-setup-connection" class="gumamela-connector-panel" role="tabpanel" aria-labelledby="gumamela-setup-connection-tab" hidden>';
        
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
            <div><h2><?php echo esc_html__('Your WordPress is ready for Gumamela.', 'gumamela') ?> 🎉</h2></div>
            <ul class="passed-items">
                <li><?php echo '<span>' . ($supported_plugin_passed ? '&#9989;' : '&#10060;') . '</span>' . esc_html__('Supported SEO Plugin', 'gumamela') ?></li>
                <li><?php echo '<span>' . ($only_one_seo_plugin_active ? '&#9989;' : '&#10060') . '</span>' . esc_html__('Only One SEO Plugin Active', 'gumamela') ?></li>
            </ul>
            <h2>Connect this site to your Gumamela account to monitor all your SEO titles, meta descriptions, and blocked pages in one unified dashboard.</h2>
            <?php
        }
        else {
            ?>
            <div><h2><?php echo esc_html__('Your WordPress is almost ready for Gumamela.', 'gumamela') ?> 🎉</h2></div>
            <ul class="passed-items">
                <li><?php echo '<span>' . ($supported_plugin_passed ? '&#9989;' : '&#10060;') . '</span>' . esc_html__('Supported SEO Plugin', 'gumamela') ?></li>
                <li><?php echo '<span>' . ($only_one_seo_plugin_active ? '&#9989;' : '&#10060') . '</span>' . esc_html__('Only One SEO Plugin Active', 'gumamela') ?></li>
            </ul>
            <h2>Connect this site to your Gumamela account to monitor all your SEO titles, meta descriptions, and blocked pages in one unified dashboard.</h2>
            <?php
        }

        $this->render_user_instructions( $active_seo_plugins );
        echo '</section>';
        echo '<section id="gumamela-site-audit" class="gumamela-connector-panel" role="tabpanel" aria-labelledby="gumamela-site-audit-tab">';

        $allowed_html = array(
            'p'      => array(),
            'strong' => array(),
        );

        $visibility_notice_class = $search_engines_discouraged ? 'notice-warning' : 'notice-success';
        $visibility_status = $search_engines_discouraged
            ? __( '<strong>Enabled - Search Engine Visibility is Blocked.</strong><p>WordPress is currently telling search engines not to index your website. This is normal for staging or unfinished sites, but it will prevent live sites from getting organic traffic.</p><p><strong>How to fix:</strong> Go to Settings > Reading in your WordPress dashboard and uncheck Discourage search engines from indexing this site.</p>', 'gumamela' )
            : __( 'Disabled - WordPress is not discouraging search engines.', 'gumamela' );
        
        echo '<div class="notice ' . esc_attr( $visibility_notice_class ) . ' inline"><p><strong>'
            . esc_html__( 'Discourage search engines', 'gumamela' ) . ':</strong> '
            . wp_kses( $visibility_status, $allowed_html ) . '</p></div>';

        if ( 1 === $total_active_plugins ) {
            $seo_plugin_used = reset( $active_seo_plugins );
            $post_type_objects = get_post_types( array( 'public' => true ), 'objects' );
            $summary_post_types = array();

            foreach ( array( 'post', 'page' ) as $post_type ) {
                if ( isset( $post_type_objects[ $post_type ] ) ) {
                    $summary_post_types[] = $post_type_objects[ $post_type ];
                }
            }

            $custom_post_type_objects = array();
            foreach ( $post_type_objects as $post_type_object ) {
                if (
                    empty( $post_type_object->_builtin )
                    && ! in_array( $post_type_object->name, array( 'post', 'page' ), true )
                ) {
                    $custom_post_type_objects[] = $post_type_object;
                }
            }

            usort(
                $custom_post_type_objects,
                function ( $left, $right ) {
                    return strcasecmp( $left->labels->name, $right->labels->name );
                }
            );
            $summary_post_types = array_merge( $summary_post_types, $custom_post_type_objects );
            $count_error = false;
            $discourage_search_engines = '0' === (string) get_option( 'blog_public', 1 );
            ?>
            <h2><?php echo esc_html__( 'Default SEO Settings by Post Type', 'gumamela' ); ?></h2>
            <p><?php echo esc_html__( 'SEO counts include published items and account for item-level settings, post-type defaults, and global settings.', 'gumamela' ); ?></p>
            <table class="widefat striped">
                <thead>
                    <tr>
                        <th scope="col"><?php echo esc_html__( 'Post Type', 'gumamela' ); ?></th>
                        <th scope="col"><?php echo esc_html__( 'Default Indexing', 'gumamela' ); ?></th>
                        <th scope="col"><?php echo esc_html__( 'Default SEO Title', 'gumamela' ); ?></th>
                        <th scope="col"><?php echo esc_html__( 'Default Meta Description', 'gumamela' ); ?></th>
                        <th scope="col"><?php echo esc_html__( 'Missing SEO Title', 'gumamela' ); ?></th>
                        <th scope="col"><?php echo esc_html__( 'Missing Meta Description', 'gumamela' ); ?></th>
                        <th scope="col"><?php echo esc_html__( 'Noindexed', 'gumamela' ); ?></th>
                        <th scope="col"><?php echo esc_html__( 'Indexed', 'gumamela' ); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ( $summary_post_types as $post_type_object ) : ?>
                        <?php $summary = self::get_post_type_seo_summary( $post_type_object->name, $seo_plugin_used ); ?>
                        <?php $missing_counts = self::get_post_type_missing_seo_counts( $post_type_object->name, $seo_plugin_used ); ?>
                        <?php
                        $index_counts = self::get_post_type_index_counts(
                            $post_type_object->name,
                            $seo_plugin_used,
                            $summary['noindex'] && ! $discourage_search_engines,
                            $discourage_search_engines
                        );
                        ?>
                        <?php if ( is_wp_error( $missing_counts ) ) : ?>
                            <?php $count_error = true; ?>
                        <?php endif; ?>
                        <?php if ( is_wp_error( $index_counts ) ) : ?>
                            <?php $count_error = true; ?>
                        <?php endif; ?>
                        <tr>
                            <th scope="row"><?php echo esc_html( $post_type_object->labels->name ); ?></th>
                            <td><?php echo esc_html( $summary['noindex'] ? __( 'No Index', 'gumamela' ) : __( 'Index', 'gumamela' ) ); ?></td>
                            <td><?php echo esc_html( '' !== $summary['title'] ? $summary['title'] : __( 'Not set', 'gumamela' ) ); ?></td>
                            <td><?php echo esc_html( '' !== $summary['description'] ? $summary['description'] : __( 'Not set', 'gumamela' ) ); ?></td>
                            <td><?php echo is_wp_error( $missing_counts ) ? esc_html__( 'Unavailable', 'gumamela' ) : esc_html( number_format_i18n( $missing_counts['missing_title'] ) ); ?></td>
                            <td><?php echo is_wp_error( $missing_counts ) ? esc_html__( 'Unavailable', 'gumamela' ) : esc_html( number_format_i18n( $missing_counts['missing_description'] ) ); ?></td>
                            <td><?php echo is_wp_error( $index_counts ) ? esc_html__( 'Unavailable', 'gumamela' ) : esc_html( number_format_i18n( $index_counts['noindexed'] ) ); ?></td>
                            <td><?php echo is_wp_error( $index_counts ) ? esc_html__( 'Unavailable', 'gumamela' ) : esc_html( number_format_i18n( $index_counts['indexed'] ) ); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php
            
            ?>
            <?php if ( ! empty( $count_error ) ) : ?>
                <div class="notice notice-error inline">
                    <p><?php echo esc_html__( 'Some SEO counts could not be calculated. Check the WordPress error log for details.', 'gumamela' ); ?></p>
                </div>
            <?php endif; ?>
            <?php
        }
        else if ($total_active_plugins > 1) {
            echo '<div class="error inline">We cannot show SEO details. You have more than one SEO plugin active.</div>';
        }
        else {
            echo '<div class="error inline">We cannot show SEO details. We only support Rank Math SEO, Yoast, or All in One SEO Plugin.</div>';
        }

        echo '</section>';
        echo '</div>';
        ?>
        <script>
        ( function () {
            var tabs = document.querySelectorAll('.gumamela-connector-tab');

            function activateTabFromUrl() {
                var activeTab = Array.prototype.find.call( tabs, function ( tab ) {
                    return tab.getAttribute( 'href' ) === window.location.hash;
                } );

                if ( ! activeTab ) {
                    activeTab = document.getElementById( 'gumamela-site-audit-tab' );
                }

                tabs.forEach( function ( tab ) {
                    var isActive = tab === activeTab;
                    tab.classList.toggle( 'nav-tab-active', isActive );
                    tab.setAttribute( 'aria-selected', isActive ? 'true' : 'false' );

                    var panel = document.getElementById( tab.getAttribute( 'aria-controls' ) );
                    if ( panel ) {
                        panel.hidden = ! isActive;
                    }
                } );
            }

            tabs.forEach( function ( tab ) {
                tab.addEventListener( 'click', function ( event ) {
                    event.preventDefault();

                    if ( window.location.hash !== tab.getAttribute( 'href' ) ) {
                        window.history.pushState( null, '', tab.getAttribute( 'href' ) );
                    }

                    activateTabFromUrl();
                } );
            } );

            window.addEventListener( 'popstate', activateTabFromUrl );
            window.addEventListener( 'hashchange', activateTabFromUrl );
            activateTabFromUrl();
        }() );
        </script>
        <?php
    }

    /**
     * Displays first-time setup steps for the site administrator.
     *
     * @param array $active_seo_plugins Supported SEO plugins currently active.
     * @return void
     */
    private function render_user_instructions( $active_seo_plugins ) {
        $active_count = count( $active_seo_plugins );

        echo '<div class="card" style="max-width: 100%; margin: 16px 0;">';
        echo '<h2>' . esc_html__( 'Get started with Gumamela', 'gumamela' ) . '</h2>';
        echo '<p>' . esc_html__( 'Follow these steps to connect this WordPress website to your Gumamela dashboard and start reviewing its SEO data.', 'gumamela' ) . '</p>';
        echo '<ol>';
        echo '<li>' . sprintf(
            wp_kses(
                __( '<a href="%1$s" target="_blank" rel="noopener noreferrer">Create a Gumamela account</a> or sign in to your <a href="%2$s" target="_blank" rel="noopener noreferrer">Gumamela dashboard</a>.', 'gumamela' ),
                array(
                    'a' => array(
                        'href'   => array(),
                        'target' => array(),
                        'rel'    => array(),
                    ),
                )
            ),
            esc_url( 'https://gumamela.app/create-account/' ),
            esc_url( 'https://my.gumamela.app' )
        ) . '</li>';

        if ( 0 === $active_count ) {
            echo '<li><strong>' . esc_html__( 'Install and activate exactly one supported SEO plugin:', 'gumamela' ) . '</strong> ';
            $plugin_links = array();
            foreach ( array( 'Rank Math SEO', 'Yoast SEO', 'All in One SEO' ) as $plugin_name ) {
                $plugin_url    = add_query_arg(
                    array(
                        'tab'  => 'search',
                        'type' => 'term',
                        's'    => $plugin_name,
                    ),
                    admin_url( 'plugin-install.php' )
                );
                $plugin_links[] = '<a href="' . esc_url( $plugin_url ) . '">' . esc_html( $plugin_name ) . '</a>';
            }
            echo implode( ', ', $plugin_links ) . '.</li>';
        }
        elseif ( $active_count > 1 ) {
            echo '<li><strong>' . esc_html__( 'Choose one supported SEO plugin and deactivate the others.', 'gumamela' ) . '</strong> ';
            echo esc_html( implode( ', ', $active_seo_plugins ) ) . '</li>';
        }
        else {
            echo '<li>' . esc_html__( 'Your supported SEO plugin is active:', 'gumamela' ) . ' <strong>' . esc_html( reset( $active_seo_plugins ) ) . '</strong>.</li>';
        }

        echo '<li>' . sprintf(
            wp_kses(
                __( 'Create a WordPress Application Password from your <a href="%1$s">Profile</a>. Use an Administrator account, name the password “Gumamela Connector”, and copy it when WordPress displays it.', 'gumamela' ),
                array(
                    'a' => array(
                        'href' => array(),
                    ),
                )
            ),
            esc_url( admin_url( 'profile.php' ) )
        ) . '</li>';
        echo '<li>' . sprintf(
            wp_kses(
                __( 'In the Gumamela dashboard, choose <strong>Add WP Site</strong>, then enter this site’s URL, your WordPress username, and the Application Password. Do not use your regular WordPress password. <a href="%1$s" target="_blank" rel="noopener noreferrer">Open Gumamela</a>.', 'gumamela' ),
                array(
                    'a'      => array(
                        'href'   => array(),
                        'target' => array(),
                        'rel'    => array(),
                    ),
                    'strong' => array(),
                )
            ),
            esc_url( 'https://my.gumamela.app' )
        ) . '</li>';
        echo '<li>' . esc_html__( 'After the site is added, return to your Gumamela dashboard and select Inspect beside the site to view its Pages, Posts, and Blocked Pages.', 'gumamela' ) . '</li>';
        echo '</ol>';
        echo '<p class="description">' . esc_html__( 'Use HTTPS for this website and make sure its WordPress REST API is reachable. The SEO summary below also warns you if WordPress is discouraging search engines.', 'gumamela' ) . '</p>';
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

    public static function get_post_type_seo_summary_data() {
        $active_seo_plugins = GMML_Helpers::__getActiveSeoPlugin();
        if ( 1 !== count( $active_seo_plugins ) ) {
            return new WP_Error(
                'gumamela_seo_summary_unavailable',
                __( 'Post type SEO values require exactly one supported SEO plugin to be active.', 'gumamela' ),
                array( 'status' => 409 )
            );
        }

        $seo_plugin = reset( $active_seo_plugins );
        $post_type_objects = get_post_types( array( 'public' => true ), 'objects' );
        $summary_post_types = array();

        foreach ( array( 'post', 'page' ) as $post_type ) {
            if ( isset( $post_type_objects[ $post_type ] ) ) {
                $summary_post_types[] = $post_type_objects[ $post_type ];
            }
        }

        $custom_post_type_objects = array();
        foreach ( $post_type_objects as $post_type_object ) {
            if (
                empty( $post_type_object->_builtin )
                && ! in_array( $post_type_object->name, array( 'post', 'page' ), true )
            ) {
                $custom_post_type_objects[] = $post_type_object;
            }
        }

        usort(
            $custom_post_type_objects,
            function ( $left, $right ) {
                return strcasecmp( $left->labels->name, $right->labels->name );
            }
        );
        $summary_post_types = array_merge( $summary_post_types, $custom_post_type_objects );
        $discourage_search_engines = '0' === (string) get_option( 'blog_public', 1 );
        $rows = array();

        foreach ( $summary_post_types as $post_type_object ) {
            $post_type = $post_type_object->name;
            $summary = self::get_post_type_seo_summary( $post_type, $seo_plugin );
            $missing_counts = self::get_post_type_missing_seo_counts( $post_type, $seo_plugin );
            $index_counts = self::get_post_type_index_counts(
                $post_type,
                $seo_plugin,
                $summary['noindex'] && ! $discourage_search_engines,
                $discourage_search_engines
            );

            if ( is_wp_error( $missing_counts ) ) {
                return $missing_counts;
            }
            if ( is_wp_error( $index_counts ) ) {
                return $index_counts;
            }

            $rows[] = array(
                'slug'                    => $post_type,
                'label'                   => $post_type_object->labels->name,
                'default_indexing'        => $summary['noindex'] ? 'noindex' : 'index',
                'default_seo_title'       => $summary['title'],
                'default_meta_description' => $summary['description'],
                'missing_seo_title'       => $missing_counts['missing_title'],
                'missing_meta_description' => $missing_counts['missing_description'],
                'noindexed'               => $index_counts['noindexed'],
                'unapproved_noindexed'    => $index_counts['unapproved_noindexed'],
                'indexed'                 => $index_counts['indexed'],
            );
        }

        return array( 'post_types' => $rows );
    }

    private static function get_post_type_seo_summary( $post_type, $seo_plugin ) {
        $summary = array(
            'noindex'     => false,
            'title'       => '',
            'description' => '',
        );

        if ( 'Rank Math' === $seo_plugin ) {
            $options = (array) get_option( 'rank-math-options-titles', array() );
            $custom_robots = $options[ "pt_{$post_type}_custom_robots" ] ?? false;
            $use_custom_robots = in_array( $custom_robots, array( 'on', true, 1, '1' ), true );
            $robots = $use_custom_robots
                ? ( $options[ "pt_{$post_type}_robots" ] ?? array( 'index' ) )
                : ( $options['robots_global'] ?? array( 'index' ) );

            $summary['noindex'] = in_array( 'noindex', (array) $robots, true );
            $summary['title'] = isset( $options[ "pt_{$post_type}_title" ] )
                ? (string) $options[ "pt_{$post_type}_title" ]
                : '%title% %sep% %sitename%';
            $summary['description'] = isset( $options[ "pt_{$post_type}_description" ] )
                ? (string) $options[ "pt_{$post_type}_description" ]
                : '%excerpt%';
        } elseif ( 'Yoast SEO' === $seo_plugin ) {
            $options = (array) get_option( 'wpseo_titles', array() );
            $summary['noindex'] = ! empty( $options[ "noindex-{$post_type}" ] );
            $summary['title'] = isset( $options[ "title-{$post_type}" ] )
                ? (string) $options[ "title-{$post_type}" ]
                : '%%title%% %%page%% %%sep%% %%sitename%%';
            $summary['description'] = isset( $options[ "metadesc-{$post_type}" ] )
                ? (string) $options[ "metadesc-{$post_type}" ]
                : '';
        } elseif ( 'All in One SEO' === $seo_plugin && function_exists( 'aioseo' ) ) {
            $dynamic_options = aioseo()->dynamicOptions->noConflict();
            $post_type_options = $dynamic_options->searchAppearance->postTypes;

            if ( $post_type_options->has( $post_type ) ) {
                $type_options = $post_type_options->{ $post_type };
                $robots_options = $type_options->advanced->robotsMeta;
                $global_robots_options = aioseo()->options->searchAppearance->advanced->globalRobotsMeta;

                $summary['noindex'] = empty( $type_options->show )
                    || (
                        empty( $robots_options->default )
                            ? ! empty( $robots_options->noindex )
                            : ( empty( $global_robots_options->default ) && ! empty( $global_robots_options->noindex ) )
                    );
                $summary['title'] = (string) $type_options->title;
                $summary['description'] = (string) $type_options->metaDescription;
            }
        }

        if ( '0' === (string) get_option( 'blog_public', 1 ) ) {
            $summary['noindex'] = true;
        }

        return $summary;
    }

    private static function get_post_type_missing_seo_counts( $post_type, $seo_plugin ) {
        global $wpdb;

        $meta_keys = array(
            'Rank Math'       => array( 'rank_math_title', 'rank_math_description' ),
            'Yoast SEO'       => array( '_yoast_wpseo_title', '_yoast_wpseo_metadesc' ),
            'All in One SEO'  => array( '_aioseo_title', '_aioseo_description' ),
        );

        if ( ! isset( $meta_keys[ $seo_plugin ] ) ) {
            return new WP_Error(
                'gumamela_seo_summary_plugin_unsupported',
                __( 'Missing SEO counts are not supported for the active SEO plugin.', 'gumamela' )
            );
        }

        list( $title_meta_key, $description_meta_key ) = $meta_keys[ $seo_plugin ];
        $query = $wpdb->prepare(
            "SELECT
                SUM( NOT EXISTS (
                    SELECT 1
                    FROM {$wpdb->postmeta} AS title_meta
                    WHERE title_meta.post_id = items.ID
                        AND title_meta.meta_key = %s
                        AND TRIM( title_meta.meta_value ) <> ''
                ) ) AS missing_title,
                SUM( NOT EXISTS (
                    SELECT 1
                    FROM {$wpdb->postmeta} AS description_meta
                    WHERE description_meta.post_id = items.ID
                        AND description_meta.meta_key = %s
                        AND TRIM( description_meta.meta_value ) <> ''
                ) ) AS missing_description
            FROM {$wpdb->posts} AS items
            WHERE items.post_type = %s
                AND items.post_status = %s",
            $title_meta_key,
            $description_meta_key,
            $post_type,
            'publish'
        );
        $counts = $wpdb->get_row( $query, ARRAY_A );

        if ( ! is_array( $counts ) || '' !== $wpdb->last_error ) {
            error_log(
                sprintf(
                    'Gumamela: failed to count missing SEO metadata for post type %s: %s',
                    $post_type,
                    $wpdb->last_error
                )
            );

            return new WP_Error(
                'gumamela_seo_summary_count_failed',
                __( 'Missing SEO counts could not be calculated.', 'gumamela' )
            );
        }

        return array(
            'missing_title'       => (int) $counts['missing_title'],
            'missing_description' => (int) $counts['missing_description'],
        );
    }

    private static function get_post_type_index_counts( $post_type, $seo_plugin, $global_noindex, $force_noindex ) {
        global $wpdb;

        if ( 'Rank Math' === $seo_plugin ) {
            $index_pattern = '%' . $wpdb->esc_like( 's:5:"index";' ) . '%';
            $noindex_pattern = '%' . $wpdb->esc_like( 's:7:"noindex";' ) . '%';
            $has_index = $wpdb->prepare(
                "EXISTS (
                    SELECT 1
                    FROM {$wpdb->postmeta} AS index_meta
                    WHERE index_meta.post_id = items.ID
                        AND index_meta.meta_key = %s
                        AND index_meta.meta_value LIKE %s
                )",
                'rank_math_robots',
                $index_pattern
            );
            $has_noindex = $wpdb->prepare(
                "EXISTS (
                    SELECT 1
                    FROM {$wpdb->postmeta} AS noindex_meta
                    WHERE noindex_meta.post_id = items.ID
                        AND noindex_meta.meta_key = %s
                        AND noindex_meta.meta_value LIKE %s
                )",
                'rank_math_robots',
                $noindex_pattern
            );
        } elseif ( 'Yoast SEO' === $seo_plugin ) {
            $has_index = $wpdb->prepare(
                "EXISTS (
                    SELECT 1
                    FROM {$wpdb->postmeta} AS index_meta
                    WHERE index_meta.post_id = items.ID
                        AND index_meta.meta_key = %s
                        AND index_meta.meta_value = %s
                )",
                '_yoast_wpseo_meta-robots-noindex',
                '2'
            );
            $has_noindex = $wpdb->prepare(
                "EXISTS (
                    SELECT 1
                    FROM {$wpdb->postmeta} AS noindex_meta
                    WHERE noindex_meta.post_id = items.ID
                        AND noindex_meta.meta_key = %s
                        AND noindex_meta.meta_value = %s
                )",
                '_yoast_wpseo_meta-robots-noindex',
                '1'
            );
        } elseif ( 'All in One SEO' === $seo_plugin && function_exists( 'aioseo' ) ) {
            $aioseo_posts_table = $wpdb->prefix . 'aioseo_posts';
            $has_index = "EXISTS (
                SELECT 1
                FROM {$aioseo_posts_table} AS index_meta
                WHERE index_meta.post_id = items.ID
                    AND index_meta.robots_default = 0
                    AND index_meta.robots_noindex = 0
            )";
            $has_noindex = "EXISTS (
                SELECT 1
                FROM {$aioseo_posts_table} AS noindex_meta
                WHERE noindex_meta.post_id = items.ID
                    AND noindex_meta.robots_default = 0
                    AND noindex_meta.robots_noindex = 1
            )";
        } else {
            return new WP_Error(
                'gumamela_seo_index_count_plugin_unsupported',
                __( 'Index counts are not supported for the active SEO plugin.', 'gumamela' )
            );
        }

        if ( $force_noindex ) {
            $noindex_condition = '1 = 1';
            $index_condition = '1 = 0';
        } elseif ( $global_noindex ) {
            $noindex_condition = "NOT {$has_index}";
            $index_condition = $has_index;
        } else {
            $noindex_condition = "({$has_noindex} AND NOT {$has_index})";
            $index_condition = "({$has_index} OR NOT {$has_noindex})";
        }

        $post_type_sql = $wpdb->prepare( '%s', $post_type );
        $post_status_sql = $wpdb->prepare( '%s', 'publish' );
        $query = $wpdb->prepare(
            "SELECT
                SUM( CASE WHEN {$noindex_condition} THEN 1 ELSE 0 END ) AS noindexed,
                SUM( CASE WHEN {$index_condition} THEN 1 ELSE 0 END ) AS indexed,
                SUM(
                    CASE WHEN {$noindex_condition}
                        AND NOT EXISTS (
                            SELECT 1
                            FROM {$wpdb->postmeta} AS approval_meta
                            WHERE approval_meta.post_id = items.ID
                                AND approval_meta.meta_key = %s
                                AND approval_meta.meta_value NOT IN (%s, %s)
                        )
                    THEN 1 ELSE 0 END
                ) AS unapproved_noindexed
            FROM {$wpdb->posts} AS items
            WHERE items.post_type = {$post_type_sql}
                AND items.post_status = {$post_status_sql}",
            'gmml_approved',
            '',
            '0'
        );
        $wpdb->last_error = '';
        $counts = $wpdb->get_row( $query, ARRAY_A );

        if ( ! is_array( $counts ) || '' !== $wpdb->last_error ) {
            error_log(
                sprintf(
                    'Gumamela: failed to count indexed SEO items for post type %s: %s',
                    $post_type,
                    $wpdb->last_error
                )
            );

            return new WP_Error(
                'gumamela_seo_index_count_failed',
                __( 'Index counts could not be calculated.', 'gumamela' )
            );
        }

        return array(
            'noindexed'            => (int) $counts['noindexed'],
            'indexed'              => (int) $counts['indexed'],
            'unapproved_noindexed' => (int) $counts['unapproved_noindexed'],
        );
    }

    public function setup() {
        if (!get_option('gumcon_setup_completed')) {
            // Perform one-time setup tasks here
            update_option('gumcon_setup_completed', true);
        }
    }
}