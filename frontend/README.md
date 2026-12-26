# Slotly frontend

Vue 3 + TypeScript интерфейс сервиса Slotly.

## Запуск

Сначала запустите backend на `http://127.0.0.1:8000`.

```bash
npm install
npm run dev -- --host 127.0.0.1 --port 5173
```

Dev-сервер проксирует `/api` и `/sanctum` на backend. Откройте [http://127.0.0.1:5173](http://127.0.0.1:5173).

Сборка:

```bash
npm run build
```
