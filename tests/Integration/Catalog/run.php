<?php
declare(strict_types=1);

use App\Core\Controller;
use App\Core\Database;
use App\Core\Model;
use App\Models\Movies\Category;
use App\Models\Movies\Movie;

require dirname(__DIR__) . '/Database/run.php';
ini_set('zend.exception_ignore_args', '1');

[$base, $scratch] = array_pad(array_slice($argv, 1), 2, '');
$port = getenv('VC_TEST_PORT');
check(is_string($port) && preg_match('/\A[1-9][0-9]{3,4}\z/', $port) === 1 && $port !== '3306'
    && getenv('DB_DSN') === "mysql:host=127.0.0.1;port=$port;dbname=viet_cinema_test;charset=utf8mb4"
    && getenv('DB_USERNAME') === 'vc_app', 'Catalog requires the isolated MySQL launcher.');
check(preg_match('~\Ahttp://127\.0\.0\.1:[1-9][0-9]{3,4}\z~', $base) === 1
    && is_file($scratch . '/bootstrap.php') && is_dir($scratch . '/storage/cache'), 'No isolated HTTP app.');
require $scratch . '/bootstrap.php';

$db = Database::connection();
verifyInstance($db, 'viet_cinema_test');
configureSession($db);
$checks = [];

function passed(string $group, bool $condition, string $name): void
{
    global $checks;
    check($condition, "$group FAIL: $name");
    $checks[$group] = ($checks[$group] ?? 0) + 1;
    echo "PASS [$group] $name\n";
}

function send(string $path, ?string $cookie = null, ?array $fields = null, ?CURLFile $poster = null): array
{
    global $base;
    $curl = curl_init($base . $path);
    curl_setopt_array($curl, [CURLOPT_HEADER => true, CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 15, CURLOPT_PROXY => '']);
    if ($cookie !== null) {
        curl_setopt($curl, CURLOPT_COOKIE, 'viet_cinema_session=' . $cookie);
    }
    if ($fields !== null) {
        if ($poster === null) {
            curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($fields));
        } else {
            $selected = $fields['categories'] ?? [];
            unset($fields['categories']);
            foreach ($selected as $index => $id) {
                $fields["categories[$index]"] = $id;
            }
            curl_setopt($curl, CURLOPT_POSTFIELDS, $fields + ['poster' => $poster]);
        }
    }

    $raw = curl_exec($curl);
    check(is_string($raw), 'Catalog HTTP transport failed.');
    $headerLength = curl_getinfo($curl, CURLINFO_HEADER_SIZE);
    $headers = substr($raw, 0, $headerLength);
    preg_match('/^Set-Cookie: viet_cinema_session=([^;\r\n]*)/mi', $headers, $newCookie);
    preg_match('/^Location: ([^\r\n]+)/mi', $headers, $location);

    return ['status' => curl_getinfo($curl, CURLINFO_RESPONSE_CODE), 'headers' => $headers,
        'body' => substr($raw, $headerLength), 'cookie' => $newCookie[1] ?? null, 'location' => $location[1] ?? null];
}

function token(array $page): string
{
    preg_match('/name="_token" value="([a-f0-9]{64})"/', $page['body'], $match);
    check(isset($match[1]), 'Missing CSRF token in rendered form.');
    return $match[1];
}

function login(string $email): string
{
    $form = send('/login');
    $response = send('/login', $form['cookie'], [
        '_token' => token($form), 'email' => $email, 'password' => (string) getenv('VC_DEMO_PASSWORD'),
    ]);
    check($response['status'] === 303 && is_string($response['cookie']), 'Cannot authenticate isolated fixture.');
    return $response['cookie'];
}

function saveFilm(array $fields, string $admin, ?CURLFile $upload = null, ?string $id = null): array
{
    $path = $id === null ? '/admin/movies' : "/admin/movies/$id/edit";
    $form = send($id === null ? $path . '/new' : $path, $admin);
    return send($path, $admin, $fields + ['_token' => token($form)], $upload);
}

function filmId(array $response): string
{
    check($response['status'] === 303
        && preg_match('~\A/admin/movies/([0-9]+)/edit\z~', (string) $response['location'], $match) === 1,
        'Expected movie write redirect. Status ' . $response['status']);
    return $match[1];
}

function removeRecord(string $path, string $admin): array
{
    return send($path, $admin, ['_token' => token(send($path, $admin))]);
}

