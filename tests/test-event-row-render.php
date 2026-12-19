<?php
/**
 * Integration smoke test: extroverting_render_event_row() renders the
 * calendar date tile, the title link, tags, and the tonight state.
 *
 * @package Extroverting\Theme\Tests
 */

class Test_Event_Row_Render extends WP_UnitTestCase {

	public function set_up() {
		parent::set_up();
		update_option( 'timezone_string', 'America/Los_Angeles' );
		if ( ! post_type_exists( 'ext_event' ) ) {
			register_post_type( 'ext_event', array(
				'labels'   => array( 'name' => 'Events' ),
				'public'   => true,
				'supports' => array( 'title', 'editor', 'excerpt', 'thumbnail' ),
			) );
		}
		if ( ! taxonomy_exists( 'ext_event_cat' ) ) {
			register_taxonomy( 'ext_event_cat', 'ext_event', array( 'hierarchical' => true ) );
		}
	}

	public function tear_down() {
		update_option( 'timezone_string', '' );
		parent::tear_down();
	}

	/**
	 * Build a city + event and render its list row.
	 *
	 * @param array  $meta Event meta overrides.
	 * @param string $cat  Category term name to assign (empty = none).
	 * @param string $date ext_date override; defaults to three days out.
	 * @return string Rendered HTML.
	 */
	private function render_row( array $meta = array(), string $cat = '', ?string $date = null ) {
		$city = self::factory()->post->create(
			array( 'post_type' => 'ext_city', 'post_title' => 'Culver City' )
		);
		$id = self::factory()->post->create(
			array( 'post_type' => 'ext_event', 'post_status' => 'publish', 'post_title' => 'OKC Live at The Midtown' )
		);
		update_post_meta( $id, 'ext_city', (string) $city );
		update_post_meta( $id, 'ext_date', $date ?? gmdate( 'Y-m-d', strtotime( current_time( 'Y-m-d' ) . ' +3 days' ) ) );
		update_post_meta( $id, 'ext_time', '6:00 PM – 10:00 PM' );
		update_post_meta( $id, 'ext_venue', 'The Wende Museum' );
		foreach ( $meta as $key => $value ) {
			update_post_meta( $id, $key, $value );
		}
		if ( '' !== $cat ) {
			$term = self::factory()->term->create( array( 'taxonomy' => 'ext_event_cat', 'name' => $cat ) );
			wp_set_object_terms( $id, (int) $term, 'ext_event_cat' );
		}

		ob_start();
		extroverting_render_event_row( $id );
		return (string) ob_get_clean();
	}

	public function test_row_renders_date_tile_and_title_link() {
		$html = $this->render_row();

		$this->assertStringContainsString( 'ext-datecell', $html );
		$this->assertStringContainsString( 'class="dow"', $html );
		$this->assertStringContainsString( 'class="num"', $html );
		$this->assertStringContainsString( 'class="mon"', $html );
		$this->assertStringContainsString( 'ext-eventbody', $html );
		$this->assertStringContainsString( '<h3><a href="', $html );
		$this->assertStringContainsString( 'OKC Live at The Midtown', $html );
		$this->assertStringContainsString( 'The Wende Museum', $html );
		$this->assertStringContainsString( 'ext-star', $html );
		$this->assertStringNotContainsString( 'tonight', $html, 'Future events are not tonight.' );
	}

	public function test_row_marks_today_as_tonight() {
		$html = $this->render_row( array(), '', current_time( 'Y-m-d' ) );

		$this->assertStringContainsString( 'tonight', $html );
		$this->assertStringContainsString( 'ext-tag-tonight', $html );
	}

	public function test_row_includes_category_and_quiz_tags() {
		$html = $this->render_row( array( 'ext_has_quiz' => '1' ), 'Music' );

		$this->assertStringContainsString( 'ext-tag-cat', $html );
		$this->assertStringContainsString( 'Music', $html );
		$this->assertStringContainsString( 'ext-tag-quiz', $html );
		$this->assertStringContainsString( 'Quiz available', $html );
	}
}
