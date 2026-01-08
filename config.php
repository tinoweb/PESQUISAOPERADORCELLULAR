<?php
/**
 * Arquivo de configuração para ambiente de produção
 * Hostinger Apache
 */

// Configurações do ambiente
define('ENVIRONMENT', 'production');
define('DEBUG_MODE', false);
define('LOG_ERRORS', true);

// Configurações de segurança
define('RATE_LIMIT_SECONDS', 2);
define('MAX_REQUESTS_PER_MINUTE', 30);
define('SESSION_TIMEOUT', 3600); // 1 hora

// Configurações de timeout
define('CURL_TIMEOUT', 30);
define('MAX_EXECUTION_TIME', 30);

// Configurações de cache
define('CACHE_ENABLED', true);
define('CACHE_DURATION', 300); // 5 minutos

// Configurações do serviço externo
define('EXTERNAL_SERVICE_URL', 'https://www.qualoperadora.net');
define('EXTERNAL_SERVICE_TIMEOUT', 30);

// Configurações de upload (se necessário)
define('MAX_UPLOAD_SIZE', '10M');
define('UPLOAD_PATH', __DIR__ . '/uploads/');

// Configurações de email (se necessário)
define('EMAIL_FROM', 'noreply@seusite.com');
define('ADMIN_EMAIL', 'admin@seusite.com');

// Configurações de banco de dados (se necessário)
define('DB_HOST', 'localhost');
define('DB_NAME', 'seu_database');
define('DB_USER', 'seu_usuario');
define('DB_PASS', 'sua_senha');

// Headers de segurança
function setSecurityHeaders() {
    if (!headers_sent()) {
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('X-XSS-Protection: "1; mode=block"');
        header('Referrer-Policy: "strict-origin-when-cross-origin"');
        header('Content-Security-Policy: "default-src \'self\'; script-src \'self\' \'unsafe-inline\' https://cdn.tailwindcss.com https://cdn.jsdelivr.net https://cdnjs.cloudflare.com; style-src \'self\' \'unsafe-inline\' https://fonts.googleapis.com https://cdn.jsdelivr.net https://cdnjs.cloudflare.com; font-src https://fonts.gstatic.com; img-src \'self\' data: https:; connect-src \'self\'"');
        
        if (ENVIRONMENT === 'production') {
            header('Strict-Transport-Security: "max-age=31536000; includeSubDomains"');
        }
    }
}

// Função de logging
function logError($message, $context = []) {
    if (LOG_ERRORS) {
        $logFile = __DIR__ . '/logs/error.log';
        $logDir = dirname($logFile);
        
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
        
        $timestamp = date('Y-m-d H:i:s');
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
        
        $logEntry = sprintf(
            "[%s] IP: %s | %s | Context: %s\n",
            $timestamp,
            $ip,
            $message,
            json_encode($context)
        );
        
        file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX);
    }
}

// Função de rate limiting
function checkRateLimit($ip, $limit = RATE_LIMIT_SECONDS) {
    $cacheKey = 'rate_limit_' . md5($ip);
    $cacheFile = sys_get_temp_dir() . '/' . $cacheKey;
    
    if (file_exists($cacheFile)) {
        $lastRequest = (int)file_get_contents($cacheFile);
        if (time() - $lastRequest < $limit) {
            return false;
        }
    }
    
    file_put_contents($cacheFile, time());
    return true;
}

// Função para limpar cache antigo
function cleanOldCache() {
    $cacheDir = sys_get_temp_dir();
    $files = glob($cacheDir . '/rate_limit_*');
    
    foreach ($files as $file) {
        if (is_file($file) && (time() - filemtime($file)) > 3600) { // 1 hora
            unlink($file);
        }
    }
}

// Executar limpeza de cache ocasionalmente
if (rand(1, 100) === 1) {
    cleanOldCache();
}

// Configurações de exibição de erros
if (DEBUG_MODE) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Configurações de timezone
date_default_timezone_set('America/Sao_Paulo');

// Configurações de locale
setlocale(LC_ALL, 'pt_BR.UTF-8', 'pt_BR.utf8', 'portuguese');

// Definir headers de segurança
setSecurityHeaders();
