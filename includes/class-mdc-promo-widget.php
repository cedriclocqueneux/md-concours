<?php
defined( 'ABSPATH' ) || exit;

/**
 * Widget « MD Concours – mise en avant » (Apparence › Widgets), pour la barre latérale.
 */
class MD_Concours_Promo_Widget extends WP_Widget {

	public function __construct() {
		parent::__construct(
			'mdc_promo',
			__( 'MD Concours – giveaway promotion', 'md-concours' ),
			array(
				'description'                 => __( 'Makes people want to enter a giveaway: image, prize, countdown and button to the giveaway page.', 'md-concours' ),
				'customize_selective_refresh' => true,
			)
		);
	}

	public function widget( $args, $instance ) {
		$html = MD_Concours_Promo::render(
			array(
				'id'     => isset( $instance['contest'] ) ? $instance['contest'] : 'auto',
				'layout' => isset( $instance['layout'] ) ? $instance['layout'] : 'card',
				'button' => isset( $instance['button'] ) ? $instance['button'] : '',
			)
		);
		if ( '' === $html ) {
			return; // Aucun concours en cours : le widget ne prend aucune place.
		}
		echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		if ( ! empty( $instance['title'] ) ) {
			echo $args['before_title'] . esc_html( apply_filters( 'widget_title', $instance['title'], $instance, $this->id_base ) ) . $args['after_title']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	public function form( $instance ) {
		$instance = wp_parse_args(
			(array) $instance,
			array(
				'title'   => '',
				'contest' => 'auto',
				'layout'  => 'card',
				'button'  => '',
			)
		);
		?>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"><?php esc_html_e( 'Widget title (optional)', 'md-concours' ); ?></label>
			<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>" type="text" value="<?php echo esc_attr( $instance['title'] ); ?>">
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'contest' ) ); ?>"><?php esc_html_e( 'Giveaway', 'md-concours' ); ?></label>
			<select class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'contest' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'contest' ) ); ?>">
				<?php foreach ( MD_Concours_Promo::choices() as $c ) : ?>
					<option value="<?php echo esc_attr( $c['value'] ); ?>" <?php selected( (string) $instance['contest'], $c['value'] ); ?>><?php echo esc_html( $c['label'] ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'layout' ) ); ?>"><?php esc_html_e( 'Format', 'md-concours' ); ?></label>
			<select class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'layout' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'layout' ) ); ?>">
				<option value="card" <?php selected( $instance['layout'], 'card' ); ?>><?php esc_html_e( 'Card (sidebar)', 'md-concours' ); ?></option>
				<option value="banner" <?php selected( $instance['layout'], 'banner' ); ?>><?php esc_html_e( 'Wide banner (home page)', 'md-concours' ); ?></option>
			</select>
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'button' ) ); ?>"><?php esc_html_e( 'Button text (optional)', 'md-concours' ); ?></label>
			<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'button' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'button' ) ); ?>" type="text" value="<?php echo esc_attr( $instance['button'] ); ?>">
		</p>
		<p class="description"><?php esc_html_e( 'With “Automatic”, the widget shows the giveaway currently running and disappears when there is none.', 'md-concours' ); ?></p>
		<?php
	}

	public function update( $new, $old ) {
		$contest = isset( $new['contest'] ) ? sanitize_text_field( $new['contest'] ) : 'auto';
		return array(
			'title'   => isset( $new['title'] ) ? sanitize_text_field( $new['title'] ) : '',
			'contest' => 'auto' === $contest ? 'auto' : (string) absint( $contest ),
			'layout'  => isset( $new['layout'] ) && 'banner' === $new['layout'] ? 'banner' : 'card',
			'button'  => isset( $new['button'] ) ? sanitize_text_field( $new['button'] ) : '',
		);
	}
}