function posterExists(string $path): bool
{
    // HTTP workers can remove a file after the CLI has already stat'ed it.
    clearstatcache(true, $path);
    return is_file($path);
}

function createImage(string $path, int $color): void
{
    $image = imagecreatetruecolor(24, 32);
    imagefill($image, 0, 0, $color);
    check(imagepng($image, $path), 'Cannot write the synthetic image fixture.');
}

passed('foundation', is_subclass_of(Movie::class, Model::class) && is_subclass_of(Category::class, Model::class)
    && is_subclass_of(App\Controllers\Movies\MovieController::class, Controller::class)
    && is_subclass_of(App\Controllers\Admin\CategoryController::class, Controller::class),
    'Catalog models and controllers inherit the MVC foundation');
passed('foundation', count(tableNames($db)) === 15, 'Runtime uses the isolated canonical 15-table schema');
passed('foundation', send('/health')['status'] === 200 && send('/index.php?resource=movies')['status'] === 404
    && send('/database.sql')['status'] === 404 && send('/VietCinema/index.php')['status'] === 404,
    'The public entry point exposes no legacy API, SQL or standalone site');

$admin = login('demo1@example.test');
$customer = login('demo3@example.test');
$dashboard = send('/admin', $admin);
$orderCount = (int) value($db, 'SELECT COUNT(*) FROM DON_DAT_VE');
$ticketCount = (int) value($db, "SELECT COUNT(*) FROM VE_XEM_PHIM WHERE trang_thai IN ('ISSUED', 'USED')");
passed('admin', $dashboard['status'] === 200 && str_contains($dashboard['body'], '<h1>Xin chào, ')
    && str_contains($dashboard['body'], 'href="/admin/movies"') && str_contains($dashboard['body'], 'href="/admin/users"')
    && preg_match('~<span>Đơn đặt vé</span>[^<]*<span[^>]*>[^<]*</span>\s*<strong>' . $orderCount . '</strong>~u', $dashboard['body'])
    && preg_match('~<span>Vé đã phát hành</span>[^<]*<span[^>]*>[^<]*</span>\s*<strong>' . $ticketCount . '</strong>~u', $dashboard['body']),
    'Dashboard displays canonical order and valid ticket counts and navigation');
foreach (['/admin/movies', '/admin/categories', '/admin/users', '/admin/movies/new', '/admin/categories/new'] as $path) {
    passed('security', send($path)['status'] === 401 && send($path, $customer)['status'] === 403,
        "Guest and customer cannot open $path");
}
$guest = send('/login');
passed('security', send('/admin/categories', $guest['cookie'], ['_token' => token($guest)])['status'] === 401
    && send('/admin/categories', $customer, ['_token' => token(send('/', $customer))])['status'] === 403,
    'Correct session tokens do not grant guest/customer writes');
passed('security', send('/admin/categories', $admin, ['ten_the_loai' => 'CSRF rejected'])['status'] === 403
    && send('/admin/movies', $admin, ['_token' => token(send('/', $customer))])['status'] === 403,
    'Missing and cross-session CSRF tokens reject admin writes');

$categoryPath = '/admin/categories';
$catForm = send($categoryPath . '/new', $admin);
$created = send($categoryPath, $admin, ['_token' => token($catForm), 'ten_the_loai' => "Catalog Alpha O'Connor"]);
$alpha = (string) value($db, 'SELECT ma_the_loai FROM THE_LOAI WHERE ten_the_loai = ?', ["Catalog Alpha O'Connor"]);
passed('category', $created['status'] === 303 && $alpha !== '' && str_contains(send($categoryPath, $admin)['body'], 'Đã thêm thể loại.'),
    'Create genre persists and shows flash');
$betaName = 'Catalog Beta <mẫu>';
$created = send($categoryPath, $admin, ['_token' => token($catForm), 'ten_the_loai' => $betaName]);
$beta = (string) value($db, 'SELECT ma_the_loai FROM THE_LOAI WHERE ten_the_loai = ?', [$betaName]);
$alphaEdit = $categoryPath . '/' . $alpha . '/edit';
$alphaForm = send($alphaEdit, $admin);
$result = send($alphaEdit, $admin, ['_token' => token($alphaForm), 'ten_the_loai' => 'Catalog Alpha đã sửa']);
passed('category', $created['status'] === 303 && $beta !== '' && $alphaForm['status'] === 200 && $result['status'] === 303
    && value($db, 'SELECT ten_the_loai FROM THE_LOAI WHERE ma_the_loai = ?', [$alpha]) === 'Catalog Alpha đã sửa',
    'Edit genre persists without changing its ID');
