<?php
declare(strict_types=1);

return [
    'app_name' => 'Leafmark',
    'base_url' => '', // set to '' for root, or '/leafmark'
    'db_path' => __DIR__ . '/data/leafmark.sqlite',
    'upload_dir' => __DIR__ . '/data/uploads',
    'cover_dir' => __DIR__ . '/data/covers',
    'cache_dir' => __DIR__ . '/data/cache',
    'session_dir' => __DIR__ . '/data/sessions',
    'max_upload_mb' => 100,
    'allowed_formats' => ['pdf','epub','txt','html','htm','cbz'],
    'items_per_page' => 24,
    'trusted_proxies' => [], // set to ['*'] behind Cloudflare/Tailscale if needed
    'app_env' => 'production',
];
