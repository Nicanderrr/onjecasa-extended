$prefix = (Join-Path $PSScriptRoot 'runtime').TrimEnd('\') + '\'
$processes = @(Get-CimInstance Win32_Process | Where-Object { $_.ExecutablePath -and $_.ExecutablePath.StartsWith($prefix, [StringComparison]::OrdinalIgnoreCase) })
if ($processes.Count -gt 0) { exit 1 }
exit 0
