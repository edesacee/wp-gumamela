<?php
defined( 'ABSPATH' ) || exit;

class GMML_RestApiHooks {
    public function __construct() {
		add_action( 'rest_api_init', array( $this, 'registerRoutes' ) );
		add_action( 'rest_api_init', array( $this, 'regRestFieldForSEO' ) );
        add_action( 'rest_api_init', array( $this, 'gmmlRestAllowAllCors' ), 15 );

        add_filter( 'rest_authentication_errors', array( $this, 'gmmlJsonBasicAuthError' ) );
        add_filter( 'determine_current_user', array( $this, 'gmmlJsonBasicAuthHandler' ), 20 );
    }

    // Allow all CORS.
    public function gmmlRestAllowAllCors() {
        // Remove the default filter.
        remove_filter( 'rest_pre_serve_request', 'rest_send_cors_headers' );

        // Add a Custom filter.
        add_filter('rest_pre_serve_request', function($value) {
            $origin = get_http_origin();

            $allowed_origin = $origin;
                        
            if ( defined( 'GMML_ORIGIN_FRONTEND' ) && GMML_ORIGIN_FRONTEND) {
                $allowed_origin_frontend = GMML_ORIGIN_FRONTEND;
            }
            else {
                $allowed_origin_frontend = GMMLApp::ORIGIN_FRONTEND;
            }

            if ( defined( 'GMML_ORIGIN_BACKEND' ) && GMML_ORIGIN_BACKEND) {
                $allowed_origin_backend= GMML_ORIGIN_BACKEND;
            }
            else {
                $allowed_origin_backend = GMMLApp::ORIGIN_BACKEND;
            }

            if ($origin == $allowed_origin_frontend) {
                $allowed_origin = $origin;
            }
            else if ($origin == $allowed_origin_backend) {
                $allowed_origin = $origin;
            }

            if ($allowed_origin ) {
                header('Expires: Wed, 11 Jan 1984 05:00:00 GMT');
                header('Cache-control: no-cache, must-revalidate, max-age=0');		
                header('Allow: GET, POST, PUT, PATCH, DELETE');		
                header('Access-Control-Allow: POST, GET, OPTIONS, PUT, DELETE');
                header('Access-Control-Allow-Origin: ' . $allowed_origin);        
                header('Access-Control-Allow-Methods: POST, GET, OPTIONS, PUT, DELETE');
                header('Access-Control-Allow-Headers: Authorization, Accept, Content-Type');
                header('Access-Control-Allow-Credentials: true');
            }

            return $value;
        });
    } // func:gmmlRestAllowAllCors

    public function gmmlJsonBasicAuthHandler( $user ) {
        global $gmml_json_basic_auth_error;

        $gmml_json_basic_auth_error = null;

        // Don't authenticate twice
        if ( ! empty( $user ) ) {
            return $user;
        }

        if ( ! defined( 'REST_REQUEST' ) || ! REST_REQUEST ) {
            return $user;
        }

        $username = $_SERVER['PHP_AUTH_USER'] ?? null;
        $password = $_SERVER['PHP_AUTH_PW'] ?? null;

        if ( null === $username || null === $password ) {
            $authorization = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';

            if ( 0 !== stripos( $authorization, 'Basic ' ) ) {
                return $user;
            }

            $decoded_credentials = base64_decode( substr( $authorization, 6 ), true );
            if ( false === $decoded_credentials || false === strpos( $decoded_credentials, ':' ) ) {
                return $user;
            }

            list( $username, $password ) = explode( ':', $decoded_credentials, 2 );
        }

        if ( '' === $username || '' === $password ) {
            return $user;
        }

        $user = wp_authenticate_application_password( null, $username, $password );

        if ( ! ( $user instanceof WP_User ) && $this->is_local_basic_auth_allowed() ) {
            $user = wp_authenticate( $username, $password );
        }

        if ( is_wp_error( $user ) ) {
            $gmml_json_basic_auth_error = $user;
            return null;
        }

        if ( ! ( $user instanceof WP_User ) ) {
            return $user;
        }

        $gmml_json_basic_auth_error = true;

        return $user->ID;
    } //func:gmmlJsonBasicAuthHandler

    private function is_local_basic_auth_allowed() {
        if ( 'local' !== wp_get_environment_type() ) {
            return false;
        }

        $host = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
        $host = trim( $host, '[]' );

        return in_array( $host, array( 'localhost', '127.0.0.1', '::1' ), true )
            || 1 === preg_match( '/\.(?:localhost|local|test|project)$/', $host );
    }

    public function gmmlJsonBasicAuthError( $error ) {
        if ( ! empty( $error ) ) {
            return $error;
        }

        global $gmml_json_basic_auth_error;

        return $gmml_json_basic_auth_error;
    } //func:gmmlJsonBasicAuthError

