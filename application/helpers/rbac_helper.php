<?php
defined('BASEPATH') OR exit('No direct script access allowed');

if ( ! function_exists('can'))
{
	/** Apakah pengguna yang login memiliki permission ini? Untuk view (menyembunyikan menu). */
	function can($kode)
	{
		return get_instance()->auth->can($kode);
	}
}

if ( ! function_exists('current_user'))
{
	function current_user()
	{
		return get_instance()->auth->user();
	}
}

if ( ! function_exists('foto_kayu_url'))
{
	/** URL foto variasi kayu; gambar pengganti jika belum ada. */
	function foto_kayu_url($nama_file = NULL)
	{
		if ($nama_file && preg_match('/^[A-Za-z0-9._-]+$/', $nama_file) && is_file(FCPATH.'assets/uploads/stocks/'.$nama_file))
		{
			return base_url('assets/uploads/stocks/'.$nama_file);
		}
		return base_url('assets/img/kayu-pengganti.svg');
	}
}
