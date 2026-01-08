<?php
require __DIR__ . '/vendor/autoload.php';
require __DIR__ . '/config.php';
require __DIR__ . '/cache.php';

use GuzzleHttp\Client;
use GuzzleHttp\Cookie\CookieJar;
use Symfony\Component\DomCrawler\Crawler;

// Configurações de segurança para produção
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('X-XSS-Protection: "1; mode=block"');

// Permitir apenas requisições POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Método não permitido.']);
    exit;
}

// Rate limiting usando função do config.php
$ip = $_SERVER['REMOTE_ADDR'];
if (!checkRateLimit($ip, RATE_LIMIT_SECONDS)) {
    http_response_code(429);
    echo json_encode(['error' => 'Muitas requisições. Aguarde um momento.']);
    exit;
}

// Validar e sanitizar telefone
$telefone = $_POST['telefone'] ?? '';
$telefone = trim($telefone);
$telefone = preg_replace('/[^\d]/', '', $telefone); // Remove caracteres não numéricos

if ($telefone === '') {
    http_response_code(400);
    echo json_encode(['error' => 'Informe o telefone.']);
    exit;
}

// Validar formato do telefone (mínimo 10 dígitos, máximo 11)
if (strlen($telefone) < 10 || strlen($telefone) > 11) {
    http_response_code(400);
    echo json_encode(['error' => 'Telefone inválido.']);
    exit;
}

// Verificar cache primeiro
if (CACHE_ENABLED) {
    $cachedResult = getCachedConsultaResult($telefone);
    if ($cachedResult) {
        echo json_encode($cachedResult);
        exit;
    }
}

// Formatar telefone para exibição
$telefoneFormatado = $telefone;
if (strlen($telefone) === 10) {
    $telefoneFormatado = '(' . substr($telefone, 0, 2) . ') ' . substr($telefone, 2, 4) . '-' . substr($telefone, 6);
} elseif (strlen($telefone) === 11) {
    $telefoneFormatado = '(' . substr($telefone, 0, 2) . ') ' . substr($telefone, 2, 5) . '-' . substr($telefone, 7);
}

$cookieJar = new CookieJar();

// User-Agents aleatórios para evitar bloqueio
$userAgents = [
    'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
    'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/119.0.0.0 Safari/537.36',
    'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
    'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:109.0) Gecko/20100101 Firefox/121.0',
    'Mozilla/5.0 (Macintosh; Intel Mac OS X 10.15; rv:109.0) Gecko/20100101 Firefox/121.0'
];

$client = new Client([
  'base_uri' => EXTERNAL_SERVICE_URL,
  'cookies' => $cookieJar,
  'timeout' => EXTERNAL_SERVICE_TIMEOUT,
  'headers' => [
    'User-Agent' => $userAgents[array_rand($userAgents)],
    'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,image/apng,*/*;q=0.8,application/signed-exchange;v=b3;q=0.7',
    'Accept-Language' => 'pt-BR,pt;q=0.9,en;q=0.8',
    'DNT' => '1',
    'Connection' => 'keep-alive',
    'Upgrade-Insecure-Requests' => '1',
    'Sec-Fetch-Dest' => 'document',
    'Sec-Fetch-Mode' => 'navigate',
    'Sec-Fetch-Site' => 'none',
    'Sec-Fetch-User' => '?1',
    'Cache-Control' => 'max-age=0',
  ],
]);

// 1) GET inicial para obter cookies/possível CSRF
$homeRes = $client->get('/');
$homeHtml = (string) $homeRes->getBody();
$homeCrawler = new Crawler($homeHtml);

// Aguardar um tempo aleatório para simular comportamento humano
sleep(rand(1, 3));

// Se existir algum hidden input relevante, capture aqui.
// Exemplo genérico (ajuste conforme o HTML real):
$hidden = [];
$homeCrawler->filter('form#form input[type="hidden"]')->each(function (Crawler $node) use (&$hidden) {
  $name = $node->attr('name');
  if ($name) $hidden[$name] = $node->attr('value') ?? '';
});

// 2) POST com o telefone (e hidden fields se existirem)
$postData = array_merge($hidden, ['telefone' => $telefone]);

$res = $client->post('/', [
  'form_params' => $postData,
  'headers' => [
    'Referer' => 'https://www.qualoperadora.net/',
    'Origin' => 'https://www.qualoperadora.net',
    'Content-Type' => 'application/x-www-form-urlencoded',
  ],
]);

$html = (string) $res->getBody();
$crawler = new Crawler($html);

// 3) Extrair resultado
if ($crawler->filter('#resultado')->count() === 0) {
  // Verificar se é erro 1506 (Consulta Inválida)
  $title = $crawler->filter('title')->text('');
  if (strpos($title, 'Erro 1506') !== false || strpos($title, 'Consulta Inválida') !== false) {
    // Tentar novamente com novo User-Agent e delay maior
    sleep(rand(3, 5));
    
    // Nova tentativa
    try {
      $newClient = new Client([
        'base_uri' => EXTERNAL_SERVICE_URL,
        'cookies' => new CookieJar(),
        'timeout' => EXTERNAL_SERVICE_TIMEOUT,
        'headers' => [
          'User-Agent' => $userAgents[array_rand($userAgents)],
          'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
          'Accept-Language' => 'pt-BR,pt;q=0.9',
        ],
      ]);
      
      $newRes = $newClient->post('/', [
        'form_params' => ['telefone' => $telefone],
        'headers' => [
          'Referer' => EXTERNAL_SERVICE_URL,
        ],
      ]);
      
      $newHtml = (string) $newRes->getBody();
      $newCrawler = new Crawler($newHtml);
      
      if ($newCrawler->filter('#resultado')->count() > 0) {
        // Sucesso na retry
        $operadora = null;
        $estado = null;
        
        $dadosNodes = $newCrawler->filter('#resultado .dados');
        if ($dadosNodes->count() > 0) {
          $operadora = trim($dadosNodes->eq(0)->text(''));
        }
        if ($newCrawler->filter('#resultado .estado')->count() > 0) {
          $estado = trim($newCrawler->filter('#resultado .estado')->text(''));
        }
        
        $result = [
          'telefone' => $telefoneFormatado,
          'operadora' => $operadora,
          'estado' => $estado,
        ];
        
        if (CACHE_ENABLED && $operadora) {
            cacheConsultaResult($telefone, $result);
        }
        
        echo json_encode($result);
        exit;
      }
    } catch (Exception $e) {
      // Falha na retry
    }
  }
  
  http_response_code(502);
  echo json_encode(['error' => 'Site temporariamente indisponível. Tente novamente em alguns minutos.']);
  exit;
}

// Pelo seu exemplo, o primeiro ".dados" tem "Vivo - Celular"
// e dentro pode haver ".estado" com "São Paulo"
$operadora = null;
$estado = null;

$dadosNodes = $crawler->filter('#resultado .dados');
if ($dadosNodes->count() > 0) {
  $operadora = trim($dadosNodes->eq(0)->text(''));
}
if ($crawler->filter('#resultado .estado')->count() > 0) {
  $estado = trim($crawler->filter('#resultado .estado')->text(''));
}

// Salvar no cache antes de retornar
$result = [
  'telefone' => $telefoneFormatado,
  'operadora' => $operadora,
  'estado' => $estado,
];

if (CACHE_ENABLED && $operadora) {
    cacheConsultaResult($telefone, $result);
}

echo json_encode($result);