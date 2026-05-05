$ErrorActionPreference = 'Stop'

$root = Resolve-Path (Join-Path $PSScriptRoot '..')

Push-Location $root
try {
    composer run dev
} finally {
    Pop-Location
}
