<?php
defined( 'ABSPATH' ) || exit;

/**
 * Pays supposé du visiteur, d'après son adresse IP. Ce n'est qu'une indication
 * (VPN, déplacement à l'étranger…) : elle sert à prévenir, jamais à bloquer.
 *
 * Sources, dans l'ordre :
 *  1. le filtre « mdc_pre_country » ;
 *  2. le pays transmis par le serveur ou le CDN (Cloudflare, CloudFront, mod_geoip…) ;
 *  3. la base locale « IP to Country Lite » de DB-IP (CC BY 4.0), téléchargée
 *     depuis les réglages et mise à jour chaque mois. L'IP n'est envoyée à aucun service.
 */
class MD_Concours_Geo {

	const DIR       = 'md-concours';
	const FILE      = 'dbip-country-lite.mmdb';
	const OPTION    = 'mdc_geo_db';
	const SOURCE    = 'https://download.db-ip.com/free/dbip-country-lite-%s.mmdb.gz';
	const MAX_AGE   = 35; // Jours avant mise à jour automatique.

	private static $country = null;

	public static function init() {
		add_action( 'mdc_daily', array( __CLASS__, 'maybe_update' ) );
	}

	/* --------------------------------------------------------------- Pays */

	/**
	 * Countries: ISO code => name in the current language, sorted.
	 * Names come from PHP intl (any language); without intl, the bundled French or English list.
	 */
	public static function countries() {
		static $cache = array();
		$locale = determine_locale();
		if ( ! isset( $cache[ $locale ] ) ) {
			$fr   = 0 === strpos( $locale, 'fr' );
			$list = require __DIR__ . ( $fr ? '/countries-fr.php' : '/countries-en.php' );
			if ( class_exists( 'Locale' ) && class_exists( 'Collator' ) && ! $fr ) {
				foreach ( array_keys( $list ) as $code ) {
					$name = Locale::getDisplayRegion( '-' . $code, $locale );
					if ( $name && $name !== $code ) {
						$list[ $code ] = $name;
					}
				}
				$coll = new Collator( $locale );
				uasort(
					$list,
					function ( $a, $b ) use ( $coll ) {
						return $coll->compare( $a, $b );
					}
				);
			}
			$cache[ $locale ] = (array) apply_filters( 'md_concours_countries', $list, $locale );
		}
		return $cache[ $locale ];
	}

	public static function name( $code ) {
		$list = self::countries();
		return isset( $list[ $code ] ) ? $list[ $code ] : $code;
	}

	/** « France », « France et Belgique », « France, Belgique et Suisse ». */
	public static function names( array $codes ) {
		$names = array_map( array( __CLASS__, 'name' ), $codes );
		if ( count( $names ) < 2 ) {
			return implode( '', $names );
		}
		$last = array_pop( $names );
		/* translators: 1: comma-separated countries, 2: last country. */
		return sprintf( __( '%1$s and %2$s', 'md-concours' ), implode( ', ', $names ), $last );
	}

	/** Pays supposé du visiteur (code ISO à 2 lettres), ou '' si inconnu. */
	public static function country() {
		if ( null !== self::$country ) {
			return self::$country;
		}
		$c = apply_filters( 'md_concours_pre_country', null );
		if ( null === $c ) {
			$c = self::from_server();
		}
		if ( null === $c || '' === $c ) {
			$c = self::lookup( MD_Concours_Fraud::ip() );
		}
		$c = strtoupper( (string) $c );
		self::$country = (string) apply_filters( 'md_concours_country', preg_match( '/^[A-Z]{2}$/', $c ) ? $c : '' );
		return self::$country;
	}

