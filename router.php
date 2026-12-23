<?php
$path=rawurldecode(parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH));
if(preg_match('~^/(?:index\.php|actions\.php|api\.php|style\.css|app\.js|assets/[a-zA-Z0-9_-]+\.(?:jpg|woff2|svg))?$~D',$path))return false;
http_response_code(404);

