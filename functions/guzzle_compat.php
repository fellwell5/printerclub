<?php
// auth0-php 7 still calls this function, which guzzlehttp/psr7 2 has removed
namespace GuzzleHttp\Psr7;

if (!function_exists(__NAMESPACE__."\\build_query")) {
    function build_query(array $params, $encoding = PHP_QUERY_RFC3986): string
    {
        return Query::build($params, $encoding);
    }
}
