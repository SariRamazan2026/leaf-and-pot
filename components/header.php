<?php
// Top of every page: <head>, Bootstrap and our CSS.
// Set $page_title before including it:
// $page_title = "Shop";
// require_once __DIR__ . '/components/header.php';
require_once __DIR__ . '/functions.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($page_title) ? htmlspecialchars($page_title) . ' · ' : '' ?>Leaf & Pot</title>
    <!-- Browser tab icon: the plant in the pot from our logo -->
    <link rel="icon" type="image/png" href="<?= BASE_URL ?>images/favicon.png">
    <link rel="apple-touch-icon" href="<?= BASE_URL ?>images/apple-touch-icon.png">

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons (cart, user, leaf …) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- Our own styles (Mabinty) – loaded last so they win over Bootstrap -->
    <link href="<?= BASE_URL ?>css/style.css" rel="stylesheet">
</head>
<body class="d-flex flex-column min-vh-100">