passed('category', send($alphaEdit, $admin, ['_token' => token($alphaForm), 'ten_the_loai' => ' '])['status'] === 422
    && send('/admin/categories/18446744073709551616/edit', $admin)['status'] === 404,
    'Invalid genre and out-of-range ID are rejected');
passed('security', str_contains(send($categoryPath, $admin)['body'], 'Catalog Beta &lt;mẫu&gt;'),
    'Genre names render as escaped text');

$firstImage = $scratch . '/fixture-one.png';
$secondImage = $scratch . '/fixture-two.png';
$fakeImage = $scratch . '/fixture-text.png';
$largeImage = $scratch . '/fixture-large.png';
createImage($firstImage, 0x68284a);
createImage($secondImage, 0x26546f);
file_put_contents($fakeImage, 'A plain-text file with a misleading extension.');
file_put_contents($largeImage, file_get_contents($firstImage) . str_repeat('0', 4 * 1024 * 1024));
$imageOne = new CURLFile($firstImage, 'image/png', 'Tên phim gốc.png');
$imageTwo = new CURLFile($secondImage, 'image/png', 'poster mới.png');
$fields = ['ten_phim' => "Catalog O'Connor <mẫu>", 'thoi_luong' => '122', 'trang_thai' => 'PUBLISHED',
    'dao_dien' => 'Đạo diễn Catalog', 'mo_ta' => 'Mô tả <kiểm thử>', 'ngay_khoi_chieu' => '2090-12-25',
    'categories' => [$alpha, $beta]];
$bad = $fields;
$bad['categories'] = [];
passed('movie', saveFilm($bad, $admin)['status'] === 422, 'Publishing requires a genre');
$bad['categories'] = ['18446744073709551615'];
passed('movie', saveFilm($bad, $admin, $imageOne)['status'] === 422
    && glob($scratch . '/storage/uploads/posters/*') === [],
    'Unknown genre rolls back publication and removes the unattached upload');
$bad = $fields;
$bad['thoi_luong'] = '0';
passed('movie', saveFilm($bad, $admin)['status'] === 422, 'Server validates movie duration');
passed('poster', saveFilm($fields, $admin, new CURLFile($fakeImage, 'image/png', 'false.png'))['status'] === 422
    && saveFilm($fields, $admin, new CURLFile($firstImage, 'image/png', 'false.jpg'))['status'] === 422
    && saveFilm($fields, $admin, new CURLFile($largeImage, 'image/png', 'large.png'))['status'] === 422,
    'Reject deformed MIME, mismatched extension and oversized upload');

foreach (['jpg' => 'image/jpeg', 'webp' => 'image/webp'] as $extension => $mime) {
    $image = imagecreatetruecolor(24, 32);
    $asset = $scratch . '/fixture-media.' . $extension;
    check($extension === 'jpg' ? imagejpeg($image, $asset) : imagewebp($image, $asset), 'Cannot encode fixture image.');
    $mediaId = filmId(saveFilm($fields, $admin, new CURLFile($asset, $mime, 'artwork.' . $extension)));
    $media = (string) value($db, 'SELECT poster FROM PHIM WHERE ma_phim = ?', [$mediaId]);
    $delivery = send('/posters/' . $media);
    passed('poster', str_ends_with($media, '.' . $extension) && $delivery['status'] === 200
        && str_contains($delivery['headers'], 'Content-Type: ' . $mime)
        && removeRecord('/admin/movies/' . $mediaId . '/delete', $admin)['status'] === 303
        && !is_file($scratch . '/storage/uploads/posters/' . $media),
        'Decode, store, deliver and remove ' . $mime);
}

$redirect = saveFilm($fields, $admin, $imageOne);
$id = filmId($redirect);
$oldPoster = (string) value($db, 'SELECT poster FROM PHIM WHERE ma_phim = ?', [$id]);
$posterDir = $scratch . '/storage/uploads/posters/';
$moviePage = send("/movies/$id");
passed('movie', $moviePage['status'] === 200
    && str_contains(send($redirect['location'], $admin)['body'], 'Đã thêm phim.')
    && (int) value($db, 'SELECT COUNT(*) FROM PHIM_THE_LOAI WHERE ma_phim = ?', [$id]) === 2,
    'Create movie saves both genres and redirects to its real edit form');