	public function regRestFieldForSEO() {
		$is_rank_math = true;
		
		if (!$is_rank_math) {
			return ;
		}

	    $post_types = array_values(
			array_unique(
				array_merge(
					array( 'page', 'post' ),
					GMML_Helpers::__get_all_post_public_post_types()
				)
			)
		);

	    foreach ($post_types as $type) {
			$post_type_object = get_post_type_object( $type );
			if ( ! $post_type_object || empty( $post_type_object->show_in_rest ) ) {
				continue;
			}

	        register_rest_field($type, 'rankmath_data', [
	            'get_callback' => function ($post_arr, $field_name, $request) {
	                // $app_header = $request->get_header('x-custom-app-origin');                
	                // if (!$app_header || $app_header !== 'gumamela-app') {
	                //     return null; // Skip execution entirely
	                // }
	                                
	                $post_id = isset($post_arr['id']) ? (int) $post_arr['id'] : 0;
	                $post_obj = get_post($post_id);
	                $processed_title = $post_obj ? get_the_title($post_obj) : '';

	                // Let's just assume that the Rank Math plugin is active and use its methods to get the SEO data.
	                $seo_details = get_post_meta($post_id, '_gmml_rankmath', true);
	                $post_updated = get_post_meta( $post_id, '_gmml_true_modified_gmt', true );

	                if (!is_array($seo_details)) {
	                    $seo_details = [];
	                }

	                $new = false;

	                /// Check what plugin is active and get the SEO data accordingly
	                /// Add a flag when YOast, rank math or all in one is active, add flag when none is active, 
	                /// and add a flag when multiple are active.
	                if (!isset($seo_details['date_updated']) || $seo_details['date_updated'] < $post_updated) {
	                    $local_date = wp_date( 'Y-m-d H:i:s' );
	                    $gmt_date   = get_gmt_from_date( $local_date );
	                    
	                    $seo_details ['date_updated'] = $gmt_date;
	                    $plugin_seo_details = self::__getFinalRankMathMeta($post_id);

	                    $seo_details ['title'] = $plugin_seo_details['title'];
	                    $seo_details ['description'] = $plugin_seo_details['description'];
	                    update_post_meta($post_id, '_gmml_rankmath', $seo_details);

	                    $new = true;
	                }

	                $og_title = get_post_meta($post_id, 'rank_math_facebook_title', true);
	                $og_description = get_post_meta($post_id, 'rank_math_facebook_description', true);
	                $og_image = get_post_meta($post_id, 'rank_math_facebook_image', true);
	                $twitter_title = get_post_meta($post_id, 'rank_math_twitter_title', true);
	                                
	                return [
	                    'title'          => $seo_details ['title'],
	                    'description'    => $seo_details ['description'],
	                    'focus_keyword'  => $post_id ? get_post_meta($post_id, 'rank_math_focus_keyword', true) : '',
	                    'og_title'       => $og_title,
	                    'og_description' => $og_description,
	                    'og_image'       => $og_image,
	                    'twitter_title'  => $twitter_title,
	                    'date_updated'   => $post_updated . '|' . $seo_details ['date_updated'],
	                    'is_new'         => $new,
	                ];
	            },
	            'update_callback' => null,
	            'schema'          => [
	                'description' => __('Safe Processed Rank Math SEO data', 'gumamela'),
	                'type'        => 'object',
	                'context'     => ['view', 'edit'], // Explicitly expose to both viewing and editing contexts
	            ],
	        ]);
	    }
 	}

	public function get_status() {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';

		$rank_math_file = 'seo-by-rank-math/rank-math.php';
		$plugins        = get_plugins();
		$installed      = isset( $plugins[ $rank_math_file ] );
		$active         = $installed && is_plugin_active( $rank_math_file );

		if ( $installed && is_multisite() && is_plugin_active_for_network( $rank_math_file ) ) {
			$active = true;
		}

		return rest_ensure_response(
			array(
				'rank_math' => array(
					'installed' => (bool) $installed,
					'active'    => (bool) $active,
				),
			)
		);
	}

	public function get_blocked_items( WP_REST_Request $request ) {
		$page     = max( 1, absint( $request->get_param( 'page' ) ) );
		$per_page = absint( $request->get_param( 'per_page' ) );
		$per_page = $per_page > 0 ? min( $per_page, 100 ) : 10;

        $post_types = GMML_Helpers::__get_all_post_public_post_types();
        $query = GMML_Helpers::__get_all_rankmath_noindex_ids( $post_types, $per_page, $page );
		$items = [];

		if ($query->have_posts()) {
			while ($query->have_posts()) {
				$query->the_post();
				$post_id   = get_the_ID();
				$post_type = get_post_type( $post_id );
				$items[] = array(
					'id'        => $post_id,
					'type'      => $post_type,
					'reason'    => GMML_Helpers::__get_rankmath_noindex_reason( $post_id ),
					'title'     => get_the_title(),
					'slug'      => get_post_field('post_name'),
					'link'      => get_permalink(),
					'date'      => get_the_date('c'),
					'gmml_approved' => ! empty( get_post_meta( $post_id, 'gmml_approved', true ) ),
				);
			}
			wp_reset_postdata();
		}

		$total_items = $query->found_posts;      // Total matching records in database
		$max_pages   = $query->max_num_pages;

		$response = new WP_REST_Response( $items, 200 );
		$response->header( 'X-WP-Total', (int) $total_items );
		$response->header( 'X-WP-TotalPages', (int) $max_pages );

		return $response;
	}	

