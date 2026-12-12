<?php

class GMML_Helpers {
    public static function get_plugin_version() {
        $plugin_data = get_file_data( GMML_PLUGIN_FILE, array( 'Version' => 'Version' ) );
        return $plugin_data['Version'];
    }

    public static function __getSupportedSeoPlugins() {
        return array(
            'Rank Math',
            'Yoast SEO',
            'All in One SEO',
        );
    }
    public static function __getActiveSeoPlugin() {
        $active_seo_plugins = array();
        // 1. Check for Yoast SEO
        if ( defined( 'WPSEO_VERSION' ) ) {
            $active_seo_plugins[] = 'Yoast SEO';
        }
        
        // 2. Check for Rank Math
        if ( class_exists( 'RankMath' ) ) {
            $active_seo_plugins[] = 'Rank Math';
        }
        
        // 3. Check for All in One SEO (AIOSEO)
        if ( defined( 'AIOSEO_VERSION' ) || class_exists( 'AIOSEO\Plugin\AIOSEO' ) ) {
            $active_seo_plugins[] = 'All in One SEO';
        }
        
        // No recognized SEO plugin is active
        return $active_seo_plugins;
    }    

    public static function __isRankMathActive() {
        if ( class_exists( 'RankMath' ) ) {
            $active_seo_plugins[] = 'Rank Math';
            return true;
        }
        return false;
    }

    public static function __isYoastActive() {
        if ( defined( 'WPSEO_VERSION' ) ) {
            return true;
        }
        return false;
    }

    public static function __isAIOSEOActive() {
        if ( defined( 'AIOSEO_VERSION' ) || class_exists( 'AIOSEO\Plugin\AIOSEO' ) ) {
            return true;
        }
        return false;
    }

    public static function __get_all_post_public_post_types() {
        $args = array(
            'publicly_queryable' => true,
            '_builtin'           => false,
        );

        // Returns an array of post type slugs
        $queryable_cpts = get_post_types( $args, 'names', 'and' );
        $post_types = array();

        foreach ( $queryable_cpts as $post_type ) {
            $post_types []= $post_type;
        }

        return $post_types;
    }

    public static function __get_all_rankmath_noindex_ids($post_types = [ 'page', 'post' ], $per_page = 10, $page = 1 ) {
        $post_types = array_values(
            array_unique(
                array_filter(
                    array_map(
                        'sanitize_key',
                        array_merge( [ 'page', 'post' ], (array) $post_types )
                    )
                )
            )
        );
        $per_page = max( 1, absint( $per_page ) );
        $page     = max( 1, absint( $page ) );

        $query_args = [
            'post_type'      => $post_types,
            'post_status'    => 'publish',
            'posts_per_page' => $per_page,
            'paged'          => $page,
            'orderby'        => 'date',
            'order'          => 'DESC',
        ];

        // WordPress forces noindex for every published post when this setting is disabled.
        if ( 0 === absint( get_option( 'blog_public', 1 ) ) ) {
            return new WP_Query( $query_args );
        }

        $global_noindex = self::__get_rankmath_global_noindex_post_types( $post_types );

        $query_args['gmml_rank_math_noindex_query'] = true;
        $query_args['gmml_global_noindex_types']    = $global_noindex;

        add_filter( 'posts_where', [ 'GMML_Helpers', '__filter_meta_by_post_type_where' ], 10, 2 );
        $query = new WP_Query( $query_args );
        remove_filter( 'posts_where', [ 'GMML_Helpers', '__filter_meta_by_post_type_where' ], 10 );

        return $query;
    }

    public static function __get_rankmath_noindex_reason( $post_id ) {
        if ( 0 === absint( get_option( 'blog_public', 1 ) ) ) {
            return 'global';
        }

        $robots = (array) get_post_meta( $post_id, 'rank_math_robots', true );
        if ( in_array( 'index', $robots, true ) ) {
            return '';
        }
        if ( in_array( 'noindex', $robots, true ) ) {
            return 'individual';
        }

        $post_type = get_post_type( $post_id );
        $global_noindex = self::__get_rankmath_global_noindex_post_types( [ $post_type ] );

        return in_array( $post_type, $global_noindex, true ) ? 'global' : '';
    }

    private static function __get_rankmath_global_noindex_post_types( $post_types ) {
        $titles_options = (array) get_option( 'rank-math-options-titles', [] );
        $global_noindex = [];

        foreach ( $post_types as $post_type ) {
            $custom_robots = $titles_options[ "pt_{$post_type}_custom_robots" ] ?? false;
            $robots        = in_array( $custom_robots, [ 'on', true, 1, '1' ], true )
                ? ( $titles_options[ "pt_{$post_type}_robots" ] ?? [ 'index' ] )
                : ( $titles_options['robots_global'] ?? [ 'index' ] );

            if ( in_array( 'noindex', (array) $robots, true ) ) {
                $global_noindex[] = $post_type;
            }
        }

        return $global_noindex;
    }

    public static function __filter_meta_by_post_type_where( $where, $query ) {
        if ( ! $query->get( 'gmml_rank_math_noindex_query' ) ) {
            return $where;
        }

        global $wpdb;

        $index_pattern   = '%' . $wpdb->esc_like( 's:5:"index";' ) . '%';
        $noindex_pattern = '%' . $wpdb->esc_like( 's:7:"noindex";' ) . '%';
        $conditions      = [];
        $global_noindex  = (array) $query->get( 'gmml_global_noindex_types' );

        if ( $global_noindex ) {
            $type_placeholders = implode( ', ', array_fill( 0, count( $global_noindex ), '%s' ) );
            $global_condition  = "{$wpdb->posts}.post_type IN ({$type_placeholders})
                AND NOT EXISTS (
                    SELECT 1
                    FROM {$wpdb->postmeta} AS gmml_index_override
                    WHERE gmml_index_override.post_id = {$wpdb->posts}.ID
                        AND gmml_index_override.meta_key = %s
                        AND gmml_index_override.meta_value LIKE %s
                )";
            $conditions[] = $wpdb->prepare(
                $global_condition,
                array_merge( $global_noindex, [ 'rank_math_robots', $index_pattern ] )
            );
        }

        $conditions[] = $wpdb->prepare(
            "EXISTS (
                SELECT 1
                FROM {$wpdb->postmeta} AS gmml_noindex
                WHERE gmml_noindex.post_id = {$wpdb->posts}.ID
                    AND gmml_noindex.meta_key = %s
                    AND gmml_noindex.meta_value LIKE %s
            )
            AND NOT EXISTS (
                SELECT 1
                FROM {$wpdb->postmeta} AS gmml_index_override
                WHERE gmml_index_override.post_id = {$wpdb->posts}.ID
                    AND gmml_index_override.meta_key = %s
                    AND gmml_index_override.meta_value LIKE %s
            )",
            [ 'rank_math_robots', $noindex_pattern, 'rank_math_robots', $index_pattern ]
        );

        $where .= ' AND (' . implode( ' OR ', $conditions ) . ')';

        return $where;
    }
    
    // Update timestamp whenever a post/page is saved or deleted
    public static function __mark_site_updated($action = '') {
        update_option( 'gumamela_last_updated', time(), false );
        update_option( 'gumamela_last_action', $action, false );
    }    
}