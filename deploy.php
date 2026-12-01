<?php
/**
 * Instant Pure-PHP GitHub Auto-Deployment via ZipArchive
 * Works on all shared hosting environments without Git binary or SSH.
 *
 * Accessible at: https://jiriklusak.cz/projects/U1/deploy.php
 */

header('Content-Type: application/json; charset=utf-8');
ini_set('max_execution_time', 300);
ini_set('memory_limit', '512M');
ignore_user_abort(true);

// ==============================================================================
// 1. CONFIGURATION
// ==============================================================================
$secret       = 'maiden37';
$repo         = 'anim4tor/U1';
$activeBranch = (file_exists(__DIR__ . '/.current-branch') ? trim((string)@file_get_contents(__DIR__ . '/.current-branch')) : '') ?: 'v3';
$targetBranch = $_REQUEST['branch'] ?? $activeBranch;
$githubToken  = $_REQUEST['token'] ?? (file_exists(__DIR__ . '/.env') ? (@parse_ini_file(__DIR__ . '/.env')['GITHUB_TOKEN'] ?? null) : null) ?? (getenv('GITHUB_TOKEN') ?: null);

// Optional subfolder target (e.g. ?target=v4 or ?target=v3 or ?target=design)
$subfolderRaw = $_REQUEST['target'] ?? ($_REQUEST['folder'] ?? '');
$subfolder    = preg_replace('/[^a-zA-Z0-9_\-]/', '', trim($subfolderRaw));
$projectDir   = (!empty($subfolder) && $subfolder !== 'root') ? (__DIR__ . '/' . $subfolder) : __DIR__;
$logFile      = __DIR__ . '/deploy-log' . (!empty($subfolder) ? '-' . $subfolder : '') . '.json';

if (!is_dir($projectDir)) {
    @mkdir($projectDir, 0755, true);
}

// Exclude these existing server paths from being overwritten
$preservePaths = [
    'public/media',
    'site/cache',
    'site/accounts',
    '.env',
    'deploy-log.json',
    '.current-branch'
];

// Completely skip extracting these development / build files:
$ignorePatterns = [
    'node_modules',
    'scripts',
    '.github',
    '.git',
    '.gitignore',
    '.gitattributes',
    '.vscode',
    '.idea',
    'bs-config.js',
    'package.json',
    'package-lock.json',
    'prepros.config',
    '*.sublime-*',
    '*.code-workspace'
];

$flushDirectory = function ($dir) use (&$flushDirectory) {
    if (!is_dir($dir)) return;
    $items = @scandir($dir);
    if ($items === false) return;
    foreach (array_diff($items, ['.', '..']) as $item) {
        $path = $dir . '/' . $item;
        if (is_dir($path)) {
            $flushDirectory($path);
            @rmdir($path);
        } else {
            @unlink($path);
        }
    }
};

$cleanContent = function () use ($projectDir, $flushDirectory) {
    $contentDir = $projectDir . '/public/content';
    $cleaned = [];
    if (is_dir($contentDir)) {
        // 1. Remove all instagram- items in root contentDir
        $items = @scandir($contentDir);
        foreach (array_diff($items ?: [], ['.', '..']) as $item) {
            if (str_starts_with($item, 'instagram-')) {
                $p = $contentDir . '/' . $item;
                if (is_dir($p)) {
                    $flushDirectory($p);
                    @rmdir($p);
                } else {
                    @unlink($p);
                }
                $cleaned[] = 'deleted root/' . $item;
            }
        }

        // 2. Remove all instagram- items in 6_feed
        $feedDir = $contentDir . '/6_feed';
        if (is_dir($feedDir)) {
            $feedItems = @scandir($feedDir);
            foreach (array_diff($feedItems ?: [], ['.', '..']) as $fItem) {
                if (str_starts_with($fItem, 'instagram-')) {
                    $p = $feedDir . '/' . $fItem;
                    if (is_dir($p)) {
                        $flushDirectory($p);
                        @rmdir($p);
                    } else {
                        @unlink($p);
                    }
                    $cleaned[] = 'deleted 6_feed/' . $fItem;
                }
            }
        }

        // 3. Fix contact page status: ensure 7_contact is listed and unlisted contact is cleaned up
        $contactUnlisted = $contentDir . '/contact';
        $contactListed   = $contentDir . '/7_contact';
        if (is_dir($contactUnlisted)) {
            if (is_dir($contactListed)) {
                $flushDirectory($contactUnlisted);
                @rmdir($contactUnlisted);
                $cleaned[] = 'removed unlisted contact (7_contact kept)';
            } else {
                @rename($contactUnlisted, $contactListed);
                $cleaned[] = 'renamed contact to 7_contact (published)';
            }
        }

        // 4. Clean career obsolete copies & old positions container (jobs are now direct children of 5_career)
        $careerObsolete = [
            $contentDir . '/5_career/positions',
            $contentDir . '/5_career/2_project-manager-copy',
            $contentDir . '/5_career/3_project-manager-copy-copy'
        ];
        foreach ($careerObsolete as $cDir) {
            if (is_dir($cDir)) {
                $flushDirectory($cDir);
                @rmdir($cDir);
                $cleaned[] = 'deleted career/' . basename($cDir);
            }
        }
    }

    // Flush Kirby cache
    $cacheDirs = [
        $projectDir . '/site/cache',
        $projectDir . '/site/store/cache'
    ];
    foreach ($cacheDirs as $cDir) {
        $flushDirectory($cDir);
    }

    return $cleaned;
};

