<?php

/** @return array<string, string> */
function quote_inspection_scripts(): array {
    $root = dirname(__DIR__, 2);
    return [
        '/check_quotes.php' => $root . '/check_quotes.php',
        '/private/check_quotes.php' => $root . '/private/check_quotes.php',
    ];
}

/** @return array{exit: int, stdout: string, stderr: string} */
function run_quote_inspection(string $script, array $environment = []): array {
    // Load only the supplied environment and run outside the checkout.
    $runner = "define('ENV_LOADED', true); require \$argv[1];";
    $process = proc_open(
        [PHP_BINARY, '-r', $runner, $script],
        [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
        $pipes,
        sys_get_temp_dir(),
        $environment
    );
    if (!is_resource($process)) {
        throw new RuntimeException("CLI subprocess must start for $script");
    }
    $stdout = (string) stream_get_contents($pipes[1]);
    $stderr = (string) stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    return ['exit' => proc_close($process), 'stdout' => $stdout, 'stderr' => $stderr];
}
