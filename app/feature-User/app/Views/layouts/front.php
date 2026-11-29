<?php
/** Logged-in user pages: the shared Saha+ shell (sidebar + topbar) from app/shared. */
$GLOBALS['currentPage'] = $currentPage;
$breadcrumb = $breadcrumb ?? ['Saha+', $title];
$backOfficeUrl = $canBackOffice ? url('admin-dashboard') : url('profile');
require __DIR__ . '/../../../../shared/app/Views/layout_kit.php';
