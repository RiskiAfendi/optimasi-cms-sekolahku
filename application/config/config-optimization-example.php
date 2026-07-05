<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/*
| -------------------------------------------------------------------------
| Contoh konfigurasi optimasi untuk CMS Sekolahku berbasis CodeIgniter 3.
| File ini adalah referensi publik, bukan pengganti langsung config.php.
| Sesuaikan domain, path, dan environment sebelum dipakai di server sekolah.
| -------------------------------------------------------------------------
*/

// Base URL otomatis untuk HTTP/HTTPS tanpa menyimpan domain lokal/devtunnel.
$protocol = (
    ! empty($_SERVER['HTTPS'])
    && $_SERVER['HTTPS'] !== 'off'
) ? 'https://' : 'http://';

$host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';
$scriptPath = isset($_SERVER['SCRIPT_NAME'])
    ? str_replace(basename($_SERVER['SCRIPT_NAME']), '', $_SERVER['SCRIPT_NAME'])
    : '/';

$config['base_url'] = $protocol . $host . $scriptPath;

// Aktifkan kompresi output untuk membantu mengurangi payload HTML/CSS/JS.
// Pastikan tidak ada output sebelum CodeIgniter mengirim buffer response.
$config['compress_output'] = TRUE;
