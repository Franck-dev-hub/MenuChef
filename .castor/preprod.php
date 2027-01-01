<?php

declare(strict_types=1);

namespace tests;

use Castor\Attribute\AsTask;

use function Castor\capture;
use function Castor\context;
use function Castor\http_request;
use function Castor\io;
use function Castor\run;

const PREPROD_GATE_USER = 'team';
const PREPROD_GATE_PASSWORD = 'gate-test';

// Stands for the api and frontend services: it answers with the two headers it got, or "absent".
const PREPROD_GATE_ECHO = <<<'CADDY'
    {
        admin off
    }
    :80, :8000 {
        @authorization header Authorization *
        @preprod header X-Preprod-Auth *
        route {
            vars authorization absent
            vars @authorization authorization "{header.Authorization}"
            vars preprod absent
            vars @preprod preprod "{header.X-Preprod-Auth}"
            respond `{"authorization":"{vars.authorization}","preprod":"{vars.preprod}"}`
        }
    }
    CADDY;

#[AsTask(name: 'preprod-gate', namespace: 'tests', description: 'Check that the preprod Caddy lets no one in without the entry password, the installed apps included')]
function preprod_gate(): void
{
    io()->section('Preprod gate');
    $env = \dotenv();
    $image = 'caddy:'.$env['CADDY_VERSION'];
    $name = $env['PROJECT_NAME'].'_preprod_gate';
    $quiet = context()->withQuiet()->withAllowFailure();
    $clean = static function () use ($name, $quiet): void {
        run(['docker', 'rm', '-f', $name, $name.'_echo'], context: $quiet);
        run(['docker', 'network', 'rm', $name], context: $quiet);
    };

    $clean();
    $hash = trim(capture(['docker', 'run', '--rm', $image, 'caddy', 'hash-password', '--plaintext', PREPROD_GATE_PASSWORD]));
    try {
        run(['docker', 'network', 'create', $name], context: context()->withQuiet());
        run([
            'docker', 'run', '-d', '--name', $name.'_echo', '--network', $name,
            '--network-alias', 'api', '--network-alias', 'frontend', '-e', 'ECHO='.PREPROD_GATE_ECHO,
            $image, 'sh', '-c', 'printf "%s" "$ECHO" > /tmp/Caddyfile && exec caddy run --adapter caddyfile --config /tmp/Caddyfile',
        ], context: context()->withQuiet());
        run([
            'docker', 'run', '-d', '--name', $name, '--network', $name, '-p', '127.0.0.1::80',
            '-v', \root().'/docker/caddy:/etc/caddy:ro',
            '-e', 'PREPROD_AUTH_USER='.PREPROD_GATE_USER, '-e', 'PREPROD_AUTH_HASH='.$hash,
            $image, 'caddy', 'run', '--config', '/etc/caddy/proxy.preprod.Caddyfile', '--adapter', 'caddyfile',
        ], context: context()->withQuiet());
        $port = substr(strrchr(trim(capture(['docker', 'port', $name, '80'])), ':') ?: ':', 1);
        preprod_gate_cases('http://127.0.0.1:'.$port);
    } catch (\Throwable $error) {
        run(['docker', 'logs', '--tail', '30', $name], context: context()->withAllowFailure());

        throw $error;
    } finally {
        $clean();
    }

    io()->success('The preprod lets in no one without the entry password.');
}

