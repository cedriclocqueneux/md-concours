<?php
defined( 'ABSPATH' ) || exit;

/**
 * Mise en avant d'un concours ailleurs sur le site : page d'accueil, barre latérale, article…
 * Une carte cliquable (image, titre, lot, compte à rebours, bouton) qui renvoie vers la page du concours.
 *
 * Trois façons de la placer :
 *  - bloc « Mise en avant d'un concours » dans l'éditeur ;
 *  - widget « MD Concours – mise en avant » (Apparence › Widgets) ;
 *  - code court [md_concours_promo id="auto" layout="banner|card"].
 *
 * id="auto" affiche le concours en cours qui se termine le plus tôt (rien s'il n'y en a pas).
 */
class MD_Concours_Promo {

	const BLOCK = 'md-concours/promo';

	public static function init() {
		add_shortcode( 'md_concours_promo', array( __CLASS__, 'shortcode' ) );
		add_action( 'widgets_init', array( __CLASS__, 'register_widget' ) );
		add_action( 'init', array( __CLASS__, 'register_block' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ) );
		add_action( 'save_post', array( __CLASS__, 'flush_urls' ), 10, 2 );
	}

	public static function register_assets() {
		if ( wp_style_is( 'mdc-promo', 'registered' ) ) {
			return;
		}
		wp_register_style( 'mdc-promo', MD_CONCOURS_URL . 'assets/css/promo.css', array(), MD_CONCOURS_VERSION );
		wp_register_script( 'mdc-promo', MD_CONCOURS_URL . 'assets/js/promo.js', array(), MD_CONCOURS_VERSION, true );
	}

	public static function register_widget() {
		require_once MD_CONCOURS_DIR . 'includes/class-mdc-promo-widget.php';
		register_widget( 'MD_Concours_Promo_Widget' );
	}

	/* ------------------------------------------------------------ Bloc */

