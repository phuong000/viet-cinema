<?php
declare(strict_types=1);

use App\Core\Database;
use App\Models\Auth\Role;
use App\Models\Auth\UserRepository;

require dirname(__DIR__, 3) . '/bootstrap.php';
require dirname(__DIR__) . '/Database/run.php';

ini_set('zend.exception_ignore_args', '1');
const COOKIE = 'viet_cinema_session';
$checks = [];

function expect(string $group, bool $passed, string $test): void
{
    global $checks;
    check($passed, $group . ' FAIL: ' . $test);
    $checks[$group] = ($checks[$group] ?? 0) + 1;
    echo "PASS [$group] $test\n";
}

function client(string $base, string $path, ?array $fields = null, ?string $cookie = null): CurlHandle
{
    $curl = curl_init($base . $path);
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_PROXY => '',
    ]);
    if ($fields !== null) {
        curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($fields));
    }
    if ($cookie !== null) {
        curl_setopt($curl, CURLOPT_COOKIE, COOKIE . '=' . $cookie);
    }
    return $curl;
}

function result(CurlHandle $curl, string|false $raw): array
{
    check(is_string($raw), 'HTTP transport failed.');
    $headers = substr($raw, 0, curl_getinfo($curl, CURLINFO_HEADER_SIZE));
    preg_match('/^Set-Cookie: ' . COOKIE . '=([^;\r\n]*)/mi', $headers, $cookie);
    preg_match('/^Location: ([^\r\n]+)/mi', $headers, $location);
    return [
        'status' => curl_getinfo($curl, CURLINFO_RESPONSE_CODE),
        'body' => substr($raw, strlen($headers)),
        'headers' => $headers,
        'cookie' => $cookie[1] ?? null,
        'location' => $location[1] ?? null,
    ];
}

function request(string $base, string $path, ?array $fields = null, ?string $cookie = null): array
{
    $curl = client($base, $path, $fields, $cookie);
    return result($curl, curl_exec($curl));
}

function token(array $page): string
{
    preg_match('/name="_token" value="([a-f0-9]{64})"/', $page['body'], $match);
    check(isset($match[1]), 'CSRF token missing from rendered form.');
    return $match[1];
}

function submit(string $base, string $path, array $fields): array
{
    $page = request($base, $path);
    check($page['status'] === 200 && is_string($page['cookie']), 'Auth form did not start a session.');
    $posted = request($base, $path, $fields + ['_token' => token($page)], $page['cookie']);
    return [$page, $posted];
}

function identityFixture(string $scratch, string $cookie, array $state): void
{
    check(preg_match('/^[a-zA-Z0-9,-]{16,128}$/D', $cookie) === 1, 'Unexpected fixture session ID.');
    $path = $scratch . '/storage/cache/sessions/sess_' . $cookie;
    check(is_file($path), 'Expected a session created by the isolated auth test.');
    check(file_put_contents($path, '_auth|' . serialize($state)) !== false, 'Cannot set isolated session fixture.');
}

function concurrentRegistration(string $base, string $second, array $fields, PDO $db): array
{
    $firstForm = request($base, '/register');
    $secondForm = request($second, '/register');
    $first = client($base, '/register', $fields + ['_token' => token($firstForm)], $firstForm['cookie']);
    $other = client($second, '/register', $fields + ['_token' => token($secondForm)], $secondForm['cookie']);
    $multi = curl_multi_init();
    curl_multi_add_handle($multi, $first);
    curl_multi_add_handle($multi, $other);
    $db->beginTransaction();
    try {
        // Both HTTP workers contend on an uncommitted email. Rollback lets them race for the same unique key.
        (new UserRepository($db))->createCustomer('Fixture', $fields['email'],
            password_hash($fields['password'], PASSWORD_DEFAULT), null, null);
        $deadline = microtime(true) + 0.65;
        do {
            check(curl_multi_exec($multi, $active) === CURLM_OK, 'Concurrent HTTP transport failed.');
            check($active === 2, 'Both registration requests must stay pending behind the database lock.');
            curl_multi_select($multi, 0.05);
        } while (microtime(true) < $deadline);
        $db->rollBack();
        do {
            check(curl_multi_exec($multi, $active) === CURLM_OK, 'Concurrent HTTP transport failed.');
            if ($active > 0) {
                curl_multi_select($multi, 0.10);
            }
        } while ($active > 0);
        return [result($first, curl_multi_getcontent($first))['status'],
            result($other, curl_multi_getcontent($other))['status']];
    } finally {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        curl_multi_remove_handle($multi, $first);
        curl_multi_remove_handle($multi, $other);
        curl_multi_close($multi);
    }
}