// If requesting cache flush: ?secret=maiden37&flush=1
if (isset($_GET['flush']) && isset($_GET['secret']) && hash_equals($secret, $_GET['secret'])) {
    $cacheDirs = [
        $projectDir . '/site/cache',
        $projectDir . '/site/store/cache'
    ];
    foreach ($cacheDirs as $cDir) {
        $flushDirectory($cDir);
    }
    echo json_encode(['status' => 'success', 'message' => 'Caches flushed successfully.']);
    exit;
}

// Grep files: ?secret=maiden37&grep=pattern
if (isset($_GET['grep']) && isset($_GET['secret']) && hash_equals($secret, $_GET['secret'])) {
    $term = escapeshellcmd($_GET['grep']);
    $output = @shell_exec("grep -rn " . escapeshellarg($term) . " " . escapeshellarg($projectDir . '/public/content') . " 2>/dev/null");
    echo json_encode(['grep' => $term, 'output' => array_values(array_filter(explode("\n", trim((string)$output))))], JSON_PRETTY_PRINT);
    exit;
}

// Search files: ?secret=maiden37&search=instagram
if (isset($_GET['search']) && isset($_GET['secret']) && hash_equals($secret, $_GET['secret'])) {
    $term = escapeshellcmd($_GET['search']);
    $searchBase = (!empty($_GET['scope']) && $_GET['scope'] === 'all') ? dirname(__DIR__, 2) : $projectDir;
    $output = @shell_exec("find " . escapeshellarg($searchBase) . " -name '*" . $term . "*' 2>/dev/null");
    if (!$output) {
        $matches = [];
        $rdi = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($searchBase, RecursiveDirectoryIterator::SKIP_DOTS));
        foreach ($rdi as $file) {
            if (stripos($file->getFilename(), $term) !== false) {
                $matches[] = str_replace($searchBase, '', $file->getPathname());
            }
        }
        echo json_encode(['search' => $term, 'matches' => $matches], JSON_PRETTY_PRINT);
        exit;
    }
    echo json_encode(['search' => $term, 'output' => array_values(array_filter(explode("\n", trim((string)$output))))], JSON_PRETTY_PRINT);
    exit;
}

