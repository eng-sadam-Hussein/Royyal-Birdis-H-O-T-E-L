<?php
/**
 * Automatic tests. Run:  C:\xampp\php\php.exe backend\tests\run.php
 * They use their own database (name ends with "_test") and their own small web servers,
 * so the real hotel data is never touched. The result is written to backend/docs/TEST_REPORT.md.
 */
putenv('RBH_ENV=test');
require __DIR__ . '/../includes/bootstrap.php';
if (PHP_SAPI !== 'cli' || substr(config('db_name'), -5) !== '_test') {
    exit("Stopped: this is not a test database.\n");
}
$root = dirname(__DIR__);          // the backend folder
$project = dirname($root);
$started = microtime(true);
$results = [];
$servers = [];
$section = '';

function section(string $name): void
{
    $GLOBALS['section'] = $name;
    printf("\n%s (after %.0f s)\n", $name, microtime(true) - $GLOBALS['started']);
}

function check(string $name, bool $ok, string $detail = ''): void
{
    $GLOBALS['results'][] = [$GLOBALS['section'], $name, $ok, $detail];
    echo ($ok ? '  PASS  ' : '  FAIL  ') . $name . ($ok || $detail === '' ? '' : "  -> $detail") . "\n";
}

/** A browser with its own cookies. */
class Browser
{
    public array $cookies = [];
    public string $body = '';
    public int $code = 0;
    public string $url = '';
    public array $headers = [];

    public function __construct(public string $base = 'http://127.0.0.1:8091/')
    {
    }

    public function handle(string $path, ?array $post = null, array $headers = [])
    {
        $curl = curl_init($this->base . $path);
        $cookies = [];
        foreach ($this->cookies as $name => $value) {
            $cookies[] = $name . '=' . $value;
        }
        curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_TIMEOUT => 30,
            CURLOPT_COOKIE => implode('; ', $cookies), CURLOPT_HTTPHEADER => $headers]);
        if ($post !== null) {
            curl_setopt($curl, CURLOPT_POSTFIELDS, array_filter($post, fn ($v) => $v instanceof CURLFile) ? $post : http_build_query($post));
        }
        return $curl;
    }

    public function read($curl, string $answer): void
    {
        $size = curl_getinfo($curl, CURLINFO_HEADER_SIZE);
        $this->code = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $this->headers = explode("\r\n", substr($answer, 0, $size));
        $this->body = substr($answer, $size);
        foreach ($this->headers as $line) {
            if (preg_match('/^Set-Cookie: ([^=]+)=([^;]*)(.*)$/i', $line, $m)) {
                if ($m[2] === '' || $m[2] === 'deleted' || stripos($m[3], 'Max-Age=0') !== false) {
                    unset($this->cookies[$m[1]]);
                } else {
                    $this->cookies[$m[1]] = $m[2];
                }
            }
        }
    }

    public function open(string $path, ?array $post = null, bool $follow = true, array $headers = []): string
    {
        for ($i = 0; $i < 6; $i++) {
            $this->url = $path;
            $curl = $this->handle($path, $post, $headers);
            $this->read($curl, (string) curl_exec($curl));
            $next = preg_grep('/^Location: /i', $this->headers);
            if (!$follow || !$next) {
                break;
            }
            $path = ltrim(preg_replace('/^Location: /i', '', reset($next)), '/');
            $post = null;
        }
        return $this->body;
    }

    /** Fill in a form: the CSRF secret is read from the page first. */
    public function send(string $page, array $values, ?string $action = null, bool $follow = true): string
    {
        $this->open($page);
        return $this->open($action ?? $page, $values + ['csrf_token' => $this->token()], $follow);
    }

    public function token(): string
    {
        return preg_match('/data-csrf="([a-f0-9]+)"/', $this->body, $m) ? $m[1] : '';
    }

    public function sees(string $text): bool
    {
        return str_contains(html_entity_decode($this->body, ENT_QUOTES), $text);
    }

    public function login(string $username, string $password, array $more = [], string $page = 'login.php'): self
    {
        $this->send($page, ['username' => $username, 'password' => $password] + $more);
        return $this;
    }

    public function session_file(): string
    {
        return $GLOBALS['root'] . '/storage/test-sessions/sess_' . ($this->cookies['RBHSESSID'] ?? 'none');
    }

    /** Pretend that the last click was some seconds ago. */
    public function wait_seconds(int $seconds): void
    {
        $file = $this->session_file();
        file_put_contents($file, preg_replace_callback('/last_activity\|i:(\d+)/', fn ($m) => 'last_activity|i:' . ($m[1] - $seconds), file_get_contents($file)));
    }
}

function value(string $sql, array $params = [])
{
    return query($sql, $params)->fetchColumn();
}

function day(int $days): string
{
    return date('Y-m-d', strtotime("+$days days"));
}

function mails(): array
{
    $files = glob($GLOBALS['root'] . '/storage/test-mail/*.json');
    sort($files);
    return array_map(fn ($file) => json_decode(file_get_contents($file), true), array_values($files));
}

function start_server(int $port, string $mail = ''): void
{
    global $root, $servers;
    $command = [PHP_BINARY, '-d', 'session.save_path=' . $root . '/storage/test-sessions', '-d', 'upload_max_filesize=8M', '-S', "127.0.0.1:$port", $root . '/tests/router.php'];
    $environment = getenv();
    $environment['RBH_ENV'] = 'test';
    $environment['RBH_MAIL'] = $mail;
    $servers[] = proc_open($command, [['file', 'NUL', 'r'], ['file', 'NUL', 'w'], ['file', 'NUL', 'w']], $pipes, $root, $environment, ['bypass_shell' => true]);
    for ($i = 0; $i < 100; $i++) {
        $socket = @fsockopen('127.0.0.1', $port, $code, $text, 0.2);
        if ($socket) {
            fclose($socket);
            return;
        }
        usleep(50000);
    }
    exit("The test server on port $port did not start.\n");
}

/** Empty the folders of an earlier run. Only files made by these tests are inside. */
function clean_folders(): void
{
    global $root;
    foreach (['test-mail/*.json', 'test-sessions/sess_*'] as $pattern) {
        array_map('unlink', glob($root . '/storage/' . $pattern));
    }
    foreach (glob($root . '/storage/throttle-test/*.json') as $file) {
        unlink($file);
    }
}

// Preparation ------------------------------------------------------------------
foreach (['test-mail', 'test-sessions', 'throttle-test'] as $folder) {
    @mkdir("$root/storage/$folder", 0700, true);
}
clean_folders();
@unlink("$root/storage/php-errors-test.log");
@unlink("$root/config/mail.test.php");
db()->exec('SET FOREIGN_KEY_CHECKS = 0');
foreach (db()->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $table) {
    db()->exec("DROP TABLE `$table`");
}
db()->exec('SET FOREIGN_KEY_CHECKS = 1');
foreach (['schema.sql', 'seed.sql'] as $file) {
    foreach (preg_split('/;\s*\R/', file_get_contents("$project/database/$file")) as $sql) {
        if (trim(preg_replace('/^--.*$/m', '', $sql)) !== '') {
            db()->exec($sql);
        }
    }
}
$make_user = function (string $username, string $role = 'Customer', string $status = 'Active') {
    query('INSERT INTO users (first_name, last_name, sex, username, password_hash, phone, email, role, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
        ['Test', ucfirst($username), 'Male', $username, password_hash('Secret123', PASSWORD_DEFAULT), '+252 61 0000000', "$username@example.com", $role, $status]);
    return (int) db()->lastInsertId();
};
$admin_id = $make_user('boss', 'Admin');
$amina = $make_user('amina');
$bilan = $make_user('bilan');
$make_user('sleeper', 'Customer', 'Not Active');
$make_user('desk', 'Staff');
register_shutdown_function(function () use (&$servers) {
    foreach ($servers as $server) {
        proc_terminate($server);
    }
});
start_server(8091);
start_server(8092);
start_server(8093, 'broken');

