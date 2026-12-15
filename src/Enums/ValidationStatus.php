<?php
/**
 * Product validation status enum mirroring eMAG API codes.
 *
 * @package AppForge\EmagWooCommerce
 */

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Enums;

/**
 * Product validation status codes per eMAG API v4.5.1.
 *
 * Labels are stored in English and translated at the presentation layer.
 */
enum ValidationStatus: int {

	case NotSent                         = -1;
	case Draft                           = 0;
	case MarketplaceValidation           = 1;
	case AwaitingBrand                   = 2;
	case AwaitingEan                     = 3;
	case InHumanValidation               = 4;
	case BrandRejected                   = 5;
	case EanRejected                     = 6;
	case Invalid                         = 8;
	case Approved                        = 9;
	case Blocked                         = 10;
	case InDocumentationUpdateValidation = 11;
	case UpdateRejected                  = 12;
	case WaitingForOffer                 = 13;
	case TranslationFailed               = 14;
	case Translating                     = 15;
	case TranslationPending              = 16;
	case PartialTranslation              = 17;

	/**
	 * Marketplace status label.
	 *
	 * @return string
	 */
	public function label(): string {
		return match ( $this ) {
			self::NotSent => 'Not sent',
			self::Draft => 'Draft',
			self::MarketplaceValidation => 'Awaiting marketplace validation',
			self::AwaitingBrand => 'Awaiting brand validation',
			self::AwaitingEan => 'Awaiting EAN validation',
			self::InHumanValidation => 'Awaiting documentation validation',
			self::BrandRejected => 'Brand rejected',
			self::EanRejected => 'EAN rejected',
			self::Invalid => 'Documentation rejected',
			self::Approved => 'Approved',
			self::Blocked => 'Blocked',
			self::InDocumentationUpdateValidation => 'Documentation update pending',
			self::UpdateRejected => 'Update rejected',
			self::WaitingForOffer => 'Waiting for saleable offer',
			self::TranslationFailed => 'Unsuccessful translation',
			self::Translating => 'Translation in progress',
			self::TranslationPending => 'Translation pending',
			self::PartialTranslation => 'Partial translation',
		};
	}
}