	private static function from_server() {
		$keys = array(
			'HTTP_CF_IPCOUNTRY',                // Cloudflare.
			'HTTP_CLOUDFRONT_VIEWER_COUNTRY',   // Amazon CloudFront.
			'HTTP_X_VERCEL_IP_COUNTRY',         // Vercel.
			'HTTP_X_COUNTRY_CODE',              // Divers proxys / hébergeurs.
			'GEOIP_COUNTRY_CODE',               // Apache mod_geoip, Nginx geoip.
			'MM_COUNTRY_CODE',                  // Apache mod_maxminddb.
		);
		foreach ( $keys as $k ) {
			if ( empty( $_SERVER[ $k ] ) ) {
				continue;
			}
			$v = strtoupper( sanitize_text_field( wp_unslash( $_SERVER[ $k ] ) ) );
			// XX = inconnu, T1 = Tor, A1/A2/O1 = proxy/satellite/autre.
			if ( preg_match( '/^[A-Z]{2}$/', $v ) && ! in_array( $v, array( 'XX', 'T1', 'A1', 'A2', 'O1', 'EU', 'AP' ), true ) ) {
				return $v;
			}
		}
		return null;
	}

	/* ------------------------------------------------------- Base locale */

	public static function db_path() {
		$up = wp_upload_dir( null, false );
		return trailingslashit( $up['basedir'] ) . self::DIR . '/' . self::FILE;
	}

	/** [ 'ok' => bool, 'date' => 'AAAA-MM', 'updated' => timestamp, 'error' => string ] */
	public static function db_info() {
		$i = get_option( self::OPTION, array() );
		$i = wp_parse_args( is_array( $i ) ? $i : array(), array( 'date' => '', 'updated' => 0, 'error' => '' ) );
		$i['ok'] = is_readable( self::db_path() );
		return $i;
	}

	/** Pays d'une IP d'après la base locale ('' si inconnu ou base absente). */
	public static function lookup( $ip ) {
		if ( ! $ip || ! filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
			return '';
		}
		$path = self::db_path();
		if ( ! is_readable( $path ) ) {
			return '';
		}
		try {
			$db  = new MD_Concours_Mmdb( $path );
			$rec = $db->get( $ip );
			$db->close();
		} catch ( Exception $e ) {
			return '';
		}
		if ( is_array( $rec ) && isset( $rec['country']['iso_code'] ) ) {
			return (string) $rec['country']['iso_code'];
		}
		return '';
	}

	/**
	 * Télécharge la base du mois (ou du mois précédent si elle n'est pas encore publiée).
	 *
	 * @return true|WP_Error
	 */
	public static function download() {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		$months = array( gmdate( 'Y-m' ), gmdate( 'Y-m', strtotime( 'first day of last month' ) ) );
		$error  = null;
		foreach ( $months as $month ) {
			$tmp = download_url( sprintf( self::SOURCE, $month ), 120 );
			if ( is_wp_error( $tmp ) ) {
				$error = $tmp;
				continue;
			}
			$r = self::install( $tmp, $month );
			wp_delete_file( $tmp );
			if ( true === $r ) {
				update_option( self::OPTION, array( 'date' => $month, 'updated' => time(), 'error' => '' ), false );
				return true;
			}
			$error = $r;
		}
		$info          = self::db_info();
		$info['error'] = $error ? $error->get_error_message() : __( 'Download failed.', 'md-concours' );
		unset( $info['ok'] );
		update_option( self::OPTION, $info, false );
		return $error ? $error : new WP_Error( 'mdc_geo', __( 'Download failed.', 'md-concours' ) );
	}

