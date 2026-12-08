<?php
/**
 * Auto-updates from GitHub Releases.
 *
 * Each release must have a `baltoro20-gtag.zip` asset (built by
 * .github/workflows/release.yml). The source-code zip GitHub generates is
 * never used, because its top folder is `baltoro20-gtag-x.y.z/` and would
 * install as a second plugin instead of updating this one.
 */

defined( 'ABSPATH' ) || exit;

final class Baltoro20_GTag_Updater {

	const REPO_URL = 'https://github.com/20Twenty-Design/baltoro20-gtag/';
	const SLUG     = 'baltoro20-gtag';

	public static function init() {
		$autoload = BALTORO20_GTAG_DIR . 'vendor/autoload.php';

		if ( ! is_readable( $autoload ) ) {
			// Dev checkout without `composer install`. Plugin still works, just no updates.
			return;
		}

		require_once $autoload;

		if ( ! class_exists( '\YahnisElsts\PluginUpdateChecker\v5\PucFactory' ) ) {
			return;
		}

		$checker = \YahnisElsts\PluginUpdateChecker\v5\PucFactory::buildUpdateChecker(
			self::REPO_URL,
			BALTORO20_GTAG_FILE,
			self::SLUG
		);

		$api = $checker->getVcsApi();

		// Only install the built zip; never fall back to the raw source archive.
		$api->enableReleaseAssets(
			'/^' . preg_quote( self::SLUG, '/' ) . '\.zip$/i',
			constant( get_class( $api ) . '::REQUIRE_RELEASE_ASSETS' )
		);

		// Optional: define BALTORO20_GTAG_GITHUB_TOKEN in wp-config.php if a site
		// hits GitHub's unauthenticated API rate limit (60 requests/hour per IP).
		if ( defined( 'BALTORO20_GTAG_GITHUB_TOKEN' ) && BALTORO20_GTAG_GITHUB_TOKEN ) {
			$checker->setAuthentication( BALTORO20_GTAG_GITHUB_TOKEN );
		}
	}
}
