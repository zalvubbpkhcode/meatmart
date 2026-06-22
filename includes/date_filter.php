<?php
/**
 * Shared date range filter logic.
 *
 * Reads 'filter' and 'date' from $_GET and computes $startDate / $endDate.
 * Supported filters: hari, minggu, bulan, tahun.
 *
 * After including this file, the following variables are available:
 *   $filter    - The active filter key (string)
 *   $date      - The reference date (string, Y-m-d)
 *   $startDate - Start of range (string, Y-m-d H:i:s)
 *   $endDate   - End of range (string, Y-m-d H:i:s)
 */

$filter = isset($_GET['filter']) ? $_GET['filter'] : 'hari';
$date   = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');

$startDate = null;
$endDate   = null;

if ($filter === 'hari') {
    $startDate = $date . ' 00:00:00';
    $endDate   = $date . ' 23:59:59';
} elseif ($filter === 'minggu') {
    $timestamp = strtotime($date);
    $startDate = date('Y-m-d 00:00:00', strtotime('monday this week', $timestamp));
    $endDate   = date('Y-m-d 23:59:59', strtotime('sunday this week', $timestamp));
} elseif ($filter === 'bulan') {
    $startDate = date('Y-m-01 00:00:00', strtotime($date));
    $endDate   = date('Y-m-t 23:59:59', strtotime($date));
} elseif ($filter === 'tahun') {
    $year      = date('Y', strtotime($date));
    $startDate = $year . '-01-01 00:00:00';
    $endDate   = $year . '-12-31 23:59:59';
}