// A real 2x2 PNG picture and a PHP file with a picture name
$png = "$root/storage/test-picture.png";
file_put_contents($png, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAIAAAACCAIAAAD91JpzAAAAFklEQVR4nGP8z8DAwMDAxMDAwMDAAAANHQEDasKb6QAAAABJRU5ErkJggg=='));
$fake = "$root/storage/test-fake.png";
file_put_contents($fake, '<?php echo "attack";');
$big = "$root/storage/test-big.png";
file_put_contents($big, file_get_contents($png) . str_repeat('x', 2 * 1024 * 1024 + 10));

section('Logins of README.md');
preg_match_all('/^\| (Admin|Staff|Customer) \| `(\w+)` \| `([^`]+)`/m', file_get_contents("$project/README.md"), $logins, PREG_SET_ORDER);
check('README has one login for each role', array_column($logins, 1) === ['Admin', 'Staff', 'Customer']);
foreach ($logins as [, $role, $username, $password]) {
    $visitor = (new Browser())->login($username, $password);
    $home = $role === 'Customer' ? 'customer/index.php' : 'admin/index.php';
    check("$role logs in with the username and password of the README", $visitor->url === $home && value('SELECT role FROM users WHERE username = ?', [$username]) === $role, $visitor->url);
}
query("DELETE FROM users WHERE username LIKE 'hotel%'"); // the other tests use their own accounts

// 1 ------------------------------------------------------------------------------
section('Database');
check('Connection with PDO', db() instanceof PDO);
check('Server is Oracle MySQL 8.4', str_starts_with(value('SELECT VERSION()'), '8.4') && !str_contains(value('SELECT VERSION()'), 'MariaDB'), value('SELECT VERSION()'));
check('Exactly five tables', (int) value('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE()') === 5);
try {
    query("INSERT INTO bookings (booking_reference, user_id, room_id, check_in, check_out, number_of_guests, total_nights, price_per_night, total_price) VALUES ('X', 999, 999, '2027-01-01', '2027-01-02', 1, 1, 1, 1)");
    check('Foreign keys stop a booking without customer and room', false);
} catch (PDOException $error) {
    check('Foreign keys stop a booking without customer and room', $error->getCode() === '23000');
}

// 2 ------------------------------------------------------------------------------
section('Public pages');
$guest = new Browser();
foreach (['index.php' => 'Welcome to Royyal Birdis Hotel', 'rooms.php' => 'Kingfisher Double', 'contact.php' => 'sadamkeyow2@gmail.com', 'login.php' => 'Remember me', 'register.php' => 'given automatically'] as $path => $text) {
    $guest->open($path);
    check("$path opens and shows database content", $guest->code === 200 && $guest->sees($text));
}
$guest->open('index.php');
foreach (['class="site-header"' => 'header', 'class="main-nav"' => 'horizontal navigation', 'class="sidebar"' => 'left sidebar', '<main id="content"' => 'content area', 'class="site-footer"' => 'footer', 'assets/css/style.css' => 'external stylesheet'] as $html => $name) {
    check("Home page has the $name", str_contains($guest->body, $html));
}
$guest->open('rooms.php?type=VIP+Suite');
check('Room type filter', $guest->sees('Royal Falcon Suite') && !$guest->sees('Sparrow Single'));
$guest->open("rooms.php?q=" . urlencode("' OR 1=1 -- "));
check('SQL injection in the search finds nothing', $guest->code === 200 && $guest->sees('No room matches your search'));
$guest->open('contact.php');
check('Security headers are sent', (bool) preg_grep('/^Content-Security-Policy/i', $guest->headers) && (bool) preg_grep('/^X-Frame-Options/i', $guest->headers));

// 3 ------------------------------------------------------------------------------
section('Registration');
$new = ['first_name' => 'Hodan', 'last_name' => 'Ali', 'sex' => 'Female', 'username' => 'hodan', 'password' => 'Secret123', 'confirm_password' => 'Secret123', 'phone' => '+252 61 1234567', 'email' => 'hodan@example.com'];
$visitor = new Browser();
$visitor->send('register.php', $new + ['role' => 'Admin', 'status' => 'Not Active', 'profile_picture' => new CURLFile($png, 'image/png', 'me.png')]);
$row = query("SELECT * FROM users WHERE username = 'hodan'")->fetch();
check('Valid registration is saved', $row && $visitor->sees('Your account is ready'));
check('Nobody can register as administrator', $row && $row['role'] === 'Customer' && $row['status'] === 'Active');
check('Password is saved only as a hash', $row && password_verify('Secret123', $row['password_hash']));
check('Profile picture is saved with a random name', $row && preg_match('#^uploads/profiles/[a-f0-9]{32}\.png$#', (string) $row['profile_picture']) && is_file("$root/{$row['profile_picture']}"));
$visitor->send('register.php', ['email' => 'other@example.com'] + $new);
check('Duplicate username is refused', $visitor->sees('This username is already taken.'));
$visitor->send('register.php', ['username' => 'hodan2'] + $new);
check('Duplicate email is refused', $visitor->sees('This email is already registered.'));
$visitor->send('register.php', ['first_name' => '1', 'last_name' => '', 'sex' => 'x', 'username' => 'a b', 'password' => 'short', 'confirm_password' => 'other', 'phone' => 'abc', 'email' => 'wrong']);
check('Every wrong field gets its own message', substr_count($visitor->body, 'class="field-error"') === 8, substr_count($visitor->body, 'class="field-error"') . ' messages');
$visitor->send('register.php', ['username' => 'hacker', 'email' => 'h@example.com', 'profile_picture' => new CURLFile($fake, 'image/png', 'x.png')] + $new);
check('A PHP file with a picture name is refused', $visitor->sees('Use a JPG, PNG or WebP picture.') && !value("SELECT 1 FROM users WHERE username = 'hacker'"));
$visitor->send('register.php', ['username' => 'hacker', 'email' => 'h@example.com', 'profile_picture' => new CURLFile($big, 'image/png', 'x.png')] + $new);
check('A picture above 2 MB is refused', $visitor->sees('The picture is too large'));
$before = value('SELECT COUNT(*) FROM users');
$visitor->open('register.php', ['username' => 'nocsrf', 'email' => 'n@example.com'] + $new);
check('A form without CSRF secret is refused', value('SELECT COUNT(*) FROM users') === $before);

// 4 ------------------------------------------------------------------------------
section('Login, sessions and cookies');
$browser = (new Browser())->login('amina', 'Secret123');
check('Correct login opens the customer dashboard', $browser->url === 'customer/index.php' && $browser->code === 200, $browser->url);
$browser = (new Browser())->login('boss', 'Secret123');
check('Administrator goes to the admin dashboard', $browser->url === 'admin/index.php' && $browser->sees('Total customers'));
$browser = (new Browser())->login('amina', 'Wrong1234');
check('Wrong password is refused', $browser->sees('The username or the password is not correct.'));
$browser = (new Browser())->login('nobody', 'Wrong1234');
check('Unknown user gets the same message', $browser->sees('The username or the password is not correct.'));
$browser = (new Browser())->login('sleeper', 'Secret123');
check('Inactive account cannot log in', $browser->sees('Your account is not active.'));
for ($i = 0; $i < 6; $i++) {
    $browser = (new Browser())->login('guessme', 'Wrong1234');
}
check('Login is blocked after five wrong attempts', $browser->sees('Too many wrong attempts'));

$browser = new Browser();
$browser->open('login.php');
$old_session = $browser->cookies['RBHSESSID'];
$browser->login('amina', 'Secret123');
check('Session ID changes after login', $browser->cookies['RBHSESSID'] !== $old_session);
$curl_headers = new Browser();
$curl_headers->open('login.php');
$cookie = implode(' ', preg_grep('/^Set-Cookie: RBHSESSID/i', $curl_headers->headers));
check('Session cookie is HttpOnly and SameSite', stripos($cookie, 'HttpOnly') !== false && stripos($cookie, 'SameSite=Lax') !== false);

$remember = (new Browser())->login('amina', 'Secret123', ['remember' => '1']);
$token = $remember->cookies['rbh_remember'] ?? '';
check('Remember Me cookie is created, the database has only its hash', $token !== '' && value('SELECT remember_token_hash FROM users WHERE id = ?', [$amina]) === hash('sha256', $token));
unset($remember->cookies['RBHSESSID']); // the browser was closed
$remember->open('customer/index.php');
check('Remember Me logs a returning visitor in', $remember->code === 200 && $remember->url === 'customer/index.php');
check('Remember Me value is changed after each use', ($remember->cookies['rbh_remember'] ?? '') !== $token);
$remember->wait_seconds(301);
$remember->open('customer/index.php');
check('Session ends after 5 minutes, also with Remember Me', str_starts_with($remember->url, 'login.php') && $remember->sees('Your session has expired. Please log in again.'));
check('The expired login removes cookie and token', !isset($remember->cookies['rbh_remember']) && value('SELECT remember_token_hash FROM users WHERE id = ?', [$amina]) === null);
$remember->open('customer/index.php');
check('After that the visitor must log in again', str_starts_with($remember->url, 'login.php'));
$remember->login('amina', 'Secret123', ['remember' => '1']);
check('Logging in again works', $remember->url === 'customer/index.php');
unlink($remember->session_file()); // the server threw the old session away
$remember->open('customer/index.php');
check('Remember Me does not open a session the server already removed', str_starts_with($remember->url, 'login.php'));
$active = (new Browser())->login('amina', 'Secret123');
$active->wait_seconds(290);
$active->open('customer/index.php');
check('Activity before 5 minutes keeps the session', $active->url === 'customer/index.php');
$active->wait_seconds(200);
$active->open('api/auth.php', ['csrf_token' => $active->token(), 'action' => 'ping']);
check('"Stay logged in" keeps the session', (json_decode($active->body, true)['ok'] ?? false) === true);
$active->open('customer/index.php');
$active->wait_seconds(301);
$active->open('api/users.php');
check('The api also reports an expired session', $active->code === 401 && (json_decode($active->body, true)['expired'] ?? false));

$leaving = (new Browser())->login('amina', 'Secret123', ['remember' => '1']);
$file = $leaving->session_file();
$copy = $leaving->cookies;
$leaving->send('customer/index.php', [], 'logout.php');
check('Logout destroys session, cookies and token', !is_file($file) && !isset($leaving->cookies['rbh_remember']) && value('SELECT remember_token_hash FROM users WHERE id = ?', [$amina]) === null && $leaving->sees('You are logged out.'));
$leaving->cookies = $copy;
$leaving->open('customer/index.php');
check('Copied old cookies do not work after logout', str_starts_with($leaving->url, 'login.php'));

// 5 ------------------------------------------------------------------------------
section('Access control');
$guest = new Browser();
foreach (['admin/index.php', 'admin/rooms.php', 'admin/bookings.php', 'admin/users.php', 'admin/website.php', 'customer/index.php'] as $path) {
    $guest->open($path);
    check("$path needs a login", str_starts_with($guest->url, str_starts_with($path, 'admin/') ? 'admin/login.php' : 'login.php'));
}
$customer = (new Browser())->login('amina', 'Secret123');
foreach (['index', 'rooms', 'bookings', 'users', 'website'] as $name) {
    $customer->open("admin/$name.php", null, false);
    check("Customer cannot open admin/$name.php", $customer->code === 302 || $customer->code === 403, "code $customer->code");
}
$customer->open('customer/index.php');
$rooms_before = value('SELECT COUNT(*) FROM rooms');
$customer->open('admin/rooms.php', ['csrf_token' => $customer->token(), 'action' => 'delete', 'id' => 1]);
check('Customer cannot send admin forms', value('SELECT COUNT(*) FROM rooms') === $rooms_before);
$customer->open('api/messages.php');
check('Customer cannot use the admin api', $customer->code === 403);
$customer->open('api/users.php');
check('The api never sends hashes or tokens', $customer->code === 200 && !preg_match('/hash|token/', $customer->body));
query("UPDATE users SET status = 'Not Active' WHERE id = ?", [$amina]);
$customer->open('customer/index.php');
check('A deactivated account loses its open session', str_starts_with($customer->url, 'login.php') && $customer->sees('not active'));
query("UPDATE users SET status = 'Active' WHERE id = ?", [$amina]);

// Two kinds of team accounts: Admin has everything, Staff has a part
$team = (new Browser())->login('boss', 'Secret123', [], 'admin/login.php');
check('Administrator logs in on the team page', $team->url === 'admin/index.php' && $team->sees('Website Management') && $team->sees('Total customers'));
$team = (new Browser())->login('amina', 'Secret123', [], 'admin/login.php');
check('A customer is refused on the team page', $team->url === 'admin/login.php' && $team->sees('This page is for the hotel team'));
$staff = (new Browser())->login('desk', 'Secret123', [], 'admin/login.php');
check('Staff opens the dashboard with a shorter menu', $staff->url === 'admin/index.php' && $staff->sees('Bookings') && !$staff->sees('Website Management') && !str_contains($staff->body, 'admin/users.php'));
foreach (['bookings', 'rooms'] as $name) {
    $staff->open("admin/$name.php");
    check("Staff opens admin/$name.php", $staff->code === 200 && $staff->url === "admin/$name.php");
}
check('Staff sees no buttons to change rooms', !$staff->sees('Add room') && !str_contains($staff->body, 'admin/rooms.php?edit='));
foreach (['users.php', 'website.php', 'rooms.php?new=1', 'rooms.php?edit=1'] as $name) {
    $staff->open("admin/$name", null, false);
    check("Staff cannot open admin/$name", $staff->code === 302 || $staff->code === 403, "code $staff->code");
}
$staff->open('admin/index.php');
$staff->open('admin/rooms.php', ['csrf_token' => $staff->token(), 'action' => 'delete', 'id' => 1]);
check('Staff cannot delete a room', value('SELECT COUNT(*) FROM rooms') === $rooms_before);
$staff->open('admin/index.php');
$staff->open('admin/users.php', ['csrf_token' => $staff->token(), 'action' => 'delete', 'id' => $bilan]);
check('Staff cannot send the users form', (bool) value('SELECT 1 FROM users WHERE id = ?', [$bilan]));
$staff->open('api/messages.php');
check('Staff cannot use the admin api', $staff->code === 403);
$staff->open('admin/index.php');
$staff->send('admin/index.php', [], 'logout.php');
check('The team returns to its own login page after logout', str_starts_with($staff->url, 'admin/login.php') && $staff->sees('You are logged out.'));

// 6 ------------------------------------------------------------------------------
section('Rooms management');
$admin = (new Browser())->login('boss', 'Secret123');
$room = ['action' => 'save', 'id' => 0, 'room_number' => '501', 'room_name' => 'Test Room', 'room_type' => 'Double Room', 'price_per_night' => '45.50', 'guest_capacity' => '2', 'description' => 'A room made by the automatic test.', 'facilities' => 'Free Wi-Fi, TV', 'status' => 'Active'];
$admin->send('admin/rooms.php?new=1', $room + ['image' => new CURLFile($png, 'image/png', 'room.png')], 'admin/rooms.php');
$saved = query("SELECT * FROM rooms WHERE room_number = '501'")->fetch();
check('Add a room with a picture', $saved && $saved['price_per_night'] === '45.50' && is_file("$root/{$saved['image']}"));
$admin->open('admin/rooms.php?edit=' . $saved['id']);
check('View a room', $admin->sees('A room made by the automatic test.'));
$admin->send('admin/rooms.php', ['id' => $saved['id'], 'price_per_night' => '50'] + $room);
check('Edit a room', value('SELECT price_per_night FROM rooms WHERE id = ?', [$saved['id']]) === '50.00');
// A small MP4: only the boxes that hold the type and the length
$clip = function (int $seconds): CURLFile {
    $path = tempnam(sys_get_temp_dir(), 'rbh');
    $mvhd = pack('Na4NNNNN', 108, 'mvhd', 0, 0, 0, 1000, $seconds * 1000) . str_repeat("\0", 80);
    file_put_contents($path, pack('Na4a4Na4a4', 24, 'ftyp', 'isom', 512, 'isom', 'mp42') . pack('Na4', 116, 'moov') . $mvhd . pack('Na4', 16, 'mdat') . str_repeat("\0", 8));
    register_shutdown_function(fn () => @unlink($path));
    return new CURLFile($path, 'video/mp4', 'room.mp4');
};
$media = fn () => query('SELECT image, image_2, image_3, image_4, video FROM rooms WHERE id = ?', [$saved['id']])->fetch();
$picture = new CURLFile($png, 'image/png', 'room.png');
$admin->send('admin/rooms.php?edit=' . $saved['id'], ['id' => $saved['id'], 'image_2' => $picture, 'image_3' => $picture, 'image_4' => $picture, 'video' => $clip(15)] + $room, 'admin/rooms.php');
$files = $media();
check('Add picture 2, 3, 4 and a video of 15 seconds', count(array_filter($files, fn ($path) => $path && is_file("$root/$path"))) === 5 && str_ends_with((string) $files['video'], '.mp4') && $files['image'] === $saved['image']);
$admin->send('admin/rooms.php?edit=' . $saved['id'], ['id' => $saved['id'], 'video' => $clip(16)] + $room, 'admin/rooms.php');
check('A video of 16 seconds is refused', $admin->sees('Use at most 15 seconds') && $media() === $files);
$admin->send('admin/rooms.php?edit=' . $saved['id'], ['id' => $saved['id'], 'video' => new CURLFile($fake, 'video/mp4', 'room.mp4')] + $room, 'admin/rooms.php');
check('A PHP file with a video name is refused', $admin->sees('Use an MP4 video') && $media() === $files);
$guest->open('api/rooms.php');
$public = array_column(json_decode($guest->body, true)['rooms'], null, 'number');
check('The room details have 4 photos and 1 video, for the new room and for every room of the hotel', count($public['501']['photos']) === 4 && $public['501']['video'] && min(array_map(fn ($one) => count($one['photos']), $public)) === 4 && !array_filter($public, fn ($one) => !$one['video']));
$guest->open('rooms.php?room=' . $saved['id']);
check('The details show the gallery without JavaScript', substr_count($guest->body, ', photo ') === 4 && $guest->sees('<video'));
check('The six videos of the hotel are 15 seconds long', array_unique(array_map(fn ($path) => round(video_seconds($path), 1), glob("$project/frontend/assets/videos/*.mp4"))) === [15.0]);
$admin->send('admin/rooms.php?edit=' . $saved['id'], ['id' => $saved['id'], 'remove_image_4' => '1'] + $room, 'admin/rooms.php');
clearstatcache();
check('Remove one picture: the file is deleted, the others stay', $media()['image_4'] === null && !is_file("$root/{$files['image_4']}") && is_file("$root/{$files['video']}"));
$admin->send('admin/rooms.php', $room);
check('A second room with the same number is refused', $admin->sees('This room number already exists.'));
$admin->send('admin/rooms.php', ['id' => $saved['id'], 'price_per_night' => '-5', 'guest_capacity' => '0'] + $room);
check('Wrong price and capacity are refused', $admin->sees('Enter a price above 0') && $admin->sees('Enter 1 to 10 guests.'));
$admin->send('admin/rooms.php', ['id' => $saved['id'], 'status' => 'Maintenance'] + $room);
$guest->open('rooms.php');
check('A room under maintenance is not public', !$guest->sees('Test Room'));
$admin->send('admin/rooms.php', ['action' => 'delete', 'id' => $saved['id']]);
clearstatcache();
check('Delete a room, its pictures and its video', !value('SELECT 1 FROM rooms WHERE id = ?', [$saved['id']]) && !array_filter($files, fn ($path) => is_file("$root/$path")));

// 7 ------------------------------------------------------------------------------
section('Bookings');
$customer = (new Browser())->login('amina', 'Secret123');
$book = function (Browser $who, array $values) {
    $who->open('rooms.php');
    $who->open('api/bookings.php', $values + ['csrf_token' => $who->token()]);
    return json_decode($who->body, true) ?: [];
};
$stay = ['room_id' => 3, 'check_in' => day(10), 'check_out' => day(13), 'number_of_guests' => 2];
$answer = $book($customer, $stay + ['price_per_night' => '1', 'total_price' => '1']);
$booking = query('SELECT * FROM bookings ORDER BY id DESC LIMIT 1')->fetch();
check('Create a booking', $customer->code === 201 && $booking['status'] === 'Pending' && $booking['payment_method'] === 'Pay at Hotel');
check('3 nights x $40 = $120, a price from the browser is ignored', $booking['total_nights'] == 3 && $booking['total_price'] === '120.00');
$mail = mails()[0] ?? [];
check('The hotel gets an email with Reply-To of the customer', ($mail['to'] ?? '') === 'sadamkeyow2@gmail.com' && $mail['reply_to'] === 'amina@example.com' && str_contains($mail['html'], $booking['booking_reference']) && $booking['email_notification_status'] === 'Sent');
$mail = mails()[1] ?? [];
check('The customer gets "we received your booking"', ($mail['to'] ?? '') === 'amina@example.com' && str_contains($mail['subject'], 'received'));
$book($customer, $stay);
check('Sending the same booking twice saves it once', $customer->code === 422 && (int) value('SELECT COUNT(*) FROM bookings') === 1);
$other = (new Browser())->login('bilan', 'Secret123');
$book($other, ['check_in' => day(12), 'check_out' => day(15)] + $stay);
check('Overlapping dates are refused', $other->code === 422 && $other->sees('already booked'));
$cases = [
    'Check-in in the past' => ['check_in' => day(-1)],
    'Check-out before check-in' => ['check_in' => day(20), 'check_out' => day(18)],
    'Same day for check-in and check-out' => ['check_in' => day(20), 'check_out' => day(20)],
    'A date that does not exist' => ['check_in' => '2027-02-30'],
    'More guests than the room allows' => ['check_in' => day(20), 'check_out' => day(21), 'number_of_guests' => 3],
    'A room that does not exist' => ['room_id' => 999, 'check_in' => day(20), 'check_out' => day(21)],
];
foreach ($cases as $name => $change) {
    $book($other, $change + $stay);
    check("$name is refused", $other->code === 422, "code $other->code");
}
$book($other, ['check_in' => day(13), 'check_out' => day(14)] + $stay);
check('Arrival on the day another guest leaves is possible', $other->code === 201);
$guest->open('rooms.php');
$guest->open('api/bookings.php', $stay + ['csrf_token' => $guest->token()]);
check('Visitors without login cannot book', $guest->code === 401);
$guest->open('rooms.php?check_in=' . day(10) . '&check_out=' . day(11));
check('The rooms page shows which room is booked', substr_count($guest->body, 'class="is-booked"') === 1);
$customer->send('rooms.php?room=4', ['room_id' => 4, 'check_in' => day(10), 'check_out' => day(11), 'number_of_guests' => 1], 'rooms.php');
check('The PHP booking form works without JavaScript', $customer->url === 'customer/index.php' && $customer->sees('Bluebird Double'));

// Two people, two web servers, the same room in the same moment. Five rounds.
$people = [$customer, $other];
$people[1]->base = 'http://127.0.0.1:8092/';
$double = 0;
$single = 0;
for ($round = 0; $round < 5; $round++) {
    $multi = curl_multi_init();
    $handles = [];
    foreach ($people as $i => $person) {
        $person->open('rooms.php');
        $handles[$i] = $person->handle('api/bookings.php', ['room_id' => 6, 'check_in' => day(40 + $round), 'check_out' => day(41 + $round), 'number_of_guests' => 1, 'csrf_token' => $person->token()]);
        curl_multi_add_handle($multi, $handles[$i]);
    }
    do {
        curl_multi_exec($multi, $running);
        curl_multi_select($multi, 0.1);
    } while ($running);
    $count = (int) value('SELECT COUNT(*) FROM bookings WHERE room_id = 6 AND check_in = ?', [day(40 + $round)]);
    $double += $count > 1 ? 1 : 0;
    $single += $count === 1 ? 1 : 0;
}
check('Two bookings in the same moment: only one is saved (5 rounds)', $double === 0 && $single === 5, "one: $single, double: $double");
$people[1]->base = 'http://127.0.0.1:8091/';

$customer->send('customer/index.php', ['action' => 'dates', 'id' => $booking['id'], 'check_in' => day(8), 'check_out' => day(13), 'number_of_guests' => 2]);
$row = query('SELECT * FROM bookings WHERE id = ?', [$booking['id']])->fetch();
check('A customer changes the dates of a pending booking, the price is counted again', $row['check_out'] === day(13) && $row['total_price'] === '200.00' && $row['status'] === 'Pending');
$customer->send('customer/index.php', ['action' => 'dates', 'id' => $booking['id'], 'check_in' => day(-2), 'check_out' => day(3), 'number_of_guests' => 2]);
check('A day in the past is refused', value('SELECT check_in FROM bookings WHERE id = ?', [$booking['id']]) === day(8));
$other->send('customer/index.php', ['action' => 'dates', 'id' => $booking['id'], 'check_in' => day(20), 'check_out' => day(21), 'number_of_guests' => 1]);
check('A customer cannot change the dates of another customer', value('SELECT check_in FROM bookings WHERE id = ?', [$booking['id']]) === day(8));
$customer->send('customer/index.php', ['action' => 'dates', 'id' => $booking['id'], 'check_in' => $booking['check_in'], 'check_out' => $booking['check_out'], 'number_of_guests' => $booking['number_of_guests']]);
$admin->open('admin/index.php');
check('The dashboard shows the pending booking with Approve', $admin->sees('Waiting for your approval') && $admin->sees($booking['booking_reference']) && $admin->sees('>Approve<'));
$other->send('customer/index.php', ['action' => 'cancel', 'id' => $booking['id']]);
check('A customer cannot cancel the booking of another customer', value('SELECT status FROM bookings WHERE id = ?', [$booking['id']]) === 'Pending');
$other->open('customer/index.php');
check('A customer does not see the bookings of others', !$other->sees($booking['booking_reference']));
$admin->send('admin/bookings.php?view=' . $booking['id'], ['action' => 'confirm', 'id' => $booking['id']], 'admin/bookings.php');
$all_mails = mails();
$mail = end($all_mails);
check('Administrator confirms, the customer gets an email', value('SELECT status FROM bookings WHERE id = ?', [$booking['id']]) === 'Confirmed' && $mail['to'] === 'amina@example.com' && str_contains($mail['subject'], 'confirmed'));
$customer->send('customer/index.php', ['action' => 'cancel', 'id' => $booking['id']]);
check('A confirmed booking cannot be cancelled by the customer', value('SELECT status FROM bookings WHERE id = ?', [$booking['id']]) === 'Confirmed');
$old_total = value('SELECT total_price FROM bookings WHERE id = ?', [$booking['id']]);
$longer = date('Y-m-d', strtotime($booking['check_out'] . ' +2 days'));
$request = fn () => value('SELECT requested_check_out FROM bookings WHERE id = ?', [$booking['id']]);
$customer->send('customer/index.php', ['action' => 'dates', 'id' => $booking['id'], 'check_in' => day(9), 'check_out' => day(20), 'number_of_guests' => 1]);
check('Confirmed dates cannot be changed without the hotel', value('SELECT check_out FROM bookings WHERE id = ?', [$booking['id']]) === $booking['check_out']);
$other->send('customer/index.php', ['action' => 'longer', 'id' => $booking['id'], 'check_out' => $longer]);
check('A customer cannot extend the stay of another customer', $request() === null);
$customer->send('customer/index.php', ['action' => 'longer', 'id' => $booking['id'], 'check_out' => $booking['check_out']]);
check('More nights must be after the present check-out', $request() === null);
$customer->send('customer/index.php', ['action' => 'longer', 'id' => $booking['id'], 'check_out' => $longer]);
check('More nights are refused when another guest has the room', $request() === null && $customer->sees('Another guest has this room'));
query('UPDATE bookings SET check_in = ?, check_out = ? WHERE user_id = ? AND room_id = 3', [day(25), day(26), $bilan]);
$customer->send('customer/index.php', ['action' => 'longer', 'id' => $booking['id'], 'check_out' => $longer]);
$all_mails = mails();
$mail = end($all_mails);
check('A customer asks for more nights, the booking stays the same and the hotel gets an email', $request() === $longer && value('SELECT total_price FROM bookings WHERE id = ?', [$booking['id']]) === $old_total && $mail['to'] === 'sadamkeyow2@gmail.com' && str_contains($mail['subject'], 'More nights'));
$customer->send('admin/bookings.php', ['action' => 'approve_nights', 'id' => $booking['id']], 'customer/index.php');
$customer->open('admin/bookings.php', ['action' => 'approve_nights', 'id' => $booking['id'], 'csrf_token' => $customer->token()]);
check('A customer cannot approve the own request', $request() === $longer);
$admin->send('admin/bookings.php', ['action' => 'decline_nights', 'id' => $booking['id'], 'back' => 'dashboard']);
check('The hotel declines: the confirmed stay does not change', $request() === null && value('SELECT check_out FROM bookings WHERE id = ?', [$booking['id']]) === $booking['check_out'] && $admin->sees('Waiting for your approval'));
$customer->send('customer/index.php', ['action' => 'longer', 'id' => $booking['id'], 'check_out' => $longer]);
$admin->send('admin/bookings.php', ['action' => 'approve_nights', 'id' => $booking['id'], 'back' => 'dashboard']);
$row = query('SELECT * FROM bookings WHERE id = ?', [$booking['id']])->fetch();
$all_mails = mails();
$mail = end($all_mails);
check('The hotel approves: new check-out, nights and total, and the customer gets an email', $row['check_out'] === $longer && $row['requested_check_out'] === null && $row['status'] === 'Confirmed' && (float) $row['total_price'] === $old_total + 2 * $row['price_per_night'] && $mail['to'] === 'amina@example.com' && str_contains($mail['subject'], 'approved'));
$admin->send('admin/bookings.php', ['action' => 'complete', 'id' => $booking['id']]);
check('A stay in the future cannot be completed', value('SELECT status FROM bookings WHERE id = ?', [$booking['id']]) === 'Confirmed');
$admin->send('admin/bookings.php', ['action' => 'save', 'id' => $booking['id'], 'user_id' => $amina, 'room_id' => 3, 'check_in' => day(9), 'check_out' => day(13), 'number_of_guests' => 1]);
check('Edit a booking: nights and price are counted again', value('SELECT total_price FROM bookings WHERE id = ?', [$booking['id']]) === '160.00');
$admin->send('admin/bookings.php', ['action' => 'save', 'id' => 0, 'user_id' => $bilan, 'room_id' => 5, 'check_in' => day(0), 'check_out' => day(2), 'number_of_guests' => 3]);
$walk_in = query('SELECT * FROM bookings WHERE room_id = 5')->fetch();
check('Administrator books for a customer', $walk_in && $walk_in['total_price'] === '120.00');
$admin->open('admin/bookings.php?status=Pending&q=Heron');
check('Search and status filter of bookings', $admin->sees($walk_in['booking_reference']) && !$admin->sees($booking['booking_reference']));
$admin->open('admin/bookings.php?from=' . day(8) . '&to=' . day(9));
check('Date filter of bookings', $admin->sees($booking['booking_reference']) && !$admin->sees($walk_in['booking_reference']));
$admin->send('admin/bookings.php', ['action' => 'confirm', 'id' => $walk_in['id']]);
$admin->send('admin/bookings.php', ['action' => 'complete', 'id' => $walk_in['id']]);
check('Mark a booking completed', value('SELECT status FROM bookings WHERE id = ?', [$walk_in['id']]) === 'Completed');
$admin->send('admin/bookings.php', ['action' => 'delete', 'id' => $booking['id']]);
check('A confirmed booking cannot be deleted', (bool) value('SELECT 1 FROM bookings WHERE id = ?', [$booking['id']]));
$admin->send('admin/bookings.php', ['action' => 'cancel', 'id' => $booking['id']]);
check('Cancel a booking', value('SELECT status FROM bookings WHERE id = ?', [$booking['id']]) === 'Cancelled');
$all_mails = mails();
$mail = end($all_mails);
check('The customer gets an email when the hotel cancels', $mail['to'] === 'amina@example.com' && str_contains($mail['subject'], 'cancelled'));
check('A cancelled booking makes the room free again', room_is_free(3, day(9), day(12)));
$staff->login('desk', 'Secret123', [], 'admin/login.php');
$staff->send('admin/bookings.php', ['action' => 'delete', 'id' => $booking['id']]);
check('Staff cannot delete a booking', (bool) value('SELECT 1 FROM bookings WHERE id = ?', [$booking['id']]));
$staff->send('admin/bookings.php', ['action' => 'save', 'id' => 0, 'user_id' => $bilan, 'room_id' => 2, 'check_in' => day(70), 'check_out' => day(72), 'number_of_guests' => 1]);
$by_staff = (int) value('SELECT id FROM bookings WHERE room_id = 2 AND check_in = ?', [day(70)]);
$staff->send('admin/bookings.php', ['action' => 'confirm', 'id' => $by_staff]);
check('Staff creates and confirms a booking', value('SELECT status FROM bookings WHERE id = ?', [$by_staff]) === 'Confirmed');
$admin->send('admin/bookings.php', ['action' => 'delete', 'id' => $booking['id']]);
check('Delete a cancelled booking', !value('SELECT 1 FROM bookings WHERE id = ?', [$booking['id']]));
$mine = (int) value("SELECT id FROM bookings WHERE user_id = ? AND status = 'Pending' LIMIT 1", [$amina]);
$customer->send('customer/index.php', ['action' => 'cancel', 'id' => $mine]);
check('A customer cancels an own pending booking', value('SELECT status FROM bookings WHERE id = ?', [$mine]) === 'Cancelled');
$all_mails = mails();
$mail = end($all_mails);
check('The hotel gets an email when a customer cancels', $mail['to'] === 'sadamkeyow2@gmail.com' && $mail['reply_to'] === 'amina@example.com' && str_contains($mail['subject'], 'cancelled'));
// A room of its own, so that the other rooms and bookings stay as they are
$admin->send('admin/rooms.php', ['id' => 0, 'room_number' => '502', 'room_name' => 'Delete Room'] + $room);
$old_room = (int) value("SELECT id FROM rooms WHERE room_number = '502'");
$admin->send('admin/bookings.php', ['action' => 'save', 'id' => 0, 'user_id' => $bilan, 'room_id' => $old_room, 'check_in' => day(0), 'check_out' => day(2), 'number_of_guests' => 1]);
$in_room = (int) value('SELECT id FROM bookings WHERE room_id = ?', [$old_room]);
$admin->open('admin/rooms.php?q=502');
check('The list of rooms shows that a room is booked today', $admin->sees('badge-booked'));
foreach (['confirm' => 'pending', 'cancel' => 'confirmed'] as $next_step => $name) {
    $admin->send('admin/rooms.php', ['action' => 'delete', 'id' => $old_room]);
    check("A room with a $name booking cannot be deleted", $in_room && value('SELECT COUNT(*) FROM bookings WHERE room_id = ?', [$old_room]) == 1 && value('SELECT 1 FROM rooms WHERE id = ?', [$old_room]));
    $admin->send('admin/bookings.php', ['action' => $next_step, 'id' => $in_room]);
}
$others = (int) value('SELECT COUNT(*) FROM bookings WHERE room_id <> ?', [$old_room]);
$admin->send('admin/rooms.php', ['action' => 'delete', 'id' => $old_room]);
check('A room with only old bookings is deleted together with them', !value('SELECT 1 FROM rooms WHERE id = ?', [$old_room]) && !value('SELECT 1 FROM bookings WHERE id = ?', [$in_room]));
check('The bookings of the other rooms stay', (int) value('SELECT COUNT(*) FROM bookings') === $others);
$past = function (string $status) use ($bilan): int {
    query("INSERT INTO bookings (booking_reference, user_id, room_id, check_in, check_out, number_of_guests, total_nights, price_per_night, total_price, status)
           VALUES (?, ?, 6, ?, ?, 1, 2, 100, 200, ?)", ['PAST-' . $status, $bilan, day(-5), day(-3), $status]);
    return (int) db()->lastInsertId();
};
$finished = $past('Confirmed');
$too_late = $past('Pending');
$admin->open('admin/index.php');
check('A confirmed stay is completed by itself after check-out', value('SELECT status FROM bookings WHERE id = ?', [$finished]) === 'Completed');
$admin->send('admin/bookings.php', ['action' => 'confirm', 'id' => $too_late]);
check('A booking with past dates cannot be approved', value('SELECT status FROM bookings WHERE id = ?', [$too_late]) === 'Pending');
query('DELETE FROM bookings WHERE id IN (?, ?)', [$finished, $too_late]);
$admin->open('admin/index.php');
check('Dashboard numbers come from the database', str_contains($admin->body, '<strong>' . value('SELECT COUNT(*) FROM bookings') . '</strong>Total bookings'));

// 8 ------------------------------------------------------------------------------
section('Email failure');
$broken = new Browser('http://127.0.0.1:8093/');
$broken->login('bilan', 'Secret123');
$answer = $book($broken, ['room_id' => 1, 'check_in' => day(60), 'check_out' => day(61), 'number_of_guests' => 1]);
$failed = query('SELECT * FROM bookings WHERE room_id = 1')->fetch();
check('The booking stays when the mail server fails', $broken->code === 201 && $failed && $failed['email_notification_status'] === 'Failed');
$admin->send('admin/bookings.php', ['action' => 'email', 'id' => $failed['id']]);
check('Administrator can send the email again', value('SELECT email_notification_status FROM bookings WHERE id = ?', [$failed['id']]) === 'Sent');
check('The error log has no password', !str_contains((string) @file_get_contents("$root/storage/php-errors-test.log"), 'not-a-real-password'));
$mail_file = "$root/config/mail.test.php";
$admin->send('admin/website.php?tab=email', ['action' => 'save_email', 'app_password' => 'too short']);
check('A wrong App Password is refused', !is_file($mail_file) && $admin->sees('An App Password has 16 letters'));
$admin->send('admin/website.php?tab=email', ['action' => 'save_email', 'app_password' => 'abcd efgh ijkl mnop']);
$all_mails = mails();
check('The App Password is saved and a test email follows', is_file($mail_file) && (require $mail_file) === 'abcdefghijklmnop' && str_contains(end($all_mails)['subject'], 'Test email'));
check('The page never shows the saved App Password', !str_contains($admin->body, 'abcdefghijklmnop'));
$admin->send('admin/website.php?tab=email', ['action' => 'remove_email']);
clearstatcache();
check('The App Password can be removed', !is_file($mail_file));
$broken_admin = new Browser('http://127.0.0.1:8093/');
$broken_admin->login('boss', 'Secret123', [], 'admin/login.php');
$broken_admin->send('admin/website.php?tab=email', ['action' => 'save_email', 'app_password' => 'abcd efgh ijkl mnop']);
clearstatcache();
check('An App Password that does not work is not kept', !is_file($mail_file) && $broken_admin->sees('Gmail could not be reached'));
$staff->open('admin/website.php?tab=email');
check('Staff cannot open the email settings', !$staff->sees('App Password'));

section('Connected pages');
$admin->open('admin/users.php?view=' . $amina);
check('Customer page shows the bookings of the customer', $admin->sees('Royal Falcon Suite') || $admin->sees('RBH-'));
$admin->open('admin/rooms.php?view=1');
check('Room page shows the bookings of the room', $admin->sees($failed['booking_reference']));
$staff->open('admin/rooms.php?view=1');
check('Staff can open the room page, without Edit', $staff->sees($failed['booking_reference']) && !str_contains($staff->body, 'rooms.php?edit='));
$staff->open('admin/users.php?view=' . $amina);
check('Staff cannot open the customer page', !$staff->sees('Registered'));
$admin->open("admin/bookings.php?new=1&user=$amina&room=3&check_in=" . day(90) . '&check_out=' . day(91));
check('"Create booking" fills in customer, room and dates', str_contains($admin->body, 'value="' . $amina . '" selected') && str_contains($admin->body, 'value="3" selected') && str_contains($admin->body, 'value="' . day(90) . '"'));
$customer->send('customer/index.php', ['action' => 'message', 'subject' => 'Late arrival', 'message' => 'We arrive after midnight.']);
$letter = query("SELECT * FROM messages WHERE subject = 'Late arrival'")->fetch();
$all_mails = mails();
check('A message of a customer is connected to the account and emailed to the hotel', $letter && (int) $letter['user_id'] === $amina && end($all_mails)['to'] === 'sadamkeyow2@gmail.com' && end($all_mails)['reply_to'] === 'amina@example.com');
$admin->open('admin/index.php');
check('The menu shows how many messages are new', str_contains($admin->body, 'title="new messages"'));
check('The dashboard shows the text of the message with a reply box', $admin->sees('We arrive after midnight.') && $admin->sees('Your reply'));
$admin->send('admin/index.php', ['action' => 'reply_message', 'id' => $letter['id'], 'back' => 'dashboard', 'admin_reply' => 'Reception is open all night.'], 'admin/website.php?tab=messages');
$customer->open('customer/index.php');
check('The customer reads the answer in the dashboard', $customer->sees('Reception is open all night.'));
$admin->send('admin/users.php?view=' . $amina, ['action' => 'write', 'id' => $amina, 'subject' => 'Your room is ready', 'text' => 'Welcome. <b>See you</b> soon.']);
$all_mails = mails();
$mail = end($all_mails);
check('Administrator writes an email to a customer, the answer goes to the hotel', $mail['to'] === 'amina@example.com' && $mail['reply_to'] === 'sadamkeyow2@gmail.com' && $mail['subject'] === 'Your room is ready' && !str_contains($mail['html'], '<b>See'));
$other->open('customer/index.php');
check('Other customers do not see it', !$other->sees('Reception is open all night.'));

// 9 ------------------------------------------------------------------------------
section('Password reset');
$forgot = new Browser();
$count = count(mails());
$forgot->send('login.php?forgot=1', ['email' => 'nobody@example.com']);
$same = $forgot->sees('If this email has an account');
check('An unknown email gets no letter and no hint', $same && count(mails()) === $count);
$forgot->send('login.php?forgot=1', ['email' => 'bilan@example.com']);
$all_mails = mails();
preg_match('/reset=([a-f0-9]{64})/', end($all_mails)['html'], $match);
$token = $match[1] ?? '';
check('The link is sent, the database has only its hash', $token !== '' && value('SELECT password_reset_token_hash FROM users WHERE id = ?', [$bilan]) === hash('sha256', $token));
$forgot->send("login.php?reset=$token", ['reset' => $token, 'password' => 'NewSecret456', 'confirm_password' => 'NewSecret456'], 'login.php');
check('The new password works', (new Browser())->login('bilan', 'NewSecret456')->url === 'customer/index.php');
check('The old password does not work', (new Browser())->login('bilan', 'Secret123')->sees('not correct'));
$forgot->open("login.php?reset=$token");
check('The link works only once', $forgot->sees('already used or is too old'));
query('UPDATE users SET password_reset_token_hash = ?, password_reset_expires_at = ? WHERE id = ?', [hash('sha256', 'old'), date('Y-m-d H:i:s', time() - 60), $bilan]);
$forgot->open('login.php?reset=old');
check('An old link is refused', $forgot->sees('already used or is too old'));
$other->open('customer/index.php');
check('A new password ends the other open sessions', str_starts_with($other->url, 'login.php'));

// 10 -----------------------------------------------------------------------------
section('Users, profile and website management');
$person = ['action' => 'save', 'id' => 0, 'first_name' => 'Nuur', 'last_name' => 'Test', 'sex' => 'Male', 'username' => 'nuur', 'phone' => '+252 61 7654321', 'email' => 'nuur@example.com', 'role' => 'Customer', 'status' => 'Active', 'password' => 'Temp12345'];
$admin->send('admin/users.php?new=1', $person, 'admin/users.php');
$nuur = (int) value("SELECT id FROM users WHERE username = 'nuur'");
check('Add a user', $nuur > 0);
$first = (new Browser())->login('nuur', 'Temp12345');
check('A temporary password must be changed first', $first->url === 'login.php?change=1');
$first->open('customer/index.php');
check('No other page opens before that', $first->url === 'login.php?change=1');
$first->send('login.php?change=1', ['old_password' => 'Temp12345', 'password' => 'MyOwn12345', 'confirm_password' => 'MyOwn12345']);
check('After the change the dashboard opens', $first->url === 'customer/index.php');
$admin->send('admin/users.php', ['id' => $nuur, 'first_name' => 'Nuradin', 'password' => ''] + $person);
check('Edit a user, an empty password keeps the old one', value('SELECT first_name FROM users WHERE id = ?', [$nuur]) === 'Nuradin' && (new Browser())->login('nuur', 'MyOwn12345')->url === 'customer/index.php');
$admin->open('admin/users.php?q=Nuradin&role=Customer&status=Active');
check('Search and filter users, no hashes on the page', $admin->sees('nuur@example.com') && !$admin->sees('amina@example.com') && !$admin->sees('$2y$'));
$admin->send('admin/users.php', ['action' => 'toggle', 'id' => $nuur]);
check('Deactivate a user', value('SELECT status FROM users WHERE id = ?', [$nuur]) === 'Not Active');
$admin->send('admin/users.php', ['action' => 'delete', 'id' => $nuur]);
check('Delete a user without bookings', !value('SELECT 1 FROM users WHERE id = ?', [$nuur]));
$admin->send('admin/users.php', ['action' => 'delete', 'id' => $amina]);
check('A customer with bookings cannot be deleted', (bool) value('SELECT 1 FROM users WHERE id = ?', [$amina]));
foreach (['delete', 'toggle'] as $action) {
    $admin->send('admin/users.php', ['action' => $action, 'id' => $admin_id]);
}
$admin->send('admin/users.php', ['id' => $admin_id, 'username' => 'boss', 'email' => 'boss@example.com', 'role' => 'Customer', 'password' => ''] + $person);
check('The last administrator stays an active administrator', value("SELECT CONCAT(role, status) FROM users WHERE id = ?", [$admin_id]) === 'AdminActive');

$customer->send('customer/index.php', ['action' => 'profile', 'first_name' => 'Aamina', 'last_name' => 'Yusuf', 'sex' => 'Female', 'phone' => '+252 61 1112233', 'email' => 'amina@example.com', 'role' => 'Admin', 'profile_picture' => new CURLFile($png, 'image/png', 'a.png')]);
$row = query('SELECT * FROM users WHERE id = ?', [$amina])->fetch();
check('A customer edits the own profile and picture, but not the role', $row['first_name'] === 'Aamina' && $row['role'] === 'Customer' && $row['profile_picture']);

$guest->send('contact.php', ['full_name' => 'Guest Person', 'email' => 'guest@example.com', 'subject' => 'A question', 'message' => 'Is there parking? <script>alert(1)</script>']);
$message = (int) value("SELECT id FROM messages WHERE email = 'guest@example.com'");
check('A contact message is saved', $message > 0 && $guest->sees('Your message was sent'));
$guest->send('contact.php', ['full_name' => '', 'email' => 'x', 'subject' => '', 'message' => 'short']);
check('A wrong contact form is refused', substr_count($guest->body, 'class="field-error"') === 4);
$admin->open('admin/website.php?tab=messages');
check('HTML in a message is shown as text (XSS)', !str_contains($admin->body, '<script>alert(1)') && $admin->sees('<script>alert(1)'));
$admin->send('admin/website.php?tab=messages', ['action' => 'read_message', 'id' => $message]);
check('Mark a message as read', value('SELECT status FROM messages WHERE id = ?', [$message]) === 'Read');
$admin->send('admin/website.php?tab=messages', ['action' => 'reply_message', 'id' => $message, 'admin_reply' => 'Yes, parking is free.']);
$all_mails = mails();
check('Reply to a message by email', value('SELECT status FROM messages WHERE id = ?', [$message]) === 'Replied' && end($all_mails)['to'] === 'guest@example.com');
$admin->send('admin/website.php?tab=messages', ['action' => 'delete_message', 'id' => $message]);
check('Delete a message', !value('SELECT 1 FROM messages WHERE id = ?', [$message]));
$title = (int) value("SELECT id FROM website_content WHERE content_key = 'hero_title'");
$admin->send('admin/website.php', ['action' => 'save_texts', 'texts' => [$title => 'A new welcome text']]);
$guest->open('index.php');
check('A changed text is on the website at once', $guest->sees('A new welcome text'));
$admin->send('admin/website.php?tab=facilities', ['action' => 'add_facility', 'content_value' => 'Swimming pool']);
$guest->open('index.php');
$facility = (int) value("SELECT id FROM website_content WHERE content_value = 'Swimming pool'");
check('Add a facility', $facility && $guest->sees('Swimming pool'));
$admin->send('admin/website.php?tab=facilities', ['action' => 'save_facility', 'id' => $facility, 'content_value' => 'Big swimming pool', 'status' => 'Active']);
check('Edit a facility', value('SELECT content_value FROM website_content WHERE id = ?', [$facility]) === 'Big swimming pool');
$admin->send('admin/website.php?tab=facilities', ['action' => 'delete_facility', 'id' => $facility]);
check('Delete a facility', !value('SELECT 1 FROM website_content WHERE id = ?', [$facility]));
$hero = (int) value("SELECT id FROM website_content WHERE content_key = 'hero_image'");
$admin->send('admin/website.php?tab=pictures', ['action' => 'save_picture', 'id' => $hero, 'picture' => new CURLFile($png, 'image/png', 'h.png')]);
check('Change the home page picture', str_starts_with(value('SELECT content_value FROM website_content WHERE id = ?', [$hero]), 'uploads/site/'));

section('Frontend');
$inline = [];
foreach (['index.php', 'rooms.php?room=3', 'contact.php', 'login.php', 'register.php', 'admin/login.php'] as $name) {
    $guest->open($name);
    $inline[$name] = preg_match('/<[^>]+\sstyle=|<style|<script(?![^>]*\ssrc=)|<[^>]+\son[a-z]+=/i', $guest->body);
}
foreach (['admin/index.php', 'admin/bookings.php', 'admin/rooms.php?edit=1', 'admin/users.php', 'admin/website.php'] as $name) {
    $admin->open($name);
    $inline[$name] = preg_match('/<[^>]+\sstyle=|<style|<script(?![^>]*\ssrc=)|<[^>]+\son[a-z]+=/i', $admin->body);
}
check('No page has inline styles or inline scripts', array_sum($inline) === 0, implode(', ', array_keys(array_filter($inline))));
check('React and Tailwind build is ready', is_file("$project/frontend/assets/build/app.js") && is_file("$project/frontend/assets/build/app.css"));
$log = (string) @file_get_contents("$root/storage/php-errors-test.log");
check('No PHP warnings or errors during the tests', !preg_match('/PHP (Warning|Notice|Fatal|Deprecated)|Exception:/', $log), 'see storage/php-errors-test.log');

// Clean up the pictures of this run -------------------------------------------------
foreach (query("SELECT profile_picture AS path FROM users UNION SELECT image FROM rooms UNION SELECT content_value FROM website_content WHERE content_type = 'image'")->fetchAll() as $row) {
    delete_upload($row['path']);
}
array_map('unlink', [$png, $fake, $big]);
clean_folders();

// Report -------------------------------------------------------------------------------
$passed = count(array_filter($results, fn ($result) => $result[2]));
$failed = count($results) - $passed;
$report = "# Test report\n\nMade by `backend/tests/run.php` on " . date('d M Y H:i') . ' (Africa/Mogadishu), PHP ' . PHP_VERSION . ', MySQL ' . value('SELECT VERSION()') . ".\n\n"
    . "**Automatic tests: $passed PASS, $failed FAIL.**\n\nEmails were written to a folder during these tests, not sent through Gmail.\n";
$last = '';
foreach ($results as [$name, $test, $ok, $detail]) {
    if ($name !== $last) {
        $report .= "\n## $name\n\n| Test | Result |\n|---|---|\n";
        $last = $name;
    }
    $report .= '| ' . str_replace('|', '\|', $test) . ' | ' . ($ok ? 'PASS' : 'FAIL ' . $detail) . " |\n";
}
$manual = "$root/tests/manual-checks.md";
file_put_contents("$root/docs/TEST_REPORT.md", $report . (is_file($manual) ? "\n" . file_get_contents($manual) : ''));
printf("\n%d PASS, %d FAIL, %.0f seconds\n", $passed, $failed, microtime(true) - $started);
exit($failed ? 1 : 0);
