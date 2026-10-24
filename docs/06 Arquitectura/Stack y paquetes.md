---
tipo: arquitectura
estado: revisado
adr: ["[[ADR-015 Plataforma base]]", "[[ADR-016 Paquetes]]"]
---

# Stack y paquetes

## Base ([[ADR-015 Plataforma base]])
| Pieza | Versión / elección |
|---|---|
| PHP | 8.4 |
| Laravel | 12 |
| Livewire | **4**, con Alpine.js |
| CSS | Tailwind CSS con **componentes propios** (sin kit de UI) |
| Base de datos | **PostgreSQL 17** |
| Caché y colas | **Redis 7** + **Laravel Horizon** |
| Sesiones | **PostgreSQL** (tabla `sessions`), para listarlas y cerrarlas en remoto ([[RNF01]]) |
| Tiempo real | **Laravel Reverb** + Echo ([[ADR-010 Notificaciones en tiempo real]]) |

## Paquetes ([[ADR-016 Paquetes]])
| Necesidad | Paquete | RF / RNF |
|---|---|---|
| Inicio de sesión con Google | `laravel/socialite` | [[RF01]] |
| Google Calendar | `google/apiclient` (solo Calendar) | [[RF21]] |
| Roles y permisos | `spatie/laravel-permission` | [[RF03]] |
| Token de dispositivo | **Sin paquete**: `random_bytes(32)`, SHA-256 y cookie `device_token` ([[ADR-045 Token de dispositivo]]) | [[RF27]], [[RF20]] |
| Auditoría | **Triggers de PostgreSQL** + `App\Support\DbContext` (sin paquete) | [[RF05]], [[RNF02]], [[ADR-027 Base de datos híbrida]] |
| Extensiones de PostgreSQL | `citext`, `btree_gist` | [[Modelo entidad-relación]] |
| 2FA de la cuenta de emergencia | `pragmarx/google2fa` | [[ADR-007 Inicio de sesión con Google]] |
| Excel (importar y exportar) | `maatwebsite/excel` | [[RF04]], [[RF19]], [[RF21]], [[RF25]] |
| PDF | `barryvdh/laravel-dompdf` | [[RF17]], [[RF25]] |
| Respaldos | `spatie/laravel-backup` | [[RNF04]] |
| Sanitizar HTML | `mews/purifier` (HTMLPurifier) | [[RF11]], [[RF30]] |
| QR | `chillerlan/php-qrcode` (genera el SVG en el servidor; la pantalla del docente pide un token nuevo cada 10 s) | [[RF20]], [[ADR-028 QR rotativo]] |
| Escaneo del QR | Cámara nativa del teléfono: el QR es una URL firmada, no hace falta un lector en JS | [[RF20]] |
| Zip de carpetas | `ZipStream-PHP` (streaming, sin archivo temporal) | [[RF11]] |
| Calidad | `pestphp/pest`, `pest-plugin-browser`, `larastan/larastan`, `laravel/pint` | [[ADR-013 Pruebas con Pest]] |

> [!warning] Interfaz propia
> Sin kit de UI, la **accesibilidad WCAG 2.1 AA** ([[RNF05]]) recae en el equipo: foco visible, roles ARIA en modales y acordeones, contraste y navegación con teclado. Se recomienda una carpeta `resources/views/components/ui` con componentes Blade reutilizables y probarla con axe.