passed('public', str_contains($moviePage['body'], "Catalog O&#039;Connor &lt;mẫu&gt;")
    && str_contains($moviePage['body'], 'Mô tả &lt;kiểm thử&gt;')
    && str_contains(send('/')['body'], '/movies/' . $id . '"'),
    'MySQL movie is visible on home and detail, escaped by context');
passed('public', str_contains(send('/movies?' . http_build_query(['q' => "O'Connor", 'category' => $beta]))['body'], '/movies/' . $id . '"')
    && str_contains(send('/movies?category=' . $alpha)['body'], '/movies/' . $id . '"')
    && !str_contains(send('/movies?q=%25')['body'], '/movies/' . $id . '"'),
    'Literal search with apostrophe and wildcard plus both genre filters');
$validPoster = send('/posters/' . $oldPoster);
passed('poster', preg_match('/\A[0-9a-f]{32}\.png\z/', $oldPoster) === 1 && posterExists($posterDir . $oldPoster)
    && $validPoster['status'] === 200 && str_contains($validPoster['headers'], 'Content-Type: image/png')
    && str_contains($validPoster['headers'], 'X-Content-Type-Options: nosniff')
    && (new finfo(FILEINFO_MIME_TYPE))->buffer($validPoster['body']) === 'image/png'
    && send('/storage/uploads/posters/' . $oldPoster)['status'] === 404
    && send('/posters/file.php')['status'] === 404,
    'Poster has a generated name, media route and no executable public directory');
passed('category', removeRecord($categoryPath . '/' . $alpha . '/delete', $admin)['status'] === 409,
    'Linked genre cannot be deleted');

$draftFields = $fields;
$draftFields['ten_phim'] = 'Catalog isolated draft';
$draftFields['trang_thai'] = 'DRAFT';
$draft = filmId(saveFilm($draftFields, $admin));
passed('public', send('/movies/' . $draft)['status'] === 404 && send('/movies/sample')['status'] === 404
    && send('/movies/18446744073709551615')['status'] === 404
    && str_contains(send('/admin/movies?q=isolated+draft', $admin)['body'], $draftFields['ten_phim']),
    'Valid missing IDs, retired sample and drafts are absent publicly');
query($db, 'UPDATE PHIM SET poster = ? WHERE ma_phim = ?', [$oldPoster, $draft]);

$fields['mo_ta'] = 'Mô tả cập nhật';
$fields['categories'] = [$beta];
$fields['trang_thai'] = 'ARCHIVED';
passed('movie', filmId(saveFilm($fields, $admin, $imageTwo, $id)) === $id
    && value($db, 'SELECT mo_ta FROM PHIM WHERE ma_phim = ?', [$id]) === $fields['mo_ta']
    && (int) value($db, 'SELECT COUNT(*) FROM PHIM_THE_LOAI WHERE ma_phim = ?', [$id]) === 1
    && send('/movies/' . $id)['status'] === 404,
    'Edit movie updates detail, replaces genres and archive hides the film');
$newPoster = (string) value($db, 'SELECT poster FROM PHIM WHERE ma_phim = ?', [$id]);
passed('poster', $oldPoster !== $newPoster && posterExists($posterDir . $oldPoster) && posterExists($posterDir . $newPoster)
    && send('/posters/' . $oldPoster)['status'] === 404 && send('/posters/' . $newPoster)['status'] === 404,
    'Replacing keeps a still-referenced poster and hides draft/archived posters');

$fields['trang_thai'] = 'PUBLISHED';
passed('poster', filmId(saveFilm($fields, $admin, $imageOne, $id)) === $id
    && !posterExists($posterDir . $newPoster) && posterExists($posterDir . $oldPoster),
    'Replacing an unshared poster removes the old file after commit');
$finalPoster = (string) value($db, 'SELECT poster FROM PHIM WHERE ma_phim = ?', [$id]);
$delete = '/admin/movies/' . $id . '/delete';
$confirm = send($delete, $admin);
passed('admin', $confirm['status'] === 200 && str_contains($confirm['body'], 'Xác nhận xóa')
    && send($delete, $admin, [])['status'] === 403 && send("/movies/$id")['status'] === 200,
    'Delete GET confirms without mutation and explicit POST needs CSRF');
passed('poster', removeRecord('/admin/movies/' . $draft . '/delete', $admin)['status'] === 303
    && !posterExists($posterDir . $oldPoster), 'Deleting the final reference removes a shared poster');