	public static function register_block() {
		self::register_assets();
		wp_register_script(
			'mdc-promo-block',
			MD_CONCOURS_URL . 'assets/js/promo-block.js',
			array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render' ),
			MD_CONCOURS_VERSION,
			true
		);
		register_block_type(
			self::BLOCK,
			array(
				'api_version'     => 2,
				'editor_script'   => 'mdc-promo-block',
				'style'           => 'mdc-promo',
				'render_callback' => array( __CLASS__, 'render_block' ),
				'attributes'      => array(
					'contest' => array(
						'type'    => 'string',
						'default' => 'auto',
					),
					'layout'  => array(
						'type'    => 'string',
						'default' => 'banner',
					),
					'button'  => array(
						'type'    => 'string',
						'default' => '',
					),
				),
			)
		);
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'block_editor_data' ) );
	}

	/** Données de l'éditeur : liste des concours et textes. */
	public static function block_editor_data() {
		$data = array(
			'contests' => self::choices(),
			'i18n'     => array(
				'title'       => __( 'Giveaway promotion', 'md-concours' ),
				'description' => __( 'A card that makes people want to enter a giveaway: image, prize, countdown and button to the giveaway page.', 'md-concours' ),
				'contest'     => __( 'Giveaway', 'md-concours' ),
				'layout'      => __( 'Format', 'md-concours' ),
				'banner'      => __( 'Wide banner (home page)', 'md-concours' ),
				'card'        => __( 'Card (sidebar)', 'md-concours' ),
				'button'      => __( 'Button text (optional)', 'md-concours' ),
				'empty'       => __( 'No giveaway running at the moment: the block will stay invisible until one starts.', 'md-concours' ),
			),
		);
		wp_add_inline_script( 'mdc-promo-block', 'window.MDC_PROMO_BLOCK = ' . wp_json_encode( $data ) . ';', 'before' );
	}

	public static function render_block( $attrs ) {
		$html = self::render(
			array(
				'id'     => isset( $attrs['contest'] ) ? $attrs['contest'] : 'auto',
				'layout' => isset( $attrs['layout'] ) ? $attrs['layout'] : 'banner',
				'button' => isset( $attrs['button'] ) ? $attrs['button'] : '',
			)
		);
		if ( '' === $html && defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			// Aperçu dans l'éditeur : expliquer pourquoi rien ne s'affiche.
			return '<p style="padding:16px;border:1px dashed #999;border-radius:8px">' . esc_html__( 'No giveaway running at the moment: the block will stay invisible until one starts.', 'md-concours' ) . '</p>';
		}
		return $html;
	}

	/* ------------------------------------------------------ Choix du concours */

	/** « auto » + concours publiés, pour les listes de choix. */
	public static function choices() {
		$out   = array(
			array(
				'value' => 'auto',
				'label' => __( 'Automatic: the giveaway currently running', 'md-concours' ),
			),
		);
		$posts = get_posts(
			array(
				'post_type'   => MD_CONCOURS_CPT,
				'post_status' => 'publish',
				'numberposts' => 100,
			)
		);
		foreach ( $posts as $p ) {
			$out[] = array(
				'value' => (string) $p->ID,
				'label' => get_the_title( $p ) . ' (' . MD_Concours_Admin::status_label( MD_Concours_Contest::status( $p->ID ) ) . ')',
			);
		}
		return $out;
	}

	/** Concours à afficher : l'identifiant donné, ou le concours en cours qui se termine le plus tôt. */
	public static function pick( $id ) {
		if ( 'auto' !== $id && '' !== (string) $id ) {
			$id = (int) $id;
			return ( $id && 'publish' === get_post_status( $id ) && MD_Concours_Contest::exists( $id ) ) ? $id : 0;
		}
		$ids  = get_posts(
			array(
				'post_type'   => MD_CONCOURS_CPT,
				'post_status' => 'publish',
				'numberposts' => 50,
				'fields'      => 'ids',
			)
		);
		$best = 0;
		$end  = PHP_INT_MAX;
		foreach ( $ids as $cid ) {
			if ( 'running' !== MD_Concours_Contest::status( $cid ) ) {
				continue;
			}
			$s = MD_Concours_Contest::settings( $cid );
			$e = $s['end'] ? (int) $s['end'] : PHP_INT_MAX - 1;
			if ( $e < $end ) {
				$end  = $e;
				$best = (int) $cid;
			}
		}
		return (int) apply_filters( 'md_concours_promo_auto_contest', $best, $ids );
	}

	/* ------------------------------------------------- Page du concours */

	/**
	 * Adresse de la page qui affiche le concours : « Page du concours » des paramètres,
	 * sinon le dernier contenu publié qui contient son code court (ou l'ancien concours RafflePress repris).
	 */
	public static function page_url( $id ) {
		$s = MD_Concours_Contest::settings( $id );
		if ( $s['share_url'] ) {
			return $s['share_url'];
		}
		$key = 'mdc_url_' . $id;
		$url = get_transient( $key );
		if ( false !== $url ) {
			return $url;
		}
		global $wpdb;
		$needles = array( $wpdb->esc_like( '[md_concours id="' . $id . '"' ), $wpdb->esc_like( '[md_concours id=' . $id . ']' ), $wpdb->esc_like( "[md_concours id='" . $id . "'" ) );
		$rp      = (int) get_post_meta( $id, MD_Concours_RafflePress::META, true );
		if ( $rp ) {
			$needles[] = $wpdb->esc_like( '[rafflepress id="' . $rp . '"' );
			$needles[] = $wpdb->esc_like( '"giveawayId":"' . $rp . '"' );
			$needles[] = $wpdb->esc_like( '"giveawayId":' . $rp . ',' );
			$needles[] = $wpdb->esc_like( '"giveawayId":' . $rp . '}' );
		}
		$where = implode( ' OR ', array_fill( 0, count( $needles ), 'post_content LIKE %s' ) );
		$args  = array_map(
			function ( $n ) {
				return '%' . $n . '%';
			},
			$needles
		);
		$post  = $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type NOT IN ('revision','md_concours') AND ($where) ORDER BY post_date DESC LIMIT 1", $args ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- $where ne contient que des marqueurs %s.
		$url   = $post ? get_permalink( (int) $post ) : '';
		set_transient( $key, $url, 12 * HOUR_IN_SECONDS );
		return $url;
	}

	/** Un contenu qui contient un concours a changé : on recalculera les adresses. */
	public static function flush_urls( $post_id, $post ) {
		if ( wp_is_post_revision( $post_id ) || ! $post ) {
			return;
		}
		if ( MD_CONCOURS_CPT !== $post->post_type && false === strpos( $post->post_content, 'md_concours' ) && false === strpos( $post->post_content, 'rafflepress' ) ) {
			return;
		}
		foreach ( get_posts( array( 'post_type' => MD_CONCOURS_CPT, 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ) ) as $cid ) {
			delete_transient( 'mdc_url_' . $cid );
		}
	}

	/* ------------------------------------------------------------ Rendu */

	public static function shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'id'     => 'auto',
				'layout' => 'banner',
				'button' => '',
			),
			$atts,
			'md_concours_promo'
		);
		return self::render( $atts );
	}

	/** Le jour du calendrier en cours : [ 'n' => 4, 'prize' => '…' ] ou null. */
	private static function today_box( $id ) {
		$today = MD_Concours_Contest::today();
		foreach ( MD_Concours_Contest::calendar_days( $id ) as $d ) {
			if ( $d['date'] === $today ) {
				return $d;
			}
		}
		return null;
	}

	/**
	 * @param array $args id (int|'auto'), layout (banner|card), button (texte du bouton).
	 */
	public static function render( $args ) {
		$id = self::pick( isset( $args['id'] ) ? $args['id'] : 'auto' );
		if ( ! $id ) {
			return '';
		}
		$url = self::page_url( $id );
		if ( ! $url ) {
			return current_user_can( 'edit_post', $id ) ? '<p><em>' . esc_html__( 'Giveaway promotion: set the “Giveaway page” in the giveaway settings, or add the giveaway to a published post.', 'md-concours' ) . '</em></p>' : '';
		}

		self::register_assets();
		wp_enqueue_style( 'mdc-promo' );
		wp_enqueue_script( 'mdc-promo' );

		$layout = isset( $args['layout'] ) && 'card' === $args['layout'] ? 'card' : 'banner';
		$s      = MD_Concours_Contest::settings( $id );
		$status = MD_Concours_Contest::status( $id );
		$is_cal = 'calendar' === $s['mode'];
		$prize  = MD_Concours_Front::prize_label( $id, $s );
		$box    = $is_cal && 'running' === $status ? self::today_box( $id ) : null;
		$totals = $s['show_count'] ? MD_Concours_Participants::totals( $id ) : null;
		$accent = MD_Concours_Settings::get( 'accent_color' );
		$title  = get_the_title( $id );

		if ( 'ended' === $status ) {
			$button = __( 'See the results', 'md-concours' );
		} elseif ( ! empty( $args['button'] ) ) {
			$button = $args['button'];
		} elseif ( $box ) {
			$button = __( 'Open today’s box', 'md-concours' );
		} else {
			$button = __( 'Enter now', 'md-concours' );
		}

		if ( 'upcoming' === $status ) {
			$target = (int) $s['start'];
			$label  = __( 'Starts in', 'md-concours' );
		} elseif ( 'running' === $status && $s['end'] ) {
			$target = (int) $s['end'];
			$label  = __( 'Ends in', 'md-concours' );
		} else {
			$target = 0;
			$label  = '';
		}

		$cls = 'mdc-promo mdc-promo--' . $layout . ( $is_cal ? ' is-calendar' : '' ) . ' is-' . $status;
		ob_start();
		?>
		<aside class="<?php echo esc_attr( $cls ); ?>" style="--mdc-accent:<?php echo esc_attr( $accent ); ?>" aria-label="<?php echo esc_attr( $title ); ?>">
			<a class="mdc-promo-media" href="<?php echo esc_url( $url ); ?>" tabindex="-1" aria-hidden="true">
				<?php if ( has_post_thumbnail( $id ) ) : ?>
					<?php echo get_the_post_thumbnail( $id, 'large', array( 'loading' => 'lazy', 'alt' => '', 'sizes' => 'card' === $layout ? '360px' : '(max-width: 900px) 100vw, 640px' ) ); ?>
				<?php else : ?>
					<span class="mdc-promo-placeholder"><?php echo $is_cal ? '🎄' : '🎁'; ?></span>
				<?php endif; ?>
				<?php if ( 'ended' !== $status ) : ?>
					<span class="mdc-promo-ribbon"><?php esc_html_e( 'To win', 'md-concours' ); ?></span>
				<?php endif; ?>
			</a>
			<div class="mdc-promo-body">
				<span class="mdc-promo-kicker"><span aria-hidden="true"><?php echo $is_cal ? '🎄' : '🎁'; ?></span> <?php echo esc_html( $is_cal ? __( 'Giveaway calendar', 'md-concours' ) : __( 'Giveaway', 'md-concours' ) ); ?></span>
				<p class="mdc-promo-title"><a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $title ); ?></a></p>
				<?php if ( $prize || $box || ( $totals && $totals['participants'] ) ) : ?>
					<div class="mdc-promo-meta">
						<?php if ( $box && $box['prize'] ) : ?>
							<?php /* translators: 1: day number, 2: prize. */ ?>
							<span class="mdc-promo-chip is-strong"><?php echo esc_html( sprintf( __( 'Today (day %1$d): %2$s', 'md-concours' ), $box['n'], $box['prize'] ) ); ?></span>
						<?php endif; ?>
						<?php if ( $prize ) : ?>
							<span class="mdc-promo-chip<?php echo $box && $box['prize'] ? '' : ' is-strong'; ?>"><?php echo esc_html( $prize ); ?></span>
						<?php endif; ?>
						<?php if ( $totals && $totals['participants'] ) : ?>
							<?php /* translators: %s: number of participants. */ ?>
							<span class="mdc-promo-chip"><?php echo esc_html( sprintf( _n( '%s participant', '%s participants', $totals['participants'], 'md-concours' ), number_format_i18n( $totals['participants'] ) ) ); ?></span>
						<?php endif; ?>
					</div>
				<?php endif; ?>
				<?php if ( $target ) : ?>
					<div class="mdc-promo-countdown" data-mdc-cd="<?php echo (int) $target; ?>" data-now="<?php echo (int) time(); ?>" data-ended="<?php esc_attr_e( 'Giveaway over', 'md-concours' ); ?>">
						<span class="mdc-promo-cd-label"><?php echo esc_html( $label ); ?></span>
						<span class="mdc-promo-cd-boxes">
							<span class="mdc-promo-cd"><b data-u="d">–</b><small><?php echo esc_html_x( 'days', 'countdown', 'md-concours' ); ?></small></span>
							<span class="mdc-promo-cd"><b data-u="h">–</b><small><?php echo esc_html_x( 'hrs', 'countdown', 'md-concours' ); ?></small></span>
							<span class="mdc-promo-cd"><b data-u="m">–</b><small><?php echo esc_html_x( 'min', 'countdown', 'md-concours' ); ?></small></span>
							<span class="mdc-promo-cd"><b data-u="s">–</b><small><?php echo esc_html_x( 'sec', 'countdown', 'md-concours' ); ?></small></span>
						</span>
					</div>
				<?php elseif ( 'ended' === $status ) : ?>
					<p class="mdc-promo-ended"><?php esc_html_e( 'The giveaway is over. Thank you to all participants!', 'md-concours' ); ?></p>
				<?php endif; ?>
				<a class="mdc-promo-cta" href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $button ); ?> <span aria-hidden="true">→</span></a>
			</div>
		</aside>
		<?php
		return trim( ob_get_clean() );
	}
}
