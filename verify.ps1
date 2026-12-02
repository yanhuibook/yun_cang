<#
.SYNOPSIS
云仓项目 S4 全量闸门：php -l / PHPStan / 前端 build / 结构校验 / 契约校验 / HTTP 冒烟。
.DESCRIPTION
收集式执行：所有闸门跑完后汇总；任一 FAIL 退出码 1，全 PASS（可含 SKIP）退出码 0。
必须用 pwsh 运行，不用 powershell.exe。
#>
[CmdletBinding()]
param(
    [string]$ProjectRoot = $PSScriptRoot,
    [string]$ToolRepo = 'D:\software\vibe-fullstack-agent',
    [string]$Php = 'D:\wamp64\bin\php\php8.3.28\php.exe',
    [string]$SmokeBaseUrl = 'http://localhost:8000',
    [switch]$SkipSmoke
)

$ErrorActionPreference = 'Stop'
$results = [System.Collections.Generic.List[object]]::new()

function Add-Result {
    param(
        [Parameter(Mandatory = $true)][string]$Gate,
        [Parameter(Mandatory = $true)][ValidateSet('PASS', 'FAIL', 'SKIP')][string]$Status,
        [string]$Detail = ''
    )
    $results.Add([pscustomobject]@{ Gate = $Gate; Status = $Status; Detail = $Detail })
    $color = switch ($Status) { 'PASS' { 'Green' } 'FAIL' { 'Red' } default { 'Yellow' } }
    Write-Host ("[{0}] {1} - {2}" -f $Status, $Gate, $Detail) -ForegroundColor $color
}

function Get-Tail {
    param($Output, [int]$Lines = 20)
    if (-not $Output) { return '' }
    return (($Output | Select-Object -Last $Lines) -join "`n")
}

function Invoke-PhpLint {
    $excluded = '\\(vendor|node_modules|runtime|\.git|dist)(\\|$)'
    $files = @(Get-ChildItem -Path $ProjectRoot -Recurse -File -Filter '*.php' |
        Where-Object { $_.FullName -notmatch $excluded } |
        ForEach-Object { $_.FullName })
    $think = Join-Path $ProjectRoot 'think'
    if (Test-Path $think) { $files += $think }

    $failures = @()
    foreach ($file in $files) {
        $output = & $Php -l $file 2>&1
        $code = $LASTEXITCODE
        if ($code -ne 0) {
            $rel = $file.Substring($ProjectRoot.Length).TrimStart('\')
            $failures += ("{0}: {1}" -f $rel, (($output | Select-Object -Last 3) -join ' '))
        }
    }
    if ($failures.Count -gt 0) {
        Add-Result 'php -l' 'FAIL' ("{0}/{1} 文件失败`n  {2}" -f $failures.Count, $files.Count, ($failures -join "`n  "))
    } else {
        Add-Result 'php -l' 'PASS' ("{0} 个 PHP 文件语法通过" -f $files.Count)
    }
}

function Invoke-PhpStan {
    $phpstan = Join-Path $ProjectRoot 'vendor\bin\phpstan'
    if (-not (Test-Path $phpstan)) {
        Add-Result 'PHPStan' 'SKIP' 'vendor\bin\phpstan 不存在（需 composer install）'
        return
    }
    Push-Location $ProjectRoot
    try {
        $output = & $phpstan analyse --no-progress 2>&1
        $code = $LASTEXITCODE
    } finally {
        Pop-Location
    }
    if ($code -eq 0) {
        Add-Result 'PHPStan' 'PASS' 'level 7 无错误'
    } else {
        Add-Result 'PHPStan' 'FAIL' ("退出码 {0}`n{1}" -f $code, (Get-Tail $output))
    }
}

function Invoke-FrontendBuild {
    $admin = Join-Path $ProjectRoot 'resources\admin'
    Push-Location $admin
    try {
        $output = & npm run build 2>&1
        $code = $LASTEXITCODE
    } finally {
        Pop-Location
    }
    if ($code -eq 0) {
        $built = ($output | Select-String -Pattern 'built in').Line | Select-Object -Last 1
        Add-Result 'build' 'PASS' ("npm run build 成功（{0}）" -f $built.Trim())
    } else {
        Add-Result 'build' 'FAIL' ("退出码 {0}`n{1}" -f $code, (Get-Tail $output))
    }
}

function Invoke-StructureCheck {
    $script = Join-Path $ToolRepo 'scripts\validate-project.js'
    $output = & node $script $ProjectRoot 2>&1
    $code = $LASTEXITCODE
    if ($code -eq 0) {
        Add-Result '结构校验' 'PASS' 'validate-project.js 通过'
    } else {
        Add-Result '结构校验' 'FAIL' ("退出码 {0}`n{1}" -f $code, (Get-Tail $output))
    }
}

function Invoke-ContractCheck {
    $script = Join-Path $ToolRepo 'scripts\validate-contract.js'
    $src = Join-Path $ProjectRoot 'resources\admin\src'
    $output = & node $script $src 2>&1
    $code = $LASTEXITCODE
    if ($code -eq 0) {
        $summary = ($output | Select-String -Pattern '契约扫描').Line | Select-Object -Last 1
        Add-Result '契约校验' 'PASS' $summary.Trim()
    } else {
        Add-Result '契约校验' 'FAIL' ("退出码 {0}`n{1}" -f $code, (Get-Tail $output))
    }
}

function Invoke-Smoke {
    if ($SkipSmoke) {
        Add-Result 'HTTP 冒烟' 'SKIP' '-SkipSmoke'
        return
    }
    $uri = [uri]$SmokeBaseUrl
    $listening = Test-NetConnection -ComputerName $uri.Host -Port $uri.Port -InformationLevel Quiet -WarningAction SilentlyContinue
    if (-not $listening) {
        Add-Result 'HTTP 冒烟' 'SKIP' ("{0} 未监听（服务未启动）" -f $SmokeBaseUrl)
        return
    }
    $checks = @(
        @{ Path = '/favicon.svg'; Expected = '200' },
        @{ Path = '/favicon.ico'; Expected = '404' },
        @{ Path = '/admin/login'; Expected = '200' }
    )
    $failures = @()
    foreach ($check in $checks) {
        $url = $SmokeBaseUrl.TrimEnd('/') + $check.Path
        $actual = (& curl.exe -s -o NUL -w "%{http_code}" $url).Trim()
        if ($actual -ne $check.Expected) {
            $failures += ("{0}: 期望 {1}，实际 {2}" -f $check.Path, $check.Expected, $actual)
        }
    }
    if ($failures.Count -gt 0) {
        Add-Result 'HTTP 冒烟' 'FAIL' ($failures -join '; ')
    } else {
        Add-Result 'HTTP 冒烟' 'PASS' 'favicon.svg=200, favicon.ico=404, admin/login=200'
    }
}

Write-Host "S4 全量闸门：$ProjectRoot" -ForegroundColor Cyan
Invoke-PhpLint
Invoke-PhpStan
Invoke-FrontendBuild
Invoke-StructureCheck
Invoke-ContractCheck
Invoke-Smoke

Write-Host ''
$results | Format-Table -AutoSize | Out-String | Write-Host
$failed = @($results | Where-Object { $_.Status -eq 'FAIL' }).Count
if ($failed -gt 0) {
    Write-Host ("失败：{0} 个闸门未通过" -f $failed) -ForegroundColor Red
    exit 1
}
Write-Host '全部闸门通过（SKIP 项见上）' -ForegroundColor Green
exit 0