	public function update_blocked_item_approval( WP_REST_Request $request ) {
		$post_id  = absint( $request->get_param( 'post_id' ) );
		$approved = $request->get_param( 'approved' );
		$post     = $post_id ? get_post( $post_id ) : null;

		if ( ! $post || 'publish' !== $post->post_status ) {
			return new WP_Error(
				'gmml_blocked_item_not_found',
				__( 'The requested blocked item was not found.', 'gumamela' ),
				array( 'status' => 404 )
			);
		}

		$post_type = get_post_type_object( $post->post_type );
		if ( ! $post_type || ! $post_type->public || ! current_user_can( 'edit_post', $post_id ) ) {
			return new WP_Error(
				'gmml_blocked_item_forbidden',
				__( 'You are not allowed to update this blocked item.', 'gumamela' ),
				array( 'status' => 403 )
			);
		}

		if ( ! is_bool( $approved ) ) {
			return new WP_Error(
				'gmml_invalid_blocked_approval',
				__( 'Provide a valid approval value.', 'gumamela' ),
				array( 'status' => 400 )
			);
		}

		$meta_value = $approved ? '1' : '0';
		$updated    = update_post_meta( $post_id, 'gmml_approved', $meta_value );
		if ( false === $updated && $meta_value !== (string) get_post_meta( $post_id, 'gmml_approved', true ) ) {
			return new WP_Error(
				'gmml_blocked_approval_save_failed',
				__( 'The blocked item approval could not be saved.', 'gumamela' ),
				array( 'status' => 500 )
			);
		}

		return rest_ensure_response(
			array(
				'id'            => $post_id,
				'gmml_approved' => $approved,
			)
		);
	}

	public function registerRoutes() {
		register_rest_route(
			GMMLApp::REST_NAMESPACE,
			'/status',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_status' ),
	        	'permission_callback' => function() {
	            	return current_user_can( 'manage_options' );
	        	},
			)
		);

