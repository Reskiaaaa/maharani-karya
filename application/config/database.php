<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/*
 * Nilai default sesuai XAMPP (user root tanpa password).
 * Di server asli gunakan user database khusus dan isi lewat variabel
 * lingkungan DB_HOST, DB_USER, DB_PASS, DB_NAME.
 */
$active_group = 'default';
$query_builder = TRUE;

$db['default'] = array(
	'dsn'      => '',
	'hostname' => getenv('DB_HOST') ?: 'localhost',
	'username' => getenv('DB_USER') ?: 'root',
	'password' => getenv('DB_PASS') ?: '',
	'database' => getenv('DB_NAME') ?: 'db_maharani_karya',
	'dbdriver' => 'mysqli',
	'dbprefix' => '',
	'pconnect' => FALSE,
	'db_debug' => (ENVIRONMENT !== 'production'),
	'cache_on' => FALSE,
	'cachedir' => '',
	'char_set' => 'utf8mb4',
	'dbcollat' => 'utf8mb4_unicode_ci',
	'swap_pre' => '',
	'encrypt'  => FALSE,
	'compress' => FALSE,
	'stricton' => TRUE,
	'failover' => array(),
	'save_queries' => (ENVIRONMENT !== 'production')
);
