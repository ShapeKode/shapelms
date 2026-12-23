<?php
/**
 * Courses link in the page-list fallback menus.
 *
 * @package ShapeLMS
 */

namespace ShapeLMS\Frontend;

use ShapeLMS\Content\PostTypes;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * When no menu is assigned, themes list the site's pages in the header (wp_page_menu() in
 * classic themes such as Astra, the Page List block in a block theme's Navigation). The course
 * archive is a post type archive, not a page, so it never shows there: this adds it.
 * Menus the site owner built are left alone.
 */
class PageMenu {

	/**
	 * Hooks the menus.
	 *
	 * @return void
	 */
	public function register() {
		add_filter( 'wp_list_pages', array( $this, 'page_menu' ), 10, 2 );
		add_filter( 'render_block_core/page-list', array( $this, 'page_list_block' ), 10, 2 );
	}

	/**
	 * Adds the Courses item to the pages wp_page_menu() lists, right after "Home".
	 *
	 * @param string               $output List items.
	 * @param array<string, mixed> $args   wp_list_pages() arguments.
	 * @return string
	 */
	public function page_menu( $output, $args ) {
		// Only the list wp_page_menu() asks for: it passes its own menu_class, wp_list_pages() has none.
		if ( ! is_array( $args ) || ! isset( $args['menu_class'] ) || ! empty( $args['child_of'] ) ) {
			return $output;
		}

		$url = $this->archive_url();
		if ( '' === $url || false !== strpos( $output, 'shapelms-courses-menu-item' ) ) {
			return $output;
		}

		$classes = array( 'page_item', 'menu-item', 'shapelms-courses-menu-item' );
		if ( $this->is_current() ) {
			$classes[] = 'current_page_item';
			$classes[] = 'current-menu-item';
		}

		$atts = array( 'href' => $url );
		if ( $this->is_current() ) {
			$atts['aria-current'] = 'page';
		}
		// Themes style page menu links through core's page_menu_link_attributes filter (Astra
		// adds its menu-link class); reuse the class the theme gave the other links.
		$link_class = $this->theme_link_class( $output );
		if ( '' !== $link_class ) {
			$atts['class'] = $link_class;
		}

		$item = '<li class="' . esc_attr( implode( ' ', $classes ) ) . '"><a' . $this->attributes( $atts ) . '>'
			. esc_html( $this->label() ) . '</a></li>';

		return $item . $output;
	}

	/**
	 * Adds the Courses item to the Page List block, after the front page when it is listed.
	 *
	 * @param string               $content Block HTML.
	 * @param array<string, mixed> $block   Parsed block.
	 * @return string
	 */
	public function page_list_block( $content, $block ) {
		// A Page List limited to one parent's children is not a site menu.
		if ( ! empty( $block['attrs']['parentPageID'] ) || false !== strpos( $content, 'shapelms-courses-menu-item' ) ) {
			return $content;
		}

		$url = $this->archive_url();
		if ( '' === $url ) {
			return $content;
		}

		$in_navigation = false !== strpos( $content, 'wp-block-navigation-item' );
		$classes       = array( 'wp-block-pages-list__item', 'shapelms-courses-menu-item' );
		$link_classes  = array( 'wp-block-pages-list__item__link' );
		if ( $in_navigation ) {
			$classes[]      = 'wp-block-navigation-item';
			$classes[]      = 'open-on-hover-click';
			$link_classes[] = 'wp-block-navigation-item__content';
		}
		if ( $this->is_current() ) {
			$classes[] = 'current-menu-item';
		}

		$item = '<li class="' . esc_attr( implode( ' ', $classes ) ) . '"><a class="' . esc_attr( implode( ' ', $link_classes ) ) . '" href="' . esc_url( $url ) . '"'
			. ( $this->is_current() ? ' aria-current="page"' : '' ) . '>' . esc_html( $this->label() ) . '</a></li>';

		// After the first item, which is the front page when the site has one, else first.
		$front = (int) get_option( 'page_on_front' );
		if ( $front && 'page' === get_option( 'show_on_front' ) ) {
			$end = strpos( $content, '</li>' );
			if ( false !== $end ) {
				return substr( $content, 0, $end + 5 ) . $item . substr( $content, $end + 5 );
			}
		}

		$start = strpos( $content, '>' );
		if ( false === $start ) {
			return $content;
		}

		return substr( $content, 0, $start + 1 ) . $item . substr( $content, $start + 1 );
	}

	/**
	 * Course archive URL, empty when the menus should not show it.
	 *
	 * @return string
	 */
	private function archive_url() {
		/**
		 * Filters whether the Courses link is added to the page-list fallback menus.
		 *
		 * @param bool $show Whether to add it.
		 */
		if ( ! apply_filters( 'shapelms_page_menu_courses', true ) ) {
			return '';
		}

		$url = get_post_type_archive_link( PostTypes::COURSE );

		return is_string( $url ) ? $url : '';
	}

	/**
	 * Menu label: the course post type's name.
	 *
	 * @return string
	 */
	private function label() {
		$object = get_post_type_object( PostTypes::COURSE );

		return $object && ! empty( $object->labels->name ) ? (string) $object->labels->name : __( 'Courses', 'shapelms' );
	}

	/**
	 * Whether the course archive is being viewed.
	 *
	 * @return bool
	 */
	private function is_current() {
		return is_post_type_archive( PostTypes::COURSE );
	}

	/**
	 * The class of the first link in a page menu, as the theme styled it.
	 *
	 * @param string $html Page menu HTML.
	 * @return string
	 */
	private function theme_link_class( $html ) {
		$tags = new \WP_HTML_Tag_Processor( (string) $html );

		if ( ! $tags->next_tag( 'a' ) ) {
			return '';
		}

		$class = $tags->get_attribute( 'class' );

		return is_string( $class ) ? trim( $class ) : '';
	}

	/**
	 * Builds escaped HTML attributes.
	 *
	 * @param array<string, mixed> $atts Attributes.
	 * @return string
	 */
	private function attributes( array $atts ) {
		$html = '';

		foreach ( $atts as $name => $value ) {
			if ( ! is_scalar( $value ) || '' === (string) $value ) {
				continue;
			}
			$value = 'href' === $name ? esc_url( (string) $value ) : esc_attr( (string) $value );
			$html .= ' ' . esc_attr( (string) $name ) . '="' . $value . '"';
		}

		return $html;
	}
}
