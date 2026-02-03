<?php
/**
 * Plugin Name: Lao 301 Redirects
 * Plugin URI: https://www.itbulu.com/lao301redirects.html
 * Description: 简单易用的 WordPress 301 重定向插件，支持自定义 URL 跳转到内部或外部链接。公众号：老蒋朋友圈（反馈与讨论）
 * Version: 1.0.0
 * Requires at least: 5.8
 * Requires PHP: 8.0
 * Author: 老蒋
 * Author URI: https://www.itbulu.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: lao301redirects
 * Domain Path: /languages
 *
 * @package Lao301Redirects
 */

declare(strict_types=1);

namespace Lao301Redirects;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'LAO301REDIRECTS_VERSION', '1.0.0' );
define( 'LAO301REDIRECTS_PLUGIN_FILE', __FILE__ );
define( 'LAO301REDIRECTS_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'LAO301REDIRECTS_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'LAO301REDIRECTS_OPTION_KEY', 'lao301redirects_redirects' );

require_once LAO301REDIRECTS_PLUGIN_DIR . 'includes/class-redirect-handler.php';
require_once LAO301REDIRECTS_PLUGIN_DIR . 'includes/class-admin.php';

/**
 * 插件激活时执行
 */
function lao301redirects_activate(): void {
	$redirects = get_option( LAO301REDIRECTS_OPTION_KEY, [] );
	if ( ! is_array( $redirects ) ) {
		update_option( LAO301REDIRECTS_OPTION_KEY, [] );
	}
}
register_activation_hook( __FILE__, __NAMESPACE__ . '\\lao301redirects_activate' );

/**
 * 插件停用时执行
 */
function lao301redirects_deactivate(): void {
	// 插件停用时无需特殊处理
}
register_deactivation_hook( __FILE__, __NAMESPACE__ . '\\lao301redirects_deactivate' );

/**
 * 初始化插件
 */
function lao301redirects_init(): void {
	load_plugin_textdomain( 'lao301redirects', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );

	if ( is_admin() ) {
		new Admin();
	} else {
		new Redirect_Handler();
	}
}
add_action( 'plugins_loaded', __NAMESPACE__ . '\\lao301redirects_init' );
