---
tipo: arquitectura
estado: revisado
rnf: ["[[RNF01]]", "[[RNF02]]", "[[RNF08]]"]
---

# Seguridad

| Amenaza / requisito | Control |
|---|---|
| Acceso con cuentas ajenas | Solo Google `@ues.edu.sv`, validado en el servidor; sin autorregistro ([[ADR-007 Inicio de sesión con Google]]) |
| Sesiones | En PostgreSQL; expiran a los 30 min; cookie `Secure`, `HttpOnly` y `SameSite=Lax`; regenerada al entrar; listado y cierre remoto desde el perfil |
| Autorización | spatie/permission (middleware `permission:` + `can()` en el Service) y alcance aplicado en el Service con `App\Support\Alcance`; **sin Policies ni Gates**, salvo el Gate `viewHorizon` del panel de Horizon ([[ADR-026 Autorización sin Policies]]); se prueba por rol ([[Matriz RBAC]]) |
| CSRF / XSS / inyección SQL | Token CSRF de Laravel; escape de Blade; HTMLPurifier en el editor y los foros; Eloquent parametrizado |
| Fraude de asistencia | QR de 15 min + GPS en el área + WebAuthn del dispositivo + un registro por sesión ([[Flujo Asistencia con QR]]) |
| Fuerza bruta | Rate limit en el inicio de sesión de emergencia, en las claves de matrícula (5 intentos / 15 min) y en los códigos temporales |
| Archivos | Lista blanca de extensiones y MIME real; tamaño máximo; nombre aleatorio; fuera de la carpeta pública; URL firmada temporal |
| Secretos | `.env` fuera del repo; tokens de Google cifrados; `APP_KEY` rotable |
| Auditoría inmutable | owen-it/laravel-auditing; rol de PostgreSQL **sin UPDATE ni DELETE** sobre `audits` y `login_logs` ([[RNF02]]) |
| Transporte | HTTPS obligatorio + HSTS; WSS para Reverb |
| Cabeceras | CSP, `X-Frame-Options: DENY`, `Referrer-Policy`, `Permissions-Policy` (`geolocation=(self)`, `camera=()`) |
| Cuenta de emergencia | Contraseña + TOTP, ruta oculta, custodia dividida ([[Operación - Cuenta de emergencia]]) |
| Datos personales | Mínimos necesarios; las coordenadas GPS se guardan solo en el registro de asistencia; la retención se define con la UES |

## Inmutabilidad de la auditoría en PostgreSQL
```sql
REVOKE UPDATE, DELETE, TRUNCATE ON audits, login_logs FROM lms_app;
GRANT INSERT, SELECT ON audits, login_logs TO lms_app;
```
La aplicación se conecta con el rol `lms_app`; las migraciones corren con otro rol, `lms_owner`.
