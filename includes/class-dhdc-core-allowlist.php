<?php
defined( 'ABSPATH' ) || exit;

class DHDC_Core_Allowlist {

	private static array $core_tables = [
		'commentmeta', 'comments', 'links', 'options', 'postmeta',
		'posts', 'term_relationships', 'term_taxonomy', 'termmeta',
		'terms', 'usermeta', 'users',
	];

	private static array $core_option_prefixes = [
		'siteurl', 'home', 'blogname', 'blogdescription', 'users_can_register',
		'admin_email', 'start_of_week', 'use_balanceTags', 'use_smilies',
		'require_name_email', 'comments_notify', 'posts_per_rss', 'rss_use_excerpt',
		'mailserver_url', 'mailserver_login', 'mailserver_pass', 'mailserver_port',
		'default_category', 'default_comment_status', 'default_ping_status',
		'default_pingback_flag', 'posts_per_page', 'date_format', 'time_format',
		'links_updated_date_format', 'comment_moderation', 'moderation_notify',
		'permalink_structure', 'rewrite_rules', 'hack_file', 'blog_charset',
		'moderation_keys', 'active_plugins', 'category_base', 'ping_sites',
		'comment_max_links', 'gmt_offset', 'default_email_category',
		'recently_edited', 'template', 'stylesheet', 'comment_registration',
		'html_type', 'default_role', 'db_version', 'uploads_use_yearmonth_folders',
		'upload_path', 'blog_public', 'default_link_category', 'show_on_front',
		'tag_base', 'show_avatars', 'avatar_rating', 'upload_url_path',
		'thumbnail_size_w', 'thumbnail_size_h', 'thumbnail_crop',
		'medium_size_w', 'medium_size_h', 'avatar_default', 'large_size_w',
		'large_size_h', 'image_default_link_type', 'image_default_size',
		'image_default_align', 'close_comments_for_old_posts',
		'close_comments_days_old', 'thread_comments', 'thread_comments_depth',
		'page_comments', 'comments_per_page', 'default_comments_page',
		'comment_order', 'sticky_posts', 'widget_categories', 'widget_text',
		'widget_rss', 'uninstall_plugins', 'timezone_string', 'page_for_posts',
		'page_on_front', 'default_post_format', 'link_manager_enabled',
		'finished_splitting_shared_terms', 'site_icon', 'medium_large_size_w',
		'medium_large_size_h', 'wp_page_for_privacy_policy', 'show_comments_cookies_opt_in',
		'admin_email_lifespan', 'disallowed_keys', 'comment_previously_approved',
		'auto_plugin_theme_update_emails', 'auto_update_core_dev',
		'auto_update_core_minor', 'auto_update_core_major', 'wp_force_deactivated_plugins',
		'initial_db_version', 'wp_user_roles', 'fresh_site', 'widget_block',
		'sidebars_widgets', 'cron', 'theme_mods_', 'current_theme',
		'recovery_keys', 'https_detection_errors',
	];

	public static function is_core_table( string $table_name, string $prefix ): bool {
		$unprefixed = str_starts_with( $table_name, $prefix )
			? substr( $table_name, strlen( $prefix ) )
			: $table_name;

		return in_array( $unprefixed, self::$core_tables, true );
	}

	public static function is_core_option( string $option_name ): bool {
		foreach ( self::$core_option_prefixes as $core ) {
			if ( $option_name === $core || str_starts_with( $option_name, $core ) ) {
				return true;
			}
		}

		$core_patterns = [ 'widget_', 'theme_mods_', 'nav_menu_', '_site_transient_', '_transient_' ];
		foreach ( $core_patterns as $pattern ) {
			if ( str_starts_with( $option_name, $pattern ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * WordPress core post/user meta keys — never suggest for cleanup.
	 */
	public static function is_core_meta_key( string $meta_key ): bool {
		if ( '' === $meta_key ) {
			return true;
		}

		$core_exact = [
			'_edit_lock',
			'_edit_last',
			'_thumbnail_id',
			'_wp_page_template',
			'_wp_attached_file',
			'_wp_attachment_metadata',
			'_wp_attachment_backup_sizes',
			'_pingme',
			'_encloseme',
			'_menu_item_type',
			'_menu_item_menu_item_parent',
			'_menu_item_object_id',
			'_menu_item_object',
			'_menu_item_target',
			'_menu_item_classes',
			'_menu_item_xfn',
			'_menu_item_url',
			'_wp_old_slug',
			'session_tokens',
			'locale',
			'first_name',
			'last_name',
			'nickname',
			'description',
			'rich_editing',
			'syntax_highlighting',
			'comment_shortcuts',
			'admin_color',
			'use_ssl',
			'show_admin_bar_front',
			'capabilities',
			'user_level',
			'dismissed_wp_pointers',
		];

		if ( in_array( $meta_key, $core_exact, true ) ) {
			return true;
		}

		$core_prefixes = [ '_wp_', '_elementor_css' ];
		foreach ( $core_prefixes as $prefix ) {
			if ( str_starts_with( $meta_key, $prefix ) ) {
				return true;
			}
		}

		return false;
	}
}
