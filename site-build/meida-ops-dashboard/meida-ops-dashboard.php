<?php
/**
 * Plugin Name: Meida Ops Dashboard
 * Description: WordPress admin board for product checks, inquiry analysis, and page visits.
 * Version: 1.0.0
 * Author: Meida
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MEIDA_OPS_VERSION', '1.0.0' );

function meida_ops_local_stamp() {
	return (int) current_time( 'timestamp' );
}

function meida_ops_mysql_after( $days ) {
	$days  = max( 1, (int) $days );
	$stamp = meida_ops_local_stamp() - ( $days - 1 ) * DAY_IN_SECONDS;
	return wp_date( 'Y-m-d 00:00:00', $stamp );
}

function meida_ops_week_start() {
	$stamp   = meida_ops_local_stamp();
	$weekday = (int) wp_date( 'N', $stamp );
	return wp_date( 'Y-m-d 00:00:00', $stamp - ( $weekday - 1 ) * DAY_IN_SECONDS );
}

function meida_ops_inquiry_rows( $after ) {
	$ids = get_posts(
		array(
			'post_type'      => 'meida_inquiry',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'orderby'        => 'date',
			'order'          => 'DESC',
			'date_query'     => array(
				array(
					'after'     => $after,
					'inclusive' => true,
					'column'    => 'post_date',
				),
			),
		)
	);
	$rows = array();
	foreach ( $ids as $id ) {
		$page = (string) get_post_meta( $id, '_meida_inquiry_page', true );
		$path = $page ? (string) wp_parse_url( $page, PHP_URL_PATH ) : '';
		$rows[] = array(
			'id'      => (int) $id,
			'date'    => get_the_date( 'Y-m-d H:i:s', $id ),
			'company' => (string) get_post_meta( $id, '_meida_inquiry_company', true ),
			'email'   => strtolower( (string) get_post_meta( $id, '_meida_inquiry_email', true ) ),
			'country' => (string) get_post_meta( $id, '_meida_inquiry_country', true ),
			'part'    => (string) get_post_meta( $id, '_meida_inquiry_part', true ),
			'page'    => $path ? $path : ( $page ? $page : '未记录' ),
			'mail'    => '1' === (string) get_post_meta( $id, '_meida_inquiry_mail_sent', true ),
			'edit'    => (string) get_edit_post_link( $id, 'raw' ),
		);
	}
	return $rows;
}

function meida_ops_count_group( $rows, $key ) {
	$counts = array();
	foreach ( $rows as $row ) {
		$label = trim( (string) $row[ $key ] );
		if ( '' === $label ) {
			$label = '未填';
		}
		if ( ! isset( $counts[ $label ] ) ) {
			$counts[ $label ] = 0;
		}
		$counts[ $label ]++;
	}
	arsort( $counts );
	return $counts;
}

function meida_ops_product_errors( $post_id ) {
	$errors = array();
	if ( '' === trim( (string) get_post_meta( $post_id, 'mc_model', true ) ) ) {
		$errors[] = '产品型号';
	}
	if ( '' === trim( (string) get_post_meta( $post_id, 'mc_summary', true ) ) ) {
		$errors[] = '简短介绍';
	}
	$terms = wp_get_post_terms( $post_id, 'mc_product_category' );
	if ( is_wp_error( $terms ) || ! $terms ) {
		$errors[] = '产品分类';
	}
	$gallery     = get_post_meta( $post_id, 'mc_gallery', true );
	$has_gallery = is_array( $gallery ) && $gallery;
	if ( ! has_post_thumbnail( $post_id ) && ! $has_gallery ) {
		$errors[] = '主图或图库';
	}
	return $errors;
}

function meida_ops_product_gaps() {
	$posts = get_posts(
		array(
			'post_type'      => 'meida_product',
			'post_status'    => array( 'publish', 'draft' ),
			'posts_per_page' => -1,
			'orderby'        => 'modified',
			'order'          => 'DESC',
		)
	);
	$drafts          = array();
	$published_gaps  = array();
	$category_counts = array();
	foreach ( $posts as $post ) {
		$errors = meida_ops_product_errors( $post->ID );
		$item   = array(
			'id'     => (int) $post->ID,
			'title'  => get_the_title( $post ),
			'errors' => $errors,
			'edit'   => (string) get_edit_post_link( $post->ID, 'raw' ),
		);
		if ( 'draft' === $post->post_status ) {
			$drafts[] = $item;
		} elseif ( $errors ) {
			$published_gaps[] = $item;
		}
		if ( 'publish' === $post->post_status ) {
			$categories = wp_get_post_terms( $post->ID, 'mc_product_category' );
			if ( ! is_wp_error( $categories ) ) {
				foreach ( $categories as $term ) {
					$category_counts[ $term->term_id ] = isset( $category_counts[ $term->term_id ] ) ? $category_counts[ $term->term_id ] + 1 : 1;
				}
			}
		}
	}
	return array(
		'drafts'          => $drafts,
		'published_gaps'  => $published_gaps,
		'category_counts' => $category_counts,
		'published_total' => (int) wp_count_posts( 'meida_product' )->publish,
		'draft_total'     => (int) wp_count_posts( 'meida_product' )->draft,
	);
}

function meida_ops_space_counts() {
	$posts  = get_posts(
		array(
			'post_type'      => 'meida_case',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'fields'         => 'ids',
		)
	);
	$counts = array();
	foreach ( $posts as $id ) {
		$terms = wp_get_post_terms( $id, 'mc_project_space' );
		if ( is_wp_error( $terms ) ) {
			continue;
		}
		foreach ( $terms as $term ) {
			$counts[ $term->term_id ] = isset( $counts[ $term->term_id ] ) ? $counts[ $term->term_id ] + 1 : 1;
		}
	}
	return $counts;
}

function meida_ops_empty_terms( $taxonomy, $counts ) {
	$terms = get_terms(
		array(
			'taxonomy'   => $taxonomy,
			'hide_empty' => false,
		)
	);
	if ( is_wp_error( $terms ) ) {
		return array();
	}
	$empty = array();
	foreach ( $terms as $term ) {
		if ( empty( $counts[ $term->term_id ] ) ) {
			$empty[] = $term->name;
		}
	}
	return $empty;
}

function meida_ops_named_counts( $taxonomy, $counts ) {
	$terms = get_terms(
		array(
			'taxonomy'   => $taxonomy,
			'hide_empty' => false,
		)
	);
	if ( is_wp_error( $terms ) ) {
		return array();
	}
	$named = array();
	foreach ( $terms as $term ) {
		$named[ $term->name ] = isset( $counts[ $term->term_id ] ) ? (int) $counts[ $term->term_id ] : 0;
	}
	arsort( $named );
	return $named;
}

function meida_ops_duplicates( $rows ) {
	$groups = array();
	foreach ( $rows as $row ) {
		if ( '' === $row['email'] || '' === trim( $row['part'] ) ) {
			continue;
		}
		$key             = $row['email'] . '|' . strtolower( trim( $row['part'] ) );
		$groups[ $key ][] = $row;
	}
	$duplicates = array();
	foreach ( $groups as $group ) {
		if ( count( $group ) > 1 ) {
			$duplicates[] = $group;
		}
	}
	return $duplicates;
}

function meida_ops_unsent_inquiries() {
	$ids = get_posts(
		array(
			'post_type'      => 'meida_inquiry',
			'post_status'    => 'publish',
			'posts_per_page' => 30,
			'orderby'        => 'date',
			'order'          => 'DESC',
			'meta_query'     => array(
				'relation' => 'OR',
				array(
					'key'     => '_meida_inquiry_mail_sent',
					'compare' => 'NOT EXISTS',
				),
				array(
					'key'     => '_meida_inquiry_mail_sent',
					'value'   => '1',
					'compare' => '!=',
				),
			),
		)
	);
	$rows = array();
	foreach ( $ids as $post ) {
		$rows[] = array(
			'id'      => (int) $post->ID,
			'date'    => get_the_date( 'Y-m-d H:i:s', $post ),
			'company' => (string) get_post_meta( $post->ID, '_meida_inquiry_company', true ),
			'part'    => (string) get_post_meta( $post->ID, '_meida_inquiry_part', true ),
			'edit'    => (string) get_edit_post_link( $post->ID, 'raw' ),
		);
	}
	return $rows;
}

function meida_ops_collect( $range_days ) {
	$range_days  = in_array( (int) $range_days, array( 1, 7, 30 ), true ) ? (int) $range_days : 30;
	$month       = meida_ops_inquiry_rows( meida_ops_mysql_after( 30 ) );
	$today_start = wp_date( 'Y-m-d 00:00:00', meida_ops_local_stamp() );
	$week_start  = meida_ops_week_start();
	$day_start   = meida_ops_mysql_after( $range_days );
	$range_rows  = array();
	$today_rows  = array();
	$week_rows   = array();
	$seven_rows  = array();
	foreach ( $month as $row ) {
		if ( $row['date'] >= $today_start ) {
			$today_rows[] = $row;
		}
		if ( $row['date'] >= meida_ops_mysql_after( 7 ) ) {
			$seven_rows[] = $row;
		}
		if ( $row['date'] >= $week_start ) {
			$week_rows[] = $row;
		}
		if ( $row['date'] >= $day_start ) {
			$range_rows[] = $row;
		}
	}
	$recent   = meida_ops_inquiry_rows( wp_date( 'Y-m-d H:i:s', meida_ops_local_stamp() - DAY_IN_SECONDS ) );
	$products = meida_ops_product_gaps();
	$spaces   = meida_ops_space_counts();
	$week_products = get_posts(
		array(
			'post_type'      => 'meida_product',
			'post_status'    => 'publish',
			'posts_per_page' => 20,
			'orderby'        => 'date',
			'order'          => 'DESC',
			'date_query'     => array(
				array(
					'after'     => $week_start,
					'inclusive' => true,
					'column'    => 'post_date',
				),
			),
		)
	);
	$week_cases = get_posts(
		array(
			'post_type'      => 'meida_case',
			'post_status'    => 'publish',
			'posts_per_page' => 12,
			'orderby'        => 'date',
			'order'          => 'DESC',
			'date_query'     => array(
				array(
					'after'     => $week_start,
					'inclusive' => true,
					'column'    => 'post_date',
				),
			),
		)
	);
	return array(
		'range'            => $range_days,
		'today'            => $today_rows,
		'seven'            => $seven_rows,
		'month'            => $month,
		'range_rows'       => $range_rows,
		'week_inquiries'   => $week_rows,
		'duplicates'       => meida_ops_duplicates( $recent ),
		'unsent'           => meida_ops_unsent_inquiries(),
		'products'         => $products,
		'empty_categories' => meida_ops_empty_terms( 'mc_product_category', $products['category_counts'] ),
		'empty_spaces'     => meida_ops_empty_terms( 'mc_project_space', $spaces ),
		'category_named'   => meida_ops_named_counts( 'mc_product_category', $products['category_counts'] ),
		'space_named'      => meida_ops_named_counts( 'mc_project_space', $spaces ),
		'week_products'    => $week_products,
		'week_cases'       => $week_cases,
		'case_total'       => (int) wp_count_posts( 'meida_case' )->publish,
	);
}

function meida_ops_install_tables() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$charset = $wpdb->get_charset_collate();
	$views   = $wpdb->prefix . 'meida_visits';
	$people  = $wpdb->prefix . 'meida_visit_people';
	$sql     = "CREATE TABLE $views (
		visit_date date NOT NULL,
		path varchar(191) NOT NULL,
		views bigint(20) unsigned NOT NULL DEFAULT 0,
		PRIMARY KEY  (visit_date, path)
	) $charset;
	CREATE TABLE $people (
		visit_date date NOT NULL,
		visitor_hash char(64) NOT NULL,
		PRIMARY KEY  (visit_date, visitor_hash)
	) $charset;";
	dbDelta( $sql );
	update_option( 'meida_ops_db', '1', false );
}
register_activation_hook( __FILE__, 'meida_ops_install_tables' );

function meida_ops_maybe_install() {
	if ( '1' === get_option( 'meida_ops_db' ) ) {
		return;
	}
	meida_ops_install_tables();
}
add_action( 'plugins_loaded', 'meida_ops_maybe_install' );

function meida_ops_visit_tables_ready() {
	static $ready = null;
	if ( null !== $ready ) {
		return $ready;
	}
	global $wpdb;
	meida_ops_maybe_install();
	$views = $wpdb->prefix . 'meida_visits';
	$ready = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $views ) ) === $views;
	return $ready;
}

function meida_ops_visit_path( $path ) {
	$path   = (string) $path;
	$parsed = wp_parse_url( $path, PHP_URL_PATH );
	if ( is_string( $parsed ) && $parsed !== '' ) {
		$path = $parsed;
	}
	$path = rawurldecode( $path );
	if ( $path === '' || '/' !== substr( $path, 0, 1 ) || false !== strpos( $path, '..' ) ) {
		return '';
	}
	if ( preg_match( '#^/(wp-admin|wp-login\.php|wp-json|wp-content|wp-includes)(/|$)#i', $path ) ) {
		return '';
	}
	if ( '/' !== $path ) {
		$path = untrailingslashit( $path );
	}
	if ( strlen( $path ) > 191 ) {
		$path = substr( $path, 0, 191 );
	}
	return $path;
}

function meida_ops_is_bot_request() {
	$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? strtolower( (string) $_SERVER['HTTP_USER_AGENT'] ) : '';
	if ( $ua === '' ) {
		return true;
	}
	if ( preg_match( '/bot|spider|crawler|slurp|preview|headless|lighthouse|wget|curl|python-requests|go-http|semrush|ahrefs|petalbot|bytespider|scrapy/i', $ua ) ) {
		return true;
	}
	$purpose = '';
	if ( isset( $_SERVER['HTTP_SEC_PURPOSE'] ) ) {
		$purpose = (string) $_SERVER['HTTP_SEC_PURPOSE'];
	} elseif ( isset( $_SERVER['HTTP_PURPOSE'] ) ) {
		$purpose = (string) $_SERVER['HTTP_PURPOSE'];
	}
	return false !== stripos( $purpose, 'prefetch' ) || false !== stripos( $purpose, 'preview' );
}

function meida_ops_record_visit( $path, $vid ) {
	global $wpdb;
	$path = meida_ops_visit_path( $path );
	$vid  = strtolower( (string) $vid );
	if ( $path === '' || ! preg_match( '/^[a-f0-9]{32}$/', $vid ) || ! meida_ops_visit_tables_ready() ) {
		return false;
	}
	$hash  = hash_hmac( 'sha256', $vid, wp_salt( 'auth' ) );
	$burst = 'mdv_' . substr( $hash, 0, 20 ) . '_' . md5( $path );
	if ( get_transient( $burst ) ) {
		return false;
	}
	set_transient( $burst, 1, 30 );

	$ip     = isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : '0';
	$ip_key = 'mdip_' . md5( $ip . wp_salt( 'auth' ) );
	$hits   = (int) get_transient( $ip_key );
	if ( $hits > 120 ) {
		return false;
	}
	set_transient( $ip_key, $hits + 1, 10 * MINUTE_IN_SECONDS );

	$date   = current_time( 'Y-m-d' );
	$views  = $wpdb->prefix . 'meida_visits';
	$people = $wpdb->prefix . 'meida_visit_people';
	$saved  = $wpdb->query(
		$wpdb->prepare(
			"INSERT INTO $views (visit_date, path, views) VALUES (%s, %s, 1) ON DUPLICATE KEY UPDATE views = views + 1",
			$date,
			$path
		)
	);
	$wpdb->query(
		$wpdb->prepare(
			"INSERT IGNORE INTO $people (visit_date, visitor_hash) VALUES (%s, %s)",
			$date,
			$hash
		)
	);
	if ( ! get_transient( 'meida_ops_visit_prune' ) ) {
		$cut = wp_date( 'Y-m-d', meida_ops_local_stamp() - 180 * DAY_IN_SECONDS );
		$wpdb->query( $wpdb->prepare( "DELETE FROM $views WHERE visit_date < %s", $cut ) );
		$wpdb->query( $wpdb->prepare( "DELETE FROM $people WHERE visit_date < %s", $cut ) );
		set_transient( 'meida_ops_visit_prune', 1, DAY_IN_SECONDS );
	}
	return false !== $saved;
}

function meida_ops_receive_visit( $request ) {
	if ( meida_ops_is_bot_request() || ( is_user_logged_in() && current_user_can( 'edit_posts' ) ) ) {
		return new WP_REST_Response( array( 'ok' => true ), 200 );
	}
	$params = $request->get_json_params();
	if ( ! is_array( $params ) || ! $params ) {
		$params = json_decode( (string) $request->get_body(), true );
	}
	if ( ! is_array( $params ) ) {
		$params = array();
	}
	$path = isset( $params['path'] ) ? $params['path'] : '';
	$vid  = isset( $params['vid'] ) ? $params['vid'] : '';
	meida_ops_record_visit( $path, $vid );
	return new WP_REST_Response( array( 'ok' => true ), 200 );
}

function meida_ops_register_visit_route() {
	register_rest_route(
		'meida/v1',
		'/visits',
		array(
			'methods'             => WP_REST_Server::CREATABLE,
			'callback'            => 'meida_ops_receive_visit',
			'permission_callback' => '__return_true',
		)
	);
}
add_action( 'rest_api_init', 'meida_ops_register_visit_route' );

function meida_ops_enqueue_visits() {
	if ( is_admin() ) {
		return;
	}
	wp_enqueue_script(
		'meida-ops-visits',
		plugins_url( 'assets/visits.js', __FILE__ ),
		array(),
		MEIDA_OPS_VERSION,
		true
	);
	wp_localize_script(
		'meida-ops-visits',
		'meidaOps',
		array(
			'endpoint' => esc_url_raw( rest_url( 'meida/v1/visits' ) ),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'meida_ops_enqueue_visits' );

function meida_ops_visit_totals( $days ) {
	global $wpdb;
	$empty = array(
		'views'    => 0,
		'visitors' => 0,
	);
	if ( ! meida_ops_visit_tables_ready() ) {
		return $empty;
	}
	$days   = max( 1, (int) $days );
	$since  = wp_date( 'Y-m-d', meida_ops_local_stamp() - ( $days - 1 ) * DAY_IN_SECONDS );
	$views  = $wpdb->prefix . 'meida_visits';
	$people = $wpdb->prefix . 'meida_visit_people';
	return array(
		'views'    => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(views),0) FROM $views WHERE visit_date >= %s", $since ) ),
		'visitors' => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(DISTINCT visitor_hash) FROM $people WHERE visit_date >= %s", $since ) ),
	);
}

function meida_ops_visit_pages( $days ) {
	global $wpdb;
	if ( ! meida_ops_visit_tables_ready() ) {
		return array();
	}
	$days  = max( 1, (int) $days );
	$since = wp_date( 'Y-m-d', meida_ops_local_stamp() - ( $days - 1 ) * DAY_IN_SECONDS );
	$views = $wpdb->prefix . 'meida_visits';
	$rows  = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT path, SUM(views) AS views FROM $views WHERE visit_date >= %s GROUP BY path ORDER BY views DESC LIMIT 12",
			$since
		),
		ARRAY_A
	);
	$counts = array();
	foreach ( (array) $rows as $row ) {
		$label = meida_ops_path_label( $row['path'] );
		$counts[ $label ] = isset( $counts[ $label ] ) ? $counts[ $label ] + (int) $row['views'] : (int) $row['views'];
	}
	arsort( $counts );
	return $counts;
}

function meida_ops_bare_path( $path ) {
	$prefixes = array( 'zh', 'zh-hant', 'es', 'fr', 'de', 'ru', 'pt', 'ja', 'ko', 'vi', 'th', 'ar', 'id', 'tr' );
	$trim     = trim( (string) $path, '/' );
	if ( '' === $trim ) {
		return '/';
	}
	$parts = explode( '/', $trim );
	if ( in_array( strtolower( $parts[0] ), $prefixes, true ) ) {
		array_shift( $parts );
	}
	if ( ! $parts ) {
		return '/';
	}
	return '/' . implode( '/', $parts );
}

function meida_ops_path_label( $path ) {
	$bare  = meida_ops_bare_path( $path );
	$known = array(
		'/'            => '首页',
		'/products'    => '产品中心',
		'/projects'    => '项目案例',
		'/about-meida' => '关于美达',
		'/contact-us'  => '联系我们',
	);
	if ( isset( $known[ $bare ] ) ) {
		return $known[ $bare ];
	}
	if ( 0 === strpos( $bare, '/products/' ) ) {
		$slug = trim( substr( $bare, strlen( '/products/' ) ), '/' );
		$post = $slug ? get_page_by_path( $slug, OBJECT, 'meida_product' ) : null;
		if ( $post instanceof WP_Post ) {
			$title = get_the_title( $post );
			if ( $title ) {
				return $title;
			}
		}
	}
	if ( 0 === strpos( $bare, '/projects/' ) ) {
		$slug = trim( substr( $bare, strlen( '/projects/' ) ), '/' );
		$post = $slug ? get_page_by_path( $slug, OBJECT, 'meida_case' ) : null;
		if ( $post instanceof WP_Post ) {
			$title = get_the_title( $post );
			if ( $title ) {
				return $title;
			}
		}
	}
	$name = trim( (string) $bare, '/' );
	return $name ? $name : '首页';
}

function meida_ops_register_menu() {
	add_menu_page(
		'数据看板',
		'数据看板',
		'edit_posts',
		'meida-ops',
		'meida_ops_render_page',
		'dashicons-chart-bar',
		20
	);
}
add_action( 'admin_menu', 'meida_ops_register_menu' );

function meida_ops_dashboard_widget() {
	wp_add_dashboard_widget( 'meida_ops_snapshot', '数据看板', 'meida_ops_render_widget' );
}
add_action( 'wp_dashboard_setup', 'meida_ops_dashboard_widget' );

function meida_ops_render_widget() {
	$data   = meida_ops_collect( 7 );
	$gaps   = count( $data['products']['drafts'] ) + count( $data['products']['published_gaps'] );
	$visits = meida_ops_visit_totals( 7 );
	echo '<p>近 7 天访客 <strong>' . esc_html( (string) $visits['visitors'] ) . '</strong>，浏览 <strong>' . esc_html( (string) $visits['views'] ) . '</strong>。询盘 <strong>' . esc_html( (string) count( $data['seven'] ) ) . '</strong> 条，待处理产品 <strong>' . esc_html( (string) $gaps ) . '</strong> 个，未发邮件 <strong>' . esc_html( (string) count( $data['unsent'] ) ) . '</strong> 条。</p>';
	echo '<p><a class="button button-primary" href="' . esc_url( admin_url( 'admin.php?page=meida-ops' ) ) . '">打开数据看板</a></p>';
}

function meida_ops_print_css() {
	static $done = false;
	if ( $done ) {
		return;
	}
	$done = true;
	echo '<style>
		.meida-ops{max-width:1080px;color:#1d2327}
		.meida-ops-head{display:flex;justify-content:space-between;align-items:center;gap:16px;margin:2px 0 16px}
		.meida-ops h1{margin:0;padding:0;font-size:22px;font-weight:650;letter-spacing:-.02em;line-height:1.2}
		.meida-ops-actions{display:flex;gap:8px;flex-wrap:wrap}
		.meida-ops-actions a{display:inline-flex;align-items:center;height:32px;padding:0 12px;border:1px solid #dcdcde;border-radius:999px;background:#fff;color:#1d2327;font-size:13px;line-height:1;text-decoration:none}
		.meida-ops-actions a:hover{border-color:#1d2327;color:#1d2327}
		.meida-ops-kicker{margin:18px 0 8px;color:#646970;font-size:12px;font-weight:600;letter-spacing:.08em}
		.meida-ops-summary{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px}
		.meida-ops-metric{min-height:112px;padding:16px 18px;border:1px solid #e6e6e6;border-radius:16px;background:#fff;box-shadow:0 1px 2px rgba(0,0,0,.04)}
		.meida-ops-metric span{display:block;color:#646970;font-size:13px}
		.meida-ops-metric strong{display:block;margin-top:8px;font-size:42px;font-weight:650;line-height:1}
		.meida-ops-metric.is-main{border-color:#1d2327;background:#1d2327}
		.meida-ops-metric.is-main span{color:rgba(255,255,255,.7)}
		.meida-ops-metric.is-main strong{color:#fff}
		.meida-ops-strip{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:8px;margin-top:10px}
		.meida-ops-strip div{padding:10px 12px;border-radius:12px;background:#fff;border:1px solid #eee}
		.meida-ops-strip b{display:block;font-size:18px;line-height:1.1}
		.meida-ops-strip span{display:block;margin-top:4px;color:#646970;font-size:12px}
		.meida-ops-panel{margin:0 0 12px;padding:16px 18px 8px;border:1px solid #e6e6e6;border-radius:16px;background:#fff;box-shadow:0 1px 2px rgba(0,0,0,.04)}
		.meida-ops-panel-head{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:12px}
		.meida-ops-panel h2{margin:0;font-size:15px;font-weight:650}
		.meida-ops-panel h3{margin:16px 0 8px;font-size:13px}
		.meida-ops-range{display:inline-flex;padding:3px;border-radius:999px;background:#f0f0f1}
		.meida-ops-range a{padding:4px 10px;border-radius:999px;color:#50575e;font-size:12px;text-decoration:none}
		.meida-ops-range a.is-current{background:#fff;color:#1d2327;font-weight:650;box-shadow:0 1px 2px rgba(0,0,0,.08)}
		.meida-ops-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px;align-items:start}
		.meida-ops-bar{display:grid;grid-template-columns:minmax(120px,220px) minmax(0,1fr) auto;gap:10px;align-items:center;margin:0 0 10px}
		.meida-ops-bar-label{font-size:13px;line-height:1.35}
		.meida-ops-bar b{grid-column:3;grid-row:1;font-size:13px}
		.meida-ops-bar-track{grid-column:2;grid-row:1;height:8px;overflow:hidden;border-radius:99px;background:#f0f0f1}
		.meida-ops-bar-fill{height:8px;border-radius:99px;background:#1d2327}
		.meida-ops-chips{display:flex;flex-wrap:wrap;gap:8px;margin:0 0 12px}
		.meida-ops-chip{display:inline-flex;align-items:center;gap:8px;height:36px;padding:0 12px;border-radius:999px;background:#edf7ed;color:#1e6b32;font-size:13px;text-decoration:none}
		.meida-ops-chip b{font-size:15px}
		.meida-ops-chip.is-alert{background:#fff4e5;color:#8a4b08}
		.meida-ops-fold{margin:0 0 8px;border:1px solid #eee;border-radius:12px;background:#fff}
		.meida-ops-fold summary{padding:10px 12px;cursor:pointer;font-size:13px}
		.meida-ops-fold .meida-ops-pills{padding:0 12px 10px}
		.meida-ops-pills{display:flex;flex-wrap:wrap;gap:6px}
		.meida-ops-pills span{padding:3px 8px;border-radius:999px;background:#f6f7f7;font-size:12px}
		.meida-ops-note{color:#646970;font-size:13px}
		.meida-ops table.widefat{border:0;box-shadow:none;background:transparent}
		.meida-ops table.widefat th,.meida-ops table.widefat td{padding:9px 8px;border-bottom:1px solid #f0f0f1}
		.meida-ops table.widefat thead th{color:#646970;font-size:12px}
		.meida-ops-links{display:flex;flex-wrap:wrap;gap:8px;margin:0 0 8px}
		.meida-ops-links a{padding:6px 10px;border-radius:999px;background:#f6f7f7;color:#1d2327;font-size:13px;text-decoration:none}
		@media(max-width:960px){
			.meida-ops-summary,.meida-ops-strip,.meida-ops-grid{display:block}
			.meida-ops-metric,.meida-ops-strip div{margin-bottom:8px}
			.meida-ops-bar{grid-template-columns:minmax(0,1fr) auto}
			.meida-ops-bar b{grid-column:2;grid-row:1}
			.meida-ops-bar-track{grid-column:1 / -1;grid-row:2}
		}
	</style>';
}

function meida_ops_admin_css() {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( $screen && 'toplevel_page_meida-ops' === $screen->id ) {
		meida_ops_print_css();
	}
}
add_action( 'admin_head', 'meida_ops_admin_css' );

function meida_ops_render_bars( $counts, $empty ) {
	if ( ! $counts ) {
		echo '<p class="meida-ops-note">' . esc_html( $empty ) . '</p>';
		return;
	}
	$max   = max( 1, max( $counts ) );
	$shown = 0;
	foreach ( $counts as $label => $count ) {
		if ( $shown >= 8 ) {
			break;
		}
		$width = max( 6, (int) round( ( (int) $count / $max ) * 100 ) );
		echo '<div class="meida-ops-bar"><div class="meida-ops-bar-label">' . esc_html( (string) $label ) . '</div><b>' . esc_html( (string) $count ) . '</b><div class="meida-ops-bar-track"><div class="meida-ops-bar-fill" style="width:' . esc_attr( (string) $width ) . '%"></div></div></div>';
		$shown++;
	}
}

function meida_ops_render_pills( $items, $empty ) {
	if ( ! $items ) {
		echo '<p class="meida-ops-note">' . esc_html( $empty ) . '</p>';
		return;
	}
	echo '<div class="meida-ops-pills">';
	foreach ( $items as $item ) {
		echo '<span>' . esc_html( (string) $item ) . '</span>';
	}
	echo '</div>';
}

function meida_ops_render_links( $posts ) {
	if ( ! $posts ) {
		return;
	}
	echo '<div class="meida-ops-links">';
	foreach ( $posts as $post ) {
		echo '<a href="' . esc_url( (string) get_edit_post_link( $post->ID, 'raw' ) ) . '">' . esc_html( get_the_title( $post ) ) . '</a>';
	}
	echo '</div>';
}

function meida_ops_render_page() {
	if ( ! current_user_can( 'edit_posts' ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to access this page.' ) );
	}
	meida_ops_print_css();
	$range  = isset( $_GET['range'] ) ? (int) $_GET['range'] : 7;
	$data   = meida_ops_collect( $range );
	$base   = admin_url( 'admin.php?page=meida-ops' );
	$ranges = array(
		1  => '今天',
		7  => '7 天',
		30 => '30 天',
	);
	$visits_today = meida_ops_visit_totals( 1 );
	$visits_seven = meida_ops_visit_totals( 7 );
	$visits_month = meida_ops_visit_totals( 30 );
	$gap_count    = count( $data['products']['drafts'] ) + count( $data['products']['published_gaps'] );
	$unsent_count = count( $data['unsent'] );
	$dup_count    = count( $data['duplicates'] );
	$pages        = meida_ops_visit_pages( $data['range'] );
	$countries    = meida_ops_count_group( $data['range_rows'], 'country' );
	$parts        = meida_ops_count_group( $data['range_rows'], 'part' );

	echo '<div class="wrap meida-ops">';
	echo '<div class="meida-ops-head"><h1>数据看板</h1><div class="meida-ops-actions">';
	echo '<a href="' . esc_url( admin_url( 'edit.php?post_type=meida_product' ) ) . '">产品中心</a>';
	echo '<a href="' . esc_url( admin_url( 'edit.php?post_type=meida_case' ) ) . '">项目案例</a>';
	echo '<a href="' . esc_url( admin_url( 'edit.php?post_type=meida_inquiry' ) ) . '">网站询盘</a>';
	echo '</div></div>';

	echo '<p class="meida-ops-kicker">今天</p>';
	echo '<div class="meida-ops-summary">';
	echo '<div class="meida-ops-metric is-main"><span>访客</span><strong>' . esc_html( (string) $visits_today['visitors'] ) . '</strong></div>';
	echo '<div class="meida-ops-metric"><span>浏览</span><strong>' . esc_html( (string) $visits_today['views'] ) . '</strong></div>';
	echo '<div class="meida-ops-metric"><span>询盘</span><strong>' . esc_html( (string) count( $data['today'] ) ) . '</strong></div>';
	echo '</div>';
	echo '<div class="meida-ops-strip">';
	$strip = array(
		'7 天访客'  => $visits_seven['visitors'],
		'30 天访客' => $visits_month['visitors'],
		'7 天询盘'  => count( $data['seven'] ),
		'30 天询盘' => count( $data['month'] ),
		'已发布'    => $data['products']['published_total'],
		'待补'      => $gap_count,
	);
	foreach ( $strip as $label => $value ) {
		echo '<div><b>' . esc_html( (string) $value ) . '</b><span>' . esc_html( $label ) . '</span></div>';
	}
	echo '</div>';

	echo '<p class="meida-ops-kicker">页面</p>';
	echo '<div class="meida-ops-panel" id="ops-pages"><div class="meida-ops-panel-head"><h2>浏览来自哪里</h2><div class="meida-ops-range">';
	foreach ( $ranges as $days => $label ) {
		$url = add_query_arg( 'range', (string) $days, $base ) . '#ops-pages';
		echo '<a class="' . ( $data['range'] === $days ? 'is-current' : '' ) . '" href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>';
	}
	echo '</div></div>';
	meida_ops_render_bars( $pages, '还没有访问。' );
	if ( $countries || $parts ) {
		echo '<div class="meida-ops-grid">';
		if ( $countries ) {
			echo '<div><h3>国家</h3>';
			meida_ops_render_bars( $countries, '' );
			echo '</div>';
		}
		if ( $parts ) {
			echo '<div><h3>产品或项目</h3>';
			meida_ops_render_bars( $parts, '' );
			echo '</div>';
		}
		echo '</div>';
	}
	echo '</div>';

	echo '<p class="meida-ops-kicker">需要处理</p>';
	echo '<div class="meida-ops-chips">';
	$chips = array(
		array( '缺项', $gap_count, '#ops-gaps' ),
		array( '未发邮件', $unsent_count, '#ops-mail' ),
		array( '重复询盘', $dup_count, '#ops-dups' ),
	);
	foreach ( $chips as $chip ) {
		$class = $chip[1] > 0 ? 'meida-ops-chip is-alert' : 'meida-ops-chip';
		$inner = esc_html( $chip[0] ) . ' <b>' . esc_html( (string) $chip[1] ) . '</b>';
		if ( $chip[1] > 0 ) {
			echo '<a class="' . esc_attr( $class ) . '" href="' . esc_url( $chip[2] ) . '">' . $inner . '</a>';
		} else {
			echo '<span class="' . esc_attr( $class ) . '">' . $inner . '</span>';
		}
	}
	echo '</div>';

	if ( $gap_count || $unsent_count || $dup_count || $data['week_inquiries'] ) {
		if ( $data['products']['drafts'] || $data['products']['published_gaps'] ) {
			echo '<div class="meida-ops-panel" id="ops-gaps"><h2>缺项产品</h2>';
			echo '<table class="widefat"><thead><tr><th>产品</th><th>缺什么</th></tr></thead><tbody>';
			foreach ( array_slice( array_merge( $data['products']['drafts'], $data['products']['published_gaps'] ), 0, 20 ) as $item ) {
				$missing = $item['errors'] ? implode( '、', $item['errors'] ) : '可以发布';
				echo '<tr><td><a href="' . esc_url( $item['edit'] ) . '">' . esc_html( $item['title'] ? $item['title'] : '未命名产品' ) . '</a></td><td>' . esc_html( $missing ) . '</td></tr>';
			}
			echo '</tbody></table></div>';
		}
		if ( $data['unsent'] ) {
			echo '<div class="meida-ops-panel" id="ops-mail"><h2>未发邮件</h2><table class="widefat"><thead><tr><th>时间</th><th>公司</th><th>产品或项目</th></tr></thead><tbody>';
			foreach ( $data['unsent'] as $row ) {
				echo '<tr><td>' . esc_html( $row['date'] ) . '</td><td><a href="' . esc_url( $row['edit'] ) . '">' . esc_html( $row['company'] ? $row['company'] : '未填公司' ) . '</a></td><td>' . esc_html( $row['part'] ) . '</td></tr>';
			}
			echo '</tbody></table></div>';
		}
		if ( $data['duplicates'] ) {
			echo '<div class="meida-ops-panel" id="ops-dups"><h2>重复询盘</h2><ul>';
			foreach ( $data['duplicates'] as $group ) {
				echo '<li>' . esc_html( $group[0]['part'] ) . '</li>';
			}
			echo '</ul></div>';
		}
		if ( $data['week_inquiries'] ) {
			echo '<div class="meida-ops-panel" id="ops-week"><h2>本周询盘</h2><table class="widefat"><thead><tr><th>时间</th><th>公司</th><th>国家</th><th>产品或项目</th></tr></thead><tbody>';
			foreach ( array_slice( $data['week_inquiries'], 0, 12 ) as $row ) {
				echo '<tr><td>' . esc_html( $row['date'] ) . '</td><td><a href="' . esc_url( $row['edit'] ) . '">' . esc_html( $row['company'] ? $row['company'] : '未填公司' ) . '</a></td><td>' . esc_html( $row['country'] ? $row['country'] : '未填' ) . '</td><td>' . esc_html( $row['part'] ) . '</td></tr>';
			}
			echo '</tbody></table></div>';
		}
	}

	if ( $data['empty_categories'] ) {
		echo '<details class="meida-ops-fold"><summary>' . esc_html( (string) count( $data['empty_categories'] ) ) . ' 个分类还没有产品</summary>';
		meida_ops_render_pills( $data['empty_categories'], '' );
		echo '</details>';
	}
	if ( $data['empty_spaces'] ) {
		echo '<details class="meida-ops-fold"><summary>' . esc_html( (string) count( $data['empty_spaces'] ) ) . ' 个项目空间还没有案例</summary>';
		meida_ops_render_pills( $data['empty_spaces'], '' );
		echo '</details>';
	}

	echo '<p class="meida-ops-kicker">产品</p>';
	echo '<div class="meida-ops-grid">';
	echo '<div class="meida-ops-panel"><h2>分类</h2>';
	meida_ops_render_bars( array_filter( $data['category_named'] ), '还没有已发布产品。' );
	echo '</div><div class="meida-ops-panel"><h2>项目空间</h2>';
	meida_ops_render_bars( array_filter( $data['space_named'] ), '还没有已发布案例。' );
	echo '</div></div>';
	meida_ops_render_links( $data['week_products'] );
	meida_ops_render_links( $data['week_cases'] );
	echo '</div>';
}
