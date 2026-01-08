<?php
/**
 * Sistema de cache simples para performance
 */

class SimpleCache {
    private $cacheDir;
    private $defaultTtl;
    
    public function __construct($cacheDir = null, $defaultTtl = 300) {
        $this->cacheDir = $cacheDir ?: __DIR__ . '/cache/';
        $this->defaultTtl = $defaultTtl;
        
        if (!is_dir($this->cacheDir)) {
            mkdir($this->cacheDir, 0755, true);
        }
    }
    
    public function set($key, $data, $ttl = null) {
        $ttl = $ttl ?: $this->defaultTtl;
        $filename = $this->getFilename($key);
        $content = [
            'data' => $data,
            'expires' => time() + $ttl,
            'created' => time()
        ];
        
        return file_put_contents($filename, serialize($content), LOCK_EX) !== false;
    }
    
    public function get($key) {
        $filename = $this->getFilename($key);
        
        if (!file_exists($filename)) {
            return null;
        }
        
        $content = unserialize(file_get_contents($filename));
        
        if ($content['expires'] < time()) {
            $this->delete($key);
            return null;
        }
        
        return $content['data'];
    }
    
    public function delete($key) {
        $filename = $this->getFilename($key);
        if (file_exists($filename)) {
            return unlink($filename);
        }
        return true;
    }
    
    public function clear() {
        $files = glob($this->cacheDir . '*');
        foreach ($files as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
        return true;
    }
    
    public function cleanup() {
        $files = glob($this->cacheDir . '*');
        $now = time();
        
        foreach ($files as $file) {
            if (is_file($file)) {
                $content = unserialize(file_get_contents($file));
                if ($content['expires'] < $now) {
                    unlink($file);
                }
            }
        }
    }
    
    private function getFilename($key) {
        return $this->cacheDir . md5($key) . '.cache';
    }
}

// Configurações de cache para diferentes tipos de dados
$cache = new SimpleCache();

// Cache para resultados de consulta de operadora (5 minutos)
function cacheConsultaResult($telefone, $result) {
    global $cache;
    $key = 'consulta_' . preg_replace('/[^\d]/', '', $telefone);
    return $cache->set($key, $result, 300);
}

function getCachedConsultaResult($telefone) {
    global $cache;
    $key = 'consulta_' . preg_replace('/[^\d]/', '', $telefone);
    return $cache->get($key);
}

// Cache para estatísticas (1 hora)
function cacheStats($stats) {
    global $cache;
    return $cache->set('stats', $stats, 3600);
}

function getCachedStats() {
    global $cache;
    return $cache->get('stats');
}

// Limpar cache automaticamente
if (rand(1, 1000) === 1) {
    $cache->cleanup();
}
