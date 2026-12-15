<?php
/**
 * Admin submenu for mapping WC categories to eMAG categories.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Catalog\Admin;

use AppForge\EmagWooCommerce\Accounts\AccountRepository;
use AppForge\EmagWooCommerce\Admin\Capabilities;
use AppForge\EmagWooCommerce\Admin\Menu;
use AppForge\EmagWooCommerce\Catalog\CategoryMapping;
use AppForge\EmagWooCommerce\Catalog\CategoryMappingRepository;

/**
 * Renders the category mapping admin page.
 *
 * phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Accesses readonly DTO properties.
 */
final class CategoryMappingPage {

	/**
	 * Submenu slug.
	 *
	 * @var string
	 */
	public const SLUG = 'emag-marketplace-category-map';

	/**
	 * Admin-post action: save a mapping.
	 *
	 * @var string
	 */
	public const ACTION_SAVE = 'emag_save_category_mapping';

	/**
	 * Admin-post action: delete a mapping.
	 *
	 * @var string
	 */
	public const ACTION_DELETE = 'emag_delete_category_mapping';

	/**
	 * Construct the page.
	 *
	 * @param CategoryMappingRepository $repository Mapping repository.
	 * @param AccountRepository         $accounts   Accounts repository.
	 */
	public function __construct(
		private readonly CategoryMappingRepository $repository,
		private readonly AccountRepository $accounts,
	) {
	}

	/**
	 * Register the submenu.
	 *
	 * @return void
	 */
	public function register(): void {
		add_submenu_page(
			Menu::SLUG,
			__( 'Category mapping', 'emag-marketplace-woocommerce' ),
			__( 'Category mapping', 'emag-marketplace-woocommerce' ),
			Capabilities::CAP,
			self::SLUG,
			array( $this, 'render' )
		);
	}

	/**
	 * Render the page.
	 *
	 * @return void
	 */
	public function render(): void {
		if ( ! current_user_can( Capabilities::CAP ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'emag-marketplace-woocommerce' ) );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only action router.
		$action = isset( $_GET['action'] ) && is_scalar( $_GET['action'] )
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only action router.
			? sanitize_text_field( wp_unslash( (string) $_GET['action'] ) )
			: '';

		if ( 'new' === $action ) {
			$this->renderForm( null );
			return;
		}
		if ( 'edit' === $action ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only action router.
			$id_raw = isset( $_GET['id'] ) && is_scalar( $_GET['id'] ) ? (int) sanitize_text_field( wp_unslash( (string) $_GET['id'] ) ) : 0;
			$this->renderForm( $id_raw > 0 ? $id_raw : null );
			return;
		}

		$this->renderList();
	}

	/**
	 * Render the list of existing mappings.
	 *
	 * @return void
	 */
	private function renderList(): void {
		echo '<div class="wrap">';
		echo '<h1>' . esc_html__( 'Category mapping', 'emag-marketplace-woocommerce' );
		$new_url = add_query_arg(
			array(
				'page'   => self::SLUG,
				'action' => 'new',
			),
			admin_url( 'admin.php' )
		);
		echo ' <a href="' . esc_url( $new_url ) . '" class="page-title-action">'
			. esc_html__( 'Add mapping', 'emag-marketplace-woocommerce' ) . '</a>';
		echo '</h1>';

		echo '<table class="widefat striped">';
		echo '<thead><tr>';
		echo '<th>' . esc_html__( 'Account', 'emag-marketplace-woocommerce' ) . '</th>';
		echo '<th>' . esc_html__( 'WC term', 'emag-marketplace-woocommerce' ) . '</th>';
		echo '<th>' . esc_html__( 'eMAG category', 'emag-marketplace-woocommerce' ) . '</th>';
		echo '<th>' . esc_html__( 'Family type', 'emag-marketplace-woocommerce' ) . '</th>';
		echo '<th>' . esc_html__( 'Actions', 'emag-marketplace-woocommerce' ) . '</th>';
		echo '</tr></thead><tbody>';

		foreach ( $this->accounts->all() as $account ) {
			$account_id = $account->id;
			if ( null === $account_id ) {
				continue;
			}
			foreach ( $this->repository->allByAccount( $account_id ) as $mapping ) {
				echo '<tr>';
				echo '<td>' . esc_html( $account->name ) . '</td>';
				echo '<td>' . esc_html( (string) $mapping->wcTermId ) . '</td>';
				echo '<td>' . esc_html( (string) $mapping->emagCategoryId ) . '</td>';
				echo '<td>' . esc_html( null !== $mapping->familyTypeId ? (string) $mapping->familyTypeId : '—' ) . '</td>';
				echo '<td>';
				$this->renderRowActions( $mapping );
				echo '</td>';
				echo '</tr>';
			}
		}

		echo '</tbody></table>';
		echo '</div>';
	}