[$base, $second, $scratch] = array_slice($argv, 1);
$port = getenv('VC_TEST_PORT');
check(preg_match('/^[1-9][0-9]{3,4}$/D', (string) $port) === 1
    && getenv('DB_DSN') === "mysql:host=127.0.0.1;port=$port;dbname=viet_cinema_test;charset=utf8mb4"
    && getenv('DB_USERNAME') === 'vc_app', 'This test requires the isolated launcher and its app user.');
foreach ([$base, $second] as $address) {
    check(preg_match('~^http://127\.0\.0\.1:[1-9][0-9]{3,4}$~D', $address) === 1, 'Expected local HTTP worker.');
}
check(is_dir($scratch . '/storage/cache'), 'Missing isolated app copy.');
$db = Database::connection();
verifyInstance($db, 'viet_cinema_test');
configureSession($db);
$users = new UserRepository($db);
$demo = (string) getenv('VC_DEMO_PASSWORD');
$secret = bin2hex(random_bytes(16));
$wrong = bin2hex(random_bytes(16));
$hashAt = static fn (string $email): string => (string) value($db,
    'SELECT mat_khau_ma_hoa FROM NGUOI_DUNG WHERE email = ?', [$email]);
$fields = [
    'ho_ten' => 'Nguyễn Văn Mẫu', 'email' => "  O'Connor@Example.Test  ",
    'password' => $secret, 'password_confirmation' => $secret, 'so_dien_thoai' => '+84 012-3456', 'ngay_sinh' => '2000-02-29',
];

$admin = $users->findByEmail(' DEMO1@EXAMPLE.TEST ');
expect('repository', $admin?->role === Role::Admin && $users->findById($admin->id)?->id === $admin->id, 'Lookup by canonical email and ID');
expect('repository', $users->findByEmail('absent@example.test') === null
    && $users->findById('18446744073709551615') === null, 'Missing email and unsigned ID');
expect('repository', $users->findByEmail('demo12@example.test')?->locked === true, 'Reads lock and role from MySQL');
expect('repository', !(bool) $db->getAttribute(PDO::ATTR_EMULATE_PREPARES)
    && !str_contains(json_encode($admin, JSON_THROW_ON_ERROR), $hashAt('demo1@example.test'))
    && array_keys(get_object_vars($admin)) === ['id', 'role', 'locked'], 'Native prepares and credential-free public projection');

[, $created] = submit($base, '/register', $fields + ['vai_tro' => 'ADMIN', 'bi_khoa' => '1', 'ma_nguoi_dung' => '1']);
expect('register', $created['status'] === 303 && $created['location'] === '/login', 'Valid registration uses PRG');
$email = "o'connor@example.test";
$registered = $users->findByEmail($email);
$row = query($db, 'SELECT ho_ten, email, so_dien_thoai, ngay_sinh FROM NGUOI_DUNG WHERE email = ?', [$email])->fetch();
expect('repository', $users->emailExists(" O'CONNOR@EXAMPLE.TEST ") && $row['email'] === $email,
    'Canonical email with an apostrophe round-trips as one bound SQL value');
expect('register', $registered?->role === Role::Customer && $registered?->locked === false && $registered?->id !== $admin->id,
    'Submitted role, lock and ID cannot set database privileges');
expect('register', $row['ho_ten'] === $fields['ho_ten'] && $row['so_dien_thoai'] === $fields['so_dien_thoai']
    && $row['ngay_sinh'] === $fields['ngay_sinh'], 'Vietnamese name, phone and leap-day date persist');
expect('register', password_verify($secret, $hashAt($email)) && $hashAt($email) !== $secret, 'Stored hash verifies');
foreach ([
    ['email' => 'bad', 'error' => 'email-error'],
    ['password' => 'short', 'password_confirmation' => 'short', 'error' => 'password-error'],
    ['password' => str_repeat('é', 37), 'password_confirmation' => str_repeat('é', 37), 'error' => 'password-error'],
    ['password_confirmation' => $wrong, 'error' => 'password_confirmation-error'],
    ['ngay_sinh' => '2001-02-29', 'error' => 'ngay_sinh-error'],
    ['so_dien_thoai' => ['1'], 'error' => 'so_dien_thoai-error'],
] as $invalid) {
    [, $response] = submit($base, '/register', $invalid + $fields);
    expect('register', $response['status'] === 422 && str_contains($response['body'], $invalid['error']), 'Validation ' . $invalid['error']);
}
[, $duplicate] = submit($base, '/register', ['ho_ten' => '<b>Viet & "Ban"</b>'] + $fields);
expect('register', $duplicate['status'] === 422 && str_contains($duplicate['body'], 'Không thể đăng ký')
    && str_contains($duplicate['body'], '&lt;b&gt;Viet &amp; &quot;Ban&quot;&lt;/b&gt;')
    && !str_contains($duplicate['body'], '<b>Viet'), 'Duplicate email and escaped inert HTML characters');
