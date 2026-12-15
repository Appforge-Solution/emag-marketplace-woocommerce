<?php
/**
 * Platform enum for supported eMAG / Fashion Days marketplaces.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Enums;

/**
 * Identifies a supported marketplace and exposes its per-country metadata.
 */
enum Platform: string {

	case RO    = 'emag_ro';
	case BG    = 'emag_bg';
	case HU    = 'emag_hu';
	case FD_RO = 'fd_ro';
	case FD_BG = 'fd_bg';

	/**
	 * Public marketplace URL (seller-facing UI).
	 *
	 * @return string
	 */
	public function marketplaceUrl(): string {
		return match ( $this ) {
			self::RO    => 'https://marketplace.emag.ro',
			self::BG    => 'https://marketplace.emag.bg',
			self::HU    => 'https://marketplace.emag.hu',
			self::FD_RO => 'https://marketplace-ro.fashiondays.com',
			self::FD_BG => 'https://marketplace-bg.fashiondays.com',
		};
	}

	/**
	 * Base URL of the marketplace REST API.
	 *
	 * @return string
	 */
	public function apiUrl(): string {
		return match ( $this ) {
			self::RO    => 'https://marketplace-api.emag.ro/api-3',
			self::BG    => 'https://marketplace-api.emag.bg/api-3',
			self::HU    => 'https://marketplace-api.emag.hu/api-3',
			self::FD_RO => 'https://marketplace-ro-api.fashiondays.com/api-3',
			self::FD_BG => 'https://marketplace-bg-api.fashiondays.com/api-3',
		};
	}

	/**
	 * WordPress-style locale identifier for the platform.
	 *
	 * @return string
	 */
	public function locale(): string {
		return match ( $this ) {
			self::RO, self::FD_RO => 'ro_RO',
			self::BG, self::FD_BG => 'bg_BG',
			self::HU              => 'hu_HU',
		};
	}

	/**
	 * Default currency used by the platform.
	 *
	 * Bulgaria switches to EUR from 2026-01-01 per eMAG docs.
	 *
	 * @return Currency
	 */
	public function defaultCurrency(): Currency {
		return match ( $this ) {
			self::RO, self::FD_RO => Currency::RON,
			self::HU              => Currency::HUF,
			self::BG, self::FD_BG => Currency::EUR,
		};
	}

	/**
	 * Human-readable label for display in the admin UI.
	 *
	 * @return string
	 */
	public function label(): string {
		return match ( $this ) {
			self::RO    => 'eMAG Romania',
			self::BG    => 'eMAG Bulgaria',
			self::HU    => 'eMAG Hungary',
			self::FD_RO => 'Fashion Days Romania',
			self::FD_BG => 'Fashion Days Bulgaria',
		};
	}
}
