<?php
// Development server router. Apache uses the .htaccess file in each private folder.
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
if (preg_match('~(?:^|/)(?:app|config|database|resources|storage|data|tests|scripts|\.[^/]+)(?:/|$)~i', $path)) {
    http_response_code(403);
    exit('Forbidden');
}
return false;
