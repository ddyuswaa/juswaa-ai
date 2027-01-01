<?php


/**
 * Provides the public upload test entry point.
 */

echo json_encode(['error' => $_FILES['f']['error'] ?? 'no file', 'tmp' => ini_get('upload_tmp_dir'), 'writable' => is_writable(ini_get('upload_tmp_dir')), 'ini' => php_ini_loaded_file()]);
