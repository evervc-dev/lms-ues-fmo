---
tipo: adr
id: ADR-016
estado: aceptada
fecha: 2026-10-10
afecta: ["[[Stack y paquetes]]", "[[RF05]]", "[[RF27]]", "[[RF25]]", "[[RNF04]]"]
fuentes: []
---

# ADR-016 · Paquetes principales e interfaz

> [!note] Actualizada por [[ADR-027 Base de datos híbrida]]
> La auditoría la hacen **triggers de PostgreSQL**; `owen-it/laravel-auditing` ya no se usa.

> [!note] WebAuthn reemplazado parcialmente por [[ADR-045 Token de dispositivo]]
> El dispositivo del estudiante usa un token propio; `laragear/webauthn` ya no se usa.

## Decisión
*Decidido por el equipo el 10/10/2026:*

| Necesidad | Elección |
|---|---|
| WebAuthn | `laragear/webauthn` |
| Auditoría | `owen-it/laravel-auditing` |
| Excel y PDF | `maatwebsite/excel` + `barryvdh/laravel-dompdf` |
| Respaldos | `spatie/laravel-backup` |
| Interfaz | **Livewire + Tailwind con componentes propios**, sin kit de UI |

Los paquetes de apoyo (Socialite, google/apiclient, google2fa, HTMLPurifier, php-qrcode, ZipStream) se listan en [[Stack y paquetes]] como propuesta técnica.

## Consecuencias
- La accesibilidad WCAG 2.1 AA de los componentes propios es responsabilidad del equipo ([[RNF05]]).
