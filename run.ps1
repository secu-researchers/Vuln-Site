$ErrorActionPreference = 'Stop'
Set-Location $PSScriptRoot
New-Item -Force -ItemType Directory storage | Out-Null
& .\.runtime\php.exe -n -d "extension_dir=$PSScriptRoot\.runtime\ext" -d extension=pdo_sqlite -d extension=mbstring -d "session.save_path=$PSScriptRoot\storage" -d display_errors=0 -d log_errors=1 @args
exit $LASTEXITCODE