<?php
defined( 'ABSPATH' ) || exit;

/**
 * Contest rules: text (shown in a dialog), PDF or external page.
 * The text accepts tags replaced on display ({prize}, {end_date}…),
 * which keeps it up to date when the dates or the prize change.
 * French tags ({lot}, {date_fin}…) from earlier versions keep working.
 */
class MD_Concours_Rules {

	/** Tags: English name => French alias. */
	private static function aliases() {
		return array(
			'{organizer}'       => '{organisateur}',
			'{address}'         => '{adresse}',
			'{company_id}'      => '{identifiant}',
			'{contact_email}'   => '{email_contact}',
			'{site}'            => '{site}',
			'{site_url}'        => '{url_site}',
			'{contest_url}'     => '{url_concours}',
			'{prize}'           => '{lot}',
			'{value}'           => '{valeur}',
			'{calendar_prizes}' => '{lots_calendrier}',
			'{start_date}'      => '{date_debut}',
			'{end_date}'        => '{date_fin}',
			'{winners_count}'   => '{nb_gagnants}',
			'{countries}'       => '{pays}',
			'{area}'            => '{zone}',
			'{reply_delay}'     => '{delai_reponse}',
			'{politeness}'      => '{politesse}',
		);
	}

	/** Tags whose value is a block of paragraphs: they must stand alone on their line. */
	private static function block_tags() {
		return array( '{politeness}', '{politesse}' );
	}

	/** Available tags and their description (shown in the admin), in the admin's language. */
	public static function tags() {
		$desc = array(
			'{organizer}'       => __( 'Organizer’s name (Settings)', 'md-concours' ),
			'{address}'         => __( 'Organizer’s address (Settings)', 'md-concours' ),
			'{company_id}'      => __( 'Company number or legal status (Settings)', 'md-concours' ),
			'{contact_email}'   => __( 'Contact e-mail (Settings)', 'md-concours' ),
			'{site}'            => __( 'Site name', 'md-concours' ),
			'{site_url}'        => __( 'Site address', 'md-concours' ),
			'{contest_url}'     => __( 'Giveaway page', 'md-concours' ),
			'{prize}'           => __( 'Giveaway title', 'md-concours' ),
			'{value}'           => __( 'Prize value', 'md-concours' ),
			'{calendar_prizes}' => __( 'List of calendar prizes', 'md-concours' ),
			'{start_date}'      => __( 'Start date and time', 'md-concours' ),
			'{end_date}'        => __( 'End date and time', 'md-concours' ),
			'{winners_count}'   => __( 'Number of winners per draw', 'md-concours' ),
			'{countries}'       => __( 'Allowed countries (“Countries” setting)', 'md-concours' ),
			'{area}'            => __( 'Residence condition: “living in France”…', 'md-concours' ),
			'{reply_delay}'     => __( 'Time the winner has to reply (Settings)', 'md-concours' ),
			'{politeness}'      => __( 'Politeness clause, if enabled in Settings (on its own line)', 'md-concours' ),
		);
		if ( 0 !== strpos( determine_locale(), 'fr' ) ) {
			return $desc;
		}
		$out = array();
		foreach ( $desc as $tag => $d ) {
			$out[ self::aliases()[ $tag ] ] = $d;
		}
		return $out;
	}

	/**
	 * Effective rules of a contest.
	 *
	 * @return array [ 'mode' => ''|'text'|'pdf'|'url', 'url' => string ]
	 */
	public static function get( $id ) {
		$s    = MD_Concours_Contest::settings( $id );
		$mode = $s['rules_mode'];
		if ( '' === $mode && $s['rules_url'] ) {
			$mode = 'url'; // Contests created before the option existed.
		}
		if ( 'pdf' === $mode ) {
			$url = $s['rules_pdf'] ? wp_get_attachment_url( (int) $s['rules_pdf'] ) : '';
			return $url ? array( 'mode' => 'pdf', 'url' => $url ) : array( 'mode' => '', 'url' => '' );
		}
		if ( 'url' === $mode ) {
			return $s['rules_url'] ? array( 'mode' => 'url', 'url' => $s['rules_url'] ) : array( 'mode' => '', 'url' => '' );
		}
		if ( 'text' === $mode && '' !== trim( wp_strip_all_tags( $s['rules_text'] ) ) ) {
			return array( 'mode' => 'text', 'url' => '' );
		}
		return array( 'mode' => '', 'url' => '' );
	}

