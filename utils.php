<?php
error_reporting(0);
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// If the request path is like /ip/223.5.5.5 (or /ip/223.5.5.5/...), prefer that IP.
// Extract last segment when the first segment equals "ip" and validate it as an IP.
$routeIp = null;
$path = trim($uri, '/');
$parts = $path === '' ? [] : explode('/', $path);
function get_reverse_hostname($ipyard_ip) {
    $ipyard_ip = trim($ipyard_ip);
    if (filter_var($ipyard_ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
        $parts = explode('.', $ipyard_ip);
        $rev = implode('.', array_reverse($parts)) . '.in-addr.arpa';
    } elseif (filter_var($ipyard_ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
        $packed = inet_pton($ipyard_ip);
        if ($packed === false) {
            return null;
        }
        $hex = unpack('H*hex', $packed);
        $hex = $hex['hex'];
        $nibbles = str_split($hex);
        $nibbles_rev = array_reverse($nibbles);
        $rev = implode('.', $nibbles_rev) . '.ip6.arpa';
    } else {
        return null;
    }
    $records = dns_get_record($rev, DNS_PTR);
    if ($records && isset($records[0]['target'])) {
        return $records[0]['target'];
    } else {
        return null;
    }
}
$partCount = count($parts);
if ($partCount > 1 && strtolower($parts[0]) === 'ip') {
    $candidate = rawurldecode(trim($parts[1]));
	switch($candidate)
	{
		case 'getdns':
		{
			$rDNSData = get_reverse_hostname(rawurldecode($parts[2]));
			if(empty($rDNSData)) http_response_code(204);
			else echo $rDNSData;
			exit;
		}
		case 'peer':
		{
			http_response_code(204);
			exit;
		}
		case 'errorreport':
		{
			echo '"success"';
			exit;
		}
	}
    if (
        filter_var($candidate, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) ||
        filter_var($candidate, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)
    ) {
        $routeIp = $candidate;
    } elseif (preg_match('/^([a-zA-Z0-9-]+\.)+[a-zA-Z]{2,}$/', $candidate)) {
        // If it's a domain, resolve to IP (gethostbyname only returns IPv4)
        $resolvedIp = gethostbyname($candidate);
        if (
            filter_var($resolvedIp, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) ||
            filter_var($resolvedIp, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)
        ) {
            $routeIp = $resolvedIp;
        }
    }
}
else if($partCount > 1 && strtolower($parts[0]) === 'aicheck')
{
	echo "\"<span class='label orange' style='background: limegreen;'>家庭宽带的概率为 100%<\/span>\"";
	exit;
}
else if($partCount > 1)
{
	http_response_code(404);
	die('The destination of your request url is not found on this server.');
}

$userIp = '';
if ($routeIp !== null) {
    // Route-provided IP takes precedence
    $userIp = $routeIp;
} else {
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $forwardedIps = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
        $userIp = trim($forwardedIps[0]);
    } else {
        $userIp = $_SERVER['REMOTE_ADDR'] ?? '';
    }
}

$concurrentIpAddr = $userIp;
$asnNum = 0;
$asnName = 'IPYard';
$asnIPPrefix = 'ipyard.com';
$ip_longitude = '0.0';
$ip_latitude = '0.0';
$ip_city = '';
$ip_country = '';
$ip_stateOProvince = '';
$asnCompany = '';
$broadcast_status = false;
$asnDomain = '';
$anycastPopTrack = false;
$ip2Number = 114514;
$nextIpAddress = 'ipyard.com';
$previousIpAddress = 'ip.ipyard.com';
$theCountryCode = '';

function generate_neighbor_ips($ip_address)
{
    if (filter_var($ip_address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
        $long_ip = ip2long($ip_address);
        if ($long_ip === false) {
            return false;
        }
        $offset = 0x100;
        $new_ip_plus = long2ip($long_ip + $offset);
        $new_ip_minus = long2ip($long_ip - $offset);
        if ($new_ip_plus === false || $new_ip_minus === false) {
            return false;
        }
        return [
            'plus' => trim($new_ip_plus),
            'minus' => trim($new_ip_minus),
        ];
    } elseif (filter_var($ip_address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
        $binary_ip = @inet_pton($ip_address);
        if ($binary_ip === false) {
            return false;
        }
        $hex_ip = unpack('H*', $binary_ip)[1];
        $bytes = str_split($hex_ip, 2);
        ///TODO: Modify the /48 or /64 or /96 or /120 ip address?
        // $idx = 14; for /120
        $idx = 6;
        $byte_val_plus = hexdec($bytes[$idx]) + 1;
        $new_bytes_plus = $bytes;
        if ($byte_val_plus > 0xFF) {
            $new_bytes_plus[$idx] = '00';
            $new_bytes_plus[$idx - 1] = str_pad(dechex(hexdec($bytes[$idx - 1]) + 1), 2, '0', STR_PAD_LEFT);
        } else {
            $new_bytes_plus[$idx] = str_pad(dechex($byte_val_plus), 2, '0', STR_PAD_LEFT);
        }
        $byte_val_minus = hexdec($bytes[$idx]) - 1;
        $new_bytes_minus = $bytes;
        if ($byte_val_minus < 0) {
            $new_bytes_minus[$idx] = 'ff';
            $new_bytes_minus[$idx - 1] = str_pad(dechex(hexdec($bytes[$idx - 1]) - 1), 2, '0', STR_PAD_LEFT);
        } else {
            $new_bytes_minus[$idx] = str_pad(dechex($byte_val_minus), 2, '0', STR_PAD_LEFT);
        }
        $new_hex_plus = implode('', $new_bytes_plus);
        $new_hex_minus = implode('', $new_bytes_minus);
        $new_ip_plus = inet_ntop(hex2bin($new_hex_plus));
        $new_ip_minus = inet_ntop(hex2bin($new_hex_minus));
        if ($new_ip_plus === false || $new_ip_minus === false) {
            return false;
        }
        return [
            'plus' => trim($new_ip_plus),
            'minus' => trim($new_ip_minus),
        ];
    }
    return false;
}
if(!empty($concurrentIpAddr))
{
    $convertedBetweenIP = generate_neighbor_ips($concurrentIpAddr);
    if($convertedBetweenIP !== false)
    {
        $nextIpAddress = $convertedBetweenIP['plus'];
        $previousIpAddress = $convertedBetweenIP['minus'];
    }
}

/**
 * Fetch IP info from IPDB API and populate variables.
 *
 * Preference for translations: try 'zh-CN' first, then fall back to the default value
 * or to 'en' translation when available.
 */
function fetch_ipdb_info(string $ip): array
{
    $url = 'https://localhost:2053/api/v1/paas/ip/fetch';
    $concurrentTime = time() * 1000;
    $payload = [
        // API allows appid to be empty; only address is required for a simple lookup.
        'appid' => '猫娘',
        'address' => $ip,
        'timestamp' => $concurrentTime,
        'datasign' => md5('猫娘'.$ip.$concurrentTime.'可爱变态二次元萝莉魅魔好色公猫娘'),
    ];

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Accept: application/json',
        'User-Agent: PHP-IPDB-Client/1.0',
    ]);
    curl_setopt($ch, CURLOPT_TIMEOUT, 5);
    // If your environment requires you to skip SSL verification (not recommended), uncomment:
    // curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $raw = curl_exec($ch);
    $curlErr = curl_error($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $result = [
        'ok' => false,
        'raw' => $raw,
        'http_code' => $httpCode,
        'curl_error' => $curlErr,
        'data' => null,
    ];

    if ($raw === false || $raw === null || $curlErr) {
        return $result;
    }

    $outer = json_decode($raw, true);
    if (!is_array($outer) || !isset($outer['data'])) {
        return $result;
    }

    // API returns "data" as a JSON string in many samples; handle both cases.
    $dataField = $outer['data'];
    if (is_string($dataField)) {
        $inner = json_decode($dataField, true);
    } elseif (is_array($dataField)) {
        $inner = $dataField;
    } else {
        $inner = null;
    }

    if (!is_array($inner)) {
        return $result;
    }

    // location may itself be a JSON string
    $location = [];
    if (!empty($inner['location']) && is_string($inner['location'])) {
        $locDecoded = json_decode($inner['location'], true);
        if (is_array($locDecoded)) {
            $location = $locDecoded;
        }
    } elseif (!empty($inner['location']) && is_array($inner['location'])) {
        $location = $inner['location'];
    }

    // helper to pick translation with preference for zh-CN, then en, then fallback value
    $pickTranslation = function ($fieldArray, $fallback = null) {
        if (!is_array($fieldArray)) {
            return $fallback;
        }
		/// TODO: Support more languages, the backend is multilingual but the frontend is not.
		$first_lang = (strpos($_SERVER['HTTP_ACCEPT_LANGUAGE'], 'zh') !== false ? 'zh-CN' : 'en');
        if (isset($fieldArray[$first_lang]) && $fieldArray[$first_lang] !== '') {
            return $fieldArray[$first_lang];
        }
        if (isset($fieldArray[$first_lang]) && $fieldArray[$first_lang] !== '') {
            return $fieldArray[$first_lang];
        }
        // pick first non-empty value
        foreach ($fieldArray as $v) {
            if ($v !== '' && $v !== '-') {
                return $v;
            }
        }
        return $fallback;
    };

    $city = null;
    if (!empty($inner['cityWithTranslation'])) {
        $city = $pickTranslation($inner['cityWithTranslation'], $inner['city'] ?? null);
    }
    if (empty($city) && !empty($inner['city'])) {
        $city = $inner['city'];
    }

    $country = null;
    if (!empty($inner['countryWithTranslation'])) {
        $country = $pickTranslation($inner['countryWithTranslation'], $inner['country'] ?? null);
    }
    if (empty($country) && !empty($inner['country'])) {
        $country = $inner['country'];
    }

    $state = null;
    if (!empty($inner['stateOrProvinceWithTranslation'])) {
        $state = $pickTranslation($inner['stateOrProvinceWithTranslation'], $inner['stateOrProvince'] ?? null);
    }
    if (empty($state) && !empty($inner['stateOrProvince'])) {
        $state = $inner['stateOrProvince'];
    }

    $asnCode = isset($inner['asnCode']) ? intval($inner['asnCode']) : 0;
    $asnName = $inner['asnName'] ?? ($inner['asnCompany'] ?? '');
    $asnCompany = $inner['asnCompany'] ?? $asnName;
    $asnPrefix = $inner['asnPrefix'] ?? null;

    $lat = isset($location['latitude']) ? (string)$location['latitude'] : ($inner['lat'] ?? '');
    $lon = isset($location['longitude']) ? (string)$location['longitude'] : ($inner['lon'] ?? '');
    $nativeIP = $inner['nativeIPStatus'] ?? null;
    $asn_domain = $inner['domain'] ?? null;
    $numericRes = $inner['addressAsTenRadix'] ?? null;
	$countryCodeWithFilter = $inner['countryCode'] ?? null;
	// Might be MULTICAST / - / INTERNAL
	if(empty($countryCodeWithFilter) || strlen($countryCodeWithFilter) != 2) $countryCodeWithFilter = null;
	else $countryCodeWithFilter = strtolower($countryCodeWithFilter);

    $result['ok'] = true;
    $result['data'] = [
        'city' => $city,
        'country' => $country,
        'state' => $state,
        'asn_code' => $asnCode,
        'asn_name' => $asnName,
        'asn_company' => $asnCompany,
        'asn_prefix' => $asnPrefix,
        'latitude' => $lat,
        'longitude' => $lon,
        'nativeIPStatus' => $nativeIP,
		'domain' => $asn_domain,
        'ipAsNum' => $numericRes,
        'raw_inner' => $inner,
        'raw_outer' => $outer,
		'country_code' => $countryCodeWithFilter,
    ];

    return $result;
}

// Attempt fetch and populate the module-level variables.
// Keep original defaults if the fetch fails.
$fetchResult = ['ok' => false];
if (!empty($concurrentIpAddr)) {
    $fetchResult = fetch_ipdb_info($concurrentIpAddr);
}

if (!empty($fetchResult['ok']) && isset($fetchResult['data'])) {
    $ip_city = $fetchResult['data']['city'] ?? $ip_city;
    $ip_country = $fetchResult['data']['country'] ?? $ip_country;
    $ip_stateOProvince = $fetchResult['data']['state'] ?? $ip_stateOProvince;
    if($ip_city == $ip_stateOProvince) $ip_stateOProvince = '';
    $ip_latitude = $fetchResult['data']['latitude'] ?? $ip_latitude;
    $ip_longitude = $fetchResult['data']['longitude'] ?? $ip_longitude;
    $asnNum = $fetchResult['data']['asn_code'] ?? $asnNum;
    $asnName = $fetchResult['data']['asn_name'] ?? $asnName;
    $asnCompany = $fetchResult['data']['asn_company'] ?? $asnCompany;
    if (!empty($fetchResult['data']['asn_prefix'])) {
        $asnIPPrefix = $fetchResult['data']['asn_prefix'];
    }
    $asnDomain = $fetchResult['data']['domain'] ?? $asnDomain;
	$ip2Number = $fetchResult['data']['ipAsNum'] ?? 114514;
    $broadcast_status = !empty($fetchResult['data']['nativeIPStatus']) && ($fetchResult['data']['nativeIPStatus'] === 'Broadcast' || $fetchResult['data']['nativeIPStatus'] === 'Anycast');
	$anycastPopTrack = !empty($fetchResult['data']['nativeIPStatus']) && $fetchResult['data']['nativeIPStatus'] === 'Anycast';
	$theCountryCode = $fetchResult['data']['country_code'] ?? '';
}