---
tipo: calidad
estado: revisado
rnf: ["[[RNF07]]", "[[RNF10]]", "[[RNF03]]", "[[RNF14]]"]
adr: ["[[ADR-013 Pruebas con Pest]]"]
---

# Estrategia de pruebas

Decidida el 10/10/2026 ([[ADR-013 Pruebas con Pest]]).

## Pirámide
```mermaid
flowchart TB
  B["Navegador · Pest Browser + Playwright<br/>5 flujos críticos"]
  F["Feature · Pest<br/>HTTP, Livewire, Services, colas"]
  U["Unit · Pest<br/>cálculos y reglas de negocio"]
  A["Arquitectura · Pest arch()<br/>reglas de capas"]
  B --> F --> U
  A -.-> U
```

| Nivel | Qué prueba | Herramienta | Cuándo corre |
|---|---|---|---|
| **Unit** | Lógica pura: nota final con ponderación y redondeo, % de asistencia, suma de tiempos del reporte de Meet, penalización por tardanza, extracción aleatoria de preguntas, validación de GPS y vigencia del QR | Pest | Cada push |
| **Feature** | Rutas, componentes Livewire con su validación, Services con permiso y alcance por rol, jobs, notificaciones y eventos | Pest + `Livewire::test()` | Cada push |
| **Arquitectura** | Los controladores no usan Eloquent directo, los modelos no dependen de Livewire, no hay `dd()` ni `env()` fuera de config, **no existen clases Policy ni Gates** (salvo el Gate `viewHorizon` en `HorizonServiceProvider`) | Pest `arch()` | Cada push |
| **Navegador** | Los 5 flujos críticos de punta a punta | Pest Browser (Playwright) | PR a `test` y a `main` |
| **Carga** | 500 usuarios ([[RNF03]]) y 100 exámenes simultáneos ([[RNF10]]) | k6. Ver [[Pruebas de carga]] | Antes de cada release, contra `test` |
| **Estático** | Estilo PSR-12 y tipos | Pint + Larastan nivel 5 | Cada push |

## Flujos críticos en navegador
1. Inicio de sesión con Google: dominio válido, dominio rechazado y usuario no registrado ([[RF01]]).
2. Asistencia con QR: éxito, token rotado, sesión vencida, límite de intentos, fuera del área y dispositivo no autorizado ([[RF20]]).
3. Entrega de tarea: a tiempo, en gracia y rechazada ([[RF15]]).
4. Cuestionario con corte de red y reconexión sin pérdida ([[RF16]], [[RNF10]]).
5. Subida del reporte de Meet con filas sin asociar ([[RF21]]).

## Reglas
- **Cobertura mínima de 70 %**, que **bloquea el merge**: `pest --coverage --min=70`, con PCOV en la CI ([[RNF07]]).
- Cada criterio de aceptación de un RF tiene al menos un caso en [[Casos de prueba]].
- Todo defecto corregido lleva una prueba de regresión que lo reproduce.
- Los datos de prueba salen de factories y seeders; nunca de datos reales de estudiantes.

## Servicios externos simulados
| Servicio | Cómo se simula |
|---|---|
| Google (inicio de sesión) | `Socialite::shouldReceive()` con usuarios falsos de distintos dominios y `hd` |
| Google Calendar | Una interfaz `CalendarGateway` con implementación falsa en las pruebas |
| Correo | `Mail::fake()` / `Notification::fake()` |
| Colas y eventos | `Queue::fake()` / `Event::fake()` |
| Reverb | `Event::fake()` sobre los eventos broadcast |
| WebAuthn | Credenciales de prueba generadas por el paquete; en navegador, el autenticador virtual de Playwright |
| Almacenamiento | `Storage::fake()` |
| Reloj (rotación de 10 s, vigencia de la sesión, código de 30 s, cierres) | `$this->travel()` / `Carbon::setTestNow()` |
| GPS | Coordenadas inyectadas en la petición |

## Base de datos de pruebas
**PostgreSQL 17**, base `lms_test` ([[ADR-027 Base de datos híbrida]], que reemplaza la decisión inicial de SQLite en memoria).

| Suite | Base de datos |
|---|---|
| Unit, Arch | Ninguna (lógica pura y reglas de arquitectura) |
| Feature, Browser | PostgreSQL `lms_test` con `RefreshDatabase`: migraciones, restricciones, triggers y RLS reales |

- **Local:** el servicio `postgres` de `docker-compose.dev.yml` crea `lms` y `lms_test`.
- **CI:** servicio `postgres:17` en GitHub Actions ([[Flujo de ramas y CI]]).
- Las pruebas de auditoría verifican que una escritura sin actor (`app.user_id`) falle con `AC900` y que el Jefe no vea filas de otro departamento.
