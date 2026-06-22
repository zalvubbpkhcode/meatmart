<?php
/**
 * Shared image upload utility.
 */

/**
 * Handle a single file upload.
 *
 * @param string $fieldName   The $_FILES key
 * @param string $targetDir   Destination directory (must end with /)
 * @param string $prefix      Filename prefix (default: timestamp)
 * @return string|null  The saved filename on success, null on failure or no upload
 */
function handle_image_upload($fieldName, $targetDir, $prefix = null) {
    if (!isset($_FILES[$fieldName]) || $_FILES[$fieldName]['error'] !== UPLOAD_ERR_OK) {
        return null;
    }

    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0777, true);
    }

    if ($prefix === null) {
        $prefix = time() . '_';
    }

    $filename = $prefix . basename($_FILES[$fieldName]['name']);
    $targetFile = $targetDir . $filename;

    if (move_uploaded_file($_FILES[$fieldName]['tmp_name'], $targetFile)) {
        return $filename;
    }

    return null;
}

/**
 * Calculate discount percentage and effective discount price.
 *
 * @param float $harga        Regular price
 * @param float $harga_diskon Discounted price (0 or null means no discount)
 * @return array ['diskon_persen' => int, 'harga_diskon' => float|null]
 */
function calculate_discount($harga, $harga_diskon) {
    $diskon = 0;
    if ($harga_diskon > 0 && $harga_diskon < $harga) {
        $diskon = round((($harga - $harga_diskon) / $harga) * 100);
    } else {
        $harga_diskon = null;
    }
    return ['diskon_persen' => $diskon, 'harga_diskon' => $harga_diskon];
}