// Inspect via Kirby CMS: ?secret=maiden37&kirby_inspect=1
if (isset($_GET['kirby_inspect']) && isset($_GET['secret']) && hash_equals($secret, $_GET['secret'])) {
    require_once $projectDir . '/kirby/bootstrap.php';
    $kirby = new Kirby([
        'roots' => [
            'site'       => $projectDir . '/site',
            'snippets'   => $projectDir . '/site/components',
            'templates'  => $projectDir . '/site/components/views',
            'admin'      => $projectDir . '/site/admin',
            'config'     => $projectDir . '/site/config',
            'engine'     => $projectDir . '/site/engine',
            'blueprints' => $projectDir . '/site/engine/blueprints',
            'collections'=> $projectDir . '/site/engine/collections',
            'controllers'=> $projectDir . '/site/engine/controllers',
            'models'     => $projectDir . '/site/engine/models',
            'plugins'    => $projectDir . '/site/engine/plugins',
            'store'      => $projectDir . '/site/store',
            'cache'      => $projectDir . '/site/store/cache',
            'logs'       => $projectDir . '/site/store/logs',
            'safe'       => $projectDir . '/site/store/safe',
            'accounts'   => $projectDir . '/site/store/safe/accounts',
            'sessions'   => $projectDir . '/site/store/safe/sessions',
            'public'     => $projectDir . '/public',
            'content'    => $projectDir . '/public/content',
            'assets'     => $projectDir . '/public/assets',
            'media'      => $projectDir . '/public/media',
        ]
    ]);
    
    $pages = [];
    foreach ($kirby->site()->childrenAndDrafts() as $p) {
        $pages[] = [
            'id'       => $p->id(),
            'slug'     => $p->slug(),
            'title'    => $p->title()->value(),
            'status'   => $p->status(),
            'num'      => $p->num(),
            'dir'      => basename($p->root()),
            'template' => $p->intendedTemplate()->name()
        ];
    }
    
    $feedPages = [];
    if ($feed = $kirby->page('feed')) {
        foreach ($feed->childrenAndDrafts() as $fp) {
            $feedPages[] = [
                'id'     => $fp->id(),
                'slug'   => $fp->slug(),
                'title'  => $fp->title()->value(),
                'status' => $fp->status(),
            ];
        }
    }
    
    echo json_encode([
        'site_pages' => $pages,
        'feed_pages' => $feedPages
    ], JSON_PRETTY_PRINT);
    exit;
}

// Fix pages in Kirby: ?secret=maiden37&kirby_fix=1
if (isset($_GET['kirby_fix']) && isset($_GET['secret']) && hash_equals($secret, $_GET['secret'])) {
    require_once $projectDir . '/kirby/bootstrap.php';
    $kirby = new Kirby([
        'roots' => [
            'site'       => $projectDir . '/site',
            'snippets'   => $projectDir . '/site/components',
            'templates'  => $projectDir . '/site/components/views',
            'admin'      => $projectDir . '/site/admin',
            'config'     => $projectDir . '/site/config',
            'engine'     => $projectDir . '/site/engine',
            'blueprints' => $projectDir . '/site/engine/blueprints',
            'collections'=> $projectDir . '/site/engine/collections',
            'controllers'=> $projectDir . '/site/engine/controllers',
            'models'     => $projectDir . '/site/engine/models',
            'plugins'    => $projectDir . '/site/engine/plugins',
            'store'      => $projectDir . '/site/store',
            'cache'      => $projectDir . '/site/store/cache',
            'logs'       => $projectDir . '/site/store/logs',
            'safe'       => $projectDir . '/site/store/safe',
            'accounts'   => $projectDir . '/site/store/safe/accounts',
            'sessions'   => $projectDir . '/site/store/safe/sessions',
            'public'     => $projectDir . '/public',
            'content'    => $projectDir . '/public/content',
            'assets'     => $projectDir . '/public/assets',
            'media'      => $projectDir . '/public/media',
        ]
    ]);
    $kirby->impersonate('kirby');
    
    $actions = [];
    
    // 1. Delete any instagram- pages across site and feed
    foreach ($kirby->site()->childrenAndDrafts() as $p) {
        if (str_starts_with($p->slug(), 'instagram-') || str_starts_with($p->id(), 'instagram-')) {
            $id = $p->id();
            try {
                $p->delete(true);
                $actions[] = "Deleted page: {$id}";
            } catch (Exception $e) {
                $actions[] = "Error deleting {$id}: " . $e->getMessage();
            }
        }
    }
    if ($feed = $kirby->page('feed')) {
        foreach ($feed->childrenAndDrafts() as $fp) {
            if (str_starts_with($fp->slug(), 'instagram-') || str_starts_with($fp->id(), 'instagram-')) {
                $id = $fp->id();
                try {
                    $fp->delete(true);
                    $actions[] = "Deleted feed page: {$id}";
                } catch (Exception $e) {
                    $actions[] = "Error deleting feed page {$id}: " . $e->getMessage();
                }
            }
        }
    }
    
    // 2. Make contact page public (listed)
    $contact = $kirby->page('contact');
    if ($contact) {
        if ($contact->status() !== 'listed') {
            try {
                $contact->changeStatus('listed', 7);
                $actions[] = "Changed contact status to listed (7)";
            } catch (Exception $e) {
                $actions[] = "Error changing contact status: " . $e->getMessage();
            }
        } else {
            $actions[] = "Contact is already listed";
        }
    } else {
        $actions[] = "Warning: contact page not found by id 'contact'";
    }
    
    // Flush Kirby cache
    $cacheDirs = [
        $projectDir . '/site/cache',
        $projectDir . '/site/store/cache'
    ];
    foreach ($cacheDirs as $cDir) {
        $flushDirectory($cDir);
    }
    
    echo json_encode(['status' => 'success', 'actions' => $actions], JSON_PRETTY_PRINT);
    exit;
}

