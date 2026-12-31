<?php
/**
 * The trust seal.
 *
 * @package Verify_Trusted
 */

namespace Verify_Trusted;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

/**
 * Renders a company's trust seal as a plain image, without VerifyTrusted's script.
 *
 * @since 2.0.0
 */
class Trust_Seal {

	/**
	 * Render the seal.
	 *
	 * @since 2.0.0
	 * @param array<string,mixed> $seal       From Company_Reader::read_seal().
	 * @param array<string,mixed> $attributes Block attributes.
	 * @return string '' when there is no image.
	 */
	public function render( array $seal, array $attributes ): string {
		$image_url = esc_url( $seal['image_url'], array( 'https' ) );
		$link_url  = $attributes['show_reputation_link'] ? esc_url( $seal['link_url'], array( 'https' ) ) : '';

		if ( '' === $image_url ) {
			return '';
		}

		$width      = $attributes['width'] ?? SEAL_WIDTH_DEFAULT;
		$height     = $seal['width'] > 0 ? (int) round( $width * $seal['height'] / $seal['width'] ) : 0;
		$image_html = sprintf(
			'<img class="verifytrusted-seal__image" src="%s" alt="%s" width="%d"%s loading="lazy" decoding="async" />',
			$image_url,
			esc_attr( '' === $seal['alt_text'] ? __( 'VerifyTrusted trust seal', 'verifytrusted' ) : $seal['alt_text'] ),
			$width,
			$height > 0 ? sprintf( ' height="%d"', $height ) : ''
		);

		return '' === $link_url ? $image_html : sprintf( '<a href="%s">%s</a>', $link_url, $image_html );
	}
}
