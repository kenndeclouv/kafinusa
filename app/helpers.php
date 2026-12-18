<?php

if (! function_exists('formatWeight')) {
    /**
     * Format berat yang disimpan dalam satuan Gram di database
     * menjadi satuan Kg agar seragam.
     *
     * @param int|float $grams
     * @return string
     */
    function formatWeight($grams)
    {
        $kg = round((float) $grams / 1000, 2);
        $formatted = ($kg == 0) ? '0' : rtrim(rtrim(number_format($kg, 2, ',', '.'), '0'), ',');
        return $formatted . ' Kg';
    }
}

if (! function_exists('formatQuantity')) {
    /**
     * Format angka kuantitas agar tidak ada desimal .00/.0 jika bulat,
     * tapi tetap menampilkan desimal penting (tanpa nol di belakang koma).
     *
     * @param int|float $value
     * @return string
     */
    function formatQuantity($value)
    {
        $rounded = round((float) $value, 2);
        if ($rounded == 0) {
            return '0';
        }
        return rtrim(rtrim(number_format($rounded, 2, ',', '.'), '0'), ',');
    }
}