// If requesting obsolete content cleanup: ?secret=maiden37&clean_content=1
if (isset($_GET['clean_content']) && isset($_GET['secret']) && hash_equals($secret, $_GET['secret'])) {
    $cleaned = $cleanContent();
    echo json_encode(['status' => 'success', 'cleaned' => $cleaned]);
    exit;
}

// Inspect content tree: ?secret=maiden37&inspect_content=1
if (isset($_GET['inspect_content']) && isset($_GET['secret']) && hash_equals($secret, $_GET['secret'])) {
    $contentDir = $projectDir . '/public/content';
    $results = [];
    if (is_dir($contentDir)) {
        $dirs = @scandir($contentDir);
        foreach (array_diff($dirs ?: [], ['.', '..']) as $item) {
            $path = $contentDir . '/' . $item;
            $entry = [
                'name' => $item,
                'is_dir' => is_dir($path)
            ];
            if (is_dir($path)) {
                $sub = @scandir($path);
                $entry['subitems'] = $sub ? array_slice(array_diff($sub, ['.', '..']), 0, 15) : [];
            }
            $results[] = $entry;
        }
    }
    echo json_encode(['contentDir' => $contentDir, 'items' => $results], JSON_PRETTY_PRINT);
    exit;
}

// Direct content zip upload: ?secret=maiden37&upload_content=1
if (isset($_GET['upload_content']) && isset($_GET['secret']) && hash_equals($secret, $_GET['secret'])) {
    $zipData = file_get_contents('php://input');
    if (!empty($zipData)) {
        $tmp = tempnam(sys_get_temp_dir(), 'content_zip_');
        file_put_contents($tmp, $zipData);
        $zip = new ZipArchive();
        if ($zip->open($tmp) === true) {
            $contentDir = $projectDir . '/public/content';
            $zip->extractTo($contentDir);
            $zip->close();
            @unlink($tmp);
            
            // Clean content & flush cache
            $cleaned = $cleanContent();
            echo json_encode(['status' => 'success', 'message' => 'Content uploaded and extracted successfully.', 'cleaned' => $cleaned]);
            exit;
        }
    }
}

// If requesting directory inspection: ?secret=maiden37&inspect=1
if (isset($_GET['inspect']) && isset($_GET['secret']) && hash_equals($secret, $_GET['secret'])) {
    $parentScan = @scandir(__DIR__);
    $subScan    = is_dir($projectDir) ? @scandir($projectDir) : false;
    echo json_encode([
        '__DIR__'     => __DIR__,
        'projectDir'  => $projectDir,
        'parentItems' => $parentScan ? array_slice($parentScan, 0, 30) : [],
        'subItems'    => $subScan ? array_slice($subScan, 0, 30) : false,
    ], JSON_PRETTY_PRINT);
    exit;
}

// If requesting log view: ?secret=maiden37&log=1
if (isset($_GET['log']) && isset($_GET['secret']) && hash_equals($secret, $_GET['secret'])) {
    if (file_exists($logFile)) {
        echo file_get_contents($logFile);
    } else {
        echo json_encode(['status' => 'no_log_yet']);
    }
    exit;
}

// ==============================================================================
// 2. AUTHENTICATION & SECURITY
// ==============================================================================
$rawPayload      = file_get_contents('php://input');
$signatureHeader = $_SERVER['HTTP_X_HUB_SIGNATURE_256'] ?? '';
$isAuthenticated = false;

// Method A: GitHub HMAC-SHA256 signature
if ($signatureHeader && str_starts_with($signatureHeader, 'sha256=')) {
    $expectedSignature = 'sha256=' . hash_hmac('sha256', $rawPayload, $secret);
    if (hash_equals($expectedSignature, $signatureHeader)) {
        $isAuthenticated = true;
    }
}

// Method B: Manual trigger via ?secret=...
if (!$isAuthenticated && isset($_GET['secret']) && hash_equals($secret, $_GET['secret'])) {
    $isAuthenticated = true;
}

