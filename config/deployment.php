<?php

// Trust only explicitly configured proxy peers. Never infer trust from a request.
$proxies = array_values(array_filter(array_map('trim', explode(',', (string) env('TRUSTED_PROXIES', '')))));
foreach ($proxies as $proxy) {
    $parts = explode('/', $proxy);
    $ip = $parts[0];
    $bits = filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) ? 32 : 128;
    if (!filter_var($ip, FILTER_VALIDATE_IP) || count($parts) > 2 ||
        (isset($parts[1]) && (!ctype_digit($parts[1]) || (int) $parts[1] < 1 || (int) $parts[1] > $bits))) {
        throw new InvalidArgumentException('TRUSTED_PROXIES requires explicit IP addresses or bounded CIDRs.');
    }
}

return ['trusted_proxies' => $proxies];
