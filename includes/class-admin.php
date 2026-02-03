<?php
/**
 * 插件管理后台类
 *
 * @package Lao301Redirects
 */

declare(strict_types=1);

namespace Lao301Redirects;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Admin
 */
class Admin {

	/**
	 * 构造函数
	 */
	public function __construct() {
		add_action( 'admin_menu', [ $this, 'add_admin_menu' ] );
		add_action( 'admin_init', [ $this, 'handle_actions' ] );
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_assets' ] );
		add_filter( 'plugin_action_links_' . plugin_basename( LAO301REDIRECTS_PLUGIN_FILE ), [ $this, 'add_plugin_links' ] );
	}

	/**
	 * 添加管理菜单
	 */
	public function add_admin_menu(): void {
		add_options_page(
			__( 'Lao 301 Redirects', 'lao301redirects' ),
			__( 'Lao 301 Redirects', 'lao301redirects' ),
			'manage_options',
			'lao301redirects',
			[ $this, 'render_admin_page' ]
		);
	}

	/**
	 * 处理表单提交和 AJAX 操作
	 */
	public function handle_actions(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$action = isset( $_REQUEST['lao301_action'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['lao301_action'] ) ) : '';

		if ( 'add' === $action && isset( $_POST['lao301_nonce'] ) ) {
			$this->handle_add_redirect();
		} elseif ( 'edit' === $action && isset( $_POST['lao301_nonce'] ) ) {
			$this->handle_edit_redirect();
		} elseif ( 'delete' === $action && isset( $_GET['_wpnonce'] ) ) {
			$this->handle_delete_redirect();
		} elseif ( 'bulk_delete' === $action && isset( $_POST['lao301_nonce'] ) ) {
			$this->handle_bulk_delete();
		}
	}

