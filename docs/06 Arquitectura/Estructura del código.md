---
tipo: arquitectura
estado: revisado
adr: ["[[ADR-017 Código modular por dominio]]"]
rnf: ["[[RNF06]]", "[[RNF07]]"]
---

# Estructura del código

Esta estructura ya está creada en el repositorio, con un `.gitkeep` en cada carpeta vacía. Cada uno de los 9 módulos tiene `Models`, `Services`, `Livewire`, `Policies`, `Http/Requests`, `Jobs`, **`Events`**, **`Listeners`** y **`Notifications`**.

El código se organiza **por módulo de dominio** ([[ADR-017 Código modular por dominio]]): un módulo por cada nota de `05 Módulos/`.

```
app/
├── Modules/
│   ├── Identidad/            → [[Identidad y acceso]]
│   │   ├── Models/           Usuario, StudentDevice, LoginLog
│   │   ├── Services/         GoogleLoginService, DispositivoService
│   │   ├── Livewire/         componentes de pantalla
│   │   ├── Policies/
│   │   ├── Http/Requests/
│   │   ├── Jobs/             ImportarUsuariosJob
│   │   ├── Events/           eventos de dominio (p. ej. AsistenciaRegistrada)
│   │   ├── Listeners/
│   │   ├── Notifications/    notificaciones de Laravel del módulo (database, broadcast, mail)
│   │   └── routes.php        (se agrega con el ServiceProvider del módulo)
│   ├── Academica/            → [[Gestión académica]]
│   ├── Contenidos/           → [[Contenidos]]
│   ├── Evaluaciones/         → [[Actividades y evaluaciones]]
│   ├── Calificaciones/       → [[Calificaciones y progreso]]
│   ├── Asistencia/           → [[Asistencia]]
│   ├── Comunicacion/         → [[Comunicación y notificaciones]]
│   ├── Reportes/             → [[Dashboards y reportes]]
│   └── Auditoria/            → [[Auditoría]]
├── Support/                  Utilidades transversales (Geo, Redondeo, Hora del servidor)
└── Providers/                Un ServiceProvider por módulo carga sus rutas, políticas y eventos
resources/views/
├── components/ui/            Botón, modal, acordeón, tabla… (Tailwind propio)
└── modules/<modulo>/         una carpeta por módulo, en minúsculas
resources/ayuda/              Manuales para /ayuda ([[Ayuda en la app]])
database/migrations/          Globales (Laravel exige una sola carpeta; los nombres llevan el prefijo del módulo)
tests/
├── Unit/<Modulo>/  Feature/<Modulo>/  Browser/  Arch/
└── load/                     Scripts k6
```

## Patrones (RNF07)
| Patrón | Dónde | Ejemplo |
|---|---|---|
| **Service Layer** | Toda regla de negocio | `AsistenciaQrService::registrar()` |
| **Repository** | Solo donde haya consultas complejas o reutilizadas | `ReporteAsistenciaRepository` |
| **Observer** | Auditoría, finalización automática, recálculo de notas y alertas | `RegistroAsistenciaObserver` dispara la alerta de inasistencias |
| **Policy** | Autorización por rol y alcance | `SeccionPolicy::verContenido()` |
| **Gateway** | Servicios externos, reemplazables en las pruebas | `CalendarGateway`, `MeetReportParser` |

## Reglas de arquitectura (Pest `arch()`)
- Un módulo usa a otro solo por sus Services o Events, nunca por sus modelos internos.
- Livewire no llama a Eloquent para escribir: delega en un Service.
- No hay `env()` fuera de `config/`.
