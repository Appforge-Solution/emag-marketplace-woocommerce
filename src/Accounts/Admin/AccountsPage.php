<?php
/**
 * Accounts admin submenu page with CRUD and list table.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Accounts\Admin;

use AppForge\EmagWooCommerce\Accounts\Account;
use AppForge\EmagWooCommerce\Accounts\AccountRepository;
use AppForge\EmagWooCommerce\Admin\Capabilities;
use AppForge\EmagWooCommerce\Admin\Menu;
use AppForge\EmagWooCommerce\Api\ApiClient\EmagApiClientFactory;
use AppForge\EmagWooCommerce\Enums\Platform;
use AppForge\EmagWooCommerce\Exceptions\ApiException;
use AppForge\EmagWooCommerce\Support\LoggerInterface;

/**
 * Renders the Accounts submenu and handles its admin-post actions.
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Accesses readonly Account DTO properties.
 */
final class AccountsPage {

	/**
	 * Submenu slug for the Accounts screen.
	 *
	 * @var string
	 */
	public const SLUG = 'emag-marketplace-accounts';

	/**
	 * Admin-post action: save (create or update) an account.
	 *
	 * @var string
	 */
	public const ACTION_SAVE = 'emag_save_account';

	/**
	 * Admin-post action: delete an account.
	 *
	 * @var string
	 */
	public const ACTION_DELETE = 'emag_delete_account';

	/**
	 * Admin-post action: test an account's API connection (stub).
	 *
	 * @var string
	 */
	public const ACTION_TEST_CONNECTION = 'emag_test_connection';

	/**
	 * Accounts repository used by all operations.
	 *
	 * @var AccountRepository
	 */
	private AccountRepository $repository;

	/**
	 * API client factory used to back the Test connection action.
	 *
	 * @var EmagApiClientFactory
	 */
	private EmagApiClientFactory $client_factory;

	/**
	 * Logger used when the test-connection call fails.
	 *
	 * @var LoggerInterface
	 */
	private LoggerInterface $logger;

	/**
	 * Construct the page.
	 *
	 * @param AccountRepository    $repository     Accounts repository.
	 * @param EmagApiClientFactory $client_factory Factory used to build per-account clients.
	 * @param LoggerInterface      $logger         Logger for test-connection failures.
	 */
	public function __construct(
		AccountRepository $repository,
		EmagApiClientFactory $client_factory,
		LoggerInterface $logger
	) {
		$this->repository     = $repository;
		$this->client_factory = $client_factory;
		$this->logger         = $logger;
	}

	/**
	 * Register the submenu under the top-level eMAG Marketplace menu.
	 *
	 * @return void
	 */
	public function register(): void {
		add_submenu_page(
			Menu::SLUG,
			__( 'Accounts', 'emag-marketplace-woocommerce' ),
			__( 'Accounts', 'emag-marketplace-woocommerce' ),
			Capabilities::CAP,
			self::SLUG,
			array( $this, 'render' )
		);
	}

	/**
	 * Render the current screen based on the `action` query arg.
	 *
	 * @return void
	 */
	public function render(): void {
		if ( ! current_user_can( Capabilities::CAP ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'emag-marketplace-woocommerce' ) );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only action router for a display-only screen.
		$action = isset( $_GET['action'] ) && is_string( $_GET['action'] )
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only action router for a display-only screen.
			? sanitize_text_field( wp_unslash( $_GET['action'] ) )
			: '';

		echo '<div class="wrap">';
		echo '<h1 class="wp-heading-inline">' . esc_html__( 'eMAG Accounts', 'emag-marketplace-woocommerce' ) . '</h1>';

		if ( 'new' === $action || 'edit' === $action ) {
			$add_url = add_query_arg( array( 'page' => self::SLUG ), admin_url( 'admin.php' ) );
			echo ' <a href="' . esc_url( $add_url ) . '" class="page-title-action">' . esc_html__( 'Back to list', 'emag-marketplace-woocommerce' ) . '</a>';
			echo '<hr class="wp-header-end" />';

			$this->renderNotice();
			$this->renderForm( $action );
		} else {
			$add_url = add_query_arg(
				array(
					'page'   => self::SLUG,
					'action' => 'new',
				),
				admin_url( 'admin.php' )
			);
			echo ' <a href="' . esc_url( $add_url ) . '" class="page-title-action">' . esc_html__( 'Add account', 'emag-marketplace-woocommerce' ) . '</a>';
			echo '<hr class="wp-header-end" />';

			$this->renderNotice();
			$this->renderList();
		}

		echo '</div>';
	}

