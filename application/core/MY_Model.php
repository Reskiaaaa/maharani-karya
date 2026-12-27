<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Induk semua model aplikasi. Koneksi database dibuka saat model pertama dimuat.
 */
class MY_Model extends CI_Model {

	public function __construct()
	{
		parent::__construct();
		$this->load->database();
	}
}
