<?php
// Serves index.html with headers that make browsers check for a newer version on every visit,
// so updates to the app show up without a hard refresh. (PHP's built-in server prefers index.php for "/".)
header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-cache, must-revalidate');
header('Expires: 0');
readfile(__DIR__ . '/index.html');
