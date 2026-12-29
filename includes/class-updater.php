<?php
/**
 * Plugin updates from GitHub Releases.
 *
 * The plugin is not hosted on WordPress.org, so WordPress cannot find new
 * versions by itself. The "Update URI" plugin header points WordPress at
 * github.com, and this class answers the resulting
 * 'update_plugins_github.com' filter with the latest GitHub release.
 * Updates then show up and install like any other plugin update.
 *
 * Package preference: a .zip asset attached to the release (built by the
 * release workflow, contains a clean "cz-cookie-consent" folder). When a
 * release has no asset, GitHub's automatic source zip is used and its
 * "owner-repo-hash" folder is renamed during installation.
 *
 * @package CZ_Cookie_Consent
 */

defined( 'ABSPATH' ) || exit;

/**
 * GitHub release updater.
 */
class CZCC_Updater {

	const REPOSITORY = 'AlkoKod/cz-cookie-consent';
	const TRANSIENT  = 'czcc_github_release';
	const CACHE_TTL  = 21600; // 6 hours.
	const ERROR_TTL  = 3600;  // Retry failed lookups after 1 hour.

	/**
	 * Registers hooks.
	 */
	public static function init() {
		add_filter( 'update_plugins_github.com', array( __CLASS__, 'check_update' ), 10, 3 );
		add_filter( 'plugins_api', array( __CLASS__, 'plugin_info' ), 20, 3 );
		add_filter( 'upgrader_source_selection', array( __CLASS__, 'fix_source_dir' ), 10, 4 );
		add_action( 'upgrader_process_complete', array( __CLASS__, 'flush_cache' ) );
	}

	/**
	 * Plugin basename (folder/file.php) as WordPress knows it.
	 *
	 * @return string
	 */
	private static function basename() {
		return plugin_basename( CZCC_PLUGIN_FILE );
	}

	/**
	 * Plugin folder name.
	 *
	 * @return string
	 */
	private static function slug() {
		return dirname( self::basename() );
	}

	/**
	 * Answers WordPress' update check for this plugin.
	 *
	 * WordPress compares the returned version with the installed one, so
	 * the latest release is returned unconditionally.
	 *
	 * @param array|false $update      Update data from an earlier callback.
	 * @param array       $plugin_data Plugin headers.
	 * @param string      $plugin_file Plugin basename.
	 * @return array|false
	 */
	public static function check_update( $update, $plugin_data, $plugin_file ) {
		if ( self::basename() !== $plugin_file ) {
			return $update;
		}

		$release = self::latest_release();
		if ( ! $release ) {
			return $update;
		}

		return array(
			'id'           => 'https://github.com/' . self::REPOSITORY,
			'slug'         => self::slug(),
			'version'      => $release['version'],
			'url'          => $release['url'],
			'package'      => $release['package'],
			'requires'     => isset( $plugin_data['RequiresWP'] ) ? $plugin_data['RequiresWP'] : '',
			'requires_php' => isset( $plugin_data['RequiresPHP'] ) ? $plugin_data['RequiresPHP'] : '',
		);
	}

	/**
	 * Latest published GitHub release (cached).
	 *
	 * @return array{version:string, url:string, package:string, notes:string, published:string}|null
	 */
	public static function latest_release() {
		$cached = get_site_transient( self::TRANSIENT );
		if ( is_array( $cached ) ) {
			return empty( $cached['version'] ) ? null : $cached;
		}

		$release = self::fetch_latest_release();

		// Failed lookups are cached too (as an empty array), so an
		// unreachable GitHub cannot slow down every admin page load.
		set_site_transient( self::TRANSIENT, $release ? $release : array(), $release ? self::CACHE_TTL : self::ERROR_TTL );

		return $release;
	}

	/**
	 * Fetches and validates the latest release from the GitHub API.
	 *
	 * @return array{version:string, url:string, package:string, notes:string, published:string}|null
	 */
	private static function fetch_latest_release() {
		$args = array(
			'timeout' => 10,
			'headers' => array(
				'Accept'     => 'application/vnd.github+json',
				'User-Agent' => 'PunkCookies/' . CZCC_VERSION . '; ' . home_url( '/' ),
			),
		);

		/**
		 * Filters the HTTP arguments of the GitHub release lookup (e.g. to
		 * add an "Authorization: Bearer <token>" header).
		 *
		 * @param array $args wp_remote_get() arguments.
		 */
		$args = (array) apply_filters( 'czcc_updater_request_args', $args );

		$response = wp_remote_get( 'https://api.github.com/repos/' . self::REPOSITORY . '/releases/latest', $args );
		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			return null;
		}

