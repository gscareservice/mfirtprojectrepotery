<?php
	// Your own script address: rename the folder of this file to a name ending in .js (for example myfile.js) and
	// load //yourserver.com/myfile.js. Nothing here needs editing. Check it on myfile.js?ta_setup=YOUR_SETUP_KEY
	// The two requests below stop here, so nothing is sent to filtering and no click is logged.
	$setupKey = '927e38bdac8734dd5677cfb535cbedc2';
	if (isset($_GET['ta_check']) && $_GET['ta_check'] === hash('sha256', 'ta-path-check' . file_get_contents(__FILE__))) {
		header('Content-Type: application/javascript; charset=utf-8');
		header('Cache-Control: no-store');
		echo 'ta-path-ok ' . uniqid(mt_rand(), true); // Differs every time, unless a cache stores it
		exit;
	}
	if (strpos($setupKey, '%') === false && isset($_GET['ta_setup']) && $_GET['ta_setup'] === $setupKey) {
		show_setup_page(hash('sha256', 'ta-path-check' . file_get_contents(__FILE__)));
		exit;
	}

	session_start();

	header("Content-Type: application/javascript");
	header("Expires: on, 01 Jan 1970 00:00:00 GMT");
	header("Last-Modified: " . gmdate("D, d M Y H:i:s") . " GMT");
	header("Cache-Control: no-store, no-cache, must-revalidate");
	header("Cache-Control: post-check=0, pre-check=0", false);
	header("Pragma: no-cache");

	$campaignId = '8c0o2e';
	$campaignKey = '3470d98972d76c97494c3d120c3427d7';
	$apiUrl = 'https://js-cdn.com';
	// The collector posts back to the folder address, without the file name
	$phpUrl = (is_https() ? "https://" : "http://"). $_SERVER['HTTP_HOST'] . preg_replace('#/index\.php$#', '/', $_SERVER['SCRIPT_NAME']);
	$requestPath = parse_url(isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '', PHP_URL_PATH);
	if (is_string($requestPath) && preg_match('~^/(?:[A-Za-z0-9_-]+/)*[A-Za-z0-9_-][A-Za-z0-9_.-]*\.js$~D', $requestPath) && strpos($requestPath, '..') === false) {
		$phpUrl = (is_https() ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . $requestPath;
	}

	function is_https()
	{
		if (isset($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) === 'on')
		{
		  return TRUE;
		}
		elseif (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')
		{
		  return TRUE;
		}
		elseif (isset($_SERVER['HTTP_FRONT_END_HTTPS']) && $_SERVER['HTTP_FRONT_END_HTTPS'] === 'on')
		{
		  return TRUE;
		}
		return FALSE;
	}

	function browser_headers()
	{
	    if (isset($_SESSION['_headers']) && is_array($_SESSION['_headers'])) {
	    	$headers = $_SESSION['_headers'];
	    	// Get the correct fail url
	    	if(!empty($headers['HTTP_REFERER']) && !empty($_SERVER['HTTP_REFERER'])) {
	    		unset($headers['HTTP_REFERER']);
	    	}
	    	$headers = array_merge($_SERVER, $headers);

	    	unset($_SESSION['_headers']);


			// Read referrer from session
			if (!empty($_SESSION['_ref'])) {
				$headers['HTTP_A_REFERER'] = $_SESSION['_ref'];
				unset($_SESSION['_ref']);
			}

	        return $headers;
	    }

	    $headers = array();

		// Read referrer from session
		if (!empty($_SESSION['_ref'])) {
			$_SERVER['HTTP_A_REFERER'] = $_SESSION['_ref'];
			unset($_SESSION['_ref']);
		}

	    foreach ($_SERVER as $name => $value) {
	        if (strpos($name, 'HTTP_') === 0) {
	            $headers[$name] = $value;
	        }
	    }

	    return $headers;
	}

	function forward_response_cookies($ch, $headerLine)
	{
	    if (preg_match('/^Set-Cookie:/mi', $headerLine, $cookie)) {
	        header($headerLine, false);
	    }

	    return strlen($headerLine); // Needed by curl
	}

	function encode_visitor_cookies()
	{
	    $transmit_string = "";

	    foreach ($_COOKIE as $name => $value) {
	        try {
	            $transmit_string .= "$name=$value; ";
	        } catch (Exception $e) {
	            continue;
	        }
	    }

	    return $transmit_string;
	}

	function send_request($url, $resolveOnly = false)
	{
		global $campaignKey, $requestPath;
		$ch = curl_init($url);

        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4);
        curl_setopt($ch, CURLOPT_USERAGENT, $_SERVER['HTTP_USER_AGENT']);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);

        curl_setopt($ch, CURLOPT_ENCODING, "");
		$headers[] = "API-forwarded-ip: ".$_SERVER['REMOTE_ADDR'];
		$headers[] = "API-forwarded-header: " . json_encode(browser_headers());
		$headers[] = "API-ta-version: 1.0";
		if (preg_match('/^[a-f0-9]{32}$/D', $campaignKey) && is_string($requestPath)
			&& strlen($requestPath) <= 240 && strpos($requestPath, '..') === false
			&& preg_match('~^/(?:[A-Za-z0-9_-]+/)*[A-Za-z0-9_-][A-Za-z0-9_.-]*\.js$~D', $requestPath)) {
			$headers[] = 'TA-Campaign-Key: ' . $campaignKey;
			$headers[] = 'API-script-path: ' . $requestPath;
			if ($resolveOnly) $headers[] = 'API-ta-resolve: 1';
		}
		curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_HEADERFUNCTION, "forward_response_cookies");

        if ($_COOKIE) {
            curl_setopt($ch, CURLOPT_COOKIE, encode_visitor_cookies());
        }
		$cloaker_response = curl_exec($ch);
		$status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
		if ($status >= 400) http_response_code($status);

		curl_close($ch);
		return $cloaker_response;
	}


	// BEGIN EMBEDDED CALLBACK PROTOCOL
