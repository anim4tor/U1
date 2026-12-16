$ErrorActionPreference = "SilentlyContinue"
[Console]::OutputEncoding = [System.Text.Encoding]::UTF8
$file = Join-Path (Split-Path -Parent $PSScriptRoot) "logs\review-comments.json"

function Check-ResolveQueue {
    if (-not (Test-Path -LiteralPath $file)) { return $false }
    $raw = Get-Content -LiteralPath $file -Raw -Encoding UTF8
    if ([string]::IsNullOrWhiteSpace($raw)) { return $false }
    $json = $raw | ConvertFrom-Json
    if ($null -eq $json) { return $false }
    if ($json.agentStatus -eq "queued") {
        $json.agentStatus = "working"
        $updated = $json | ConvertTo-Json -Depth 10
        [System.IO.File]::WriteAllText($file, $updated, (New-Object System.Text.UTF8Encoding($false)))
        $open = @($json.comments | Where-Object { $_.status -ne "resolved" })
        [Console]::WriteLine("REVIEW_RESOLVE_TRIGGERED: $($open.Count) open comment(s)")
        [Console]::WriteLine(($open | ConvertTo-Json -Depth 10))
        return $true
    }
    return $false
}

if (Check-ResolveQueue) { exit 0 }

$lastWrite = [DateTime]::MinValue
if (Test-Path -LiteralPath $file) {
    $lastWrite = (Get-Item -LiteralPath $file).LastWriteTimeUtc
}

while ($true) {
    Start-Sleep -Milliseconds 800
    if (Test-Path -LiteralPath $file) {
        $curWrite = (Get-Item -LiteralPath $file).LastWriteTimeUtc
        if ($curWrite -ne $lastWrite) {
            $lastWrite = $curWrite
            Start-Sleep -Milliseconds 80
            if (Check-ResolveQueue) { exit 0 }
        }
    }
}
