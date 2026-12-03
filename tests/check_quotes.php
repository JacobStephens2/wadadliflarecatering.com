<?php
// Restricts the check_quotes lead-dump scripts to the CLI.
// PHP 8.3 with PDO MySQL. No server credentials, Composer, or network
// beyond a loopback PHP built-in server this script starts and stops.
//
// Seam: the two scripts as entry points. Over HTTP (the built-in
// server's cli-server SAPI) each must answer 404 with no body and
// never reach the database; from the CLI each must still run, which
// in this credential-free environment means reaching open_database()
// and reporting its refusal. The server runs with a router that only
// passes those two paths through and answers 404 for everything
// else, so a test run never serves other checkout files.

function expect(bool $condition, string $message): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

/** @return array{status: int, body: string} */
function http_get(int $port, string $path): array {
    $connection = fsockopen('127.0.0.1', $port, $errno, $errstr, 2);
    expect($connection !== false, "Built-in server must accept a connection: $errstr");
    fwrite($connection, "GET $path HTTP/1.1\r\nHost: 127.0.0.1\r\nConnection: close\r\n\r\n");
    $response = (string) stream_get_contents($connection);
    fclose($connection);
    expect(preg_match('#^HTTP/\d\.\d (\d{3})#', $response, $matches) === 1, "Response for $path must carry a status line: $response");
    $split = strpos($response, "\r\n\r\n");
    return [
        'status' => (int) $matches[1],
        'body' => $split === false ? '' : substr($response, $split + 4),
    ];
}

/** @return array{exit: int, stdout: string, stderr: string} */
function run_cli(string $script): array {
    // ENV_LOADED keeps any local private/.env out of the run, the same
    // way tests/reviews.php drives the refresh script, so the empty
    // environment leaves open_database() without credentials.
    $runner = "define('ENV_LOADED', true); require \$argv[1];";
    $process = proc_open(
        [PHP_BINARY, '-r', $runner, $script],
        [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
        $pipes,
        null,
        []
    );
    expect(is_resource($process), 'CLI subprocess must start');
    $stdout = (string) stream_get_contents($pipes[1]);
    $stderr = (string) stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    return ['exit' => proc_close($process), 'stdout' => $stdout, 'stderr' => $stderr];
}

$root = dirname(__DIR__);
$scripts = [
    '/check_quotes.php' => $root . '/check_quotes.php',
    '/private/check_quotes.php' => $root . '/private/check_quotes.php',
];

foreach ($scripts as $path => $script) {
    $cli = run_cli($script);
    expect($cli['exit'] === 1, "CLI $path must exit 1 without credentials, got {$cli['exit']}: {$cli['stdout']}{$cli['stderr']}");
    expect($cli['stdout'] === "Error: Database credentials are required\n", "CLI $path must still reach open_database(): {$cli['stdout']}");
    expect($cli['stderr'] === '', "CLI $path must not write to stderr: {$cli['stderr']}");
    echo "PASS CLI still runs $path\n";
}

$socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
expect($socket !== false, "Must reserve a loopback port: $errstr");
$name = (string) stream_socket_get_name($socket, false);
fclose($socket);
$port = (int) substr($name, strrpos($name, ':') + 1);
expect($port > 0, "Reserved port must parse from $name");

$log = tempnam(sys_get_temp_dir(), 'wadadli-check-quotes-server-');
expect($log !== false, 'Server log temp file must be created');
$router = tempnam(sys_get_temp_dir(), 'wadadli-check-quotes-router-');
expect($router !== false, 'Server router temp file must be created');
$routerCode = '<?php $path = parse_url($_SERVER[\'REQUEST_URI\'] ?? \'\', PHP_URL_PATH);'
    . ' if (in_array($path, ' . var_export(array_keys($scripts), true) . ', true)) { return false; }'
    . ' http_response_code(404); return true;';
expect(file_put_contents($router, $routerCode) !== false, 'Server router must be written');
$server = proc_open(
    [PHP_BINARY, '-S', "127.0.0.1:$port", '-t', $root, $router],
    [0 => ['pipe', 'r'], 1 => ['file', $log, 'a'], 2 => ['file', $log, 'a']],
    $pipes,
    null,
    []
);
expect(is_resource($server), 'Built-in server must start');

try {
    $ready = false;
    for ($attempt = 0; $attempt < 50 && !$ready; $attempt++) {
        $probe = @fsockopen('127.0.0.1', $port, $errno, $errstr, 0.2);
        if ($probe !== false) {
            fclose($probe);
            $ready = true;
        } else {
            usleep(100_000);
        }
    }
    expect($ready, 'Built-in server must become ready: ' . (string) file_get_contents($log));

    foreach (array_keys($scripts) as $path) {
        $response = http_get($port, $path);
        expect($response['status'] === 404, "Web $path must answer 404, got {$response['status']}: {$response['body']}");
        expect(!str_contains($response['body'], 'Total leads'), "Web $path must not dump leads: {$response['body']}");
        expect(!str_contains($response['body'], 'Database credentials'), "Web $path must not reach the database: {$response['body']}");
        expect($response['body'] === '', "Web $path must return no body, got: {$response['body']}");
        echo "PASS web request is refused for $path\n";
    }

    $blocked = [
        '/private/schema.sql' => 'CREATE TABLE',
        '/composer.json' => 'wadadli-flare-catering',
        '/private/.env' => 'DB_PASS',
    ];
    foreach ($blocked as $path => $marker) {
        $response = http_get($port, $path);
        expect($response['status'] === 404, "Web $path must answer 404, got {$response['status']}");
        expect(!str_contains($response['body'], $marker), "Web $path must not serve checkout files");
        expect($response['body'] === '', "Web $path must return no body");
        echo "PASS checkout file is not served for $path\n";
    }
} finally {
    fclose($pipes[0]);
    proc_terminate($server);
    proc_close($server);
    unlink($log);
    unlink($router);
}

echo "ALL PASS\n";
