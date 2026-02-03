<?php
/**
 * 301 重定向处理类
 *
 * @package Lao301Redirects
 */

declare(strict_types=1);

namespace Lao301Redirects;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Redirect_Handler
 */
class Redirect_Handler {

	/**
	 * 构造函数
	 */
	public function __construct() {
		add_action( 'template_redirect', [ $this, 'maybe_redirect' ], 0 );
	}

	/**
	 * 执行重定向
	 */
	public function maybe_redirect(): void {
		if ( is_admin() || wp_doing_ajax() || wp_doing_cron() ) {
			return;
		}
		$this->check_request_uri();
	}

	/**
	 * 通过请求 URI 检查并执行重定向
	 */
	private function check_request_uri(): void {
		$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		if ( '' === $request_uri ) {
			return;
		}

		$request_path = wp_parse_url( $request_uri, PHP_URL_PATH );
		if ( ! is_string( $request_path ) ) {
			return;
		}

		$request_path = trim( $request_path, '/' );
		if ( str_starts_with( $request_path, 'index.php/' ) ) {
			$request_path = substr( $request_path, 10 );
		}

		$home_path = trim( (string) ( wp_parse_url( home_url(), PHP_URL_PATH ) ?? '' ), '/' );
		if ( '' !== $home_path && str_starts_with( $request_path, $home_path . '/' ) ) {
			$request_path = trim( substr( $request_path, strlen( $home_path ) ), '/' );
		} elseif ( '' !== $home_path && $request_path === $home_path ) {
			$request_path = '';
		}

		if ( '' === $request_path ) {
			return;
		}

		$redirects = $this->get_redirects();
		foreach ( $redirects as $redirect ) {
			if ( empty( $redirect['source'] ) || empty( $redirect['target'] ) ) {
				continue;
			}

			$source = trim( $redirect['source'], '/' );
			if ( '' === $source ) {
				continue;
			}

			$match = $request_path === $source || rtrim( $request_path, '/' ) === rtrim( $source, '/' );

			if ( $match ) {
				$redirect_type = in_array( $redirect['type'] ?? '301', [ '301', '302' ], true )
					? (int) ( $redirect['type'] ?? '301' )
					: 301;
				$redirect_url  = $this->resolve_target_url( $redirect['target'] );
				$target_host    = wp_parse_url( $redirect_url, PHP_URL_HOST );
				if ( is_string( $target_host ) && '' !== $target_host ) {
					add_filter( 'allowed_redirect_hosts', function ( array $hosts ) use ( $target_host ): array {
						$hosts[] = $target_host;
						return $hosts;
					} );
				}
				wp_safe_redirect( $redirect_url, $redirect_type, 'Lao 301 Redirects' );
				exit;
			}
		}
	}

	/**
	 * 将目标 URL 解析为完整 URL（支持站内相对路径）
	 *
	 * @param string $target 目标 URL 或路径。
	 * @return string
	 */
	private function resolve_target_url( string $target ): string {
		$target = trim( $target );
		if ( str_starts_with( $target, '/' ) ) {
			return home_url( $target );
		}
		return $target;
	}

	/**
	 * 获取所有重定向规则
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function get_redirects(): array {
		$redirects = get_option( LAO301REDIRECTS_OPTION_KEY, [] );
		return is_array( $redirects ) ? $redirects : [];
	}
}

