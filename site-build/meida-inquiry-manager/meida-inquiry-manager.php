<?php
/**
 * Plugin Name: Meida Inquiry Manager
 * Description: Stores B2B website inquiries in WordPress and sends sales notification emails.
 * Version: 1.3.1
 * Author: Meida
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MEIDA_INQUIRY_VERSION', '1.3.1' );
define( 'MEIDA_INQUIRY_EMAIL', 'lily900720@126.com' );

function meida_inquiry_register_post_type() {
	register_post_type(
		'meida_inquiry',
		array(
			'labels' => array(
				'name'          => '询盘',
				'singular_name' => '询盘',
				'menu_name'     => '网站询盘',
				'all_items'     => '网站询盘',
				'view_item'     => '查看询盘',
			),
			'public'          => false,
			'show_ui'         => true,
			'show_in_menu'    => true,
			'menu_icon'       => 'dashicons-email-alt',
			'menu_position'   => 23,
			'supports'        => array( 'title', 'editor' ),
			'capability_type' => array( 'meida_inquiry', 'meida_inquiries' ),
			'map_meta_cap'    => true,
			'capabilities'    => array(
				'create_posts' => 'do_not_allow',
			),
		)
	);
}
add_action( 'init', 'meida_inquiry_register_post_type' );

function meida_inquiry_grant_admin_caps() {
	$role = get_role( 'administrator' );
	if ( ! $role ) {
		return;
	}
	$caps = array(
		'edit_meida_inquiries',
		'edit_others_meida_inquiries',
		'publish_meida_inquiries',
		'read_private_meida_inquiries',
		'delete_meida_inquiries',
		'delete_private_meida_inquiries',
		'delete_published_meida_inquiries',
		'delete_others_meida_inquiries',
		'edit_private_meida_inquiries',
		'edit_published_meida_inquiries',
	);
	foreach ( $caps as $cap ) {
		if ( ! $role->has_cap( $cap ) ) {
			$role->add_cap( $cap );
		}
	}
}
add_action( 'init', 'meida_inquiry_grant_admin_caps', 8 );
register_activation_hook( __FILE__, 'meida_inquiry_grant_admin_caps' );

function meida_inquiry_enqueue_front() {
	if ( is_admin() ) {
		return;
	}
	wp_enqueue_script(
		'meida-inquiry',
		plugins_url( 'assets/meida-inquiry.js', __FILE__ ),
		array(),
		MEIDA_INQUIRY_VERSION,
		true
	);
	if ( meida_inquiry_needs_archive_fallback() ) {
		wp_enqueue_style(
			'meida-inquiry-archive',
			plugins_url( 'assets/meida-inquiry-archive.css', __FILE__ ),
			array(),
			MEIDA_INQUIRY_VERSION
		);
		wp_enqueue_script(
			'meida-inquiry-archive',
			plugins_url( 'assets/meida-inquiry-archive.js', __FILE__ ),
			array(),
			MEIDA_INQUIRY_VERSION,
			true
		);
	}
}
add_action( 'wp_enqueue_scripts', 'meida_inquiry_enqueue_front' );

function meida_inquiry_needs_archive_fallback() {
	$woocommerce_category = function_exists( 'is_product_category' ) && is_product_category();
	$meida_category       = function_exists( 'is_tax' ) && is_tax( 'mc_product_category' );
	return $woocommerce_category || $meida_category;
}

function meida_inquiry_render_archive_fallback() {
	if ( ! meida_inquiry_needs_archive_fallback() ) {
		return;
	}
	$category = single_term_title( '', false );
	if ( ! $category ) {
		$category = 'School furniture';
	}
	?>
	<div id="meida-category-inquiry-fallback" data-meida-category-inquiry-fallback>
		<button id="meida-category-inquiry-trigger" class="meida-category-inquiry-trigger" type="button" aria-haspopup="dialog" aria-controls="meida-category-inquiry-dialog">
			<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h16v12H8l-4 3Z"/><path d="M8 9h8M8 13h5"/></svg>
			<span>Send Inquiry</span>
		</button>
		<dialog id="meida-category-inquiry-dialog" class="meida-category-inquiry-dialog" aria-labelledby="meida-category-inquiry-title">
			<div class="meida-category-inquiry-head">
				<div><small>PROJECT ENQUIRY</small><h2 id="meida-category-inquiry-title">Tell us what you need.</h2><p>Share the product, quantity and destination. Our team will review the project details.</p></div>
				<button id="meida-category-inquiry-close" type="button" aria-label="Close inquiry form">×</button>
			</div>
			<form id="meida-category-inquiry-form" class="meida-category-inquiry-form" data-meida-inquiry-form action="/wp-json/meida/v1/inquiries" method="post">
				<input class="meida-category-honeypot" type="text" name="website" value="" tabindex="-1" autocomplete="off" aria-hidden="true">
				<div class="meida-category-inquiry-grid">
					<label><span>Name *</span><input name="name" required autocomplete="name"></label>
					<label><span>Company *</span><input name="company" required autocomplete="organization"></label>
					<label><span>Business email *</span><input name="email" type="email" required autocomplete="email"></label>
					<label><span>WhatsApp / Phone *</span><input name="contact" required autocomplete="tel"></label>
					<label><span>Country / region *</span><input name="country" required autocomplete="country-name"></label>
					<label><span>Product / project *</span><input name="part" value="<?php echo esc_attr( $category ); ?>" required></label>
					<label><span>Estimated quantity</span><input name="quantity" inputmode="numeric"></label>
					<label><span>Project type</span><input name="project" value="Classroom furniture"></label>
					<label class="meida-category-inquiry-wide"><span>Message *</span><textarea name="message" required></textarea></label>
				</div>
				<div class="meida-category-inquiry-actions"><button type="submit">Send Inquiry</button><div data-meida-inquiry-status hidden></div></div>
			</form>
		</dialog>
	</div>
	<?php
}
add_action( 'wp_footer', 'meida_inquiry_render_archive_fallback', 30 );

function meida_inquiry_request_ip() {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	return function_exists( 'wp_privacy_anonymize_ip' ) ? wp_privacy_anonymize_ip( $ip ) : $ip;
}

function meida_inquiry_clean_value( $params, $key, $multiline = false ) {
	$value = isset( $params[ $key ] ) ? wp_unslash( $params[ $key ] ) : '';
	return $multiline ? sanitize_textarea_field( $value ) : sanitize_text_field( $value );
}

function meida_inquiry_validate_files( WP_REST_Request $request ) {
	$items = array_values(
		array_filter(
			meida_inquiry_file_items( $request ),
			static function ( $file ) {
				return UPLOAD_ERR_NO_FILE !== (int) $file['error'];
			}
		)
	);
	if ( count( $items ) > 5 ) {
		return new WP_Error( 'meida_inquiry_file_count', 'Please upload no more than five files.', array( 'status' => 400 ) );
	}
	foreach ( $items as $file ) {
		if ( UPLOAD_ERR_OK !== (int) $file['error'] || empty( $file['tmp_name'] ) ) {
			return new WP_Error( 'meida_inquiry_file_upload', 'One attachment could not be received. Please remove it and try again.', array( 'status' => 400 ) );
		}
		if ( (int) $file['size'] > 8 * MB_IN_BYTES ) {
			return new WP_Error( 'meida_inquiry_file_size', 'Each attachment must be 8 MB or smaller.', array( 'status' => 400 ) );
		}
		$type = wp_check_filetype( sanitize_file_name( $file['name'] ), meida_inquiry_allowed_mimes() );
		if ( empty( $type['type'] ) ) {
			return new WP_Error( 'meida_inquiry_file_type', 'This attachment type is not allowed. Use PDF, JPG, PNG, WebP, STEP or STP.', array( 'status' => 400 ) );
		}
	}
	return $items;
}

function meida_inquiry_receive( WP_REST_Request $request ) {
	$origin = get_http_origin();
	if ( $origin && wp_parse_url( $origin, PHP_URL_HOST ) !== wp_parse_url( home_url(), PHP_URL_HOST ) ) {
		return new WP_Error( 'meida_inquiry_origin', 'This inquiry origin is not allowed.', array( 'status' => 403 ) );
	}

	$params = $request->get_json_params();
	if ( ! is_array( $params ) ) {
		$params = $request->get_params();
	}
	if ( '' !== meida_inquiry_clean_value( $params, 'website' ) ) {
		return new WP_Error( 'meida_inquiry_spam', 'Submission rejected.', array( 'status' => 400 ) );
	}

	$fields = array(
		'name'    => meida_inquiry_clean_value( $params, 'name' ),
		'company' => meida_inquiry_clean_value( $params, 'company' ),
		'email'   => sanitize_email( isset( $params['email'] ) ? wp_unslash( $params['email'] ) : '' ),
		'contact' => meida_inquiry_clean_value( $params, 'contact' ),
		'country' => meida_inquiry_clean_value( $params, 'country' ),
		'part'    => meida_inquiry_clean_value( $params, 'part' ),
		'message' => meida_inquiry_clean_value( $params, 'message', true ),
	);

	foreach ( array( 'name', 'company', 'email', 'contact', 'country', 'part', 'message' ) as $required ) {
		if ( '' === trim( $fields[ $required ] ) ) {
			return new WP_Error( 'meida_inquiry_required', 'Please complete every required field.', array( 'status' => 400, 'field' => $required ) );
		}
	}
	if ( ! is_email( $fields['email'] ) ) {
		return new WP_Error( 'meida_inquiry_email', 'Please enter a valid email address.', array( 'status' => 400, 'field' => 'email' ) );
	}
	if ( strlen( $fields['message'] ) > 5000 || strlen( $fields['part'] ) > 500 ) {
		return new WP_Error( 'meida_inquiry_length', 'The inquiry is longer than allowed.', array( 'status' => 400 ) );
	}
	$validated_files = meida_inquiry_validate_files( $request );
	if ( is_wp_error( $validated_files ) ) {
		return $validated_files;
	}

	$quantity = meida_inquiry_clean_value( $params, 'quantity' );
	$project  = meida_inquiry_clean_value( $params, 'project' );

	$rate_key = 'meida_inquiry_' . md5( meida_inquiry_request_ip() . '|' . strtolower( $fields['email'] ) );
	if ( get_transient( $rate_key ) ) {
		return new WP_Error( 'meida_inquiry_rate', 'Please wait before sending another inquiry.', array( 'status' => 429 ) );
	}
	set_transient( $rate_key, 1, MINUTE_IN_SECONDS );

	$post_id = wp_insert_post(
		array(
			'post_type'    => 'meida_inquiry',
			'post_status'  => 'publish',
			'post_title'   => sprintf( '%s — %s — %s', $fields['company'], $fields['part'], current_time( 'Y-m-d H:i' ) ),
			'post_content' => $fields['message'],
		),
		true
	);
	if ( is_wp_error( $post_id ) ) {
		delete_transient( $rate_key );
		return new WP_Error( 'meida_inquiry_store', 'The inquiry could not be stored. Please contact us by email or WhatsApp.', array( 'status' => 500 ) );
	}

	foreach ( $fields as $key => $value ) {
		update_post_meta( $post_id, '_meida_inquiry_' . $key, $value );
	}
	if ( '' !== $quantity ) {
		update_post_meta( $post_id, '_meida_inquiry_quantity', $quantity );
	}
	if ( '' !== $project ) {
		update_post_meta( $post_id, '_meida_inquiry_project', $project );
	}
	update_post_meta( $post_id, '_meida_inquiry_ip', meida_inquiry_request_ip() );
	update_post_meta( $post_id, '_meida_inquiry_page', esc_url_raw( $request->get_header( 'referer' ) ) );
	$saved_files = meida_inquiry_store_files( $post_id, $request, $validated_files );
	if ( is_wp_error( $saved_files ) ) {
		wp_delete_post( $post_id, true );
		delete_transient( $rate_key );
		return $saved_files;
	}

	$subject = sprintf( '[Meida Inquiry] %s — %s', $fields['company'], $fields['part'] );
	$body = "New website inquiry\n\n";
	$body .= "Name: {$fields['name']}\nCompany: {$fields['company']}\nEmail: {$fields['email']}\nContact: {$fields['contact']}\nCountry: {$fields['country']}\nProduct / Project: {$fields['part']}\n";
	if ( '' !== $quantity ) {
		$body .= "Quantity: {$quantity}\n";
	}
	if ( '' !== $project ) {
		$body .= "Project: {$project}\n";
	}
	$body .= "\nMessage:\n{$fields['message']}\n\nWordPress Inquiry ID: {$post_id}\n";
	if ( $saved_files ) {
		$body .= "\nAttachments:\n";
		foreach ( $saved_files as $file ) {
			$body .= '- ' . $file['name'] . ' ' . $file['url'] . "\n";
		}
	}
	$headers = array( 'Content-Type: text/plain; charset=UTF-8', 'Reply-To: ' . $fields['name'] . ' <' . $fields['email'] . '>' );
	$mail_sent = wp_mail( MEIDA_INQUIRY_EMAIL, $subject, $body, $headers );
	update_post_meta( $post_id, '_meida_inquiry_mail_sent', $mail_sent ? '1' : '0' );

	return new WP_REST_Response(
		array(
			'received'  => true,
			'mail_sent' => (bool) $mail_sent,
			'message'   => $mail_sent
				? 'Inquiry received. Our team will contact you after reviewing the product information.'
				: 'Inquiry received and saved. Email notification is delayed, so our team will review it in WordPress.',
		),
		201
	);
}

function meida_inquiry_allowed_mimes() {
	return array(
		'pdf'          => 'application/pdf',
		'jpg|jpeg|jpe' => 'image/jpeg',
		'png'          => 'image/png',
		'webp'         => 'image/webp',
		'step|stp'     => 'application/octet-stream',
	);
}

function meida_inquiry_file_items( WP_REST_Request $request ) {
	$files = $request->get_file_params();
	if ( empty( $files['files'] ) || empty( $files['files']['name'] ) ) {
		return array();
	}
	$raw = $files['files'];
	if ( ! is_array( $raw['name'] ) ) {
		return array( $raw );
	}
	$items = array();
	foreach ( $raw['name'] as $index => $name ) {
		$items[] = array(
			'name'     => $name,
			'type'     => isset( $raw['type'][ $index ] ) ? $raw['type'][ $index ] : '',
			'tmp_name' => isset( $raw['tmp_name'][ $index ] ) ? $raw['tmp_name'][ $index ] : '',
			'error'    => isset( $raw['error'][ $index ] ) ? $raw['error'][ $index ] : UPLOAD_ERR_NO_FILE,
			'size'     => isset( $raw['size'][ $index ] ) ? $raw['size'][ $index ] : 0,
		);
	}
	return $items;
}

function meida_inquiry_cleanup_saved_files( $saved ) {
	foreach ( $saved as $file ) {
		if ( ! empty( $file['id'] ) ) {
			wp_delete_attachment( (int) $file['id'], true );
		}
	}
}

function meida_inquiry_store_files( $post_id, WP_REST_Request $request, $validated_items = null ) {
	$items = is_array( $validated_items ) ? $validated_items : meida_inquiry_validate_files( $request );
	if ( is_wp_error( $items ) ) {
		return $items;
	}
	if ( ! $items ) {
		return array();
	}
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';

	$saved = array();
	foreach ( $items as $file ) {
		$uploaded = wp_handle_upload(
			$file,
			array(
				'test_form' => false,
				'mimes'     => meida_inquiry_allowed_mimes(),
			)
		);
		if ( isset( $uploaded['error'] ) ) {
			meida_inquiry_cleanup_saved_files( $saved );
			return new WP_Error( 'meida_inquiry_file_store', 'An attachment could not be stored. No inquiry was submitted; please try again.', array( 'status' => 500 ) );
		}
		$attachment_id = wp_insert_attachment(
			array(
				'post_mime_type' => $uploaded['type'],
				'post_title'     => sanitize_file_name( wp_basename( $uploaded['file'] ) ),
				'post_content'   => '',
				'post_status'    => 'inherit',
				'post_parent'    => $post_id,
			),
			$uploaded['file'],
			$post_id
		);
		if ( is_wp_error( $attachment_id ) ) {
			wp_delete_file( $uploaded['file'] );
			meida_inquiry_cleanup_saved_files( $saved );
			return new WP_Error( 'meida_inquiry_file_record', 'An attachment could not be recorded. No inquiry was submitted; please try again.', array( 'status' => 500 ) );
		}
		wp_update_attachment_metadata( $attachment_id, wp_generate_attachment_metadata( $attachment_id, $uploaded['file'] ) );
		$saved[] = array(
			'id'   => (int) $attachment_id,
			'name' => wp_basename( $uploaded['file'] ),
			'url'  => $uploaded['url'],
		);
	}
	if ( $saved ) {
		update_post_meta( $post_id, '_meida_inquiry_files', wp_json_encode( $saved ) );
	}
	return $saved;
}

function meida_inquiry_register_route() {
	register_rest_route(
		'meida/v1',
		'/inquiries',
		array(
			'methods'             => WP_REST_Server::CREATABLE,
			'callback'            => 'meida_inquiry_receive',
			'permission_callback' => '__return_true',
		)
	);
}
add_action( 'rest_api_init', 'meida_inquiry_register_route' );

function meida_inquiry_posts_columns( $columns ) {
	return array(
		'cb'      => $columns['cb'],
		'title'   => '公司 / 产品',
		'contact' => '联系人',
		'country' => '国家',
		'mail'    => '邮件通知',
		'date'    => $columns['date'],
	);
}
add_filter( 'manage_meida_inquiry_posts_columns', 'meida_inquiry_posts_columns' );

function meida_inquiry_posts_custom_column( $column, $post_id ) {
	if ( 'contact' === $column ) {
		echo esc_html( get_post_meta( $post_id, '_meida_inquiry_name', true ) );
		echo '<br><a href="mailto:' . esc_attr( get_post_meta( $post_id, '_meida_inquiry_email', true ) ) . '">' . esc_html( get_post_meta( $post_id, '_meida_inquiry_email', true ) ) . '</a>';
	} elseif ( 'country' === $column ) {
		echo esc_html( get_post_meta( $post_id, '_meida_inquiry_country', true ) );
	} elseif ( 'mail' === $column ) {
		echo '1' === get_post_meta( $post_id, '_meida_inquiry_mail_sent', true ) ? '已发送' : '未发送';
	}
}
add_action( 'manage_meida_inquiry_posts_custom_column', 'meida_inquiry_posts_custom_column', 10, 2 );

function meida_inquiry_add_details_box() {
	add_meta_box( 'meida-inquiry-details', '询盘资料', 'meida_inquiry_render_details_box', 'meida_inquiry', 'normal', 'high' );
}
add_action( 'add_meta_boxes', 'meida_inquiry_add_details_box' );

function meida_inquiry_render_details_box( $post ) {
	$labels = array(
		'name'     => '姓名',
		'company'  => '公司',
		'email'    => '邮箱',
		'contact'  => 'WhatsApp / 电话',
		'country'  => '国家',
		'part'     => '产品 / 项目',
		'quantity' => '数量',
		'project'  => '项目',
		'page'     => '来源页面',
	);
	echo '<table class="widefat striped"><tbody>';
	foreach ( $labels as $key => $label ) {
		$value = get_post_meta( $post->ID, '_meida_inquiry_' . $key, true );
		if ( '' === $value && in_array( $key, array( 'quantity', 'project' ), true ) ) {
			continue;
		}
		echo '<tr><th style="width:180px">' . esc_html( $label ) . '</th><td>' . esc_html( $value ) . '</td></tr>';
	}
	$files = json_decode( (string) get_post_meta( $post->ID, '_meida_inquiry_files', true ), true );
	echo '<tr><th>附件</th><td>';
	if ( is_array( $files ) && $files ) {
		foreach ( $files as $file ) {
			$name = isset( $file['name'] ) ? $file['name'] : 'file';
			$url  = isset( $file['url'] ) ? $file['url'] : '';
			echo $url ? '<div><a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html( $name ) . '</a></div>' : '<div>' . esc_html( $name ) . '</div>';
		}
	} else {
		echo '无';
	}
	echo '</td></tr></tbody></table>';
}