if (!$isAuthenticated) {
    http_response_code(403);
    echo json_encode([
        'status'  => 'error',
        'message' => 'Unauthorized: Invalid or missing secret/signature.'
    ], JSON_PRETTY_PRINT);
    exit;
}

// Check branch if payload came from GitHub push event
$payload = json_decode($rawPayload, true);
if ($payload && isset($payload['ref'])) {
    $pushedBranch = str_replace('refs/heads/', '', $payload['ref']);
    if (!isset($_REQUEST['branch'])) {
        $targetBranch = $pushedBranch;
        if ($pushedBranch !== $activeBranch) {
            echo json_encode([
                'status'  => 'ignored',
                'message' => "Push was to '{$pushedBranch}', but active branch on server is '{$activeBranch}'. Deployment skipped."
            ], JSON_PRETTY_PRINT);
            exit;
        }
    } else {
        $expectedRef = 'refs/heads/' . $targetBranch;
        if ($payload['ref'] !== $expectedRef) {
            echo json_encode([
                'status'  => 'ignored',
                'message' => "Push was to '{$payload['ref']}', target branch is '{$expectedRef}'. Deployment skipped."
            ], JSON_PRETTY_PRINT);
            exit;
        }
    }
}

// If sent via GitHub Webhook POST, acknowledge 200 OK immediately so GitHub doesn't timeout!
$isAsyncWebhook = (!empty($rawPayload) && !empty($signatureHeader));

if ($isAsyncWebhook) {
    if (function_exists('fastcgi_finish_request')) {
        echo json_encode([
            'status'  => 'processing',
            'message' => 'Deployment queued and executing in background.'
        ]);
        fastcgi_finish_request();
    } else {
        ob_start();
        echo json_encode([
            'status'  => 'processing',
            'message' => 'Deployment queued and executing in background.'
        ]);
        $responseSize = ob_get_length();
        header("Content-Length: {$responseSize}");
        header("Connection: close");
        ob_end_flush();
        @ob_flush();
        flush();
    }
}

// ==============================================================================
// 3. EXECUTE DOWNLOAD & EXTRACTION
// ==============================================================================
$startTime = microtime(true);

if (!empty($githubToken)) {
    $zipUrl = "https://api.github.com/repos/{$repo}/zipball/{$targetBranch}";
} else {
    $zipUrl = "https://github.com/{$repo}/archive/refs/heads/{$targetBranch}.zip";
}

$tempZip = sys_get_temp_dir() . '/deploy_' . uniqid() . '.zip';

$headers = [
    'User-Agent: PHP-AutoDeploy-Client'
];
if (!empty($githubToken)) {
    $headers[] = "Authorization: Bearer {$githubToken}";
    $headers[] = 'Accept: application/vnd.github.v3+json';
}

$ch = curl_init($zipUrl);
$fp = fopen($tempZip, 'w+');

curl_setopt_array($ch, [
    CURLOPT_TIMEOUT        => 120,
    CURLOPT_FILE           => $fp,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_MAXREDIRS      => 5,
    CURLOPT_HTTPHEADER     => $headers,
    CURLOPT_SSL_VERIFYPEER => true
]);

$success = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);
fclose($fp);

$logData = [
    'timestamp' => date('Y-m-d H:i:s'),
    'branch'    => $targetBranch
];

if (!$success || $httpCode >= 400 || filesize($tempZip) === 0) {
    @unlink($tempZip);
    $logData['status']  = 'error';
    $logData['message'] = "Failed to download zip from GitHub (HTTP {$httpCode})." . ($error ? " Error: {$error}" : '');
    file_put_contents($logFile, json_encode($logData, JSON_PRETTY_PRINT));
    
    if (!$isAsyncWebhook) {
        http_response_code(500);
        echo json_encode($logData, JSON_PRETTY_PRINT);
    }
    exit;
}

if (!class_exists('ZipArchive')) {
    @unlink($tempZip);
    $logData['status']  = 'error';
    $logData['message'] = 'ZipArchive extension not enabled in PHP.';
    file_put_contents($logFile, json_encode($logData, JSON_PRETTY_PRINT));
    
    if (!$isAsyncWebhook) {
        http_response_code(500);
        echo json_encode($logData, JSON_PRETTY_PRINT);
    }
    exit;
}