	/**
	 * Render per-row action links for a mapping.
	 *
	 * @param CategoryMapping $mapping Mapping.
	 *
	 * @return void
	 */
	private function renderRowActions( CategoryMapping $mapping ): void {
		$edit_url   = add_query_arg(
			array(
				'page'   => self::SLUG,
				'action' => 'edit',
				'id'     => $mapping->id,
			),
			admin_url( 'admin.php' )
		);
		$delete_url = wp_nonce_url(
			add_query_arg(
				array(
					'action' => self::ACTION_DELETE,
					'id'     => $mapping->id,
				),
				admin_url( 'admin-post.php' )
			),
			self::ACTION_DELETE
		);

		echo '<a href="' . esc_url( $edit_url ) . '">' . esc_html__( 'Edit', 'emag-marketplace-woocommerce' ) . '</a> | ';
		echo '<a href="' . esc_url( $delete_url ) . '" onclick="return confirm(\''
			. esc_js( __( 'Delete this mapping?', 'emag-marketplace-woocommerce' ) ) . '\');">'
			. esc_html__( 'Delete', 'emag-marketplace-woocommerce' ) . '</a>';
	}

	/**
	 * Render the mapping form (new or edit).
	 *
	 * @param int|null $id Existing mapping id.
	 *
	 * @return void
	 */
	private function renderForm( ?int $id ): void {
		$mapping = null !== $id ? $this->findMapping( $id ) : null;

		echo '<div class="wrap">';
		echo '<h1>' . esc_html(
			null === $mapping
				? __( 'Add category mapping', 'emag-marketplace-woocommerce' )
				: __( 'Edit category mapping', 'emag-marketplace-woocommerce' )
		) . '</h1>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( self::ACTION_SAVE );
		echo '<input type="hidden" name="action" value="' . esc_attr( self::ACTION_SAVE ) . '" />';
		echo '<input type="hidden" name="id" value="' . esc_attr( (string) ( $mapping->id ?? '' ) ) . '" />';

		echo '<table class="form-table"><tbody>';
		$this->formRow(
			'account_id',
			__( 'Account', 'emag-marketplace-woocommerce' ),
			$this->renderAccountSelect( $mapping )
		);
		$this->formRow(
			'wc_term_id',
			__( 'WC product category term id', 'emag-marketplace-woocommerce' ),
			'<input type="number" class="regular-text" id="wc_term_id" name="wc_term_id" value="'
				. esc_attr( null !== $mapping ? (string) $mapping->wcTermId : '' ) . '" required />'
		);
		$this->formRow(
			'emag_category_id',
			__( 'eMAG category id', 'emag-marketplace-woocommerce' ),
			'<input type="number" class="regular-text" id="emag_category_id" name="emag_category_id" value="'
				. esc_attr( null !== $mapping ? (string) $mapping->emagCategoryId : '' ) . '" required />'
		);
		$this->formRow(
			'family_type_id',
			__( 'Family type id (optional)', 'emag-marketplace-woocommerce' ),
			'<input type="number" class="regular-text" id="family_type_id" name="family_type_id" value="'
				. esc_attr( null !== $mapping && null !== $mapping->familyTypeId ? (string) $mapping->familyTypeId : '' ) . '" />'
		);
		$existing_json = null !== $mapping
			? (string) wp_json_encode( $mapping->characteristicMappingJson )
			: '{}';
		$this->formRow(
			'characteristic_mapping_json',
			__( 'Characteristic mapping JSON', 'emag-marketplace-woocommerce' ),
			'<textarea rows="10" cols="60" id="characteristic_mapping_json" name="characteristic_mapping_json">'
				. esc_textarea( $existing_json ) . '</textarea>'
			. '<p class="description">'
			. esc_html__( 'A JSON object keyed by eMAG characteristic id. Each value is a rule {type, key?, value?, taxonomy?, tag?}.', 'emag-marketplace-woocommerce' )
			. '</p>'
		);
		echo '</tbody></table>';

		submit_button( __( 'Save mapping', 'emag-marketplace-woocommerce' ) );
		echo '</form>';
		echo '</div>';
	}

