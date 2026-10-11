---
tipo: desarrollo
estado: revisado
adr: ["[[ADR-025 OpenProject como gestor del trabajo]]"]
---

# OpenProject

**OpenProject es la fuente de verdad del trabajo:** tareas, hitos, defectos, horas y estado ([[ADR-025 OpenProject como gestor del trabajo]]). GitHub Issues y Projects **no se usan**.

## Instancia del proyecto
| Dato | Valor |
|---|---|
| URL | `https://project-api.drippshop.store` (OpenProject 15.5, detrás de Cloudflare) |
| Proyecto | **Plataforma LMS Académica**, identificador `plataforma-lms-academica` (id 4) |
| Desarrollo | Summary task **«Fase 4: Desarrollo del sistema»** (OP#356), junto a las fases 1–3 académicas |
| Base técnica | OP#368 |
| Carga inicial | 10/10/2026: 157 paquetes (1 fase, 2 hitos, 9 épicas, 33 features, 112 tareas), 5 versiones H0–H4 y 66 relaciones *follows* |
| ID por RF | Propiedad `op` de cada RF del vault (p. ej. RF20 → `op: 449`) |
| Campos personalizados | **No existen** en esta instancia: el equipo, el módulo, el hito y la rama van en la descripción de cada paquete. Si se crean después, el script los usará |
| Versión «Sprint 1» | Preexistente; no se usa en el desarrollo |

> [!note] Cloudflare
> El servidor rechaza el *User-Agent* por defecto de Python (error 1010). El script envía `lms-ues-openproject/1.0`.

## Quién es dueño de qué
| Dato | Dónde |
|---|---|
| Qué se construye: RF, criterios, ADR, ER, flujos | Vault (`docs/`) |
| Tareas, asignación, fechas, hitos, horas, estado, **defectos** | **OpenProject** |
| Código, PR, revisiones, CI | GitHub, con `OP#<ID>` |

## Configuración (admin, edición Community)
### 1. Proyecto
- Cree el proyecto **«LMS UES»** con el identificador `lms-ues`.
- Módulos: Paquetes de trabajo, **Gantt**, **Versiones**, Tableros, **Control de tiempo**, Wiki (opcional) y **GitHub**.
- Miembros: cree los grupos **Equipo 1** a **Equipo 5** y agréguelos al proyecto con el rol *Member*. Los líderes, con el rol *Project admin*.

### 2. Tipos (Administración → Paquetes de trabajo → Tipos)
Active en el proyecto: **Epic**, **Feature**, **Task**, **Bug** y **Milestone**. Vienen en la instalación por defecto; si su instancia está en español, el script también reconoce Épica, Funcionalidad, Tarea, Error e Hito.

| Tipo | Uso |
|---|---|
| Epic | Un módulo del vault (9) |
| Feature | Un RF (32) + «BASE · Base técnica» |
| Task | Back / Front / Test de cada RF, tareas de la base, widgets y reportes por equipo |
| Bug | Defectos, hijos del Feature del RF |
| Milestone | «Congelado del desarrollo» (18/11) y «Entrega LMS» (25/11) |

### 3. Campos personalizados (Administración → Campos personalizados → Paquetes de trabajo)
| Nombre exacto | Formato | Valores | Tipos |
|---|---|---|---|
| **RF** | Texto | p. ej. `RF20` | Epic, Feature, Task, Bug |
| **Módulo** | Lista | Los 9 módulos del vault, con sus nombres exactos | Epic, Feature, Task, Bug |
| **Equipo** | Lista | Equipo 1, Equipo 2, Equipo 3, Equipo 4, Equipo 5 | Epic, Feature, Task, Bug |

Marque los tres como «para todos los proyectos» o actívelos en el proyecto `lms-ues`.

### 4. Estados y flujo (Administración → Paquetes de trabajo → Estados / Flujo)
```mermaid
stateDiagram-v2
  state "Nuevo" as Nuevo
  state "En progreso" as EnProgreso
  state "En revisión" as EnRevision
  state "En test" as EnTest
  state "Cerrado" as Cerrado
  state "Rechazado" as Rechazado
  [*] --> Nuevo
  Nuevo --> EnProgreso: se toma la tarea
  EnProgreso --> EnRevision: PR abierto a test (OP#id)
  EnRevision --> EnProgreso: cambios pedidos
  EnRevision --> EnTest: merge a test
  EnTest --> Cerrado: regresión y verificación OK
  EnTest --> EnProgreso: falla en test
  Nuevo --> Rechazado
```

### 5. Prioridades
| Del vault | En OpenProject |
|---|---|
| Alta, Media-Alta | High |
| Media | Normal |
| Severidad de bug Crítica / Alta / Media / Baja | Immediate / High / Normal / Low |

### 6. Integración con GitHub
1. En OpenProject: *Administración → GitHub*, o el módulo GitHub del proyecto, y siga las instrucciones para el **webhook**.
2. En GitHub: *Settings → Webhooks* del repositorio, con la URL y el secreto que indica OpenProject, eventos **Pull requests** y **Check runs**.
3. Desde entonces, un PR o commit que contenga `OP#123` aparece en la pestaña **GitHub** del paquete de trabajo 123, con su estado y la CI.

### 7. Vistas recomendadas
- **Gantt** de todo el proyecto, filtrado por tipo Feature y Milestone: la ruta crítica del [[00 Plan de desarrollo]].
- **Un tablero o lista por equipo**: filtro `Equipo = Equipo N`, agrupado por estado.
- **Bugs abiertos** agrupados por prioridad.
- **Por hito**: agrupado por versión.

## Carga inicial desde el vault
Script: `scripts/openproject.py` ([[Plantilla del repositorio]]). Solo usa la biblioteca estándar de Python 3.

```bash
export OP_URL="https://openproject.su-dominio"      # Windows: $env:OP_URL="..."
export OP_TOKEN="<token>"                           # Mi cuenta → Tokens de acceso → API
export OP_PROYECTO="plataforma-lms-academica"
export LMS_VAULT="docs"

python scripts/openproject.py cargar --dry-run      # se conecta, solo lee, y muestra qué crearía
python scripts/openproject.py cargar                # crea lo que falta
```
Crea:
- 5 versiones (H0 a H4) y 2 milestones.
- 9 épicas, una por módulo.
- La Feature «Base técnica» con 8 tareas.
- 32 Features de RF, cada una con sus tareas Back, Front y Test. Test lleva como checklist los IDs `CP-RFxx-NN`.
- 8 tareas transversales de paneles y reportes.
- Relaciones **follows** según la propiedad `depende` de cada RF, y todas siguen a la Base.

Las fechas se fijan con *scheduleManually* para que las relaciones no las muevan.

> [!tip] Es idempotente
> Si se agrega un RF o cambia una dependencia en el vault, vuelva a correr `cargar`: solo crea lo que falta. **No borra ni modifica** lo existente; eso se hace en OpenProject.

## Uso diario
| Acción | Cómo |
|---|---|
| Tomar una tarea | Asígnesela y póngala en *En progreso* |
| Rama | La de la propiedad `rama` del RF, p. ej. `asistencia-rf20-qr`; también va en la descripción del Feature |
| Commits y PR | Incluyen `OP#123`; título del PR: `RF20 · Validación GPS (OP#123)` |
| Cambiar estado (personas o IA) | En la interfaz, o `python scripts/openproject.py estado 123 "En test"` |
| Comentar el avance (IA) | `python scripts/openproject.py comentar 123 "CP-RF20-01..04 pasan; falta WebAuthn"` |
| Reportar un defecto | En OpenProject, tipo Bug, o `python scripts/openproject.py bug --rf RF20 --titulo "QR acepta fuera del área" --severidad Alta` |
| Registrar horas | Control de tiempo en el paquete de trabajo (opcional, recomendado) |

> [!warning] Por verificar en su instancia
> El script usa la API v3 estándar. Antes de la carga real, corra `cargar --dry-run` con `OP_URL` definido: solo hace lecturas y muestra qué crearía. Si su versión de OpenProject nombra distinto algún tipo o estado, ajuste las listas `TIPOS` o el nombre del estado.