expect('register', request($base, '/register', ['_token' => 'invalid'] + $fields)['status'] === 403, 'CSRF rejection');
$raceEmail = 'auth-race@example.test';
$statuses = concurrentRegistration($base, $second, ['email' => $raceEmail] + $fields, $db);
sort($statuses);
expect('register', $statuses === [303, 422]
    && (int) value($db, 'SELECT COUNT(*) FROM NGUOI_DUNG WHERE email = ?', [$raceEmail]) === 1,
    'Concurrent HTTP registrations on two workers persist exactly one customer, statuses ' . implode('/', $statuses));

[$before, $customer] = submit($base, '/login', ['email' => ' DEMO3@EXAMPLE.TEST ', 'password' => $demo, 'vai_tro' => 'ADMIN']);
expect('login', $customer['status'] === 303 && $customer['location'] === '/', 'Customer logs in with canonical email');
expect('login', is_string($customer['cookie']) && $customer['cookie'] !== $before['cookie']
    && request($base, '/admin', null, $before['cookie'])['status'] === 401, 'Regenerates session ID and retires previous session');
$home = request($base, '/', null, $customer['cookie']);
expect('authorization', str_contains($home['body'], 'action="/logout"') && !str_contains($home['body'], 'href="/admin"'), 'Customer header exposes logout and hides administration');
$forbidden = request($base, '/admin?role=ADMIN&ma_nguoi_dung=1', null, $customer['cookie']);
expect('authorization', $forbidden['status'] === 403 && str_contains($forbidden['body'], 'không có quyền'), 'Customer is forbidden even with client role and ID fields');
$guest = request($base, '/admin');
expect('authorization', $guest['status'] === 401 && str_contains($guest['body'], 'cần đăng nhập'), 'Guest protected-route response');
$fake = request($base, '/admin', null, bin2hex(random_bytes(20)));
expect('authorization', $fake['status'] === 401 && str_contains($fake['body'], 'không hợp lệ'), 'Unrecognized session cookie is rejected');

[, $manager] = submit($base, '/login', ['email' => 'demo1@example.test', 'password' => $demo]);
expect('login', $manager['status'] === 303 && $manager['location'] === '/admin', 'Admin logs in and redirects to /admin');
$dashboard = request($base, '/admin', null, $manager['cookie']);
expect('authorization', $dashboard['status'] === 200 && str_contains($dashboard['body'], 'href="/admin"')
    && str_contains($dashboard['headers'], 'no-store'), 'Admin can access the protected page; response is not cacheable');
$session = file_get_contents($scratch . '/storage/cache/sessions/sess_' . $manager['cookie']);
expect('login', !str_contains($session, $demo) && !str_contains($session, '$2y$')
    && !str_contains($session, 'ADMIN') && !str_contains($session, 'demo1@example.test'), 'Session excludes role, email and credentials');

$lowCostHash = password_hash($secret, PASSWORD_BCRYPT, ['cost' => 4]);
query($db, 'UPDATE NGUOI_DUNG SET mat_khau_ma_hoa = ? WHERE email = ?', [$lowCostHash, $email]);
[, $bad] = submit($base, '/login', ['email' => $email, 'password' => $wrong]);
[, $noAccount] = submit($base, '/login', ['email' => 'nonexistent@example.test', 'password' => $secret]);
[, $locked] = submit($base, '/login', ['email' => 'demo12@example.test', 'password' => $demo]);
$failureText = 'Email hoặc mật khẩu không đúng, hoặc tài khoản không thể đăng nhập.';
foreach (['Wrong password' => $bad, 'Missing account' => $noAccount, 'Locked account' => $locked] as $name => $failure) {
    expect('login', $failure['status'] === 422 && str_contains($failure['body'], $failureText)
        && !str_contains($failure['body'], $wrong) && !str_contains($failure['body'], $demo)
        && !str_contains($failure['body'], $secret), $name . ' gets the generic credential error');
}
expect('login', $hashAt($email) === $lowCostHash, 'Invalid login does not rehash');
[, $correct] = submit($base, '/login', ['email' => $email, 'password' => $secret]);
expect('login', $correct['status'] === 303 && password_verify($secret, $hashAt($email))
    && !password_needs_rehash($hashAt($email), PASSWORD_DEFAULT), 'Valid login rehashes a legacy cost');
