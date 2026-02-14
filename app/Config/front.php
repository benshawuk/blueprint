<?php

/*
 * Front end libraries config
 * (Set CDNs or other front end script paths into constants for easy reference)
 */


// *** Public-facing (Tailwind CSS, NO jQuery) ***

// Tailwind CSS (CDN play - dynamic content, SRI not applicable; for production use a build step)
define('TAILWIND_CSS', '<script src="https://cdn.tailwindcss.com"></script>
');

// htmx (SPA-style navigation via hx-boost)
// Set HTMX_BOOST to true in your env config to enable SPA-style navigation
if (!defined('HTMX_BOOST')) { define('HTMX_BOOST', true); }
define('HTMX', HTMX_BOOST ? '<script src="https://unpkg.com/htmx.org@2.0.4" integrity="sha384-M06VwgoUOHG3FN0UchwWKqh9jS4ejwpoL0yjF3EVljtsxFwFETEYMkyNL5lXbJ5/" crossorigin="anonymous"></script>
' : '');

// Google Fonts (dynamically generated per-browser, SRI not applicable)
define('FONTS', '<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
');


// *** Admin (Tailwind CSS + jQuery for DataTables) ***

// Admin CSS (Tailwind + DataTables base)
define('ADMIN_CSS', '<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css" integrity="sha384-cya1SKeBBe5YTpHgx4WoICmzqkoHTxoGqjPySUq2nLksbJ/JiKXX2RmhyLz6jwST" crossorigin="anonymous">
<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/select/1.7.0/css/select.dataTables.min.css" integrity="sha384-P82uzAoBEm1hxQbD1Ox+ohCxw4LCZc2mJVl5VS9raZC2+1ZRzuHGQ2px0Lox8HO8" crossorigin="anonymous">
');

// Admin JS (jQuery + DataTables only)
define('ADMIN_JS', '<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js" integrity="sha384-1H217gwSVyLSIfaLxHbE7dRb3v4mYCKbpQvzx0cegeju1MVsGrX5xXxAvs/HgeFs" crossorigin="anonymous"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js" integrity="sha384-Udt767MMeKelGRBxaCfxX88YDLbViYdQ7T/gkRoB197Jf+OviZ+lsaRAOpS/MIjf" crossorigin="anonymous"></script>
<script src="https://cdn.datatables.net/select/1.7.0/js/dataTables.select.min.js" integrity="sha384-5UUEYV/x07jNYpizRK5+tnFvFPDDq5s5wVr5mc802xveN8Ve7kuFu4Ym6mN+QcmZ" crossorigin="anonymous"></script>
');
