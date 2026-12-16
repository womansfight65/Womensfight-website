<?php
/**
 * SaaS Core — authentication. No WordPress, no wp_signon(): plain PHP
 * sessions + password_hash()/password_verify(), same security
 * properties, none of the WordPress coupling.
 */
namespace SaasCore\Auth;

use PDO;

class Auth {
	public function __construct( private PDO $db ) {}

	public function start(): void {
		if ( PHP_SESSION_ACTIVE !== session_status() ) {
			session_set_cookie_params(
				array(
					'lifetime' => 0,
					'path'     => '/',
					'secure'   => ( ! empty( $_SERVER['HTTPS'] ) ),
					'httponly' => true,
					'samesite' => 'Lax',
				)
			);
			session_start();
		}
	}

	public function currentUserId(): int {
		return (int) ( $_SESSION['user_id'] ?? 0 );
	}

	public function check(): bool {
		return $this->currentUserId() > 0;
	}

	public function register( string $name, string $email, string $password ): array {
		$email = strtolower( trim( $email ) );
		if ( '' === $name || '' === $email || strlen( $password ) < 8 ) {
			return array( false, 'নাম, ইমেইল ঠিকভাবে দিন এবং পাসওয়ার্ড অন্তত ৮ অক্ষরের হতে হবে।' );
		}

		$stmt = $this->db->prepare( 'SELECT id FROM users WHERE email = ?' );
		$stmt->execute( array( $email ) );
		if ( $stmt->fetch() ) {
			return array( false, 'এই ইমেইল দিয়ে আগেই একটি অ্যাকাউন্ট আছে।' );
		}

		$stmt = $this->db->prepare(
			'INSERT INTO users (name, email, password_hash, created_at) VALUES (?, ?, ?, NOW())'
		);
		$stmt->execute( array( $name, $email, password_hash( $password, PASSWORD_DEFAULT ) ) );
		$userId = (int) $this->db->lastInsertId();

		$this->logIn( $userId );
		return array( true, $userId );
	}

	public function attemptLogin( string $email, string $password ): array {
		$stmt = $this->db->prepare( 'SELECT id, password_hash FROM users WHERE email = ?' );
		$stmt->execute( array( strtolower( trim( $email ) ) ) );
		$user = $stmt->fetch();

		if ( ! $user || ! password_verify( $password, $user->password_hash ) ) {
			return array( false, 'ভুল ইমেইল বা পাসওয়ার্ড।' );
		}

		$this->logIn( (int) $user->id );
		return array( true, (int) $user->id );
	}

	private function logIn( int $userId ): void {
		session_regenerate_id( true );
		$_SESSION['user_id'] = $userId;
	}

	public function logOut(): void {
		$_SESSION = array();
		session_destroy();
	}

	/** CSRF token — one per session, compared on every state-changing POST. */
	public function csrfToken(): string {
		if ( empty( $_SESSION['csrf_token'] ) ) {
			$_SESSION['csrf_token'] = bin2hex( random_bytes( 32 ) );
		}
		return $_SESSION['csrf_token'];
	}

	public function checkCsrf( ?string $token ): bool {
		return is_string( $token ) && ! empty( $_SESSION['csrf_token'] ) && hash_equals( $_SESSION['csrf_token'], $token );
	}
}
