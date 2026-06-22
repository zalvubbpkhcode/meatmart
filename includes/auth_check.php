<?php
/**
 * Admin authentication guard.
 * Include this file at the top of any admin-only page.
 * Requires config/database.php to be included first (which starts the session).
 */
if (empty($_SESSION['is_admin'])) {
    header('Location: index.php');
    exit;
}
