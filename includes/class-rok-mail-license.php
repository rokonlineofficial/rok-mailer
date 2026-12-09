<?php
/**
 * Licensing / billing extension point.
 *
 * Rok Mailer is 100% free. This class exists so that a license server,
 * client billing or premium add-ons can be plugged in later WITHOUT
 * touching the core mailer. Nothing here makes any network request.
 *
 * Usage later:  if ( Rok_Mail_License::allows( 'multisite_network' ) ) { ... }
 *
 * @package Rok_Mail
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Rok_Mail_License {

	/**
	 * Is the license valid? Always true for the free build.
	 */
	public static function is_active() {
		return (bool) apply_filters( 'rok_mail_license_is_active', true );
	}

	/**
	 * Is a given feature available? All features are free today.
	 */
	public static function allows( $feature ) {
		return (bool) apply_filters( 'rok_mail_feature_enabled', true, $feature );
	}
}
