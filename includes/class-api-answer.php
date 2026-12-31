<?php
/**
 * An answer from a VerifyTrusted server.
 *
 * @package Verify_Trusted
 */

namespace Verify_Trusted;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

/**
 * What a request found, with its data or the reason there is none.
 *
 * @since 2.0.0
 */
class Api_Answer {

	/**
	 * Hold an answer.
	 *
	 * @since 2.0.0
	 * @param string $outcome  One of the ANSWER_* constants.
	 * @param array  $data     The data; empty unless the outcome is ANSWER_FOUND.
	 * @param string $reason   Why there is no data, for logs and the settings page.
	 * @param bool   $is_asked Whether the request was made; false during a wait, or with no time left.
	 */
	public function __construct(
		public readonly string $outcome,
		public readonly array $data = array(),
		public readonly string $reason = '',
		public readonly bool $is_asked = true,
	) {}
}