$zip = new ZipArchive();
if ($zip->open($tempZip) !== true) {
    @unlink($tempZip);
    $logData['status']  = 'error';
    $logData['message'] = 'Failed to open downloaded zip file.';
    file_put_contents($logFile, json_encode($logData, JSON_PRETTY_PRINT));
    
    if (!$isAsyncWebhook) {
        http_response_code(500);
        echo json_encode($logData, JSON_PRETTY_PRINT);
    }
    exit;
}

// GitHub zipballs have a root directory prefix (e.g. anim4tor-U1-abc1234/...)
$firstEntry = (string)$zip->getNameIndex(0);
$slashPos   = strpos($firstEntry, '/');
$rootPrefix = ($slashPos !== false) ? substr($firstEntry, 0, $slashPos + 1) : '';

$extractedCount = 0;
$skippedCount   = 0;

for ($i = 0; $i < $zip->numFiles; $i++) {
    $entryName = $zip->getNameIndex($i);
    
    // Strip the GitHub root prefix
    if (!empty($rootPrefix) && str_starts_with($entryName, $rootPrefix)) {
        $relativePath = substr($entryName, strlen($rootPrefix));
    } else {
        $relativePath = $entryName;
    }

    if (empty($relativePath)) continue;

    // Check if path is ignored (node_modules, dev configs, scripts, etc.)
    $isIgnored = false;
    foreach ($ignorePatterns as $pattern) {
        if ($relativePath === $pattern || str_starts_with($relativePath, $pattern . '/')) {
            $isIgnored = true;
            break;
        }
        if (fnmatch($pattern, $relativePath)) {
            $isIgnored = true;
            break;
        }
    }

    if ($isIgnored) {
        $skippedCount++;
        continue;
    }

    // Check preserved paths
    $isPreserved = false;
    foreach ($preservePaths as $preserve) {
        if ($relativePath === $preserve || str_starts_with($relativePath, $preserve . '/')) {
            $isPreserved = true;
            break;
        }
    }

    if ($isPreserved) {
        $skippedCount++;
        continue;
    }

    $destPath = $projectDir . '/' . $relativePath;

    if (str_ends_with($entryName, '/')) {
        if (!is_dir($destPath)) {
            @mkdir($destPath, 0755, true);
        }
        continue;
    }

    $parentDir = dirname($destPath);
    if (!is_dir($parentDir)) {
        @mkdir($parentDir, 0755, true);
    }

    $fileContent = $zip->getFromIndex($i);
    if ($fileContent !== false) {
        @file_put_contents($destPath, $fileContent);
        $extractedCount++;
    }
}

$zip->close();
@unlink($tempZip);

// Clean up obsolete directories & files
$cleaned = $cleanContent();

// Record active branch
@file_put_contents($projectDir . '/.current-branch', $targetBranch);

// Flush caches
$cacheDirs = [
    $projectDir . '/site/cache',
    $projectDir . '/site/store/cache'
];
foreach ($cacheDirs as $cDir) {
    $flushDirectory($cDir);
}

// If deploying to a subfolder, copy .env and shared media from parent if not already present
if (!empty($subfolder) && $subfolder !== 'root') {
    $parentEnv = __DIR__ . '/.env';
    $targetEnv = $projectDir . '/.env';
    if (file_exists($parentEnv) && !file_exists($targetEnv)) {
        @copy($parentEnv, $targetEnv);
    }

    // Configure .htaccess in the subfolder so Kirby routes correctly within /projects/U1/{subfolder}/
    $subHtaccess = <<<EOT
<IfModule mod_rewrite.c>
RewriteEngine on
RewriteBase /projects/U1/{$subfolder}/

RewriteRule (^|/)\.(?!well-known\/) index.php [L]
RewriteRule ^content/(.*) index.php [L]
RewriteRule ^kirby/(.*) index.php [L]

RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^(.*) index.php [L]
</IfModule>
EOT;
    @file_put_contents($projectDir . '/.htaccess', $subHtaccess);
}

$duration = round((microtime(true) - $startTime) * 1000, 2);

$logData['status']          = 'success';
$logData['message']         = 'Deployment completed successfully via PHP ZipArchive.';
$logData['files_extracted'] = $extractedCount;
$logData['files_preserved'] = $skippedCount;
$logData['execution_time']  = "{$duration}ms";

file_put_contents($logFile, json_encode($logData, JSON_PRETTY_PRINT));

if (!$isAsyncWebhook) {
    echo json_encode($logData, JSON_PRETTY_PRINT);
}