		$data = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $data ) || empty( $data['tag_name'] ) || ! is_string( $data['tag_name'] ) ) {
			return null;
		}
		if ( ! empty( $data['draft'] ) || ! empty( $data['prerelease'] ) ) {
			return null;
		}

		$version = ltrim( $data['tag_name'], 'vV' );
		if ( ! preg_match( '/^[0-9]+(\.[0-9]+){1,3}$/', $version ) ) {
			return null;
		}

		// Prefer a built .zip asset; fall back to the automatic source zip.
		$package = '';
		if ( ! empty( $data['assets'] ) && is_array( $data['assets'] ) ) {
			foreach ( $data['assets'] as $asset ) {
				if ( is_array( $asset ) && ! empty( $asset['browser_download_url'] ) && isset( $asset['name'] ) && '.zip' === strtolower( substr( (string) $asset['name'], -4 ) ) ) {
					$package = (string) $asset['browser_download_url'];
					break;
				}
			}
		}
		if ( '' === $package && ! empty( $data['zipball_url'] ) ) {
			$package = (string) $data['zipball_url'];
		}

		// Only ever install packages served by GitHub.
		$host = (string) wp_parse_url( $package, PHP_URL_HOST );
		if ( 'https' !== wp_parse_url( $package, PHP_URL_SCHEME ) || ! in_array( $host, array( 'github.com', 'api.github.com' ), true ) ) {
			return null;
		}

		return array(
			'version'   => $version,
			'url'       => ! empty( $data['html_url'] ) ? esc_url_raw( (string) $data['html_url'] ) : 'https://github.com/' . self::REPOSITORY,
			'package'   => esc_url_raw( $package ),
			'notes'     => isset( $data['body'] ) ? (string) $data['body'] : '',
			'published' => isset( $data['published_at'] ) ? (string) $data['published_at'] : '',
		);
	}

	/**
	 * Fills the "View details" dialog on the Plugins / Updates screens.
	 *
	 * @param false|object|array $result Default result.
	 * @param string             $action API action.
	 * @param object             $args   Request arguments.
	 * @return false|object|array
	 */
	public static function plugin_info( $result, $action, $args ) {
		if ( 'plugin_information' !== $action || empty( $args->slug ) || self::slug() !== $args->slug ) {
			return $result;
		}

		$release = self::latest_release();
		if ( ! $release ) {
			return $result;
		}

		$notes = '' !== trim( $release['notes'] ) ? $release['notes'] : __( 'See the release page on GitHub.', 'cz-cookie-consent' );

		return (object) array(
			'name'          => 'PunkCookies – Cookies Consent Manager',
			'slug'          => self::slug(),
			'version'       => $release['version'],
			'author'        => '<a href="https://punkweb.cz/">Aleš Sýkora / Punkweb.cz</a>',
			'homepage'      => 'https://github.com/' . self::REPOSITORY,
			'requires'      => '6.0',
			'requires_php'  => '7.4',
			'last_updated'  => $release['published'],
			'download_link' => $release['package'],
			'sections'      => array(
				'description' => esc_html__( 'Cookie consent banner with Google Consent Mode v2, consent logging, multisite support and GTM4WP compatibility.', 'cz-cookie-consent' ),
				'changelog'   => wpautop( esc_html( $notes ) ),
			),
		);
	}

	/**
	 * Renames the unpacked package folder to the plugin's folder name.
	 *
	 * GitHub's automatic source zips unpack to "owner-repo-hash"; without
	 * the rename WordPress would install the update next to the old plugin
	 * folder and deactivate the plugin.
	 *
	 * @param string|WP_Error $source        Unpacked package folder.
	 * @param string          $remote_source Folder the package was unpacked into.
	 * @param WP_Upgrader     $upgrader      Upgrader instance.
	 * @param array           $hook_extra    Extra arguments of the upgrade.
	 * @return string|WP_Error
	 */
	public static function fix_source_dir( $source, $remote_source, $upgrader, $hook_extra = array() ) {
		global $wp_filesystem;

		if ( is_wp_error( $source ) || empty( $hook_extra['plugin'] ) || self::basename() !== $hook_extra['plugin'] ) {
			return $source;
		}

		$desired = trailingslashit( $remote_source ) . self::slug();
		if ( untrailingslashit( $source ) === $desired ) {
			return $source;
		}

		if ( ! $wp_filesystem || ! $wp_filesystem->move( untrailingslashit( $source ), $desired, true ) ) {
			return new WP_Error( 'czcc_rename_failed', __( 'The update package could not be prepared (folder rename failed).', 'cz-cookie-consent' ) );
		}

		return trailingslashit( $desired );
	}

	/**
	 * Forgets the cached release after any plugin update, and on demand.
	 */
	public static function flush_cache() {
		delete_site_transient( self::TRANSIENT );
	}
}
