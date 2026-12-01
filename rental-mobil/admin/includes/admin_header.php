<?php
// admin/includes/admin_header.php
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo isset($pageTitle) ? $pageTitle . ' - Admin RentalKu' : 'Admin RentalKu'; ?></title>
<link rel="stylesheet" href="../css/style.css">
</head>
<body>
<div class="admin-layout">
<?php require_once __DIR__ . '/sidebar.php'; ?>
<div class="admin-content">
<?php $bannerPrefix = '../'; require __DIR__ . '/../../includes/banner_telegram.php'; ?>
