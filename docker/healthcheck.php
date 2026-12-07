<?php

// A failed HTTP request or non-200 response must mark the check unhealthy.
$context = stream_context_create([
    'http' => ['timeout' => 2, 'ignore_errors' => true, 'follow_location' => 0],
]);
$body = @file_get_contents('http://127.0.0.1:8000/up', false, $context);
$headers = http_get_last_response_headers();
$status = $headers[0] ?? '';

exit($body !== false && preg_match('/^HTTP\/\S+ 200(?:\s|$)/', $status) ? 0 : 1);
