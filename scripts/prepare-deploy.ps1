# Prepara a pasta TonBooks para deploy em hospedagem compartilhada.
# O Composer usa path repository com junction local (../sdk).
# Em produção o junction nao existe, entao copiamos os arquivos reais do SDK
# para dentro do vendor antes de zipar/enviar.

param(
    [string]$OutputDir = "$PSScriptRoot\..\deploy-output"
)

$root     = Resolve-Path "$PSScriptRoot\.."
$sdkSrc   = "$root\sdk"
$tonBooks = "$root\TonBooks"
$dest     = "$OutputDir\TonBooks"

Write-Host "==> Limpando saida anterior..."
if (Test-Path $OutputDir) { Remove-Item $OutputDir -Recurse -Force }

Write-Host "==> Copiando TonBooks para $dest ..."
Copy-Item $tonBooks $dest -Recurse

$vendorTon = "$dest\vendor\faustinopsy\ton-php"

# Se for junction/symlink, remover e recriar como pasta real
$item = Get-Item $vendorTon -ErrorAction SilentlyContinue
if ($item -and $item.LinkType) {
    Write-Host "==> Removendo junction $vendorTon ..."
    Remove-Item $vendorTon -Force -Recurse
}

Write-Host "==> Copiando SDK real para vendor/faustinopsy/ton-php ..."
Copy-Item $sdkSrc $vendorTon -Recurse

# Remove vendor do sdk (nao precisamos das dependencias dev dele em producao)
$sdkVendor = "$vendorTon\vendor"
if (Test-Path $sdkVendor) { Remove-Item $sdkVendor -Recurse -Force }

# Remove pastas desnecessarias em producao
foreach ($dir in @("tests", "examples")) {
    $p = "$vendorTon\$dir"
    if (Test-Path $p) { Remove-Item $p -Recurse -Force }
}

Write-Host "==> Removendo .env de producao da saida (nao enviar pelo git/zip)..."
$envFile = "$dest\.env"
if (Test-Path $envFile) { Remove-Item $envFile -Force }

Write-Host ""
Write-Host "Deploy pronto em: $OutputDir"
Write-Host "Conteudo de vendor/faustinopsy/ton-php/src:"
Get-ChildItem "$vendorTon\src" | Select-Object Name
Write-Host ""
Write-Host "PROXIMOS PASSOS:"
Write-Host "  1. Copie o conteudo de deploy-output/ para sua hospedagem"
Write-Host "  2. Envie o .env separadamente via FTP/painel (nao commitar)"
Write-Host "  3. Certifique-se que os .htaccess estao no lugar correto"
