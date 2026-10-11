---
tipo: arquitectura
estado: revisado
adr: ["[[ADR-017 Código modular por dominio]]"]
rnf: ["[[RNF06]]", "[[RNF07]]"]
---

# Estructura del código

Esta estructura ya está creada en el repositorio, con un `.gitkeep` en cada carpeta vacía. Cada uno de los 9 módulos tiene `Models`, `Services`, `Livewire`, `Jobs`, **`Events`**, **`Listeners`** y **`Notifications`**.

El código se organiza **por módulo de dominio** ([[ADR-017 Código modular por dominio]]): un módulo por cada nota de `05 Módulos/`.

```
app/
├── Modules/
│   ├── Identidad/            → [[Identidad y acceso]]
│   │   ├── Models/           Usuario, StudentDevice, LoginLog
│   │   ├── Services/         GoogleLoginService, DispositivoService
│   │   ├── Livewire/         clases de los componentes (clase + vista); validan el formato en la propia clase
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
├── Support/                  Utilidades transversales: Alcance (autorización), Geo, Redondeo, Hora del servidor
└── Providers/                Un ServiceProvider por módulo carga sus rutas, políticas y eventos
resources/views/
├── components/ui/            Botón, modal, acordeón, tabla… (Tailwind propio)
└── modules/<modulo>/         vistas Blade de los componentes del módulo, en minúsculas
resources/ayuda/              Manuales para /ayuda ([[Ayuda en la app]])
database/migrations/          Globales (Laravel exige una sola carpeta; los nombres llevan el prefijo del módulo)
tests/
├── Unit/<Modulo>/  Feature/<Modulo>/  Browser/  Arch/
└── load/                     Scripts k6
```

## Componentes Livewire: clase + vista
Livewire 4 crea por defecto componentes de un solo archivo. En este proyecto **siempre son de clase + vista** (`config/livewire.php` → `make_command.type = 'class'`, sin ⚡):
- **Clase:** `app/Modules/<Modulo>/Livewire/SesionQr.php`. Tiene las propiedades, la validación (`#[Validate]` / `$this->validate()`) y llama al Service.
- **Vista:** `resources/views/modules/<modulo>/sesion-qr.blade.php`, solo Blade y Tailwind.
- **Registro:** en el ServiceProvider del módulo, `Livewire::component('asistencia.sesion-qr', SesionQr::class)`. Se crea en H0.
- `php artisan make:livewire` genera la clase y la vista en `app/Livewire` y `resources/views/livewire`; después se mueven al módulo.

## Patrones (RNF07)
| Patrón | Dónde | Ejemplo |
|---|---|---|
| **Service Layer** | Toda regla de negocio | `AsistenciaQrService::registrar()` |
| **Repository** | Solo donde haya consultas complejas o reutilizadas | `ReporteAsistenciaRepository` |
| **Observer** | Auditoría, finalización automática, recálculo de notas y alertas | `RegistroAsistenciaObserver` dispara la alerta de inasistencias |
| **Alcance en el Service** | Autorización: permiso de spatie + filtro por alcance ([[ADR-026 Autorización sin Policies]]) | `$this->alcance->exigir($usuario, 'contenidos.ver')->aplicar($query, $usuario)` |
| **Gateway** | Servicios externos, reemplazables en las pruebas | `CalendarGateway`, `MeetReportParser` |

## Reglas de arquitectura (Pest `arch()`)
- Un módulo usa a otro solo por sus Services o Events, nunca por sus modelos internos.
- Livewire no llama a Eloquent para escribir: delega en un Service.
- No hay `env()` fuera de `config/`.