	/** “7 days”, “72 hours”… (Settings → Winners). */
	public static function reply_delay() {
		$g = MD_Concours_Settings::all();
		$n = max( 1, (int) $g['reply_delay'] );
		if ( 'hours' === $g['reply_unit'] ) {
			/* translators: %d: number of hours. */
			return sprintf( _n( '%d hour', '%d hours', $n, 'md-concours' ), $n );
		}
		/* translators: %d: number of days. */
		return sprintf( _n( '%d day', '%d days', $n, 'md-concours' ), $n );
	}

	/** Politeness clause (paragraphs), or nothing when the option is off. */
	private static function politeness() {
		if ( ! MD_Concours_Settings::get( 'politeness' ) ) {
			return '';
		}
		return '<p>' . esc_html__( 'The reply must also include a greeting (for example “Hello”) and a word of thanks (for example “Thank you”). A reply without them is treated as incomplete.', 'md-concours' ) . '</p>'
			. '<p>' . esc_html__( 'Why ask for a hello and a thank you? Behind every giveaway, there are prizes to find, discussions with partners, winners to follow up and sometimes shipping paid by the Organizer. A friendly word in return is all we ask!', 'md-concours' ) . '</p>';
	}

	private static function fmt_date( $ts ) {
		return $ts ? MD_Concours_I18n::long_datetime( $ts ) : '…';
	}

	/** “living in France”, “living in one of the following countries: …” or “regardless of their country of residence”. */
	private static function area( array $allowed ) {
		if ( ! $allowed ) {
			return __( 'regardless of their country of residence', 'md-concours' );
		}
		if ( array( 'FR' ) === $allowed ) {
			return __( 'living in France', 'md-concours' );
		}
		if ( 1 === count( $allowed ) ) {
			/* translators: %s: country. */
			return sprintf( __( 'living in the following country: %s', 'md-concours' ), MD_Concours_Geo::names( $allowed ) );
		}
		/* translators: %s: list of countries. */
		return sprintf( __( 'living in one of the following countries: %s', 'md-concours' ), MD_Concours_Geo::names( $allowed ) );
	}

	/** Tag values for a contest (English tags and their French aliases). */
	public static function values( $id, $page_url = '' ) {
		$s     = MD_Concours_Contest::settings( $id );
		$g     = MD_Concours_Settings::all();
		$prize = '';
		if ( 'calendar' === $s['mode'] ) {
			$items = array();
			foreach ( MD_Concours_Contest::calendar_days( $id ) as $d ) {
				/* translators: 1: date, 2: prize. */
				$items[] = '<li>' . esc_html( sprintf( __( '%1$s: %2$s', 'md-concours' ), wp_date( get_option( 'date_format' ), strtotime( $d['date'] . ' 12:00:00' ) ), $d['prize'] ? $d['prize'] : __( 'surprise prize', 'md-concours' ) ) ) . '</li>';
			}
			$prize = $items ? '<ul>' . implode( '', $items ) . '</ul>' : '';
		}
		$url     = $s['share_url'] ? $s['share_url'] : $page_url;
		$allowed = MD_Concours_Geo::allowed( $id );
		$values  = array(
			'{organizer}'       => esc_html( $g['org_name'] ? $g['org_name'] : get_bloginfo( 'name' ) ),
			'{address}'         => esc_html( $g['org_address'] ? $g['org_address'] : __( '[organizer’s address]', 'md-concours' ) ),
			'{company_id}'      => esc_html( $g['org_id'] ? $g['org_id'] : __( '[company number or legal status]', 'md-concours' ) ),
			'{contact_email}'   => esc_html( $g['org_email'] ? $g['org_email'] : __( '[contact e-mail]', 'md-concours' ) ),
			'{site}'            => esc_html( get_bloginfo( 'name' ) ),
			'{site_url}'        => esc_html( home_url( '/' ) ),
			'{contest_url}'     => esc_html( $url ? $url : home_url( '/' ) ),
			'{prize}'           => esc_html( get_the_title( $id ) ),
			'{value}'           => esc_html( $s['prize_value'] ? $s['prize_value'] : __( '[prize value]', 'md-concours' ) ),
			'{calendar_prizes}' => $prize,
			'{start_date}'      => esc_html( self::fmt_date( $s['start'] ) ),
			'{end_date}'        => esc_html( self::fmt_date( $s['end'] ) ),
			'{winners_count}'   => (int) $s['winners_count'],
			'{countries}'       => esc_html( $allowed ? MD_Concours_Geo::names( $allowed ) : __( 'all countries', 'md-concours' ) ),
			'{area}'            => esc_html( self::area( $allowed ) ),
			'{reply_delay}'     => esc_html( self::reply_delay() ),
			'{politeness}'      => self::politeness(),
		);
		foreach ( self::aliases() as $tag => $alias ) {
			$values[ $alias ] = $values[ $tag ];
		}
		return $values;
	}

