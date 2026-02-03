<?php
/**
 * Lao 301 Redirects - 卸载时执行
 *
 * 当用户从 WordPress 后台删除插件时，此文件会被执行。
 *
 * @package Lao301Redirects
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'lao301redirects_redirects' );
delete_option( 'lao301redirects_settings' );

if ( is_multisite() ) {
	$site_ids = get_sites( [ 'fields' => 'ids' ] );
	foreach ( $site_ids as $site_id ) {
		switch_to_blog( $site_id );
		delete_option( 'lao301redirects_redirects' );
		delete_option( 'lao301redirects_settings' );
		restore_current_blog();
	}
}
