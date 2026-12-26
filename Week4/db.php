<?php

/**
 * Database connection configuration for KIWI LEARN (Week 4).
 * Update DB_NAME, DB_USER, and DB_PASS if deploying to phpMyAdmin on your server.
 */
define('DB_HOST', 'localhost');
define('DB_NAME', 'kiwi_learn');
define('DB_USER', 'root');
define('DB_PASS', '');

/**
 * Create and return a PDO database connection, or null if unavailable.
 */
function getDatabaseConnection(?string &$connectionError = null): ?PDO {
  $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';

  try {
    return new PDO($dsn, DB_USER, DB_PASS, [
      PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
      PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
      PDO::ATTR_EMULATE_PREPARES => false,
    ]);
  } catch (PDOException $e) {
    $connectionError = $e->getMessage();
    return null;
  }
}