	/**
	 * Handle the save admin-post action.
	 *
	 * @return void
	 */
	public function handleSave(): void {
		$this->assertCapability();
		check_admin_referer( self::ACTION_SAVE );

		$id_raw = isset( $_POST['id'] ) && is_string( $_POST['id'] ) ? sanitize_text_field( wp_unslash( $_POST['id'] ) ) : '';
		$id     = '' !== $id_raw ? (int) $id_raw : null;
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Validate UTF-8 and control characters without rewriting opaque passwords.
		$password = isset( $_POST['password'] ) && is_string( $_POST['password'] ) ? wp_check_invalid_utf8( wp_unslash( $_POST['password'] ) ) : '';

		$language = $this->postNullableString( 'source_language' );
		if ( ( null === $id && '' === $password ) || preg_match( '/[\x00-\x1F\x7F]/', $password )
			|| ( null !== $language && ! in_array( $language, array( 'en_GB', 'ro_RO', 'pl_PL', 'bg_BG', 'hu_HU', 'de_DE', 'it_IT', 'fr_FR', 'es_ES', 'nl_NL', 'cs_CZ', 'ru_RU', 'el_GR', 'lt_LT', 'sk_SK', 'uk_UA' ), true ) ) ) {
			wp_die( esc_html__( 'Check the API password and source language.', 'emag-marketplace-woocommerce' ) );
		}
		$account = new Account(
			$id,
			$this->postString( 'name' ),
			$this->postPlatform(),
			$this->postString( 'username' ),
			$password,
			$this->postBool( 'is_active' ),
			$this->postNullableInt( 'default_vat_id' ),
			min( 255, max( 0, $this->postInt( 'default_handling_time', 1 ) ) ),
			$language,
			$this->postStringOrDefault( 'timezone', 'UTC' ),
			null,
			null
		);

		if ( null === $id ) {
			$this->repository->create( $account );
		} elseif ( '' === $password ) {
			$this->repository->updateWithoutPassword( $account );
		} else {
			$this->repository->update( $account );
		}

		$this->redirectWithNotice( 'saved' );
	}

	/**
	 * Handle the delete admin-post action.
	 *
	 * @return void
	 */
	public function handleDelete(): void {
		$this->assertCapability();
		check_admin_referer( self::ACTION_DELETE );

		$id_raw = isset( $_POST['id'] ) && is_string( $_POST['id'] )
			? sanitize_text_field( wp_unslash( $_POST['id'] ) )
			: ( isset( $_GET['id'] ) && is_string( $_GET['id'] )
				? sanitize_text_field( wp_unslash( $_GET['id'] ) )
				: '' );

		$id = '' !== $id_raw ? (int) $id_raw : 0;

		if ( $id > 0 ) {
			$this->repository->delete( $id );
		}

		$this->redirectWithNotice( 'deleted' );
	}

	/**
	 * Handle the test-connection admin-post action.
	 *
	 * Makes a minimal `category/read` call against the selected account and
	 * redirects back to the Accounts page with an `ok` or `err` notice slug.
	 *
	 * @return void
	 */
	public function handleTestConnection(): void {
		$this->assertCapability();
		check_admin_referer( self::ACTION_TEST_CONNECTION );

		$id_raw = isset( $_POST['id'] ) && is_string( $_POST['id'] )
			? sanitize_text_field( wp_unslash( $_POST['id'] ) )
			: ( isset( $_GET['id'] ) && is_string( $_GET['id'] ) ? sanitize_text_field( wp_unslash( $_GET['id'] ) ) : '' );
		$id     = '' !== $id_raw ? (int) $id_raw : 0;

		$account = $id > 0 ? $this->repository->find( $id ) : null;
		if ( ! $account instanceof Account ) {
			$this->redirectWithNotice( 'tested_err' );
			return;
		}

		try {
			$client = $this->client_factory->forAccount( $account->forConnectionTest() );
			$client->request(
				'category',
				'read',
				array(
					'currentPage'  => 1,
					'itemsPerPage' => 1,
				)
			);
			$this->redirectWithNotice( 'tested_ok' );
		} catch ( ApiException $e ) {
			$this->logger->warning(
				'eMAG test connection failed',
				array(
					'account_id' => $account->id,
					'error'      => $e->getMessage(),
				)
			);
			$this->redirectWithNotice( 'tested_err' );
		}
	}

	/**
	 * Render the list view using {@see AccountsListTable}.
	 *
	 * @return void
	 */
	private function renderList(): void {
		$table = new AccountsListTable( $this->repository );
		$table->prepare_items();
		echo '<form method="get">';
		echo '<input type="hidden" name="page" value="' . esc_attr( self::SLUG ) . '" />';
		$table->display();
		echo '</form>';
	}

