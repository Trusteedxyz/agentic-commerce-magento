<?php

declare(strict_types=1);

/**
 * Local HTTPS server for the transport tests of AgentCardRelay. Usage: php tls-fixture-server.php <pem> <log>.
 * Prints its port on the first line, then serves the "store" query value as a scenario and appends every
 * requested scenario to <log>. Not part of the module: it only exists in Test/.
 */
[, $pem, $log] = $argv;
$ctx = stream_context_create(['ssl' => ['local_cert' => $pem, 'verify_peer' => false]]);
$server = stream_socket_server('tcp://127.0.0.1:0', $errno, $err, STREAM_SERVER_BIND | STREAM_SERVER_LISTEN, $ctx);
fwrite(STDOUT, (int)substr((string)strrchr((string)stream_socket_get_name($server, false), ':'), 1) . "\n");
fflush(STDOUT);

while (($conn = @stream_socket_accept($server, 30)) !== false) {
    if (!@stream_socket_enable_crypto($conn, true, STREAM_CRYPTO_METHOD_TLS_SERVER)) {
        fclose($conn);
        continue;
    }
    $line = (string)fgets($conn);
    while (($h = fgets($conn)) !== false && trim($h) !== '') {
    }
    parse_str((string)parse_url(explode(' ', $line)[1] ?? '', PHP_URL_QUERY), $q);
    $scenario = (string)($q['store'] ?? '');
    file_put_contents($log, $scenario . "\n", FILE_APPEND);
    $json = '{"name":"card","n":1}';
    $sig = "X-JWS-Signature: sig-1\r\nX-JWS-Kid: kid-1\r\nX-Evil: z\r\n";
    switch ($scenario) {
        case 'ok':
            $resp = "HTTP/1.1 200 OK\r\nContent-Type: application/json\r\n" . $sig . 'Content-Length: ' . strlen($json) . "\r\nConnection: close\r\n\r\n" . $json;
            break;
        case 'redirect':
            $resp = "HTTP/1.1 302 Found\r\nLocation: /.well-known/agent-card.json?store=ok\r\nContent-Length: 0\r\nConnection: close\r\n\r\n";
            break;
        case 'big':
            $big = '{"a":"' . str_repeat('x', 300000) . '"}';
            $resp = "HTTP/1.1 200 OK\r\nContent-Length: " . strlen($big) . "\r\nConnection: close\r\n\r\n" . $big;
            break;
        case 'cut':
            $resp = "HTTP/1.1 200 OK\r\nContent-Length: 100\r\nConnection: close\r\n\r\n" . '{"name":"';
            break;
        case 'slow':
            sleep(3);
            $resp = "HTTP/1.1 200 OK\r\nContent-Length: " . strlen($json) . "\r\nConnection: close\r\n\r\n" . $json;
            break;
        default:
            $resp = "HTTP/1.1 404 Not Found\r\nContent-Length: 2\r\nConnection: close\r\n\r\n{}";
    }
    @fwrite($conn, $resp);
    @fclose($conn);
}
