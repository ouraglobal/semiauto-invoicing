<?php
/**
 * Protects the request forms against robots.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Request_Guard' ) ) {
	/**
	 * The browser solves a small calculation while the visitor types. Nobody has to read a picture, no cookie is set and no other
	 * company is asked. It does not stop every robot: it makes mass sending slow and costly.
	 *
	 * The task is a hidden number: hash( salt + number ) is known, the browser counts up until it finds the number. The server
	 * needs one calculation to check it. Tasks are signed, end after a while and can be used for one request only.
	 */
	class OG_PSR_Request_Guard {

		/**
		 * How long a task can be used, and how long a person needs at least, in seconds.
		 */
		const TIME     = 7200;
		const SHORTEST = 3;

		/**
		 * Highest number to look for, by strength.
		 */
		const WORK = array(
			'off'    => 0,
			'normal' => 30000,
			'strong' => 200000,
		);

		/**
		 * Requests of one address in an hour, and of all visitors before the task becomes ten times harder.
		 */
		const PER_ADDRESS = 10;
		const BUSY        = 30;

		/**
		 * New task.
		 *
		 * @param array $form Form.
		 * @return array
		 */
		public static function create( array $form ) {
			$most = self::WORK[ $form['guard'] ] ?? self::WORK['normal'];
			if ( self::get_count( 'all' ) >= self::BUSY ) {
				$most = max( self::WORK['normal'], $most ) * 10;
			}
			$salt = $form['id'] . '.' . time() . '.' . $most . '.' . bin2hex( random_bytes( 12 ) );
			$hash = hash( 'sha256', $salt . '.' . random_int( 0, $most ) );
			return array(
				'salt' => $salt,
				'hash' => $hash,
				'most' => $most,
				'sign' => self::sign( $salt, $hash ),
				'wait' => self::SHORTEST,
			);
		}

		/**
		 * Checks a solved task.
		 *
		 * @param array  $form  Form.
		 * @param array  $input "salt", "hash", "sign" and "number".
		 * @param string $trap  Entry of the field nobody sees.
		 * @return true|WP_Error Code "again" when the browser should fetch a new task and try once more by itself.
		 */
		public static function check( array $form, array $input, $trap ) {
			$text  = static function ( $key ) use ( $input ) {
				return is_string( $input[ $key ] ?? null ) ? substr( $input[ $key ], 0, 200 ) : '';
			};
			$again = new WP_Error( 'again', __( 'The security check took too long. Please send the form again.', 'semiauto-invoicing' ) );
			$salt  = $text( 'salt' );
			$parts = explode( '.', $salt );
			if ( 4 !== count( $parts ) || ! hash_equals( self::sign( $salt, $text( 'hash' ) ), $text( 'sign' ) ) || $parts[0] !== $form['id'] ) {
				return $again;
			}
			$age = time() - (int) $parts[1];
			if ( $age > self::TIME ) {
				return $again;
			}
			if ( ! ctype_digit( $text( 'number' ) ) || ! hash_equals( $text( 'hash' ), hash( 'sha256', $salt . '.' . $text( 'number' ) ) ) ) {
				return new WP_Error( 'robot', self::get_refusal() );
			}
			if ( '' !== $trap || $age < self::SHORTEST ) {
				return new WP_Error( 'robot', self::get_refusal() );
			}
			if ( self::get_count( self::get_address() ) >= self::PER_ADDRESS ) {
				return new WP_Error( 'many', __( 'You have sent many requests in a short time. Please try again in an hour or write to us by e-mail.', 'semiauto-invoicing' ) );
			}
			return true;
		}

		/**
		 * Whether a text contains a word of the block list of WordPress (Settings > Discussion).
		 *
		 * @param string $name  Name.
		 * @param string $email E-mail address.
		 * @param string $text  All other entries.
		 * @return bool
		 */
		public static function is_blocked( $name, $email, $text ) {
			return wp_check_comment_disallowed_list( $name, $email, '', $text, '', '' );
		}

		/**
		 * Answer to a robot. A person who is refused by mistake learns what to do.
		 *
		 * @return string
		 */
		public static function get_refusal() {
			return __( 'Your request was not sent, because it looks like an automatic message. Please write to us by e-mail.', 'semiauto-invoicing' );
		}

		/**
		 * Counts a request that was saved.
		 */
		public static function count_request() {
			foreach ( array( 'all', self::get_address() ) as $key ) {
				set_transient( self::get_name( $key ), self::get_count( $key ) + 1, HOUR_IN_SECONDS );
			}
		}

		/**
		 * Requests within about an hour.
		 *
		 * @param string $key Who.
		 * @return int
		 */
		private static function get_count( $key ) {
			return (int) get_transient( self::get_name( $key ) );
		}

		/**
		 * Name of a counter of this hour. The address of the visitor is only kept as a code that cannot be turned back, for an hour.
		 *
		 * @param string $key Who.
		 * @return string
		 */
		private static function get_name( $key ) {
			return 'ogpsr_rq_' . substr( wp_hash( $key . '|' . gmdate( 'Y-m-d H' ) ), 0, 24 );
		}

		/**
		 * Address of the visitor; of an IPv6 address the part that belongs to one connection.
		 *
		 * @return string
		 */
		private static function get_address() {
			$address = (string) WC_Geolocation::get_ip_address();
			$packed  = filter_var( $address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 ) ? inet_pton( $address ) : false;
			return false !== $packed ? bin2hex( substr( $packed, 0, 8 ) ) : $address;
		}

		/**
		 * Signs a task.
		 *
		 * @param string $salt Salt.
		 * @param string $hash Hash.
		 * @return string
		 */
		private static function sign( $salt, $hash ) {
			return hash_hmac( 'sha256', $salt . '|' . $hash, wp_salt( 'nonce' ) );
		}
	}
}