	/**
	 * 添加重定向
	 */
	private function handle_add_redirect(): void {
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['lao301_nonce'] ) ), 'lao301_add_redirect' ) ) {
			$this->add_admin_notice( __( '安全验证失败，请重试。', 'lao301redirects' ), 'error' );
			return;
		}

		$source = isset( $_POST['lao301_source'] ) ? $this->sanitize_source( wp_unslash( $_POST['lao301_source'] ) ) : '';
		$target = isset( $_POST['lao301_target'] ) ? $this->sanitize_target( wp_unslash( $_POST['lao301_target'] ) ) : '';
		$type   = isset( $_POST['lao301_type'] ) ? sanitize_text_field( wp_unslash( $_POST['lao301_type'] ) ) : '301';

		if ( '' === $source || '' === $target ) {
			$this->add_admin_notice( __( '自定义 URL 和跳转 URL 不能为空。', 'lao301redirects' ), 'error' );
			return;
		}

		if ( ! $this->is_valid_url( $target ) ) {
			$this->add_admin_notice( __( '跳转 URL 格式无效。', 'lao301redirects' ), 'error' );
			return;
		}

		$redirects   = $this->get_redirects();
		$redirect_id = $this->generate_id();
		$redirects[ $redirect_id ] = [
			'source' => $source,
			'target' => $target,
			'type'  => in_array( $type, [ '301', '302' ], true ) ? $type : '301',
		];

		update_option( LAO301REDIRECTS_OPTION_KEY, $redirects );
		$this->add_admin_notice( __( '重定向已添加。', 'lao301redirects' ), 'success' );
		wp_safe_redirect( $this->get_admin_url() );
		exit;
	}

	/**
	 * 编辑重定向
	 */
	private function handle_edit_redirect(): void {
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['lao301_nonce'] ) ), 'lao301_edit_redirect' ) ) {
			$this->add_admin_notice( __( '安全验证失败，请重试。', 'lao301redirects' ), 'error' );
			return;
		}

		$redirect_id = isset( $_POST['lao301_id'] ) ? sanitize_text_field( wp_unslash( $_POST['lao301_id'] ) ) : '';
		if ( '' === $redirect_id ) {
			$this->add_admin_notice( __( '无效的重定向 ID。', 'lao301redirects' ), 'error' );
			return;
		}

		$source = isset( $_POST['lao301_source'] ) ? $this->sanitize_source( wp_unslash( $_POST['lao301_source'] ) ) : '';
		$target = isset( $_POST['lao301_target'] ) ? $this->sanitize_target( wp_unslash( $_POST['lao301_target'] ) ) : '';
		$type   = isset( $_POST['lao301_type'] ) ? sanitize_text_field( wp_unslash( $_POST['lao301_type'] ) ) : '301';

		if ( '' === $source || '' === $target ) {
			$this->add_admin_notice( __( '自定义 URL 和跳转 URL 不能为空。', 'lao301redirects' ), 'error' );
			return;
		}

		if ( ! $this->is_valid_url( $target ) ) {
			$this->add_admin_notice( __( '跳转 URL 格式无效。', 'lao301redirects' ), 'error' );
			return;
		}

		$redirects = $this->get_redirects();
		if ( ! isset( $redirects[ $redirect_id ] ) ) {
			$this->add_admin_notice( __( '重定向不存在。', 'lao301redirects' ), 'error' );
			return;
		}

		$redirects[ $redirect_id ] = [
			'source' => $source,
			'target' => $target,
			'type'  => in_array( $type, [ '301', '302' ], true ) ? $type : '301',
		];

		update_option( LAO301REDIRECTS_OPTION_KEY, $redirects );
		$this->add_admin_notice( __( '重定向已更新。', 'lao301redirects' ), 'success' );
		wp_safe_redirect( $this->get_admin_url() );
		exit;
	}

	/**
	 * 删除重定向
	 */
	private function handle_delete_redirect(): void {
		$redirect_id = isset( $_GET['lao301_id'] ) ? sanitize_text_field( wp_unslash( $_GET['lao301_id'] ) ) : '';
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ?? '' ) ), 'lao301_delete_' . $redirect_id ) ) {
			$this->add_admin_notice( __( '安全验证失败，请重试。', 'lao301redirects' ), 'error' );
			return;
		}

		$redirects = $this->get_redirects();

		if ( isset( $redirects[ $redirect_id ] ) ) {
			unset( $redirects[ $redirect_id ] );
			update_option( LAO301REDIRECTS_OPTION_KEY, $redirects );
			$this->add_admin_notice( __( '重定向已删除。', 'lao301redirects' ), 'success' );
		}

		wp_safe_redirect( $this->get_admin_url() );
		exit;
	}

	/**
	 * 批量删除
	 */
	private function handle_bulk_delete(): void {
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['lao301_nonce'] ) ), 'lao301_bulk_delete' ) ) {
			$this->add_admin_notice( __( '安全验证失败，请重试。', 'lao301redirects' ), 'error' );
			return;
		}

		$ids = isset( $_POST['lao301_ids'] ) && is_array( $_POST['lao301_ids'] )
			? array_map( 'sanitize_text_field', wp_unslash( $_POST['lao301_ids'] ) )
			: [];

		if ( empty( $ids ) ) {
			$this->add_admin_notice( __( '请选择要删除的重定向。', 'lao301redirects' ), 'error' );
			return;
		}

		$redirects = $this->get_redirects();
		foreach ( $ids as $id ) {
			unset( $redirects[ $id ] );
		}
		update_option( LAO301REDIRECTS_OPTION_KEY, $redirects );
		$this->add_admin_notice( __( '已选择的重定向已删除。', 'lao301redirects' ), 'success' );
		wp_safe_redirect( $this->get_admin_url() );
		exit;
	}

	/**
	 * 加载资源
	 *
	 * @param string $hook 当前页面 hook。
	 */
	public function enqueue_assets( string $hook ): void {
		if ( 'settings_page_lao301redirects' !== $hook ) {
			return;
		}

		wp_enqueue_style(
			'lao301redirects-admin',
			LAO301REDIRECTS_PLUGIN_URL . 'assets/css/admin.css',
			[],
			LAO301REDIRECTS_VERSION
		);
	}

	/**
	 * 添加插件设置链接
	 *
	 * @param array<string> $links 插件链接数组。
	 * @return array<string>
	 */
	public function add_plugin_links( array $links ): array {
		$settings_link = '<a href="' . esc_url( $this->get_admin_url() ) . '">' . __( '设置', 'lao301redirects' ) . '</a>';
		array_unshift( $links, $settings_link );
		return $links;
	}

	/**
	 * 渲染管理页面
	 */
	public function render_admin_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$redirects    = $this->get_redirects();
		$editing_id   = isset( $_GET['edit'] ) ? sanitize_text_field( wp_unslash( $_GET['edit'] ) ) : '';
		$editing      = '' !== $editing_id && isset( $redirects[ $editing_id ] ) ? $redirects[ $editing_id ] : null;
		?>
		<div class="wrap lao301redirects-wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
			<p>这里是301重定向插件的设置界面，详细使用请 「<a href="https://www.itbulu.com/lao301redirects.html">访问这里</a>」。公众号：<span style="color:red;">老蒋朋友圈</span></p>
			<?php $this->render_admin_notices(); ?>

			<div class="lao301redirects-container lao301redirects-no-sidebar">
				<div class="lao301redirects-main">
					<!-- 添加/编辑表单 -->
					<div class="lao301redirects-card">
						<h2><?php echo $editing ? esc_html__( '编辑重定向', 'lao301redirects' ) : esc_html__( '添加重定向', 'lao301redirects' ); ?></h2>
						<form method="post" action="" class="lao301redirects-form">
							<?php
							wp_nonce_field( $editing ? 'lao301_edit_redirect' : 'lao301_add_redirect', 'lao301_nonce' );
							if ( $editing ) {
								echo '<input type="hidden" name="lao301_action" value="edit" />';
								echo '<input type="hidden" name="lao301_id" value="' . esc_attr( $editing_id ) . '" />';
							} else {
								echo '<input type="hidden" name="lao301_action" value="add" />';
							}
							?>
							<table class="form-table">
								<tr>
									<th scope="row">
										<label for="lao301_source"><?php esc_html_e( '自定义 URL', 'lao301redirects' ); ?></label>
									</th>
									<td>
										<?php $home = trailingslashit( home_url() ); ?>
										<span class="lao301-url-prefix"><?php echo esc_html( $home ); ?></span>
										<input type="text" id="lao301_source" name="lao301_source" class="regular-text"
											value="<?php echo $editing ? esc_attr( $editing['source'] ) : ''; ?>"
											placeholder="<?php esc_attr_e( '例如: old-page 或 category/old-post', 'lao301redirects' ); ?>" required />
										<p class="description">
											<?php esc_html_e( '输入站点 URL 后面的路径部分，不要以 / 开头。', 'lao301redirects' ); ?>
										</p>
									</td>
								</tr>
								<tr>
									<th scope="row">
										<label for="lao301_target"><?php esc_html_e( '跳转 URL', 'lao301redirects' ); ?></label>
									</th>
									<td>
										<input type="text" id="lao301_target" name="lao301_target" class="large-text"
											value="<?php echo $editing ? esc_attr( $editing['target'] ) : ''; ?>"
											placeholder="<?php esc_attr_e( 'https://example.com/new-page 或 /new-internal-page', 'lao301redirects' ); ?>" required />
										<p class="description">
											<?php esc_html_e( '输入完整的外部网址或内部路径（以 / 开头表示站内）。', 'lao301redirects' ); ?>
										</p>
									</td>
								</tr>
								<tr>
									<th scope="row">
										<label for="lao301_type"><?php esc_html_e( '重定向类型', 'lao301redirects' ); ?></label>
									</th>
									<td>
										<select id="lao301_type" name="lao301_type">
											<option value="301" <?php echo ( $editing['type'] ?? '301' ) === '301' ? 'selected' : ''; ?>>
												<?php esc_html_e( '301 - 永久重定向', 'lao301redirects' ); ?>
											</option>
											<option value="302" <?php echo ( $editing['type'] ?? '' ) === '302' ? 'selected' : ''; ?>>
												<?php esc_html_e( '302 - 临时重定向', 'lao301redirects' ); ?>
											</option>
										</select>
									</td>
								</tr>
							</table>
							<p class="submit">
								<button type="submit" class="button button-primary">
									<?php echo $editing ? esc_html__( '更新重定向', 'lao301redirects' ) : esc_html__( '添加重定向', 'lao301redirects' ); ?>
								</button>
								<?php if ( $editing ) : ?>
									<a href="<?php echo esc_url( $this->get_admin_url() ); ?>" class="button"><?php esc_html_e( '取消', 'lao301redirects' ); ?></a>
								<?php endif; ?>
							</p>
						</form>
					</div>

					<!-- 重定向列表 -->
					<div class="lao301redirects-card">
						<div class="lao301redirects-list-header">
							<h2><?php esc_html_e( '重定向列表', 'lao301redirects' ); ?></h2>
						</div>

						<?php if ( empty( $redirects ) ) : ?>
							<p class="lao301redirects-empty"><?php esc_html_e( '暂无重定向规则，请在上方添加。', 'lao301redirects' ); ?></p>
						<?php else : ?>
							<form method="post" action="" id="lao301-bulk-form">
								<?php wp_nonce_field( 'lao301_bulk_delete', 'lao301_nonce' ); ?>
								<input type="hidden" name="lao301_action" value="bulk_delete" />
								<table class="wp-list-table widefat fixed striped lao301redirects-table">
									<thead>
										<tr>
											<td class="check-column">
												<input type="checkbox" id="lao301-select-all" />
											</td>
											<th class="column-no"><?php esc_html_e( '序号', 'lao301redirects' ); ?></th>
											<th class="column-source"><?php esc_html_e( '自定义 URL', 'lao301redirects' ); ?></th>
											<th class="column-target"><?php esc_html_e( '跳转 URL', 'lao301redirects' ); ?></th>
											<th class="column-type"><?php esc_html_e( '类型', 'lao301redirects' ); ?></th>
											<th class="column-actions"><?php esc_html_e( '操作', 'lao301redirects' ); ?></th>
										</tr>
									</thead>
									<tbody>
										<?php
										$index = 1;
										foreach ( $redirects as $id => $redirect ) :
											?>
											<tr>
												<th class="check-column">
													<input type="checkbox" name="lao301_ids[]" value="<?php echo esc_attr( $id ); ?>" />
												</th>
												<td class="column-no"><?php echo (int) $index; ?></td>
												<td class="column-source">
													<?php
													$source_full_url = home_url( '/' . ( $redirect['source'] ?? '' ) );
													?>
													<a href="<?php echo esc_url( $source_full_url ); ?>" target="_blank" rel="noopener noreferrer" class="lao301-source-link" title="<?php echo esc_attr( $source_full_url ); ?>">
														<?php echo esc_html( $source_full_url ); ?>
													</a>
												</td>
												<td class="column-target">
													<a href="<?php echo esc_url( $this->get_target_display_url( $redirect['target'] ) ); ?>" target="_blank" rel="noopener noreferrer">
														<?php echo esc_html( $this->truncate_url( $redirect['target'], 50 ) ); ?>
													</a>
												</td>
												<td class="column-type"><?php echo esc_html( $redirect['type'] ?? '301' ); ?></td>
												<td class="column-actions">
													<a href="<?php echo esc_url( add_query_arg( 'edit', $id, $this->get_admin_url() ) ); ?>" class="button button-small">
														<?php esc_html_e( '编辑', 'lao301redirects' ); ?>
													</a>
													<a href="<?php echo esc_url( wp_nonce_url( add_query_arg( [ 'lao301_action' => 'delete', 'lao301_id' => $id ], $this->get_admin_url() ), 'lao301_delete_' . $id ) ); ?>"
														class="button button-small button-link-delete lao301-delete"
														onclick="return confirm('<?php esc_attr_e( '确定要删除此重定向吗？', 'lao301redirects' ); ?>');">
														<?php esc_html_e( '删除', 'lao301redirects' ); ?>
													</a>
												</td>
											</tr>
											<?php
											++$index;
										endforeach;
										?>
									</tbody>
								</table>
								<p class="submit">
									<button type="submit" class="button button-link-delete" onclick="return confirm('<?php esc_attr_e( '确定要删除选中的重定向吗？', 'lao301redirects' ); ?>');">
										<?php esc_html_e( '批量删除选中', 'lao301redirects' ); ?>
									</button>
								</p>
							</form>
						<?php endif; ?>
					</div>
				</div>
			</div>
		</div>

		<script>
		document.getElementById('lao301-select-all')?.addEventListener('change', function() {
			document.querySelectorAll('input[name="lao301_ids[]"]').forEach(function(cb) {
				cb.checked = this.checked;
			}, this);
		});
		</script>
		<?php
	}

	/**
	 * 渲染管理通知
	 */
	private function render_admin_notices(): void {
		$notices = get_transient( 'lao301redirects_notices' );
		if ( ! is_array( $notices ) || empty( $notices ) ) {
			return;
		}
		delete_transient( 'lao301redirects_notices' );
		foreach ( $notices as $notice ) {
			$type = $notice['type'] ?? 'info';
			$msg  = $notice['message'] ?? '';
			if ( '' !== $msg ) {
				echo '<div class="notice notice-' . esc_attr( $type ) . ' is-dismissible"><p>' . esc_html( $msg ) . '</p></div>';
			}
		}
	}

	/**
	 * 添加管理通知
	 *
	 * @param string $message 消息内容。
	 * @param string $type    类型：success, error, warning, info。
	 */
	private function add_admin_notice( string $message, string $type = 'info' ): void {
		$notices   = get_transient( 'lao301redirects_notices' ) ?: [];
		$notices[] = [ 'message' => $message, 'type' => $type ];
		set_transient( 'lao301redirects_notices', $notices, 30 );
	}

	/**
	 * 获取管理页面 URL
	 *
	 * @return string
	 */
	private function get_admin_url(): string {
		return admin_url( 'options-general.php?page=lao301redirects' );
	}

	/**
	 * 获取重定向列表
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function get_redirects(): array {
		$redirects = get_option( LAO301REDIRECTS_OPTION_KEY, [] );
		return is_array( $redirects ) ? $redirects : [];
	}

	/**
	 * 清理源 URL
	 *
	 * @param string $source 源路径。
	 * @return string
	 */
	private function sanitize_source( string $source ): string {
		$source = trim( $source );
		$source = preg_replace( '#^/+|/+$#', '', $source );
		return is_string( $source ) ? $source : '';
	}

	/**
	 * 清理目标 URL（支持外部链接和站内路径）
	 *
	 * @param string $target 目标 URL。
	 * @return string
	 */
	private function sanitize_target( string $target ): string {
		$target = trim( $target );
		if ( '' === $target ) {
			return '';
		}
		if ( str_starts_with( $target, '/' ) ) {
			return '/' . trim( $target, '/' );
		}
		$sanitized = esc_url_raw( $target );
		return is_string( $sanitized ) && '' !== $sanitized ? $sanitized : '';
	}

	/**
	 * 获取用于显示的完整目标 URL
	 *
	 * @param string $target 存储的目标 URL。
	 * @return string
	 */
	private function get_target_display_url( string $target ): string {
		if ( str_starts_with( $target, '/' ) ) {
			return home_url( $target );
		}
		return $target;
	}

	/**
	 * 验证 URL 格式
	 *
	 * @param string $url URL 字符串。
	 * @return bool
	 */
	private function is_valid_url( string $url ): bool {
		if ( '' === $url ) {
			return false;
		}
		if ( str_starts_with( $url, '/' ) ) {
			return true;
		}
		return filter_var( $url, FILTER_VALIDATE_URL ) !== false;
	}

	/**
	 * 生成唯一 ID
	 *
	 * @return string
	 */
	private function generate_id(): string {
		return 'r' . wp_generate_password( 12, false );
	}

	/**
	 * 截断 URL 显示
	 *
	 * @param string $url   URL。
	 * @param int    $length 最大长度。
	 * @return string
	 */
	private function truncate_url( string $url, int $length = 50 ): string {
		if ( strlen( $url ) <= $length ) {
			return $url;
		}
		return substr( $url, 0, $length - 3 ) . '...';
	}
}
