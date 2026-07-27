<?php
/**
 * YBT Encryption — Backward-compatible facade.
 *
 * Since v3.7, the actual logic lives in focused modules:
 *   YBT_Crypto              — AES-256-CBC + HMAC encrypt/decrypt
 *   YBT_Credential_Store    — API key + password hashing (bcrypt)
 *   YBT_CSRF_Guard          — CSRF token generation + verification
 *   YBT_GDPR_Helper         — PII anonymization (email, phone, IP)
 *
 * This file delegates every call to the appropriate module so that
 * existing callers (ybt_encryption()->encrypt(), etc.) continue to
 * work without changes.
 *
 * @since   3.7  Refactored into facade.
 * @package YBT_Packer
 */
if (!defined('ABSPATH')) {
	exit('Direct access denied.');
}

class YBT_Encryption {
	private static $instance = null;

	public static function getInstance(): self {
		if (self::$instance === null) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {}
	private function __clone() {}
	public function __wakeup(): void {
		throw new \Exception('Cannot unserialize a singleton.');
	}

	/* ─── Delegation: YBT_Crypto ───────────────────────────────────── */

	public function encrypt(string $data) {
		return ybt_crypto()->encrypt($data);
	}

	public function decrypt(string $data) {
		return ybt_crypto()->decrypt($data);
	}

	/* ─── Delegation: YBT_Credential_Store ─────────────────────────── */

	public function hash_password(string $password) {
		return ybt_credentials()->hash_password($password);
	}

	public function verify_password(string $password, string $hash): bool {
		return ybt_credentials()->verify_password($password, $hash);
	}

	public function generate_token(int $length = 32): string {
		return ybt_crypto()->generate_token($length);
	}

	public function generate_api_key(): string {
		return ybt_credentials()->generate_api_key();
	}

	public function hash_api_key(string $api_key): string {
		return ybt_credentials()->hash_api_key($api_key);
	}

	public function verify_api_key(string $api_key, string $stored_hash): bool {
		return ybt_credentials()->verify_api_key($api_key, $stored_hash);
	}

	/* ─── Delegation: YBT_GDPR_Helper ──────────────────────────────── */

	public function anonymize_email(string $email): string {
		return ybt_gdpr()->anonymize_email($email);
	}

	public function anonymize_phone(string $phone): string {
		return ybt_gdpr()->anonymize_phone($phone);
	}

	public function anonymize_ip(string $ip): string {
		return ybt_gdpr()->anonymize_ip($ip);
	}

	/* ─── Delegation: YBT_CSRF_Guard ──────────────────────────────── */

	public function secure_compare(string $known, string $user): bool {
		return ybt_crypto()->secure_compare($known, $user);
	}

	public function generate_csrf_token() {
		return ybt_csrf()->generate_token();
	}

	public function verify_csrf_token(string $token): bool {
		return ybt_csrf()->verify_token($token);
	}
}

/**
 * Helper function to get encryption instance
 *
 * @return YBT_Encryption
 */
function ybt_encryption(): YBT_Encryption {
	return YBT_Encryption::getInstance();
}