	/**
	 * Render the create/edit account form.
	 *
	 * @param string $action Either "new" or "edit".
	 *
	 * @return void
	 */
	private function renderForm( string $action ): void {
		$account = null;
		if ( 'edit' === $action ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only query arg driving form population.
			$id_raw = isset( $_GET['id'] ) && is_string( $_GET['id'] )
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only query arg driving form population.
				? sanitize_text_field( wp_unslash( $_GET['id'] ) )
				: '';
			$id      = '' !== $id_raw ? (int) $id_raw : 0;
			$account = $id > 0 ? $this->repository->find( $id ) : null;
		}

		$action_url = admin_url( 'admin-post.php' );
		$name       = null !== $account ? $account->name : '';
		$username   = null !== $account ? $account->username : '';
		$platform   = null !== $account ? $account->platform : Platform::RO;
		$is_active  = null !== $account ? $account->isActive : false;
		$vat        = null !== $account ? (string) ( $account->defaultVatId ?? '' ) : '';
		$handling   = null !== $account ? (string) $account->defaultHandlingTime : '1';
		$lang       = null !== $account ? (string) ( $account->sourceLanguage ?? '' ) : '';
		$timezone   = null !== $account ? $account->timezone : 'UTC';

		echo '<form method="post" action="' . esc_url( $action_url ) . '">';
		wp_nonce_field( self::ACTION_SAVE );
		echo '<input type="hidden" name="action" value="' . esc_attr( self::ACTION_SAVE ) . '" />';
		if ( null !== $account && null !== $account->id ) {
			echo '<input type="hidden" name="id" value="' . esc_attr( (string) $account->id ) . '" />';
		}

		echo '<table class="form-table" role="presentation"><tbody>';

		echo '<tr><th scope="row"><label for="emag-account-name">' . esc_html__( 'Name', 'emag-marketplace-woocommerce' ) . '</label></th>';
		echo '<td><input id="emag-account-name" type="text" class="regular-text" name="name" value="' . esc_attr( $name ) . '" required /></td></tr>';

		echo '<tr><th scope="row"><label for="emag-account-platform">' . esc_html__( 'Platform', 'emag-marketplace-woocommerce' ) . '</label></th>';
		echo '<td><select id="emag-account-platform" name="platform">';
		foreach ( Platform::cases() as $case ) {
			echo '<option value="' . esc_attr( $case->value ) . '"' . selected( $case->value, $platform->value, false ) . '>' . esc_html( $case->label() ) . '</option>';
		}
		echo '</select></td></tr>';

		echo '<tr><th scope="row"><label for="emag-account-username">' . esc_html__( 'Username', 'emag-marketplace-woocommerce' ) . '</label></th>';
		echo '<td><input id="emag-account-username" type="text" class="regular-text" name="username" value="' . esc_attr( $username ) . '" required autocomplete="off" /></td></tr>';

		echo '<tr><th scope="row"><label for="emag-account-password">' . esc_html__( 'Password', 'emag-marketplace-woocommerce' ) . '</label></th>';
		echo '<td><input id="emag-account-password" type="password" class="regular-text" name="password" value="" autocomplete="new-password" />';
		if ( null !== $account ) {
			echo '<p class="description">' . esc_html__( 'leave blank to keep the existing password.', 'emag-marketplace-woocommerce' ) . '</p>';
		}
		echo '</td></tr>';

		echo '<tr><th scope="row">' . esc_html__( 'Active', 'emag-marketplace-woocommerce' ) . '</th>';
		echo '<td><label><input type="checkbox" name="is_active" value="1"' . checked( $is_active, true, false ) . ' /> ' . esc_html__( 'Sync with this account', 'emag-marketplace-woocommerce' ) . '</label></td></tr>';

		echo '<tr><th scope="row"><label for="emag-account-vat">' . esc_html__( 'Default VAT id', 'emag-marketplace-woocommerce' ) . '</label></th>';
		echo '<td><input id="emag-account-vat" type="number" name="default_vat_id" value="' . esc_attr( $vat ) . '" min="1" /></td></tr>';

		echo '<tr><th scope="row"><label for="emag-account-handling">' . esc_html__( 'Default handling time (days)', 'emag-marketplace-woocommerce' ) . '</label></th>';
		echo '<td><input id="emag-account-handling" type="number" name="default_handling_time" value="' . esc_attr( $handling ) . '" min="0" max="255" /></td></tr>';

		echo '<tr><th scope="row"><label for="emag-account-lang">' . esc_html__( 'Source language', 'emag-marketplace-woocommerce' ) . '</label></th>';
		echo '<td><input id="emag-account-lang" type="text" name="source_language" value="' . esc_attr( $lang ) . '" placeholder="ro_RO" /></td></tr>';

		echo '<tr><th scope="row"><label for="emag-account-timezone">' . esc_html__( 'Timezone', 'emag-marketplace-woocommerce' ) . '</label></th>';
		echo '<td><input id="emag-account-timezone" type="text" name="timezone" value="' . esc_attr( $timezone ) . '" placeholder="UTC" /></td></tr>';

		echo '</tbody></table>';
		echo '<p class="submit"><button type="submit" class="button button-primary">' . esc_html__( 'Save account', 'emag-marketplace-woocommerce' ) . '</button></p>';
		echo '</form>';
	}

