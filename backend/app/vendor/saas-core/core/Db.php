<?php
/**
 * SaaS Core — database connection. Plain PDO, no WordPress, no $wpdb.
 * Every product bootstraps this once (see crm-saas/app/bootstrap.php)
 * and passes the PDO instance into the rest of its own code — this
 * class holds no product-specific knowledge at all.
 *
 * Credentials are never read from this file or from git: they come
 * from a local config array handed in by the caller's own
 * config.local.php, which is created once by hand on the server and
 * is never part of a deploy.
 */
namespace SaasCore;

class Db {
	private static ?\PDO $connection = null;

	public static function connect( array $config ): \PDO {
		if ( self::$connection instanceof \PDO ) {
			return self::$connection;
		}

		$dsn = sprintf(
			'mysql:host=%s;dbname=%s;charset=utf8mb4',
			$config['db_host'],
			$config['db_name']
		);

		self::$connection = new \PDO(
			$dsn,
			$config['db_user'],
			$config['db_pass'],
			array(
				\PDO::ATTR_ERRMODE            => \PDO::ERRMODE_EXCEPTION,
				\PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_OBJ,
				\PDO::ATTR_EMULATE_PREPARES   => false,
			)
		);

		return self::$connection;
	}
}