	/**
	 * Render a form row wrapper.
	 *
	 * @param string $id    Field id.
	 * @param string $label Label text.
	 * @param string $field Field HTML (already escaped).
	 *
	 * @return void
	 */
	private function formRow( string $id, string $label, string $field ): void {
		echo '<tr>';
		echo '<th scope="row"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label></th>';
		echo '<td>' . $field . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Field HTML is pre-escaped by the caller.
		echo '</tr>';
	}

	/**
	 * Render the account <select> element.
	 *
	 * @param CategoryMapping|null $mapping Current mapping.
	 *
	 * @return string
	 */
	private function renderAccountSelect( ?CategoryMapping $mapping ): string {
		$current_id = null !== $mapping ? $mapping->accountId : 0;
		$html       = '<select id="account_id" name="account_id" required>';
		foreach ( $this->accounts->all() as $account ) {
			$id       = $account->id;
			$selected = ( null !== $id && $current_id === $id ) ? ' selected' : '';
			$html    .= '<option value="' . esc_attr( (string) $id ) . '"' . esc_attr( $selected ) . '>'
				. esc_html( $account->name ) . '</option>';
		}
		$html .= '</select>';
		return $html;
	}

	/**
	 * Look up a mapping by id across accounts.
	 *
	 * @param int $id Mapping id.
	 *
	 * @return CategoryMapping|null
	 */
	private function findMapping( int $id ): ?CategoryMapping {
		foreach ( $this->accounts->all() as $account ) {
			$account_id = $account->id;
			if ( null === $account_id ) {
				continue;
			}
			foreach ( $this->repository->allByAccount( $account_id ) as $mapping ) {
				if ( $mapping->id === $id ) {
					return $mapping;
				}
			}
		}
		return null;
	}

	/**
	 * Handle the save admin-post action.
	 *
	 * @return void
	 */
	public function handleSave(): void {
		if ( ! current_user_can( Capabilities::CAP ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'emag-marketplace-woocommerce' ) );
		}
		check_admin_referer( self::ACTION_SAVE );

		$id               = $this->requestInt( 'id' );
		$account_id       = $this->requestInt( 'account_id' );
		$wc_term_id       = $this->requestInt( 'wc_term_id' );
		$emag_category_id = $this->requestInt( 'emag_category_id' );
		$family_raw       = $this->requestInt( 'family_type_id' );
		$family_id        = 0 === $family_raw ? null : $family_raw;

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified above.
		$raw_json = isset( $_POST['characteristic_mapping_json'] ) && is_scalar( $_POST['characteristic_mapping_json'] )
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified above.
			? sanitize_textarea_field( wp_unslash( (string) $_POST['characteristic_mapping_json'] ) )
			: '{}';
		$parsed = json_decode( $raw_json, true );
		/** @var array<string, mixed> $rules */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort
		$rules = is_array( $parsed ) ? $parsed : array();

		$mapping = new CategoryMapping(
			$id > 0 ? $id : null,
			$account_id,
			$wc_term_id,
			$emag_category_id,
			$rules,
			$family_id,
			null,
			null,
		);

		$this->repository->save( $mapping );
		$this->redirectBack( 'mapping_saved' );
	}

	/**
	 * Handle the delete admin-post action.
	 *
	 * @return void
	 */
	public function handleDelete(): void {
		if ( ! current_user_can( Capabilities::CAP ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'emag-marketplace-woocommerce' ) );
		}
		check_admin_referer( self::ACTION_DELETE );

		$id = $this->requestInt( 'id' );
		if ( $id > 0 ) {
			$this->repository->delete( $id );
		}
		$this->redirectBack( 'mapping_deleted' );
	}

	/**
	 * Read an int value from POST or GET.
	 *
	 * @param string $key Field name.
	 *
	 * @return int
	 */
	private function requestInt( string $key ): int {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.NonceVerification.Recommended -- Nonce verified by caller.
		$raw = isset( $_POST[ $key ] ) && is_scalar( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( (string) $_POST[ $key ] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Checked by the action handler before requestInt().
		if ( '' === $raw && isset( $_GET[ $key ] ) && is_scalar( $_GET[ $key ] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Checked by the action handler before requestInt().
			$raw = sanitize_text_field( wp_unslash( (string) $_GET[ $key ] ) );
		}
		if ( ! is_scalar( $raw ) ) {
			return 0;
		}
		return (int) $raw;
	}

	/**
	 * Redirect back to the list screen.
	 *
	 * @param string $notice Notice key.
	 *
	 * @return void
	 */
	private function redirectBack( string $notice ): void {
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
}
