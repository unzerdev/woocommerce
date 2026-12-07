<?php

namespace UnzerPayments\Services;

/**
 * A short-lived, per-order lease. All decisions use writes on the options table
 * so neither object-cache reads nor reads from a replica decide ownership.
 */
final class WebhookOrderLock {

	private const LEASE_SECONDS = 300;

	private $name;
	private $owner;

	public function __construct( $orderId ) {
		$this->name  = '_unzer_webhook_lock_' . (int) $orderId;
		$this->owner = wp_generate_uuid4();
	}

	public function acquire(): bool {
		global $wpdb;

		// option_name is unique. Concurrent deliveries cannot both insert this row.
		$inserted = $wpdb->query(
			$wpdb->prepare(
				"INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload)
				VALUES (%s, CONCAT(%s, ':', UNIX_TIMESTAMP() + %d), 'no')",
				$this->name,
				$this->owner,
				self::LEASE_SECONDS
			)
		);
		if ( 0 !== $inserted ) {
			return 1 === $inserted;
		}

		// Recover a lease abandoned by a terminated request. The expiry check
		// and replacement are a single write, including when several retries race.
		return 1 === $wpdb->query(
			$wpdb->prepare(
				"UPDATE {$wpdb->options}
				SET option_value = CONCAT(%s, ':', UNIX_TIMESTAMP() + %d)
				WHERE option_name = %s AND CAST(SUBSTRING_INDEX(option_value, ':', -1) AS UNSIGNED) <= UNIX_TIMESTAMP()",
				$this->owner,
				self::LEASE_SECONDS,
				$this->name
			)
		);
	}

	public function renew() {
		global $wpdb;

		// Rotate the token so an UPDATE within the same second still modifies one row.
		$newOwner = wp_generate_uuid4();
		$updated  = $wpdb->query(
			$wpdb->prepare(
				"UPDATE {$wpdb->options}
				SET option_value = CONCAT(%s, ':', UNIX_TIMESTAMP() + %d)
				WHERE option_name = %s AND SUBSTRING_INDEX(option_value, ':', 1) = %s
				AND CAST(SUBSTRING_INDEX(option_value, ':', -1) AS UNSIGNED) > UNIX_TIMESTAMP()",
				$newOwner,
				self::LEASE_SECONDS,
				$this->name,
				$this->owner
			)
		);
		if ( 1 !== $updated ) {
			throw new \RuntimeException( 'Unable to renew webhook order lock' );
		}
		$this->owner = $newOwner;
	}

	public function release() {
		global $wpdb;
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE option_name = %s AND SUBSTRING_INDEX(option_value, ':', 1) = %s",
				$this->name,
				$this->owner
			)
		);
	}
}