function preprod_gate_cases(string $url): void
{
    $entry = base64_encode(PREPROD_GATE_USER.':'.PREPROD_GATE_PASSWORD);
    $wrong = base64_encode(PREPROD_GATE_USER.':wrong');
    $token = 'Bearer '.str_repeat('a', 64);
    $apps = ['app://menuchef', 'https://localhost'];
    $failures = [];

    // Caddy may still be starting.
    for ($try = 0; $try < 50; ++$try) {
        try {
            http_request('GET', $url.'/')->getStatusCode();

            break;
        } catch (\Throwable) {
            usleep(200_000);
        }
    }

    $send = static function (string $method, string $path, array $headers = []) use ($url): array {
        $response = http_request($method, $url.$path, ['headers' => $headers]);

        return [$response->getStatusCode(), $response->getHeaders(false), $response->getContent(false)];
    };
    $expect = static function (string $case, bool $passed) use (&$failures): void {
        io()->writeln(\sprintf('%s %s', $passed ? '<info>✔</info>' : '<error>✘</error>', $case));
        if (!$passed) {
            $failures[] = $case;
        }
    };
    // What the API got, as the echo container tells it.
    $received = static fn (string $body): array => json_decode($body, true) ?? [];

    [$status, $headers] = $send('GET', '/');
    $expect('A page without the password gets 401 and the browser prompt', 401 === $status && isset($headers['www-authenticate']));
    [$status] = $send('GET', '/api/auth/me');
    $expect('The API without the password gets 401', 401 === $status);
    foreach ($apps as $origin) {
        [$status, $headers, $body] = $send('GET', '/api/auth/me', ['Origin' => $origin, 'Authorization' => $token]);
        $expect(\sprintf('The API from %s without the password gets 401', $origin), 401 === $status);
        $expect(\sprintf('The 401 from %s is readable by the app, with no prompt', $origin),
            ($headers['access-control-allow-origin'][0] ?? null) === $origin && !isset($headers['www-authenticate'])
            && '{"error":"preprod_auth"}' === $body);
        [$status, $headers, $body] = $send('GET', '/api/auth/me', ['Origin' => $origin, 'X-Preprod-Auth' => $wrong]);
        $expect(\sprintf('A wrong password from %s gets the 401 of the apps', $origin), 401 === $status && '{"error":"preprod_auth"}' === $body);
        [$status, , $body] = $send('OPTIONS', '/api/auth/me', ['Origin' => $origin, 'Access-Control-Request-Method' => 'POST']);
        $expect(\sprintf('The preflight from %s passes', $origin), 200 === $status && [] !== $received($body));
    }
    [$status] = $send('OPTIONS', '/api/auth/me', ['Origin' => 'https://evil.example', 'Access-Control-Request-Method' => 'POST']);
    $expect('A preflight from another origin gets 401', 401 === $status);
    [$status] = $send('OPTIONS', '/api/auth/me', ['Origin' => $apps[0]]);
    $expect('An OPTIONS that is no preflight gets 401', 401 === $status);
    [$status, $headers] = $send('GET', '/api/auth/me', ['Authorization' => 'Basic '.$wrong]);
    $expect('A wrong password from the browser gets 401', 401 === $status && isset($headers['www-authenticate']));

    [$status, , $body] = $send('GET', '/api/auth/me', ['Authorization' => 'Basic '.$entry]);
    $expect('The browser with the password reaches the API', 200 === $status && 'absent' === ($received($body)['preprod'] ?? null));
    [$status, , $body] = $send('GET', '/api/auth/me', ['Origin' => $apps[0], 'Authorization' => $token, 'X-Preprod-Auth' => $entry]);
    $expect('An app with the password reaches the API with its token, and without the password',
        200 === $status && ['authorization' => $token, 'preprod' => 'absent'] === $received($body));
    [$status, , $body] = $send('GET', '/api/auth/me', ['Origin' => $apps[1], 'X-Preprod-Auth' => $entry]);
    $expect('An app without a token sends no Authorization to the API',
        200 === $status && ['authorization' => 'absent', 'preprod' => 'absent'] === $received($body));

    foreach (['/downloads/android/manifest.json', '/api/auth/external/google/open', '/api/auth/external/google/callback'] as $path) {
        [$status] = $send('GET', $path);
        $expect(\sprintf('%s stays public', $path), 401 !== $status);
    }

    if ([] !== $failures) {
        throw new \RuntimeException(\sprintf('The preprod gate fails %d case(s): %s.', \count($failures), implode(', ', $failures)));
    }
}