passed('movie', removeRecord($delete, $admin)['status'] === 303 && send("/movies/$id")['status'] === 404
    && !posterExists($posterDir . $finalPoster) && str_contains(send('/admin/movies', $admin)['body'], 'Đã xóa phim.')
    && (int) value($db, 'SELECT COUNT(*) FROM PHIM WHERE ma_phim = ?', [$id]) === 0
    && (int) value($db, 'SELECT COUNT(*) FROM PHIM_THE_LOAI WHERE ma_phim = ?', [$id]) === 0,
    'Delete removes movie, its link rows and orphaned poster');
passed('category', removeRecord($categoryPath . '/' . $alpha . '/delete', $admin)['status'] === 303
    && (int) value($db, 'SELECT COUNT(*) FROM THE_LOAI WHERE ma_the_loai = ?', [$alpha]) === 0,
    'Unlinked genre deletes after confirmation');

$bookedMovie = (string) value($db, 'SELECT s.ma_phim FROM DON_DAT_VE d JOIN SUAT_CHIEU s USING(ma_suat) LIMIT 1');
$bookings = value($db, 'SELECT COUNT(*) FROM DON_DAT_VE');
passed('security', $bookedMovie !== '' && removeRecord('/admin/movies/' . $bookedMovie . '/delete', $admin)['status'] === 409
    && value($db, 'SELECT COUNT(*) FROM DON_DAT_VE') === $bookings
    && (int) value($db, 'SELECT COUNT(*) FROM PHIM WHERE ma_phim = ?', [$bookedMovie]) === 1,
    'Admin cannot delete a film referenced by a showtime and booking');

$targetId = (string) value($db, 'SELECT ma_nguoi_dung FROM NGUOI_DUNG WHERE email = ?', ['demo6@example.test']);
$actorId = (string) value($db, 'SELECT ma_nguoi_dung FROM NGUOI_DUNG WHERE email = ?', ['demo1@example.test']);
$userPage = '/admin/users/' . $targetId . '/edit';
$userForm = send($userPage, $admin);
$userToken = token($userForm);
passed('admin', $userForm['status'] === 200 && send('/admin/users/' . $actorId . '/edit', $admin)['status'] === 403
    && str_contains(send('/admin/users?q=demo6', $admin)['body'], 'demo6@example.test')
    && !str_contains($userForm['body'], 'mat_khau_ma_hoa'),
    'User administration lists projections, edits other users and blocks self privilege changes');
passed('security', send($userPage, $customer, ['_token' => token(send('/', $customer)),
    'vai_tro' => 'ADMIN', 'bi_khoa' => '0'])['status'] === 403
    && send($userPage, $admin, ['_token' => $userToken, 'vai_tro' => 'ROOT', 'bi_khoa' => '0'])['status'] === 422,
    'Customer cannot target another user and admin input must use canonical roles');
$promote = send($userPage, $admin, ['_token' => $userToken, 'vai_tro' => 'ADMIN', 'bi_khoa' => '0']);
$promoted = login('demo6@example.test');
$beforeLock = send('/admin', $promoted);
$lock = send($userPage, $admin, ['_token' => $userToken, 'vai_tro' => 'CUSTOMER', 'bi_khoa' => '1']);
passed('admin', $promote['status'] === 303 && $beforeLock['status'] === 200 && $lock['status'] === 303
    && send('/admin', $promoted)['status'] === 403
    && str_contains(send('/admin/users', $admin)['body'], 'Đã cập nhật quyền và trạng thái tài khoản.'),
    'Persist role and lock changes, revoke current admin access and show flash');

for ($index = 1; $index <= 13; $index++) {
    query($db, "INSERT INTO PHIM (ten_phim, thoi_luong, trang_thai) VALUES (?, 90, 'PUBLISHED')", ['Catalog page ' . $index]);
    query($db, 'INSERT INTO PHIM_THE_LOAI (ma_phim, ma_the_loai) VALUES (?, ?)', [$db->lastInsertId(), $beta]);
}
$page1 = send('/movies?q=Catalog+page&category=' . $beta);
$page2 = send('/movies?q=Catalog+page&category=' . $beta . '&page=2');
passed('public', substr_count($page1['body'], 'class="movie-card"') === 12
    && substr_count($page2['body'], 'class="movie-card"') === 1
    && str_contains($page1['body'], 'category=' . $beta . '&amp;page=2'),
    'Paging 12 + 1 preserves both search and selected genre');

echo 'TOTAL CATALOG MYSQL: ' . array_sum($checks) . ' passed. ' . json_encode($checks, JSON_THROW_ON_ERROR) . "\n";
