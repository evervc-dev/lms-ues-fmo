# LMS UES FMO

Plataforma LMS para Ingeniería de Sistemas Informáticos de la Universidad de El Salvador, Facultad Multidisciplinaria de Oriente.
Laravel 12 · Livewire 4 · PostgreSQL 17 · Redis + Horizon · Reverb.

## Documentación
Toda la documentación (requisitos, decisiones, arquitectura, datos, flujos, calidad, manuales y plan) está en **[`docs/`](docs/00%20Inicio.md)**, un vault de Obsidian: abra la carpeta `docs/` como vault.

- Inicio: `docs/00 Inicio.md`
- Plan de desarrollo: `docs/00 Plan de desarrollo.md`
- Entorno de pruebas (Docker completo): **[`SETUP-LMS.md`](SETUP-LMS.md)**
- Instalación para desarrollo nativo: `docs/12 Desarrollo/Setup del entorno.md`
- IA (modo orquesta + Laravel Boost): `docs/12 Desarrollo/Directrices de IA.md`

## Arranque rápido
Para levantar el entorno de pruebas en local (sin instalar PHP, Composer ni Bun), siga la guía en **[`SETUP-LMS.md`](SETUP-LMS.md)** (pila completa en Docker con PostgreSQL 17, Redis, Horizon, Reverb y Mailpit).

```powershell
Copy-Item docker\.env.example docker\.env   # Linux/macOS: cp docker/.env.example docker/.env
docker compose --project-directory . -f docker/compose.yml -f docker/compose.local.yml --env-file docker/.env up -d --build
```

Para desarrollo nativo con recarga en caliente, consulte `docs/12 Desarrollo/Setup del entorno.md`.

## Trabajo
Las tareas, defectos e hitos se gestionan en **OpenProject** (`OP#<ID>` en commits y PR). Ramas: `<modulo>-rfxx-<corto>` (p. ej. `asistencia-rf20-qr`) desde `test` → PR a `test` → PR a `main`.
