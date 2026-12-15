<?php
/**
 * Admin submenu for viewing and refreshing the eMAG reference cache.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Admin;

use wpdb;

/**
 * Renders the Reference cache submenu and handles its refresh action.
 *
 * The page lists the 200 most recent cache entries for every account,
 * joined with the accounts table so operators can see which payloads
 * were last fetched and when they expire. Each row exposes a Refresh
 * action that enqueues a one-shot Action Scheduler job against the
 * existing `emag/sync/reference_cache` hook.
 *
 * phpcs:disable WordPress.DB.DirectDatabaseQuery -- Custom table requires direct wpdb access; no WP cache applies.
 * phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table names are composed from $wpdb->prefix, not user input.
 */
final class ReferenceCachePage {

	/**
	 * Submenu slug for the Reference cache screen.
	 *
	 * @var string
	 */
	public const SLUG = 'emag-marketplace-reference-cache';

	/**
	 * Admin-post action name for the per-row Refresh button.
	 *
	 * @var string
	 */
	public const ACTION_REFRESH = 'emag_refresh_reference_cache';

	/**
	 * Action Scheduler hook used to schedule the background refresh.
	 *
	 * @var string
	 */
	public const HOOK_SYNC = 'emag/sync/reference_cache';

	/**
	 * Action Scheduler group for reference-cache jobs.
	 *
	 * @var string
	 */
	public const GROUP = 'emag-reference-cache';

	/**
	 * Database handle.
	 *
	 * @var wpdb
	 */
	private wpdb $wpdb;

	/**
	 * Construct the page.
	 *
	 * @param wpdb $wpdb Database handle.
	 */
	public function __construct( wpdb $wpdb ) {
		$this->wpdb = $wpdb;
	}

	/**
	 * Register the submenu under the top-level eMAG Marketplace menu.
	 *
	 * @return void
	 */
	public function register(): void {
		add_submenu_page(
			Menu::SLUG,
			__( 'Reference cache', 'emag-marketplace-woocommerce' ),
			__( 'Reference cache', 'emag-marketplace-woocommerce' ),
			Capabilities::CAP,
			self::SLUG,
			array( $this, 'render' )
		);
	}

	/**
	 * Render the Reference cache screen.
	 *
	 * @return void
	 */
	public function render(): void {
		if ( ! current_user_can( Capabilities::CAP ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'emag-marketplace-woocommerce' ) );
		}

		$rows = $this->fetchRows();

		echo '<div class="wrap">';
		echo '<h1>' . esc_html__( 'eMAG Reference cache', 'emag-marketplace-woocommerce' ) . '</h1>';
		$this->renderNotice();

		if ( array() === $rows ) {
			echo '<p>' . esc_html__( 'No cached reference data yet.', 'emag-marketplace-woocommerce' ) . '</p>';
			echo '</div>';
			return;
		}

		echo '<table class="widefat striped">';
		echo '<thead><tr>';
		echo '<th>' . esc_html__( 'Account', 'emag-marketplace-woocommerce' ) . '</th>';
		echo '<th>' . esc_html__( 'Type', 'emag-marketplace-woocommerce' ) . '</th>';
		echo '<th>' . esc_html__( 'Key', 'emag-marketplace-woocommerce' ) . '</th>';
		echo '<th>' . esc_html__( 'Fetched at', 'emag-marketplace-woocommerce' ) . '</th>';
		echo '<th>' . esc_html__( 'Expires at', 'emag-marketplace-woocommerce' ) . '</th>';
		echo '<th>' . esc_html__( 'Actions', 'emag-marketplace-woocommerce' ) . '</th>';
		echo '</tr></thead><tbody>';

