@echo off
setlocal EnableExtensions
title 音乐遥控器 · 停止服务

set "PORT=8090"
set "KILLED="

for /f "tokens=5" %%p in ('netstat -ano ^| findstr /r /c:":%PORT% .*LISTENING"') do (
    taskkill /f /pid %%p >nul 2>nul
    set "KILLED=1"
)

if defined KILLED (
    echo  服务已停止。
) else (
    echo  服务当前没有在运行。
)
ping -n 3 127.0.0.1 >nul
exit /b 0