	/** Rules text ready to display (filtered HTML, tags replaced). */
	public static function render( $id, $page_url = '' ) {
		$s      = MD_Concours_Contest::settings( $id );
		$html   = wpautop( wp_kses_post( $s['rules_text'] ) );
		$values = self::values( $id, $page_url );
		// A block tag alone on its line is wrapped by wpautop: replace the whole paragraph, so no <p> is nested or left empty.
		foreach ( self::block_tags() as $tag ) {
			$block = $values[ $tag ];
			$html  = preg_replace_callback(
				'#<p>\s*' . preg_quote( $tag, '#' ) . '\s*(?:<br\s*/?>\s*)?</p>\s*#',
				function () use ( $block ) {
					return '' === $block ? '' : $block . "\n";
				},
				$html
			);
			// Tag left inside a sentence: plain text, to avoid a paragraph inside a paragraph.
			$values[ $tag ] = trim( wp_strip_all_tags( str_replace( '</p><p>', ' ', $block ) ) );
		}
		$html = strtr( $html, $values );
		return str_replace( array( '<p><ul>', '</ul></p>' ), array( '<ul>', '</ul>' ), $html );
	}

	/**
	 * Rules template, to adapt. This is not legal advice.
	 *
	 * @param string $mode classic|calendar
	 */
	public static function template( $mode = 'classic' ) {
		$cal = 'calendar' === $mode;
		$t   = array();
		$h   = function ( $text ) {
			return '<h3>' . $text . '</h3>';
		};
		$p   = function ( $text ) {
			return '<p>' . $text . '</p>';
		};

		$t[] = $h( __( 'Article 1 – Organizer', 'md-concours' ) );
		$t[] = $p( __( '{organizer}, {company_id}, whose registered office is located at {address} (hereinafter “the Organizer”), is organizing on the {site} website ({site_url}) a free giveaway with no purchase necessary entitled “{prize}” (hereinafter “the Giveaway”), from {start_date} to {end_date}.', 'md-concours' ) );
		$t[] = $p( __( 'This Giveaway is in no way organized, sponsored or managed by Facebook, Instagram, X, YouTube, TikTok, Pinterest, LinkedIn or Trustpilot, which cannot be held responsible for it. The information provided by participants is intended for the Organizer and not for these platforms.', 'md-concours' ) );

		$t[] = $h( __( 'Article 2 – Eligibility', 'md-concours' ) );
		$t[] = $p( __( 'The Giveaway is open to any adult individual {area}, with the exception of the employees of the Organizer and of the Giveaway’s partner companies, and their family members.', 'md-concours' ) );
		$t[] = $p( __( 'Entry is limited to one registration per person (same name, same e-mail address). Using several e-mail addresses, temporary addresses or any automated means leads to the participant’s exclusion.', 'md-concours' ) );

		$t[] = $h( __( 'Article 3 – How to enter', 'md-concours' ) );
		if ( $cal ) {
			$t[] = $p( __( 'The Giveaway takes the form of a calendar: each day of the Giveaway period has its own separate draw. To take part in a day’s draw, the participant must, on that day, sign up or open the box of the day on the Giveaway page ({contest_url}), giving their first name, last name and e-mail address, and accept these rules.', 'md-concours' ) );
		} else {
			$t[] = $p( __( 'To enter, simply fill in the form on the Giveaway page ({contest_url}) with your first name, last name and e-mail address, and accept these rules. Signing up gives one entry into the draw.', 'md-concours' ) );
		}
		$t[] = $p( __( 'Participants may, if they wish, complete optional actions (visit a page, follow an account, answer a question, invite friends, etc.) that give them extra entries and increase their chances of being drawn. Signing up to the newsletter is always optional and is never a condition of entry.', 'md-concours' ) );
		$t[] = $p( __( 'Incomplete, incorrect or late entries are not taken into account.', 'md-concours' ) );

		$t[] = $h( __( 'Article 4 – Prizes', 'md-concours' ) );
		if ( $cal ) {
			$t[] = $p( __( 'One prize is up for grabs each day:', 'md-concours' ) );
			$t[] = '{calendar_prizes}';
		} else {
			$t[] = $p( __( 'The Giveaway prize is: {prize} ({value}), awarded to {winners_count} winner(s).', 'md-concours' ) );
		}
		$t[] = $p( __( 'Prizes cannot be exchanged, refunded or converted into cash. If a prize is unavailable, the Organizer reserves the right to replace it with a prize of equal or greater value.', 'md-concours' ) );

		$t[] = $h( __( 'Article 5 – Selection of winners', 'md-concours' ) );
		if ( $cal ) {
			$t[] = $p( __( 'Each day, a draw takes place among the participants who opened the box of the day. Each entry counts as one ticket: the more entries a participant has, the higher their chances of being drawn. A participant can only win one prize over the whole Giveaway.', 'md-concours' ) );
		} else {
			$t[] = $p( __( 'A draw takes place after the end date of the Giveaway among valid entries. Each entry counts as one ticket: the more entries a participant has, the higher their chances of being drawn.', 'md-concours' ) );
		}
		$t[] = $p( __( 'The Organizer checks that each winner’s entry is valid before confirming their prize.', 'md-concours' ) );

		$t[] = $h( __( 'Article 6 – Notification of winners and delivery of prizes', 'md-concours' ) );
		$t[] = $p( __( 'Winners are notified by e-mail at the address given when signing up. It is up to participants to check their inbox, including their spam folder.', 'md-concours' ) );
		$t[] = $p( __( 'To claim their prize, the winner must reply to this e-mail within {reply_delay} of it being sent, giving their first name, last name and full postal address.', 'md-concours' ) );
		$t[] = 0 === strpos( determine_locale(), 'fr' ) ? '{politesse}' : '{politeness}'; // Replaced by the clause, or by nothing (Settings → Winners).
		$t[] = $p( __( 'If no reply is received within this period, or if the reply is incomplete, the prize is considered unclaimed. The winner then loses their prize, without any compensation, and a new draw takes place among the other participants in the same draw, under the same conditions. After three draws without a valid reply, the Organizer may keep the prize or put it back into play in a later giveaway.', 'md-concours' ) );
		$t[] = $p( __( 'Prizes are sent by post, by the Organizer or directly by the partner brand, to the address given by the winner, which must be within the area defined in Article 2. When the partner brand sends the prize, the winner’s details are passed on to it for this sole purpose.', 'md-concours' ) );
		$t[] = $p( __( 'The first name and initial of the winners’ last name may be published on the Giveaway page.', 'md-concours' ) );

		$t[] = $h( __( 'Article 7 – Personal data', 'md-concours' ) );
		$t[] = $p( __( 'The data collected (first name, last name, e-mail address, answers to questions) are processed by the Organizer solely to run the Giveaway, select the winners and deliver their prizes. They are kept for no more than 12 months after the end of the Giveaway, then deleted. They are only used to send the newsletter with the participant’s express consent.', 'md-concours' ) );
		$t[] = $p( __( 'In accordance with the General Data Protection Regulation (GDPR), each participant has the right to access, rectify, erase and object to the processing of their data, by writing to {contact_email}. They may also lodge a complaint with their data protection authority.', 'md-concours' ) );

		$t[] = $h( __( 'Article 8 – Liability', 'md-concours' ) );
		$t[] = $p( __( 'The Organizer cannot be held responsible for any malfunction of the Internet, technical problem, or loss or delay of prizes by postal services. It reserves the right to shorten, extend, modify or cancel the Giveaway if circumstances so require, without incurring any liability.', 'md-concours' ) );
		$t[] = $p( __( 'Any fraud or attempted fraud leads to the cancellation of the entry and, where applicable, of the prize.', 'md-concours' ) );

		$t[] = $h( __( 'Article 9 – Rules and disputes', 'md-concours' ) );
		$t[] = $p( __( 'Taking part in the Giveaway implies full acceptance of these rules, which can be consulted free of charge on the Giveaway page. These rules are governed by the law of the Organizer’s country. Any complaint must be sent in writing to the Organizer ({contact_email}) no later than 30 days after the end of the Giveaway. Failing an amicable agreement, the dispute will be submitted to the competent courts.', 'md-concours' ) );

		return implode( "\n", $t );
	}
}