	/**
	 * Render the admin notice, if any.
	 *
	 * @return void
	 */
	private function renderNotice(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only query arg driving a display-only notice.
		$notice = isset( $_GET['notice'] ) && is_string( $_GET['notice'] )
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only query arg driving a display-only notice.
			? sanitize_text_field( wp_unslash( $_GET['notice'] ) )
			: '';

		if ( '' === $notice ) {
			return;
		}

		$map = array(
			'saved'      => array( 'success', __( 'Account saved.', 'emag-marketplace-woocommerce' ) ),
			'deleted'    => array( 'success', __( 'Account deleted.', 'emag-marketplace-woocommerce' ) ),
			'tested_ok'  => array( 'success', __( 'Connection test succeeded.', 'emag-marketplace-woocommerce' ) ),
			'tested_err' => array( 'error', __( 'Connection test failed.', 'emag-marketplace-woocommerce' ) ),
			'error'      => array( 'error', __( 'Account operation failed.', 'emag-marketplace-woocommerce' ) ),
		);

		if ( ! isset( $map[ $notice ] ) ) {
			return;
		}

		$class   = 'notice notice-' . $map[ $notice ][0];
		$message = $map[ $notice ][1];

		echo '<div class="' . esc_attr( $class ) . '"><p>' . esc_html( $message ) . '</p></div>';
	}

	/**
	 * Capability guard used by every admin-post handler.
	 *
	 * @return void
	 */
	private function assertCapability(): void {
		if ( ! current_user_can( Capabilities::CAP ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'emag-marketplace-woocommerce' ) );
		}
	}

	/**
	 * Redirect back to the Accounts page carrying a notice slug.
	 *
	 * @param string $notice Notice slug rendered by {@see self::renderNotice()}.
	 *
	 * @return void
	 */
	private function redirectWithNotice( string $notice ): void {
		$url = add_query_arg(
			array(
				'page'   => self::SLUG,
				'notice' => $notice,
			),
			admin_url( 'admin.php' )
		);
		wp_safe_redirect( $url );
		exit;
	}

	/**
	 * Read a POST value as a trimmed string.
	 *
	 * @param string $key POST key.
	 *
	 * @return string
	 */
	private function postString( string $key ): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce is verified via check_admin_referer() in the calling handler.
		if ( ! isset( $_POST[ $key ] ) || ! is_string( $_POST[ $key ] ) ) {
			return '';
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce is verified via check_admin_referer() in the calling handler.
		return sanitize_text_field( wp_unslash( $_POST[ $key ] ) );
	}

	/**
	 * Read a POST value as a string with a fallback default.
	 *
	 * @param string $key      POST key.
	 * @param string $fallback Value returned when the key is absent or empty.
	 *
	 * @return string
	 */
	private function postStringOrDefault( string $key, string $fallback ): string {
		$value = $this->postString( $key );
		return '' !== $value ? $value : $fallback;
	}

	/**
	 * Read a POST value as a nullable string.
	 *
	 * @param string $key POST key.
	 *
	 * @return string|null
	 */
	private function postNullableString( string $key ): ?string {
		$value = $this->postString( $key );
		return '' === $value ? null : $value;
	}

	/**
	 * Validate the destination before sending credentials.
	 *
	 * @return Platform
	 */
	private function postPlatform(): Platform {
		$value    = $this->postString( 'platform' );
		$platform = Platform::tryFrom( $value );
		if ( null === $platform ) {
			wp_die( esc_html__( 'Choose a supported marketplace.', 'emag-marketplace-woocommerce' ) );
		}
		return $platform;
	}

	/**
	 * Read a POST value as a bool flag (checkbox).
	 *
	 * @param string $key POST key.
	 *
	 * @return bool
	 */
	private function postBool( string $key ): bool {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce is verified via check_admin_referer() in the calling handler.
		return ! empty( $_POST[ $key ] );
	}

	/**
	 * Read a POST value as an int, with a fallback.
	 *
	 * @param string $key      POST key.
	 * @param int    $fallback Value returned when the key is absent or non-numeric.
	 *
	 * @return int
	 */
	private function postInt( string $key, int $fallback ): int {
		$raw = $this->postString( $key );
		return '' !== $raw && is_numeric( $raw ) ? (int) $raw : $fallback;
	}

	/**
	 * Read a POST value as a nullable int.
	 *
	 * @param string $key POST key.
	 *
	 * @return int|null
	 */
	private function postNullableInt( string $key ): ?int {
		$raw = $this->postString( $key );
		return '' !== $raw && is_numeric( $raw ) ? (int) $raw : null;
	}
}
