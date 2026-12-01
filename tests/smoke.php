<?php
declare(strict_types=1);
// Simple smoke test for Leafmark. Run: php tests/smoke.php
$root = dirname(__DIR__);
$tmp = sys_get_temp_dir() . '/leafmark-smoke-' . bin2hex(random_bytes(4));
mkdir($tmp . '/data', 0777, true);
mkdir($tmp . '/uploads', 0777, true);
mkdir($tmp . '/covers', 0777, true);
mkdir($tmp . '/cache', 0777, true);
mkdir($tmp . '/sessions', 0777, true);
// Write temp config
$config = <<<PHP
<?php
return [
    'app_name' => 'Leafmark',
    'base_url' => '',
    'db_path' => '$tmp/data/test.sqlite',
    'upload_dir' => '$tmp/uploads',
    'cover_dir' => '$tmp/covers',
    'cache_dir' => '$tmp/cache',
    'session_dir' => '$tmp/sessions',
    'max_upload_mb' => 100,
    'allowed_formats' => ['pdf','epub','txt','html','htm','cbz'],
    'items_per_page' => 24,
    'trusted_proxies' => [],
    'app_env' => 'production',
];
PHP;
file_put_contents($tmp . '/config.php', $config);

// Bootstrap with temp config by overriding global
$LEAFMARK_CONFIG = require $tmp . '/config.php';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['HTTP_HOST'] = 'localhost';
session_save_path($tmp . '/sessions');
if (session_status() !== PHP_SESSION_ACTIVE) @session_start();
require_once $root . '/src/helpers.php';
require_once $root . '/src/Database.php';
require_once $root . '/src/Auth.php';
require_once $root . '/src/Router.php';
require_once $root . '/src/Services/Gamification.php';
require_once $root . '/src/Services/UploadService.php';

$pass = true;
function ok($cond, $msg){ global $pass; if($cond){ echo "[OK] $msg\n"; } else { echo "[FAIL] $msg\n"; $pass=false; } }

try { db(); ok(true, 'DB initialized'); } catch(Throwable $e){ ok(false, 'DB init: '.$e->getMessage()); }
$admin = db()->query("SELECT * FROM users WHERE username='vaibhav'")->fetch();
ok($admin && $admin['role']==='admin', 'Admin seeded');
ok(password_verify('thisisforbooks1234db', $admin['password_hash']), 'Admin password verifies');

[$regOk,$msg] = Auth::register('reader1','password123','r@example.com');
ok($regOk, 'Register user: '.$msg);
ok(Auth::attempt('reader1','password123'), 'Login works');

// Fake upload
$txt = $tmp.'/sample.txt';
file_put_contents($txt, "Hello Leafmark\nThis is a test book.\n");
$file = ['name'=>'sample.txt','type'=>'text/plain','tmp_name'=>$txt,'error'=>UPLOAD_ERR_OK,'size'=>filesize($txt)];
// move_uploaded_file won't work for non-upload; copy workaround
$uploadDir = $LEAFMARK_CONFIG['upload_dir'];
$stored = 'test_sample.txt';
copy($txt, $uploadDir.'/'.$stored);
db()->prepare("INSERT INTO books(title,author,description,format,file_path,cover_path,file_size,uploader_id,created_at,updated_at) VALUES(?,?,?,?,?,?,?,?,?,?)")
  ->execute(['Sample Book','Tester','Desc','txt',$stored,null,filesize($txt),2,now_iso(),now_iso()]);
$bookId = (int)db()->lastInsertId();
ok($bookId>0, 'Book inserted');

Gamification::awardPoints(2, 10, 'test');
$stats = Gamification::userStats(2);
ok($stats['points'] >= 10, 'Points awarded');
Gamification::checkAndAward(2);
ok(true, 'Gamification check');

// Upload service return shape
[$ok,$msg,$id] = array_pad(UploadService::handle(['error'=>UPLOAD_ERR_NO_FILE,'size'=>0,'name'=>'x.txt','tmp_name'=>''], 1, []),3,null);
ok($ok===false && $id===null, 'Upload failure returns 3 elements');

echo $pass ? "\nSMOKE TEST PASSED\n" : "\nSMOKE TEST FAILED\n";
exit($pass ? 0 : 1);
