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
| Passkey del teléfono | `laragear/webauthn` | [[RF27]], [[RF20]] |
| Auditoría | `owen-it/laravel-auditing` | [[RF05]], [[RNF02]] |
| 2FA de la cuenta de emergencia | `pragmarx/google2fa` | [[ADR-007 Inicio de sesión con Google]] |
| Excel (importar y exportar) | `maatwebsite/excel` | [[RF04]], [[RF19]], [[RF21]], [[RF25]] |
| PDF | `barryvdh/laravel-dompdf` | [[RF17]], [[RF25]] |
| Respaldos | `spatie/laravel-backup` | [[RNF04]] |
| Sanitizar HTML | `mews/purifier` (HTMLPurifier) | [[RF11]], [[RF30]] |
| QR | `chillerlan/php-qrcode` (genera el SVG del QR en el servidor) | [[RF20]] |
| Escaneo del QR | Cámara nativa del teléfono: el QR es una URL firmada, no hace falta un lector en JS | [[RF20]] |
| Zip de carpetas | `ZipStream-PHP` (streaming, sin archivo temporal) | [[RF11]] |
| Calidad | `pestphp/pest`, `pest-plugin-browser`, `larastan/larastan`, `laravel/pint` | [[ADR-013 Pruebas con Pest]] |

> [!warning] Interfaz propia
> Sin kit de UI, la **accesibilidad WCAG 2.1 AA** ([[RNF05]]) recae en el equipo: foco visible, roles ARIA en modales y acordeones, contraste y navegación con teclado. Se recomienda una carpeta `resources/views/components/ui` con componentes Blade reutilizables y probarla con axe.
