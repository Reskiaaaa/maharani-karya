<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/*
| -------------------------------------------------------------------------
| URI ROUTING
| -------------------------------------------------------------------------
| This file lets you re-map URI requests to specific controller functions.
|
| Typically there is a one-to-one relationship between a URL string
| and its corresponding controller class/method. The segments in a
| URL normally follow this pattern:
|
|	example.com/class/method/id/
|
| In some instances, however, you may want to remap this relationship
| so that a different class/function is called than the one
| corresponding to the URL.
|
| Please see the user guide for complete details:
|
|	https://codeigniter.com/userguide3/general/routing.html
|
| -------------------------------------------------------------------------
| RESERVED ROUTES
| -------------------------------------------------------------------------
|
| There are three reserved routes:
|
|	$route['default_controller'] = 'welcome';
|
| This route indicates which controller class should be loaded if the
| URI contains no data. In the above example, the "welcome" class
| would be loaded.
|
|	$route['404_override'] = 'errors/page_missing';
|
| This route will tell the Router which controller/method to use if those
| provided in the URL cannot be matched to a valid route.
|
|	$route['translate_uri_dashes'] = FALSE;
|
| This is not exactly a route, but allows you to automatically route
| controller and method names that contain dashes. '-' isn't a valid
| class or method name character, so it requires translation.
| When you set this option to TRUE, it will replace ALL dashes in the
| controller and method URI segments.
|
| Examples:	my-controller/index	-> my_controller/index
|		my-controller/my-method	-> my_controller/my_method
*/
$route['default_controller'] = 'dashboard';
$route['404_override'] = '';
$route['translate_uri_dashes'] = FALSE;

// URL singkat berbahasa Indonesia
$route['login']          = 'login';
$route['logout']         = 'login/logout';
$route['ganti-password'] = 'akun/password';
$route['pengguna']       = 'pengguna';
$route['api-key']        = 'apikey';

// Data master (Tahap 6)
$route['jenis-kayu']              = 'jenis_kayu';
$route['jenis-kayu/(.+)']       = 'jenis_kayu/$1';
$route['ukuran-kayu']             = 'ukuran_kayu';
$route['ukuran-kayu/(.+)']      = 'ukuran_kayu/$1';
$route['stok']                    = 'stok';
$route['stok/(.+)']             = 'stok/$1';

// Transaksi (Tahap 7)
$route['barang-masuk']            = 'barang_masuk';
$route['barang-masuk/(.+)']       = 'barang_masuk/$1';
$route['barang-keluar']           = 'barang_keluar';
$route['barang-keluar/(.+)']      = 'barang_keluar/$1';

// REST API (Tahap 9): semua permintaan /api/... ditangani Api_v1::rute()
$route['api']            = 'api_v1/rute';
$route['api/(.*)']       = 'api_v1/rute';
$route['api-key/dokumentasi'] = 'apikey/dokumentasi';
$route['api-key/(.+)']   = 'apikey/$1';
$route['pengguna/(.+)']  = 'pengguna/$1';
$route['log-aktivitas']  = 'log_aktivitas';
$route['role']          = 'role';
$route['role/(.+)']     = 'role/$1';