	/** Décompresse le fichier .gz, vérifie qu'il est lisible, puis remplace l'ancienne base. */
	private static function install( $gz, $month ) {
		$path = self::db_path();
		if ( ! wp_mkdir_p( dirname( $path ) ) ) {
			return new WP_Error( 'mdc_geo', /* translators: %s: folder path. */ sprintf( __( 'Cannot create the folder %s.', 'md-concours' ), dirname( $path ) ) );
		}
		$index = dirname( $path ) . '/index.php';
		if ( ! file_exists( $index ) ) {
			file_put_contents( $index, "<?php\n// Silence.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		}
		$new = $path . '.new';
		$in  = gzopen( $gz, 'rb' );
		$out = fopen( $new, 'wb' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		if ( ! $in || ! $out ) {
			return new WP_Error( 'mdc_geo', /* translators: %s: folder path. */ sprintf( __( 'Cannot write the database to %s.', 'md-concours' ), dirname( $path ) ) );
		}
		while ( ! gzeof( $in ) ) {
			fwrite( $out, gzread( $in, 1 << 16 ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
		}
		gzclose( $in );
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		try {
			$db = new MD_Concours_Mmdb( $new );
			$db->close();
		} catch ( Exception $e ) {
			wp_delete_file( $new );
			return new WP_Error( 'mdc_geo', /* translators: %s: month (YYYY-MM). */ sprintf( __( 'The downloaded file (%s) is not a valid database.', 'md-concours' ), $month ) );
		}
		if ( ! rename( $new, $path ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename
			wp_delete_file( $new );
			return new WP_Error( 'mdc_geo', __( 'Cannot replace the old database.', 'md-concours' ) );
		}
		return true;
	}

	/** Tâche quotidienne : met la base à jour si elle a plus d'un mois. */
	public static function maybe_update() {
		$i = self::db_info();
		if ( $i['ok'] && $i['updated'] < time() - self::MAX_AGE * DAY_IN_SECONDS ) {
			self::download();
		}
	}

	public static function delete_db() {
		wp_delete_file( self::db_path() );
		delete_option( self::OPTION );
	}

	/** Source utilisée pour la requête en cours (affichage admin), '' si aucune. */
	public static function source_label() {
		if ( has_filter( 'md_concours_pre_country' ) ) {
			return __( 'mdc_pre_country filter', 'md-concours' );
		}
		if ( ! empty( $_SERVER['HTTP_CF_IPCOUNTRY'] ) ) {
			return 'Cloudflare';
		}
		if ( null !== self::from_server() ) {
			return __( 'server header', 'md-concours' );
		}
		$i = self::db_info();
		return $i['ok'] ? __( 'DB-IP database', 'md-concours' ) . ( $i['date'] ? ' (' . $i['date'] . ')' : '' ) : '';
	}

	/* ------------------------------------------------- Restriction d'un concours */

	public static function default_message( $count = 1 ) {
		if ( $count > 1 ) {
			return __( 'This giveaway is open only to people living in one of these countries: {countries}. Prizes are only shipped to an address in one of these countries.', 'md-concours' );
		}
		return __( 'This giveaway is open only to people living in this country: {countries}. Prizes are only shipped to an address in this country.', 'md-concours' );
	}

	/** Message d'avertissement du concours, balise {pays} remplacée. */
	public static function message( $contest_id ) {
		$s       = MD_Concours_Contest::settings( $contest_id );
		$allowed = self::allowed( $contest_id );
		$msg     = trim( (string) $s['geo_message'] );
		$msg     = '' !== $msg ? $msg : self::default_message( count( $allowed ) );
		// {countries}, or {pays} in messages written in French.
		return str_replace( array( '{countries}', '{pays}' ), self::names( $allowed ), $msg );
	}

	/** Pays autorisés du concours ([] = pas de restriction). */
	public static function allowed( $contest_id ) {
		$s = MD_Concours_Contest::settings( $contest_id );
		return ( $s['geo_limit'] && $s['geo_countries'] ) ? array_values( (array) $s['geo_countries'] ) : array();
	}

	/** true : dans la zone, false : hors zone, null : pas de restriction ou pays inconnu. */
	public static function in_zone( $contest_id, $country ) {
		$allowed = self::allowed( $contest_id );
		if ( ! $allowed || ! $country ) {
			return null;
		}
		return in_array( $country, $allowed, true );
	}
}

/**
 * Lecteur minimal du format MaxMind DB (.mmdb), sans dépendance.
 * Lit le fichier à la demande (fseek) : quelques kilo-octets lus par recherche.
 * Spécification : https://maxmind.github.io/MaxMind-DB/
 */
class MD_Concours_Mmdb {

	const BLOCK = 4096;

	private $fh;
	private $blocks = array();
	private $node_count;
	private $record_size;
	private $ip_version;
	private $tree_size;
	private $data_start;
	private $ipv4_start = null;

	public function __construct( $path ) {
		$this->fh = fopen( $path, 'rb' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		if ( ! $this->fh ) {
			throw new Exception( 'mmdb: lecture impossible' );
		}
		$size   = filesize( $path );
		$marker = "\xAB\xCD\xEFMaxMind.com";
		$pos    = false;
		foreach ( array( 8 * 1024, 128 * 1024 ) as $max ) { // Les métadonnées tiennent en général dans les derniers Ko.
			$len = min( $size, $max );
			fseek( $this->fh, $size - $len );
			$tail = (string) fread( $this->fh, $len ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fread
			$pos  = strrpos( $tail, $marker );
			if ( false !== $pos || $len === $size ) {
				break;
			}
		}
		if ( false === $pos ) {
			throw new Exception( 'mmdb: métadonnées absentes' );
		}
		$meta_start = $size - $len + $pos + strlen( $marker );
		list( $meta ) = $this->decode( $meta_start, $meta_start );
		if ( ! is_array( $meta ) || empty( $meta['node_count'] ) || empty( $meta['record_size'] ) ) {
			throw new Exception( 'mmdb: métadonnées invalides' );
		}
		$this->node_count  = (int) $meta['node_count'];
		$this->record_size = (int) $meta['record_size'];
		$this->ip_version  = (int) $meta['ip_version'];
		if ( ! in_array( $this->record_size, array( 24, 28, 32 ), true ) ) {
			throw new Exception( 'mmdb: taille d’enregistrement non gérée' );
		}
		$this->tree_size  = (int) ( $this->record_size * 2 / 8 * $this->node_count );
		$this->data_start = $this->tree_size + 16;
	}

	public function close() {
		if ( $this->fh ) {
			fclose( $this->fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
			$this->fh = null;
		}
	}

	/** Lecture par blocs de 4 Ko gardés en mémoire : le décodage lit octet par octet. */
	private function read( $offset, $len ) {
		if ( $len <= 0 ) {
			return '';
		}
		$out = '';
		while ( $len > 0 ) {
			$n     = intdiv( $offset, self::BLOCK );
			$block = $this->block( $n );
			$start = $offset - $n * self::BLOCK;
			$part  = substr( $block, $start, $len );
			if ( '' === $part ) {
				throw new Exception( 'mmdb: fichier tronqué' );
			}
			$out    .= $part;
			$offset += strlen( $part );
			$len    -= strlen( $part );
		}
		return $out;
	}

	private function block( $n ) {
		if ( ! isset( $this->blocks[ $n ] ) ) {
			if ( count( $this->blocks ) > 256 ) {
				$this->blocks = array();
			}
			fseek( $this->fh, $n * self::BLOCK );
			$s = fread( $this->fh, self::BLOCK ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fread
			$this->blocks[ $n ] = false === $s ? '' : $s;
		}
		return $this->blocks[ $n ];
	}

	/** Enregistrement associé à une IP, ou null. */
	public function get( $ip ) {
		$packed = inet_pton( $ip );
		if ( false === $packed ) {
			return null;
		}
		$bits = strlen( $packed ) * 8;
		$node = 0;
		if ( 4 === strlen( $packed ) && 6 === $this->ip_version ) {
			$node = $this->ipv4_start();
		} elseif ( 16 === strlen( $packed ) && 4 === $this->ip_version ) {
			return null;
		}
		for ( $i = 0; $i < $bits && $node < $this->node_count; $i++ ) {
			$bit  = ( ord( $packed[ $i >> 3 ] ) >> ( 7 - ( $i & 7 ) ) ) & 1;
			$node = $this->record( $node, $bit );
		}
		if ( $node <= $this->node_count ) {
			return null; // node_count = pas de donnée ; < node_count = arbre incohérent.
		}
		$offset = $node - $this->node_count + $this->tree_size;
		list( $value ) = $this->decode( $offset, $this->data_start );
		return $value;
	}

	private function ipv4_start() {
		if ( null === $this->ipv4_start ) {
			$node = 0;
			for ( $i = 0; $i < 96 && $node < $this->node_count; $i++ ) {
				$node = $this->record( $node, 0 );
			}
			$this->ipv4_start = $node;
		}
		return $this->ipv4_start;
	}

	private function record( $node, $bit ) {
		$bytes = $this->record_size / 4; // Taille d'un nœud en octets.
		$b     = $this->read( $node * $bytes, $bytes );
		switch ( $this->record_size ) {
			case 24:
				$r = $bit ? substr( $b, 3, 3 ) : substr( $b, 0, 3 );
				return unpack( 'N', "\0" . $r )[1];
			case 28:
				$mid = ord( $b[3] );
				if ( $bit ) {
					return unpack( 'N', chr( $mid & 0x0F ) . substr( $b, 4, 3 ) )[1];
				}
				return unpack( 'N', chr( $mid >> 4 ) . substr( $b, 0, 3 ) )[1];
			default:
				return unpack( 'N', $bit ? substr( $b, 4, 4 ) : substr( $b, 0, 4 ) )[1];
		}
	}

	private function uint( $s ) {
		$n = 0;
		$l = strlen( $s );
		for ( $i = 0; $i < $l; $i++ ) {
			$n = $n * 256 + ord( $s[ $i ] );
		}
		return $n;
	}

	/**
	 * Décode une valeur à la position $offset (absolue dans le fichier).
	 * Les pointeurs sont relatifs à $base (début de la section de données).
	 *
	 * @return array [ valeur, position suivante ]
	 */
	private function decode( $offset, $base ) {
		$ctrl = ord( $this->read( $offset++, 1 ) );
		$type = $ctrl >> 5;

		if ( 1 === $type ) { // Pointeur.
			$ss = ( $ctrl >> 3 ) & 0x3;
			$v  = $ctrl & 0x7;
			$b  = $this->read( $offset, $ss + 1 );
			$offset += $ss + 1;
			switch ( $ss ) {
				case 0:
					$ptr = ( $v << 8 ) | ord( $b );
					break;
				case 1:
					$ptr = ( ( $v << 16 ) | $this->uint( $b ) ) + 2048;
					break;
				case 2:
					$ptr = ( ( $v << 24 ) | $this->uint( $b ) ) + 526336;
					break;
				default:
					$ptr = $this->uint( $b );
			}
			list( $value ) = $this->decode( $base + $ptr, $base );
			return array( $value, $offset );
		}

		if ( 0 === $type ) { // Type étendu.
			$type = 7 + ord( $this->read( $offset++, 1 ) );
		}

		$size = $ctrl & 0x1f;
		if ( $size >= 29 ) {
			$n     = $size - 28;
			$extra = $this->uint( $this->read( $offset, $n ) );
			$offset += $n;
			$size  = 29 === $size ? 29 + $extra : ( 30 === $size ? 285 + $extra : 65821 + $extra );
		}

		switch ( $type ) {
			case 2: // Chaîne UTF-8.
			case 4: // Octets.
				return array( $this->read( $offset, $size ), $offset + $size );
			case 3: // Double.
				return array( unpack( 'E', $this->read( $offset, 8 ) )[1], $offset + 8 );
			case 15: // Float.
				return array( unpack( 'G', $this->read( $offset, 4 ) )[1], $offset + 4 );
			case 5:  // uint16.
			case 6:  // uint32.
			case 9:  // uint64.
			case 10: // uint128.
				return array( $this->uint( $this->read( $offset, $size ) ), $offset + $size );
			case 8: // int32.
				$n = $this->uint( $this->read( $offset, $size ) );
				if ( 4 === $size && $n >= 0x80000000 ) {
					$n -= 0x100000000;
				}
				return array( $n, $offset + $size );
			case 7: // Map.
				$out = array();
				for ( $i = 0; $i < $size; $i++ ) {
					list( $k, $offset ) = $this->decode( $offset, $base );
					list( $v, $offset ) = $this->decode( $offset, $base );
					$out[ $k ] = $v;
				}
				return array( $out, $offset );
			case 11: // Tableau.
				$out = array();
				for ( $i = 0; $i < $size; $i++ ) {
					list( $v, $offset ) = $this->decode( $offset, $base );
					$out[] = $v;
				}
				return array( $out, $offset );
			case 14: // Booléen.
				return array( (bool) $size, $offset );
			default:
				throw new Exception( esc_html( 'mmdb: unknown data type ' . $type ) );
		}
	}
}
