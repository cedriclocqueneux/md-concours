<?php
/**
 * Structure du widget. Le contenu interactif est construit par assets/js/front.js.
 * Pour personnaliser ce gabarit, copiez-le dans votre thème : md-concours/widget.php
 *
 * @var int     $id
 * @var WP_Post $post
 * @var array   $s
 * @var array   $cfg
 * @var bool    $is_cal
 * @var string  $accent
 */
defined( 'ABSPATH' ) || exit;

$md_concours_theme_tpl = locate_template( 'md-concours/widget.php' );
if ( $md_concours_theme_tpl && __FILE__ !== $md_concours_theme_tpl ) {
	include $md_concours_theme_tpl;
	return;
}
?>
<section class="mdc<?php echo $is_cal ? ' mdc--calendar' : ''; ?>" id="mdc-<?php echo (int) $id; ?>" style="--mdc-accent:<?php echo esc_attr( $accent ); ?>" data-mdc="<?php echo esc_attr( wp_json_encode( $cfg ) ); ?>" aria-label="<?php /* translators: %s: giveaway title. */ echo esc_attr( sprintf( __( 'Giveaway: %s', 'md-concours' ), get_the_title( $id ) ) ); ?>">
	<?php if ( 'publish' !== $post->post_status ) : ?>
		<p class="mdc-draft"><?php esc_html_e( 'Preview: this giveaway is not published, only editors can see it.', 'md-concours' ); ?></p>
	<?php endif; ?>

	<div class="mdc-hero">
		<span class="mdc-kicker"><?php echo esc_html( $is_cal ? __( 'Giveaway calendar', 'md-concours' ) : __( 'Giveaway', 'md-concours' ) ); ?></span>
		<h2 class="mdc-title"><?php echo esc_html( get_the_title( $id ) ); ?></h2>
		<?php if ( has_post_thumbnail( $id ) ) : ?>
			<figure class="mdc-hero-img"><?php echo get_the_post_thumbnail( $id, 'large', array( 'loading' => 'lazy', 'sizes' => '(max-width: 900px) 100vw, 840px' ) ); ?></figure>
		<?php endif; ?>
		<?php $md_concours_dates = MD_Concours_Front::dates_label( $s ); ?>
		<?php $md_concours_prize = MD_Concours_Front::prize_label( $id, $s ); ?>
		<?php if ( $md_concours_prize || $md_concours_dates ) : ?>
			<div class="mdc-meta">
				<?php if ( $md_concours_prize ) : ?>
					<span class="mdc-chip mdc-value"><span aria-hidden="true">🎁</span> <?php echo esc_html( $md_concours_prize ); ?></span>
				<?php endif; ?>
				<?php if ( $md_concours_dates ) : ?>
					<span class="mdc-chip mdc-dates"><span aria-hidden="true">📅</span> <?php echo esc_html( $md_concours_dates ); ?></span>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	</div>

	<?php if ( trim( $post->post_content ) ) : ?>
		<div class="mdc-desc"><?php echo wp_kses_post( wpautop( $post->post_content ) ); ?></div>
	<?php endif; ?>

	<div class="mdc-stats" aria-live="polite">
		<div class="mdc-stat"><span class="mdc-stat-n" data-mdc-countdown>–</span><span class="mdc-stat-l" data-mdc-countdown-label><?php esc_html_e( 'Time left', 'md-concours' ); ?></span></div>
		<div class="mdc-stat"><span class="mdc-stat-n" data-mdc-mine>0</span><span class="mdc-stat-l"><?php esc_html_e( 'Your entries', 'md-concours' ); ?></span></div>
		<?php if ( $s['show_count'] ) : ?>
			<div class="mdc-stat"><span class="mdc-stat-n" data-mdc-total>–</span><span class="mdc-stat-l"><?php esc_html_e( 'Total entries', 'md-concours' ); ?></span></div>
		<?php endif; ?>
	</div>

	<div class="mdc-body">
		<p class="mdc-loading"><?php esc_html_e( 'Loading the giveaway…', 'md-concours' ); ?></p>
		<noscript><p><?php esc_html_e( 'Enable JavaScript to enter this giveaway.', 'md-concours' ); ?></p></noscript>
	</div>

	<?php $md_concours_zone = MD_Concours_Geo::allowed( $id ); ?>
	<?php $md_concours_rules = MD_Concours_Rules::get( $id ); ?>
	<?php if ( $md_concours_zone || $md_concours_rules['mode'] ) : ?>
	<footer class="mdc-footer">
	<?php endif; ?>
	<?php if ( $md_concours_zone ) : ?>
		<p class="mdc-foot mdc-zone"><span aria-hidden="true">🌍</span> <?php /* translators: %s: allowed countries. */ echo esc_html( sprintf( __( 'Giveaway open to residents of: %s.', 'md-concours' ), MD_Concours_Geo::names( $md_concours_zone ) ) ); ?></p>
	<?php endif; ?>

	<?php if ( 'text' === $md_concours_rules['mode'] ) : ?>
		<p class="mdc-foot"><span aria-hidden="true">📄</span> <button type="button" class="mdc-link" data-mdc-rules><?php esc_html_e( 'Contest rules', 'md-concours' ); ?></button></p>
		<template class="mdc-rules-tpl"><?php echo MD_Concours_Rules::render( $id, get_permalink() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- filtré par wp_kses_post. ?></template>
	<?php elseif ( $md_concours_rules['mode'] ) : ?>
		<p class="mdc-foot"><span aria-hidden="true">📄</span> <a href="<?php echo esc_url( $md_concours_rules['url'] ); ?>" target="_blank" rel="noopener" data-mdc-rules><?php esc_html_e( 'Contest rules', 'md-concours' ); ?></a></p>
	<?php endif; ?>
	<?php if ( $md_concours_zone || $md_concours_rules['mode'] ) : ?>
	</footer>
	<?php endif; ?>
</section>
