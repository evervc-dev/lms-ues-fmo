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
**SQLite en memoria por defecto, y PostgreSQL en la CI** ([[ADR-033 Migraciones adaptativas]]).

| Suite | Local (por defecto) | CI |
|---|---|---|
| Unit, Arch | Sin base de datos | Sin base de datos |
| Feature, Browser | SQLite `:memory:` con `RefreshDatabase` | Matriz: **SQLite** y **PostgreSQL 17** (`lms_test`) |

- Las pruebas de reglas propias de PostgreSQL (triggers, RLS, EXCLUDE, CHECK) usan `->skip(fn () => DB::connection()->getDriverName() !== 'pgsql', …)`. En SQLite se saltan; en la CI con PostgreSQL corren.
- Para correrlas en local con PostgreSQL: `DB_CONNECTION=pgsql DB_PORT=… DB_DATABASE=lms_test vendor/bin/pest tests/Feature`.
- Ejemplo vigente: `tests/Feature/Database/SchemaTest.php`, con tablas, únicos parciales, FK compuestas y vistas en ambos motores, y auditoría solo en PostgreSQL.
- Las escrituras de prueba en tablas auditadas usan `DbContext::system()`.