		register_rest_route(
			GMMLApp::REST_NAMESPACE,
			'/seo-summary',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( 'GMML_Admin_Menu', 'get_post_type_seo_summary_data' ),
				'permission_callback' => array( $this, 'canReadOptions' ),
			)
		);

	    register_rest_route(
	    	GMMLApp::REST_NAMESPACE, 
	    	'/get-wp-options', 
	    	array(
	        	'methods'             => 'GET',
	        	'callback'            => array( $this, 'get_basic_options'),
	        	'permission_callback' => array( $this, 'canReadOptions' ),
	    ));

		register_rest_route(
			GMMLApp::REST_NAMESPACE,
			'/check-update', array(
			'methods'             => 'GET',
			'callback'            => array( $this, 'get_last_updated' ),
			'permission_callback' => '__return_true',
		));

		register_rest_route(
			GMMLApp::REST_NAMESPACE,
			'/blocked',
			array(
				'methods'             => WP_REST_Server::READABLE, // 'GET'
				'callback'            => array( $this, 'get_blocked_items' ),
	        	'permission_callback' => function() {
	            	return current_user_can( 'manage_options' );
	        	},
				'args'                => array(
					'page'     => array(
						'description'       => 'Current page of the collection.',
						'type'              => 'integer',
						'default'           => 1,
						'minimum'           => 1,
						'sanitize_callback' => 'absint',
						'validate_callback' => 'rest_validate_request_arg',
					),
					'per_page' => array(
						'description'       => 'Maximum number of items to be returned in result set.',
						'type'              => 'integer',
						'default'           => 10,
						'minimum'           => 1,
						'maximum'           => 100,
						'sanitize_callback' => 'absint',
						'validate_callback' => 'rest_validate_request_arg',
					),				
				),
			)
		);

		register_rest_route(
			GMMLApp::REST_NAMESPACE,
			'/blocked/(?P<post_id>\d+)/approval',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'update_blocked_item_approval' ),
				'permission_callback' => array( $this, 'canReadOptions' ),
				'args'                => array(
					'approved' => array(
						'required' => true,
						'type'     => 'boolean',
					),
				),
			)
		);
	} 

	public function canReadOptions() {
		if ( ! is_user_logged_in() ) {
			return new WP_Error(
				'gmml_auth_required',
				__( 'A valid Application Password is required.', 'gumamela' ),
				array( 'status' => 401 )
			);
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			return new WP_Error(
				'gmml_insufficient_permissions',
				__( 'The authenticated user needs the manage_options capability to read website settings.', 'gumamela' ),
				array( 'status' => 403 )
			);
		}

		return true;
	}
    
	public function get_basic_options($request) {
	    // get_option('blog_public') returns:
	    // '0' if "Discourage search engines" IS CHECKED
	    // '1' if "Discourage search engines" IS UNCHECKED
	    $blog_public = get_option( 'blog_public' );
	    
	    // Convert to a clear boolean for your remote script
	    $is_discouraged = ( '0' === $blog_public ) ? true : false;
		$gmml_refresh_status = get_option('gmml_refresh_status', 'not-started');

        $active_seo_plugins = GMML_Helpers::__getActiveSeoPlugin();
        $supported_seo_plugins = GMML_Helpers::__getSupportedSeoPlugins();
        $total_active_plugins = count($active_seo_plugins);
		$custom_post_types = array();
		foreach ( GMML_Helpers::__get_all_post_public_post_types() as $post_type ) {
			$post_type_object = get_post_type_object( $post_type );
			if ( ! $post_type_object || empty( $post_type_object->show_in_rest ) ) {
				continue;
			}

			$custom_post_types[] = array(
				'slug'      => sanitize_key( $post_type ),
				'label'     => isset( $post_type_object->labels->name )
					? sanitize_text_field( $post_type_object->labels->name )
					: sanitize_text_field( $post_type ),
				'rest_base' => ! empty( $post_type_object->rest_base )
					? sanitize_key( $post_type_object->rest_base )
					: sanitize_key( $post_type ),
			);
		}

        $supported_plugin_passed = true;
        $only_one_seo_plugin_active = true;
		$error = [];

        if (!array_intersect($supported_seo_plugins, $active_seo_plugins)) {
            $supported_plugin_passed = false;
			$errors []= 'No supported SEO plugin is installed.';
        }
        
        if ($total_active_plugins === 0) {
            $supported_plugin_passed = false;
			$errors []= 'No supported SEO plugin is installed.';
        }

        if ($total_active_plugins > 1) {  
            $only_one_seo_plugin_active = false;
			$errors []= 'Conflict. Multiple SEO plugins are active. Only select one from our supported SEOplugins.';
        }
		
	    return rest_ensure_response( array(
	        'discourage_search_engines' => $is_discouraged,
			'errors' => is_array($errors) ? array_unique($errors) : false,
			'resfresh_status' => $gmml_refresh_status,
			'gumamela_ver' => '1.0.0',
			'custom_post_types' => $custom_post_types,
	    ) );
	}

	public function get_last_updated() {
		$last_updated = get_option( 'gumamela_last_updated', 0 );
		$last_action = get_option( 'gumamela_last_action', 0 );

		return rest_ensure_response( array(
			'last_updated' => (int) $last_updated,
			'last_action' => $last_action,
		));
	}   
	
    public static function __getFinalRankMathMeta( $post_id ) {
        $post = get_post( $post_id );
        if ( ! $post ) {
            return [
                'raw_title'   => '',
                'raw_desc'    => '',
                'title'       => '',
                'description' => '',
            ];
        }

        // 1. Safeguard: Check if Rank Math is active
        if ( ! class_exists( 'RankMath' ) ) {
            return [
                'title'       => get_the_title( $post ),
                'description' => ''
            ];
        }

        // AJAX requests do not run the hooks Rank Math uses to register variables.
        rank_math()->variables->setup();

        // 2. Pull the post metadata, using Rank Math's templates when no custom value exists.
        $raw_title = RankMath\Post::get_meta( 'title', $post_id );
        $raw_desc  = RankMath\Post::get_meta( 'description', $post_id );

        if ( '' === $raw_title ) {
            $raw_title = RankMath\Helper::get_settings(
                "titles.pt_{$post->post_type}_title",
                '%title% %sep% %sitename%'
            );
        }
        if ( '' === $raw_desc ) {
            $raw_desc = RankMath\Helper::get_settings(
                "titles.pt_{$post->post_type}_description",
                '%excerpt%'
            );
        }

        // Explicit post context works in AJAX, where the frontend query isn't set up.
        $final_title = RankMath\Helper::replace_vars( $raw_title, $post );
        $final_desc  = RankMath\Helper::replace_vars( $raw_desc, $post );

        return [
            'raw_title'  => $raw_title,
            'raw_desc'   => $raw_desc,
            'title'       => trim( $final_title ),
            'description' => trim( $final_desc )
        ];
    }		
}