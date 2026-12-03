<?php
// Configuration URL unique pour le site public et l'environnement local.

function pharma_url_settings() {
    $environment = strtolower(trim((string)(getenv('PHARMAGEO_ENV') ?: '')));
    $hostHeader = trim((string)($_SERVER['HTTP_HOST'] ?? ''));
    $requestHost = strtolower((string)(parse_url('http://' . $hostHeader, PHP_URL_HOST) ?: ''));
    $remoteAddress = (string)($_SERVER['REMOTE_ADDR'] ?? '');
    $loopback = in_array($remoteAddress, ['127.0.0.1', '::1'], true);
    $localHost = in_array($requestHost, ['localhost', '127.0.0.1', '::1'], true)
        || (bool)preg_match('/\.test$/', $requestHost);
    $localDevelopment = $environment !== 'production' && $loopback && $localHost;

    $https = !empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off';
    if (getenv('PHARMAGEO_TRUST_PROXY_HTTPS') === '1') {
        $proxyProto = strtolower(trim(explode(',', (string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0]));
        $https = $https || $proxyProto === 'https';
    }

    $basePath = pharma_url_project_path();
    $configured = trim((string)(getenv('PHARMAGEO_BASE_URL') ?: ''));
    $parts = $configured !== '' ? parse_url($configured) : false;
    $valid = is_array($parts)
        && in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
        && !empty($parts['host'])
        && !isset($parts['user'])
        && !isset($parts['pass'])
        && !isset($parts['query'])
        && !isset($parts['fragment']);

    if ($valid) {
        $configuredHost = strtolower((string)$parts['host']);
        $configuredIsLocal = in_array($configuredHost, ['localhost', '127.0.0.1', '::1'], true);
        if ($configuredIsLocal && !$localDevelopment) {
            error_log('[PharmaGeo] PHARMAGEO_BASE_URL local refusée hors développement.');
            $valid = false;
        }
    } elseif ($configured !== '') {
        error_log('[PharmaGeo] PHARMAGEO_BASE_URL invalide; valeur par défaut utilisée.');
    }

    $productionRequest = $environment === 'production' || $requestHost === 'pharmageo.yes.bj';
    if ($productionRequest) {
        // Le domaine public est la seule origine permise en production.
        $baseUrl = 'https://pharmageo.yes.bj/';
        $baseParts = parse_url($baseUrl);
    } elseif ($valid) {
        $path = rtrim(($parts['path'] ?? '/') ?: '/', '/') . '/';
        $baseUrl = strtolower($parts['scheme']) . '://' . $parts['host']
            . (isset($parts['port']) ? ':' . $parts['port'] : '') . $path;
        $baseParts = parse_url($baseUrl);
    } elseif ($localDevelopment) {
        if (!preg_match('/^(localhost|127\.0\.0\.1|\[::1\])(?::\d{1,5})?$/i', $hostHeader)) {
            $hostHeader = 'localhost';
        }
        $baseUrl = ($https ? 'https://' : 'http://') . $hostHeader . $basePath;
        $baseParts = parse_url($baseUrl);
    } else {
        // Pour un autre hôte sans configuration, des URL relatives évitent
        // de faire confiance à HTTP_HOST ou à une URL de développement.
        $baseUrl = $basePath;
        $baseParts = false;
    }

    return [
        'environment' => $environment,
        'request_host' => $requestHost,
        'loopback' => $loopback,
        'local_development' => $localDevelopment,
        'https' => $https,
        'base_url' => $baseUrl,
        'base_parts' => $baseParts,
    ];
}

function pharma_url_project_path() {
    $projectRoot = str_replace('\\', '/', (string)realpath(dirname(__DIR__)));
    $documentRoot = str_replace('\\', '/', rtrim((string)realpath($_SERVER['DOCUMENT_ROOT'] ?? ''), '/'));
    if ($projectRoot !== '' && $documentRoot !== '' && strpos($projectRoot, $documentRoot) === 0) {
        $relative = rtrim(substr($projectRoot, strlen($documentRoot)), '/');
        return $relative . '/';
    }
    return '/';
}

function pharma_base_url() {
    $settings = pharma_url_settings();
    return $settings['base_url'];
}
