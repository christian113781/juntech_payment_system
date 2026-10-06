@echo off
echo Starting Vite dev server and Laravel server...

start "Vite Dev Server" cmd /k "npm run dev -- --host 192.168.200.177"
start "Laravel Server" cmd /k "php artisan serve --host=192.168.200.177 --port=8000"

echo Both servers launching in separate windows.