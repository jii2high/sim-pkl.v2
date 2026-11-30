# SIM PKL: create local databases and least-privilege accounts.
# Idempotent: safe to re-run, rotates the passwords of both accounts.
# Usage: pwsh deploy/scripts/setup-db-users.ps1 [-MySqlRootUser root] [-MySqlRootPassword '']
param(
    [string]$MySqlRootUser = 'root',
    [string]$MySqlRootPassword = ''
)

$ErrorActionPreference = 'Stop'

$repoRoot = Split-Path -Parent (Split-Path -Parent $PSScriptRoot)
$sqlPath = Join-Path $PSScriptRoot 'setup-db-users.sql'
$mysqlCandidates = @(
    'mysql',
    'D:\dev\Laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysql.exe'
)
$mysql = $mysqlCandidates |
    Where-Object { Get-Command $_ -ErrorAction SilentlyContinue } |
    Select-Object -First 1

if (-not $mysql) {
    throw 'mysql client not found. Add it to PATH or install Laragon MySQL 8.4.'
}

function New-Password([int]$Length = 32) {
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789'
    -join (1..$Length | ForEach-Object { $alphabet[(Get-Random -Maximum $alphabet.Length)] })
}

$migratePassword = New-Password
$appPassword = New-Password

$sql = Get-Content $sqlPath -Raw
$sql = $sql.Replace('{{MIGRATE_PASSWORD}}', $migratePassword).Replace('{{APP_PASSWORD}}', $appPassword)

$mysqlArgs = @('-u', $MySqlRootUser)
if ($MySqlRootPassword) {
    $mysqlArgs += "-p$MySqlRootPassword"
}

$sql | & $mysql @mysqlArgs
if ($LASTEXITCODE -ne 0) {
    throw "mysql exited with code $LASTEXITCODE"
}

Write-Output 'Databases sim_pkl and sim_pkl_test are ready.'
Write-Output 'Add these lines to .env (values are secret, do not commit):'
Write-Output ''
Write-Output "DB_USERNAME=sim_app"
Write-Output "DB_PASSWORD=$appPassword"
Write-Output "DB_MIGRATE_USERNAME=sim_migrate"
Write-Output "DB_MIGRATE_PASSWORD=$migratePassword"
