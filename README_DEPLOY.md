# Instruções de Deploy - Hostinger Apache

## 📋 Pré-requisitos

- Conta no Hostinger com plano que suporte PHP 8.0+
- Acesso ao FTP ou Gerenciador de Arquivos
- Domínio configurado (opcional)

## 🚀 Passos para Deploy

### 1. Preparação dos Arquivos

Antes de fazer o upload, verifique se todos os arquivos estão prontos:

```
📁 pasta-do-projeto/
├── .htaccess                 ✅ Configurações Apache
├── index.html               ✅ Página principal
├── proxy.php                ✅ API de consulta
├── config.php               ✅ Configurações de produção
├── cache.php                ✅ Sistema de cache
├── composer.json            ✅ Dependências PHP
├── favicon.svg              ✅ Ícone do site
├── robots.txt               ✅ SEO
├── sitemap.xml              ✅ SEO
├── vendor/                  ✅ Bibliotecas (gerado pelo composer)
└── README_DEPLOY.md         ✅ Este arquivo
```

### 2. Upload dos Arquivos

**Via FTP (Recomendado):**
1. Conecte-se ao seu FTP do Hostinger
2. Navegue até a pasta `public_html` ou a pasta do seu domínio
3. Faça upload de todos os arquivos mantendo a estrutura de pastas

**Via Gerenciador de Arquivos:**
1. Acesse o Painel do Hostinger
2. Vá para "Gerenciador de Arquivos"
3. Faça upload dos arquivos individualmente ou em ZIP

### 3. Instalar Dependências PHP

**Via SSH (se disponível):**
```bash
cd public_html
composer install --no-dev --optimize-autoloader
```

**Via Gerenciador de Arquivos:**
1. Faça upload da pasta `vendor` já preparada localmente
2. Ou use o "Composer" no painel do Hostinger se disponível

### 4. Configurar Permissões

Defina as permissões corretas:

```bash
# Via SSH
chmod 755 public_html/
chmod 644 public_html/*.html
chmod 644 public_html/*.php
chmod 644 public_html/.htaccess
chmod 755 public_html/vendor/
chmod -R 755 public_html/vendor/
```

### 5. Configurar PHP no Hostinger

No painel do Hostinger, configure:

- **Versão PHP:** 8.0 ou superior
- **Memory Limit:** 128M ou superior
- **Max Execution Time:** 30 segundos
- **Upload Max Filesize:** 10M
- **Post Max Size:** 10M

### 6. Configurar SSL (HTTPS)

1. No painel do Hostinger, ative o "SSL Gratuito" Let's Encrypt
2. Descomente as linhas de HTTPS no `.htaccess` se desejar forçar HTTPS

### 7. Testar a Aplicação

1. Acesse seu domínio no navegador
2. Teste a funcionalidade de consulta
3. Verifique se os arquivos estáticos carregam corretamente

## 🔧 Configurações Adicionais

### Habilitar Logs de Erro

Descomente no `config.php`:
```php
define('LOG_ERRORS', true);
define('DEBUG_MODE', false);
```

### Configurar Cache

O sistema de cache já está configurado. Para desativar:
```php
define('CACHE_ENABLED', false);
```

### Rate Limiting

Ajuste o limite de requisições no `config.php`:
```php
define('RATE_LIMIT_SECONDS', 2); // 2 segundos entre requisições
```

## 🛠️ Manutenção

### Limpar Cache

Para limpar o cache manualmente, delete a pasta `cache/`:
```bash
rm -rf cache/*
```

### Logs de Erro

Verifique os logs em `logs/error.log` se algo der errado.

### Atualizar Dependências

Para atualizar as bibliotecas PHP:
```bash
composer update --no-dev
```

## 📊 Monitoramento

### Verificar Uso de Recursos

No painel do Hostinger, monitore:
- Uso de CPU
- Memória
- Espaço em disco
- Tráfego

### Backup

Configure backups automáticos no painel do Hostinger ou faça backup manual:
- Download dos arquivos via FTP
- Export do banco de dados (se aplicável)

## 🚨 Solução de Problemas

### Erro 500 - Internal Server Error

1. Verifique o `.htaccess` para sintaxe incorreta
2. Verifique as permissões dos arquivos
3. Verifique os logs de erro do PHP

### Erro 403 - Forbidden

1. Verifique as permissões (755 para pastas, 644 para arquivos)
2. Verifique se o `.htaccess` está bloqueando acesso

### Erro 404 - Not Found

1. Verifique se os arquivos existem
2. Verifique a configuração `DirectoryIndex` no `.htaccess`

### Consultas Não Funcionam

1. Verifique se as dependências PHP estão instaladas
2. Verifique se o `vendor/autoload.php` existe
3. Verifique os logs de erro em `logs/error.log`

## 📱 Otimizações

### Performance

- O cache já está configurado para 5 minutos
- Compressão GZIP ativa no `.htaccess`
- Cache do navegador configurado

### SEO

- Meta tags configuradas no `index.html`
- `robots.txt` e `sitemap.xml` incluídos
- URLs amigáveis

### Segurança

- Headers de segurança configurados
- Rate limiting ativo
- Proteção contra ataques comuns

## 🆘 Suporte

Se precisar de ajuda:

1. Verifique os logs de erro
2. Consulte a documentação do Hostinger
3. Entre em contato com o suporte do Hostinger

---

**Deploy concluído! 🎉**

Sua aplicação está pronta para uso em produção no Hostinger Apache.