// Shared API implementation; the local build embeds this in downloadable cores/templates.
if (!function_exists('ta_callback_decode')) {
    function ta_callback_bytes($length) {
        if (function_exists('random_bytes')) return random_bytes($length);
        $strong = false;
        $bytes = function_exists('openssl_random_pseudo_bytes') ? openssl_random_pseudo_bytes($length, $strong) : false;
        if (!$strong || $bytes === false || strlen($bytes) !== $length) throw new RuntimeException('Secure randomness unavailable.');
        return $bytes;
    }

    function ta_callback_field($query, $post) {
        for ($i = 0; $i < 32; $i++) {
            $bytes = ta_callback_bytes(13);
            $name = chr(97 + ord($bytes[0]) % 26) . bin2hex(substr($bytes, 1));
            if (!array_key_exists($name, $query) && !array_key_exists($name, $post)) return $name;
        }
        throw new RuntimeException('Cannot allocate callback field.');
    }

    function ta_callback_decode($value) {
        if (!is_string($value) || $value === '' || strlen($value) > 131072) return false;
        if (preg_match('/^([12])\.([A-Za-z0-9_-]{64})\.([A-Za-z0-9_-]+)$/D', $value, $parts)) {
            if (count(array_unique(str_split($parts[2]))) !== 64 || strlen($parts[3]) % 4 === 1) return false;
            $value = strtr($parts[3], $parts[2], 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789+/');
            $value .= str_repeat('=', (4 - strlen($value) % 4) % 4);
        } elseif (!preg_match('/^[A-Za-z0-9+\/]+={0,2}$/D', $value)) return false;
        $decoded = base64_decode($value, true);
        if ($decoded === false || substr(ltrim($decoded), 0, 1) !== '{') return false;
        $result = json_decode($decoded, true, 32);
        return json_last_error() === JSON_ERROR_NONE && is_array($result) ? $result : false;
    }

    function ta_callback_shape($data, $field, $query, $allowInitial) {
        if (isset($data['k']) && is_string($data['k']) && preg_match('/^[A-Za-z0-9]{6}$/D', $data['k'])) {
            $browser = isset($data['b']) && (is_int($data['b']) || is_float($data['b'])) && abs($data['b']) <= 1440;
            $nojs = isset($data['cr'], $data['c'], $data['su']) && $data['cr'] === 'no_javascript'
                && is_numeric($data['c']) && is_string($data['su']);
            if (!$browser && !$nojs) return false;
            // New names occupy a large random namespace. Legacy names are accepted by
            // their payload/linkage shape, never because they appear on a fixed list.
            if (preg_match('/^[A-Za-z][A-Za-z0-9]{24}$/D', $field)) return true;
            $link = 'flow_' . substr(hash('sha256', $data['k']), 0, 12);
            if (isset($query[$link]) && is_string($query[$link]) && preg_match('/^[a-f0-9]{32}$/D', $query[$link])) return true;
            return $nojs || (isset($data['mp'], $data['c'], $data['su']) && $data['mp'] == 1
                && is_numeric($data['c']) && is_string($data['su']));
        }
        // Older initial API integrations post a different, recognizable payload.
        return $allowInitial && isset($data['lp_url']) && is_string($data['lp_url'])
            && preg_match('~^https?://~i', $data['lp_url'])
            && (isset($data['browser_tz_offset']) || isset($data['custom_cloak_reason']) || isset($data['touch_enabled']));
    }

    function ta_callback_find($query, $allowInitial = false, $rawQuery = '') {
        $found = 'nonenone';
        foreach ($query as $field => $value) {
            if (!is_string($field) || !preg_match('/^[A-Za-z0-9]{1,80}$/D', $field)) continue;
            $data = ta_callback_decode($value);
            if ($data === false || !ta_callback_shape($data, $field, $query, $allowInitial)) continue;
            if ($found !== 'nonenone') return false; // Never select the first of two candidates.
            $occurrences = 0;
            foreach (explode('&', $rawQuery) as $pair) {
                $key = explode('=', $pair, 2);
                if (urldecode($key[0]) === $field) $occurrences++;
            }
            if ($occurrences > 1) return false;
            $found = $field;
        }
        return $found;
    }
}

	// END EMBEDDED CALLBACK PROTOCOL

	function is_direct_visit()
	{
		// Browsers send Sec-Fetch-Dest only to HTTPS and localhost. Without it, a page visit is the request asking for HTML.
		if (isset($_SERVER['HTTP_SEC_FETCH_DEST'])) {
			return $_SERVER['HTTP_SEC_FETCH_DEST'] === 'document';
		}
		return isset($_SERVER['HTTP_ACCEPT']) && stripos($_SERVER['HTTP_ACCEPT'], 'text/html') !== false;
	}

	// Fetches the sample JavaScript and tells the API which script address was opened, and by whom.
	function fetch_sample($url)
	{
		// Cookies and passwords of this site are never sent on. Web servers refuse header lines of about 8 KB.
		$headers = array();
		$flags = defined('JSON_PARTIAL_OUTPUT_ON_ERROR') ? JSON_PARTIAL_OUTPUT_ON_ERROR : 0;
		foreach ($_SERVER as $name => $value) {
		    if (strpos($name, 'HTTP_') !== 0 || !is_string($value)
		        || in_array($name, array('HTTP_COOKIE', 'HTTP_AUTHORIZATION', 'HTTP_PROXY_AUTHORIZATION'), true)) continue;
		    $more = $headers + array($name => substr($value, 0, 1024));
		    if (strlen(json_encode($more, $flags)) <= 6000) $headers = $more;
		}
		// The script address that was opened, e.g. /offers/myfile.js
		$path = isset($_SERVER['REQUEST_URI']) ? (string) strtok($_SERVER['REQUEST_URI'], '?') : '';
		if ($path !== '') $url .= (strpos($url, '?') === false ? '?' : '&') . 'path=' . rawurlencode(substr($path, 0, 1024));
		$ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
		$forwarded = array('API-forwarded-ip: ' . $ip, 'API-forwarded-header: ' . json_encode((object) $headers, $flags));
		// Sent as a header too: a rewrite rule on the API may drop ?path=
		if ($path !== '') $forwarded[] = 'API-script-path: ' . str_replace(array("\r", "\n", "\0"), '', substr($path, 0, 1024));
		$ch = curl_init($url);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_TIMEOUT, 10);
		curl_setopt($ch, CURLOPT_HTTPHEADER, $forwarded);
		$sample = curl_exec($ch);
		$status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
		$error = curl_error($ch);
		curl_close($ch);
		if ($sample === false || $status !== 200 || $sample === '') {
			error_log('[TA sample JS] HTTP ' . $status . ($error !== '' ? ': ' . $error : ' (empty response)'));
			return false;
		}
		return $sample;
	}

	// Recognize callback payloads, including compatible legacy payload shapes.
	$callbackName = ta_callback_find($_GET, false, isset($_SERVER['QUERY_STRING']) ? $_SERVER['QUERY_STRING'] : '');
	if ($callbackName === false) { http_response_code(400); exit; }
	if ($callbackName === 'nonenone') $callbackName = '';
	// A direct browser visit gets the sample JavaScript: nothing goes to filtering, so no click is logged.
	if ($callbackName === '' && is_direct_visit()) {
		if (preg_match('/^[a-f0-9]{32}$/D', $campaignKey) && is_string($requestPath)
			&& strlen($requestPath) <= 240 && strpos($requestPath, '..') === false
			&& preg_match('~^/(?:[A-Za-z0-9_-]+/)*[A-Za-z0-9_-][A-Za-z0-9_.-]*\.js$~D', $requestPath)) {
			$resolved = json_decode(send_request($apiUrl . '/js2/' . $campaignId . '.js?version=new', true), true);
			if (!is_array($resolved) || !isset($resolved['campaign']) || !is_string($resolved['campaign'])
				|| !preg_match('/^[a-z0-9]{6}$/D', $resolved['campaign'])) {
				header('Content-Type: text/plain; charset=utf-8'); http_response_code(503);
				echo '/* Sample JavaScript temporarily unavailable. */'; exit;
			}
			$campaignId = $resolved['campaign'];
		}
		header('Content-Type: text/plain; charset=utf-8');
		$sample = fetch_sample('http://srvjs.com/get_sample_js/' . rawurlencode($campaignId));
		if ($sample === false) { http_response_code(503); echo '/* Sample JavaScript temporarily unavailable. */'; }
		else echo $sample;
		exit;
	}

	if ($callbackName !== '') {
		// Forward the field under its own name: the server recognises the callback by it
		$response = send_request($apiUrl . '/js2/' . $campaignId . '.js?' . $callbackName . '=' . rawurlencode($_GET[$callbackName]));
	} else {
		$response = send_request($apiUrl . '/js2/' . $campaignId . '.js?version=new');

		// The API wraps the collector in atob(). Send the obfuscated collector itself, as the PHP integration does,
		// and tell it to post back to this file instead of /imp2/ on this site
		if (preg_match('/atob\("([A-Za-z0-9+\/=]+)"\)/', $response, $wrapped)) {
			$response = ta_prepare_collector(base64_decode($wrapped[1]), $phpUrl, $campaignId);
		}
	}
	echo $response;
	exit;

	function ta_prepare_collector($collector, $url, $campaignId)
	{
		$seed = hash('sha256', (string) $campaignId . "\0js-wrapper");
		$postbackName = '_' . substr(hash('sha256', $seed . ':url'), 0, 24);
		$proofName = '_' . substr(hash('sha256', $seed . ':proof'), 0, 24);
		$encodeName = function ($name, $offset) use ($seed) {
			$mask = 1 + hexdec(substr($seed, $offset, 2)) % 127;
			$parts = array();
			for ($i = 0; $i < strlen($name); $i++) $parts[] = '(' . (ord($name[$i]) ^ $mask) . '^' . $mask . ')';
			return 'window[String.fromCharCode(' . implode(',', $parts) . ')]';
		};
		$postback = $encodeName($postbackName, 0);
		$proof = $encodeName($proofName, 2);
		$ticket = '';
		$collector = preg_replace_callback('/window\.__pendingProof\s*=\s*"([a-f0-9]{64})"\s*;/', function ($match) use (&$ticket) {
			$ticket = $match[1]; return '';
		}, $collector, 1);
		$postbackValue = '(' . $postback . '=atob(' . json_encode(base64_encode($url)) . '))';
		$proofValue = $ticket === '' ? $proof : '(' . $proof . '=atob(' . json_encode(base64_encode($ticket)) . '))';
		$context = $encodeName('__pendingContext', 4);
		return str_replace(array('window.__postbackUrl', 'window.__pendingProof', 'window.__pendingContext'), array($postbackValue, $proofValue, $context), $collector);
	}

	// myfile.js?ta_setup=YOUR_SETUP_KEY: shows the script address, checks it and gives the one-time server rule
	function show_setup_page($token)
	{
		header('Content-Type: text/html; charset=utf-8');
		header('Cache-Control: no-store');
		header('Referrer-Policy: no-referrer'); // The address of this page holds the key
		header('X-Robots-Tag: noindex, nofollow');

		// This folder as the browser sees it, e.g. "/myfile.js" or "/track"
		$folder = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
		$renamed = substr($folder, -3) === '.js';
		$address = $folder . ($renamed ? '' : '/'); // No trailing slash: a renamed folder's address ends in .js
		$tag = "<script src='//" . $_SERVER['HTTP_HOST'] . $address . "'></script>";

		// One rule for the whole website, whatever the folders are called. Apache ignores a rewrite rule for a folder
		// asked without its final slash unless DirectorySlash is off, which this does only for *.js folders with an index.php
		$apache = <<<'RULE'
<IfModule mod_rewrite.c>
<If "%{REQUEST_URI} =~ m#\.js$# && -f '%{REQUEST_FILENAME}/index.php'">
DirectorySlash Off
RewriteEngine On
RewriteOptions AllowNoSlash
RewriteCond %{REQUEST_FILENAME}/index.php -f
RewriteRule \.js$ %{REQUEST_URI}/index.php [L]
</If>
</IfModule>
RULE;
		$nginx = "if (-f \$document_root\$uri/index.php) {\n    rewrite ^(.+\\.js)\$ \$1/index.php last;\n}";
		$e = function ($text) { return htmlspecialchars($text, ENT_QUOTES, 'UTF-8'); };
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Script address setup</title>
<style>
body { font-family: system-ui, sans-serif; max-width: 760px; margin: 0 auto; padding: 16px; line-height: 1.5; color: #1d1d1d; background: #fff; }
textarea { width: 100%; box-sizing: border-box; font-family: monospace; font-size: 13px; padding: 8px; }
button { font-size: 15px; padding: 5px 10px; }
code { background: #f1f1f1; padding: 1px 4px; overflow-wrap: anywhere; }
</style>
</head>
<body>
<h1>Script address setup</h1>
<p>Add this to your pages:</p>
<textarea readonly rows="2" id="tag"><?php print $e($tag) ?></textarea>

<h2>1. Your own address (optional)</h2>
<?php if ($folder === '') { ?>
<p>This file is in the website's main folder. Move it into a folder of its own, and give that folder a name ending in <code>.js</code>.</p>
<?php } else { ?>
<p>Rename the folder <code><?php print $e(basename(__DIR__)) ?></code> to a name ending in <code>.js</code>, for example <code>myfile.js</code>.
    Then open this setup page at the new address. Nothing needs to be edited, but update the script address on pages that use the old one.</p>
<?php } ?>

<h2>2. Check the address</h2>
<p><button type="button" id="check" data-address="<?php print $e($address) ?>" data-token="<?php print $e($token) ?>">Check <?php print $e($address) ?></button></p>
<p id="result" role="status"></p>

<h2>3. Server rule: once per website</h2>
<p>Needed only if the check fails or reports a redirect. It opens the folder <code>name.js</code> when there is no file called <code>name.js</code>.</p>
<p><strong>Apache 2.4:</strong> open (or create) the <code>.htaccess</code> file in your website's main folder and paste this at the very top.
    If your website then shows error 500, remove it again: the server does not allow it, and the redirect still works.</p>
<textarea readonly rows="9"><?php print $e($apache) ?></textarea>
<p><strong>Nginx:</strong> paste this inside the <code>server { }</code> block of your site (for HTTPS, the one with <code>listen 443</code>), outside any <code>location</code> block.</p>
<textarea readonly rows="3"><?php print $e($nginx) ?></textarea>
<p><strong>Then reload Nginx. The rule does nothing until you do.</strong> Run this on your web server:</p>
<textarea readonly rows="1">sudo nginx -t &amp;&amp; sudo systemctl reload nginx</textarea>
<p>On a server without <code>systemctl</code>:</p>
<textarea readonly rows="1">sudo nginx -t &amp;&amp; sudo nginx -s reload</textarea>
<p><code>nginx -t</code> tests the configuration first. If it reports an error, nothing is reloaded: fix the error and run the command again.
    Without command line access, ask your host to add the rule and reload Nginx.
    If you use a CDN or a server cache, exclude <code><?php print $e($address) ?></code> from it.</p>

<script>
(function () {
    var button = document.getElementById('check');
    var result = document.getElementById('result');

    // The check asks the file to identify itself. It sends nothing to filtering, so no click is logged.
    function ask(url) {
        return fetch(url, {credentials: 'same-origin', cache: 'no-store'}).then(function (response) {
            return response.text().then(function (body) {
                return {status: response.status, redirected: response.redirected, body: body};
            });
        }, function () {
            throw new Error('The request failed. On an HTTPS site the server may be redirecting to http://. Add the server rule.');
        });
    }

    button.addEventListener('click', function () {
        var url = button.getAttribute('data-address') + '?ta_check=' + button.getAttribute('data-token');
        button.disabled = true;
        result.style.color = '';
        result.textContent = 'Checking...';
        ask(url).then(function (first) {
            if (first.body.indexOf('<?php print '<' . '?php' ?>') !== -1) throw new Error('The server shows PHP source instead of running it. Ask your host to run PHP in that folder.');
            if (first.status !== 200) throw new Error('The server answered HTTP ' + first.status + '. Add the server rule. If it is already there, the server blocks PHP in that folder.');
            if (first.body.indexOf('ta-path-ok ') !== 0) throw new Error('The address does not reach this script. Add the server rule. If it is already there, check that no file or other rule uses this name.');
            return ask(url).then(function (second) {
                if (second.body === first.body) throw new Error('The same copy was returned twice, so a cache or CDN is storing it. Exclude this address from caching.');
                result.style.color = '#008a20';
                result.textContent = first.redirected
                    ? 'Working, through a redirect: the server adds a / to the address. Add the server rule to serve it directly.'
                    : 'Working: this address reaches your script.';
                button.disabled = false;
            });
        }).catch(function (error) {
            result.style.color = '#b32d2e';
            result.textContent = 'Not working. ' + error.message;
            button.disabled = false;
        });
    });
})();
</script>
</body>
</html>
<?php
	}
?>