expect('login', request($base, '/login', ['email' => 'demo1@example.test', 'password' => $demo])['status'] === 403, 'Login CSRF rejection');

for ($i = 0; $i < 5; $i++) {
    [, $attempt] = submit($base, '/login', ['email' => 'limited@example.test', 'password' => $wrong]);
    check($attempt['status'] === 422, 'First five failures should receive generic error.');
}
[, $limited] = submit($second, '/login', ['email' => ' LIMITED@EXAMPLE.TEST ', 'password' => $wrong]);
expect('login', $limited['status'] === 429 && preg_match('/^Retry-After: [1-9]\d*/mi', $limited['headers']) === 1,
    'Limiter persists across sessions and workers with Retry-After');

[, $subject] = submit($base, '/login', ['email' => 'demo2@example.test', 'password' => $demo]);
query($db, "UPDATE NGUOI_DUNG SET vai_tro = 'CUSTOMER' WHERE email = ?", ['demo2@example.test']);
expect('authorization', request($base, '/admin', null, $subject['cookie'])['status'] === 403, 'Existing session reloads downgraded role');
query($db, "UPDATE NGUOI_DUNG SET vai_tro = 'ADMIN', bi_khoa = 1 WHERE email = ?", ['demo2@example.test']);
$lockedSession = request($base, '/admin', null, $subject['cookie']);
expect('authorization', $lockedSession['status'] === 403 && str_contains($lockedSession['body'], 'đang bị khóa'), 'Lock invalidates an existing session');
query($db, 'UPDATE NGUOI_DUNG SET bi_khoa = 0 WHERE email = ?', ['demo2@example.test']);
expect('authorization', request($base, '/admin', null, $subject['cookie'])['status'] === 403, 'Unlock does not revive the revoked session');

[, $expired] = submit($base, '/login', ['email' => 'demo1@example.test', 'password' => $demo]);
identityFixture($scratch, $expired['cookie'], ['id' => $admin->id, 'issued' => time() - 1801, 'seen' => time() - 1801]);
$stale = request($base, '/admin', null, $expired['cookie']);
expect('authorization', $stale['status'] === 401 && str_contains($stale['body'], 'hết hạn'), 'Idle timeout');
[, $absolute] = submit($base, '/login', ['email' => 'demo1@example.test', 'password' => $demo]);
identityFixture($scratch, $absolute['cookie'], ['id' => $admin->id, 'issued' => time() - 28801, 'seen' => time()]);
expect('authorization', request($base, '/admin', null, $absolute['cookie'])['status'] === 401, 'Absolute session timeout');
[, $malformed] = submit($base, '/login', ['email' => 'demo1@example.test', 'password' => $demo]);
identityFixture($scratch, $malformed['cookie'], ['id' => 1, 'issued' => time(), 'seen' => time()]);
$invalidSession = request($base, '/admin', null, $malformed['cookie']);
expect('authorization', $invalidSession['status'] === 401 && str_contains($invalidSession['body'], 'không hợp lệ'), 'Malformed server-side session state is rejected');

$wrongMethod = request($base, '/logout', null, $manager['cookie']);
expect('logout', $wrongMethod['status'] === 405 && preg_match('/^Allow: POST/mi', $wrongMethod['headers']) === 1, 'Logout is POST-only');
expect('logout', request($base, '/logout', ['_token' => token($before)], $manager['cookie'])['status'] === 403,
    'Logout rejects an old CSRF token');
$logout = request($base, '/logout', ['_token' => token($dashboard)], $manager['cookie']);
expect('logout', $logout['status'] === 303 && $logout['location'] === '/'
    && preg_match('/^Set-Cookie: viet_cinema_session=deleted; expires=/mi', $logout['headers']) === 1, 'Logout redirects and expires cookie');
expect('logout', !is_file($scratch . '/storage/cache/sessions/sess_' . $manager['cookie'])
    && request($base, '/admin', null, $manager['cookie'])['status'] === 401, 'Destroyed session cannot be reused');

$log = $scratch . '/storage/logs/application.log';
$contents = is_file($log) ? file_get_contents($log) : '';
expect('login', !str_contains($contents, $secret) && !str_contains($contents, $demo)
    && !str_contains($contents, $wrong), 'Private log excludes fixture passwords');
echo 'TOTAL AUTH MYSQL: ' . array_sum($checks) . ' passed. ' . json_encode($checks, JSON_THROW_ON_ERROR) . "\n";