		foreach ( $rows as $row ) {
			$account_id_raw   = $row['account_id'] ?? 0;
			$account_name_raw = $row['account_name'] ?? '';
			$type_raw         = $row['type'] ?? '';
			$cache_key_raw    = $row['cache_key'] ?? '';
			$fetched_at_raw   = $row['fetched_at'] ?? '';
			$expires_at_raw   = $row['expires_at'] ?? '';

			$account_id   = is_scalar( $account_id_raw ) ? (int) $account_id_raw : 0;
			$account_name = is_scalar( $account_name_raw ) ? (string) $account_name_raw : '';
			$type         = is_scalar( $type_raw ) ? (string) $type_raw : '';
			$cache_key    = is_scalar( $cache_key_raw ) ? (string) $cache_key_raw : '';
			$fetched_at   = is_scalar( $fetched_at_raw ) ? (string) $fetched_at_raw : '';
			$expires_at   = is_scalar( $expires_at_raw ) ? (string) $expires_at_raw : '';

			echo '<tr>';
			echo '<td>' . esc_html( $account_name ) . '</td>';
			echo '<td>' . esc_html( $type ) . '</td>';
			echo '<td>' . esc_html( $cache_key ) . '</td>';
			echo '<td>' . esc_html( $fetched_at ) . '</td>';
			echo '<td>' . esc_html( $expires_at ) . '</td>';
			echo '<td>';
			$this->renderRefreshForm( $account_id );
			echo '</td>';
			echo '</tr>';
		}
		echo '</tbody></table>';
		echo '</div>';
	}

	/**
	 * Handle the Refresh admin-post action.
	 *
	 * @return void
	 */
	public function handleRefresh(): void {
		if ( ! current_user_can( Capabilities::CAP ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'emag-marketplace-woocommerce' ) );
		}
		check_admin_referer( self::ACTION_REFRESH );

		$id_raw = isset( $_POST['account_id'] ) && is_string( $_POST['account_id'] )
			? sanitize_text_field( wp_unslash( $_POST['account_id'] ) )
			: '';
		$id     = '' !== $id_raw ? (int) $id_raw : 0;

		if ( $id > 0 && function_exists( 'as_enqueue_async_action' ) ) {
			as_enqueue_async_action( self::HOOK_SYNC, array( $id ), self::GROUP );
		}

		$url = add_query_arg(
			array(
				'page'   => self::SLUG,
				'notice' => 'refresh_queued',
			),
			admin_url( 'admin.php' )
		);
		wp_safe_redirect( $url );
		exit;
	}

	/**
	 * Render a POST form with nonce for the per-row Refresh action.
	 *
	 * @param int $account_id Target account primary key.
	 *
	 * @return void
	 */
	private function renderRefreshForm( int $account_id ): void {
		$action_url = admin_url( 'admin-post.php' );
		echo '<form method="post" action="' . esc_url( $action_url ) . '" style="display:inline">';
		wp_nonce_field( self::ACTION_REFRESH );
		echo '<input type="hidden" name="action" value="' . esc_attr( self::ACTION_REFRESH ) . '" />';
		echo '<input type="hidden" name="account_id" value="' . esc_attr( (string) $account_id ) . '" />';
		echo '<button type="submit" class="button button-secondary">' . esc_html__( 'Refresh', 'emag-marketplace-woocommerce' ) . '</button>';
		echo '</form>';
	}

	/**
	 * Render the admin notice for the refresh action, if any.
	 *
	 * @return void
	 */
	private function renderNotice(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display-only query arg.
		$notice = isset( $_GET['notice'] ) && is_string( $_GET['notice'] )
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display-only query arg.
			? sanitize_text_field( wp_unslash( $_GET['notice'] ) )
			: '';

		if ( 'refresh_queued' !== $notice ) {
			return;
		}

		echo '<div class="notice notice-success"><p>' . esc_html__( 'Refresh scheduled. The cache will be updated shortly.', 'emag-marketplace-woocommerce' ) . '</p></div>';
	}

	/**
	 * Fetch the 200 most recent cache rows joined against the accounts table.
	 *
	 * @return list<array<string, mixed>>
	 */
	private function fetchRows(): array {
		$cache    = $this->wpdb->prefix . 'emag_reference_cache';
		$accounts = $this->wpdb->prefix . 'emag_accounts';

		$sql = $this->wpdb->prepare(
			'SELECT c.id, c.account_id, a.name AS account_name, c.type, c.cache_key, c.fetched_at, c.expires_at '
			. 'FROM %i c LEFT JOIN %i a ON a.id = c.account_id '
			. 'ORDER BY c.fetched_at DESC LIMIT 200',
			$cache,
			$accounts
		);

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Query is a literal SELECT with no user input; table names are prefix-scoped.
		$rows = $this->wpdb->get_results( $sql, ARRAY_A );

		if ( ! is_array( $rows ) ) {
			return array();
		}

		$out = array();
		foreach ( $rows as $row ) {
			if ( is_array( $row ) ) {
				// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline @var narrows the row shape.
				/** @var array<string, mixed> $row */
				$out[] = $row;
			}
		}
		return $out;
	}
}
