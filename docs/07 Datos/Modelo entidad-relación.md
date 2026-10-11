---
tipo: datos
estado: revisado
adr: ["[[ADR-022 Convenciones del modelo de datos]]", "[[ADR-015 Plataforma base]]"]
rnf: ["[[RNF08]]", "[[RNF06]]"]
---

# Modelo entidad-relación

Modelo para PostgreSQL 17. Por decisión del equipo, el diccionario de datos es **solo este diagrama ER**: los campos al detalle se definen en las migraciones ([[ADR-022 Convenciones del modelo de datos]]).

## Convenciones
| Tema | Regla |
|---|---|
| Nombres | Tablas y columnas en **español snake_case plural** (`registros_asistencia`). Las tablas de Laravel y de paquetes quedan en inglés: `users`, `sessions`, `notifications`, `audits`, `roles`, `permissions`, `webauthn_credentials`, `jobs` |
| Identificadores | PK `id bigint`. Las entidades que aparecen en URLs llevan además un `ulid` único: `secciones`, `recursos`, `actividades`, `entregas`, `intentos`, `sesiones_asistencia` y `exportaciones` |
| Fechas | `timestamptz` en **UTC**; la app muestra America/El_Salvador ([[RNF11]]) |
| Borrado lógico | **Solo** `unidades` y `recursos` (papelera de 30 días). Usuarios, asignaturas y secciones se desactivan con `activo=false`. Notas, asistencia y auditoría **nunca** se borran |
| Llaves foráneas | Todas con FK. `ON DELETE RESTRICT` por defecto: no se puede borrar una actividad con entregas o notas |
| Enumeraciones | `varchar` + `CHECK`, mapeadas a Enums de PHP |
| Ubicación | **No** se guardan coordenadas del estudiante: solo la distancia al área, la precisión y si estaba dentro |

## Vista general
```mermaid
erDiagram
  departamentos ||--o{ carreras : tiene
  carreras ||--o{ planes_estudio : tiene
  departamentos ||--o{ asignaturas : ofrece
  periodos_academicos ||--o{ secciones : contiene
  asignaturas ||--o{ secciones : "se dicta en"
  secciones ||--o{ horarios : tiene
  secciones ||--o{ computos : define
  secciones ||--o{ matriculas : tiene
  users ||--o{ matriculas : "se inscribe"
  secciones ||--o{ unidades : organiza
  unidades ||--o{ recursos : contiene
  secciones ||--o{ actividades : evalua
  actividades ||--o| tareas : "es una"
  actividades ||--o| cuestionarios : "es un"
  actividades ||--o{ calificaciones : recibe
  tareas ||--o{ entregas : recibe
  cuestionarios ||--o{ intentos : tiene
  secciones ||--o{ sesiones_asistencia : programa
  sesiones_asistencia ||--o{ registros_asistencia : registra
  sesiones_asistencia ||--o| videoconferencias : "virtual"
  users ||--o{ dispositivos_estudiante : registra
  secciones ||--o{ foros : tiene
  users ||--o{ audits : genera
```

## Identidad y acceso
```mermaid
erDiagram
  users {
    bigint id PK
    varchar carnet UK "nullable, p. ej. RR19118"
    varchar nombres
    varchar apellidos
    varchar email UK "CHECK termina en @ues.edu.sv"
    varchar google_sub UK "se vincula en el primer ingreso"
    boolean activo
    bigint carrera_id FK "estudiante y coordinador"
    bigint plan_id FK "estudiante"
    smallint ciclo "estudiante"
    bigint departamento_id FK "docente y jefe"
    text google_calendar_token "cifrado, OAuth del docente"
    boolean es_emergencia "una sola cuenta"
    varchar password "solo la cuenta de emergencia"
    text two_factor_secret "solo la cuenta de emergencia, cifrado"
  }
  historial_carreras {
    bigint id PK
    bigint user_id FK
    bigint carrera_id FK
    bigint plan_id FK
    date desde
    date hasta
  }
  login_logs {
    bigint id PK
    bigint user_id FK "nullable si no existe"
    varchar email
    inet ip
    text user_agent
    varchar resultado "exito, dominio, no_registrado, inactivo, emergencia"
    timestamptz created_at
  }
  dispositivos_estudiante {
    bigint id PK
    bigint user_id FK
    varchar webauthn_credential_id FK
    varchar estado "activo, revocado"
    timestamptz ultimo_uso_en
    timestamptz revocado_en
    bigint revocado_por FK
  }
  solicitudes_cambio_dispositivo {
    bigint id PK
    bigint user_id FK
    text motivo
    varchar justificacion_ruta "si hubo un cambio en 30 días"
    varchar estado "pendiente, aprobada, rechazada"
    bigint resuelta_por FK
    timestamptz resuelta_en
  }
  users ||--o{ historial_carreras : "cambia de carrera"
  users ||--o{ login_logs : intenta
  users ||--o{ dispositivos_estudiante : registra
  users ||--o{ solicitudes_cambio_dispositivo : solicita
  dispositivos_estudiante }o--|| webauthn_credentials : usa
  users }o--o{ roles : "model_has_roles (spatie)"
```

## Gestión académica
```mermaid
erDiagram
  departamentos {
    bigint id PK
    varchar nombre
  }
  carreras {
    bigint id PK
    bigint departamento_id FK
    varchar codigo UK
    varchar nombre
  }
  planes_estudio {
    bigint id PK
    bigint carrera_id FK
    varchar nombre "Plan 98, Plan 25"
  }
  asignaturas {
    bigint id PK
    varchar codigo UK
    varchar nombre
    text descripcion
    smallint creditos
    bigint departamento_id FK
    boolean activo
  }
  asignatura_plan {
    bigint asignatura_id FK
    bigint plan_id FK
    smallint ciclo "filtra la auto-matrícula"
  }
  prerrequisitos {
    bigint asignatura_id FK
    bigint requiere_id FK
  }
  periodos_academicos {
    bigint id PK
    varchar nombre
    date inicio
    date fin
    varchar estado "planificacion, horarios, asignacion, en_curso, cerrado"
    smallint semanas_cambio_grupo "por defecto 3"
  }
  computos_plantilla {
    bigint id PK
    bigint periodo_id FK
    smallint numero
    date inicio
    date fin
    decimal peso
  }
  aulas {
    bigint id PK
    varchar nombre
    smallint capacidad
  }
  secciones {
    bigint id PK
    char ulid UK
    bigint periodo_id FK
    bigint asignatura_id FK
    varchar codigo
    smallint cupo_min
    smallint cupo_max
    varchar clave_matricula_hash
    boolean activo
  }
  seccion_docente {
    bigint seccion_id FK
    bigint user_id FK
  }
  horarios {
    bigint id PK
    bigint seccion_id FK
    bigint periodo_id FK "copiado para el EXCLUDE"
    bigint aula_id FK
    smallint dia_semana
    int inicio_min "minutos desde 00:00"
    int fin_min
  }
  computos {
    bigint id PK
    bigint seccion_id FK
    smallint numero
    date inicio
    date fin
    decimal peso "copiado de la plantilla y ajustable"
  }
  matriculas {
    bigint id PK
    bigint seccion_id FK
    bigint user_id FK
    varchar estado "activa, retirada"
    varchar origen "manual, clave, importacion, cambio_grupo"
  }
  solicitudes_cambio_grupo {
    bigint id PK
    bigint matricula_id FK
    bigint seccion_destino_id FK
    text justificacion
    varchar estado "pendiente, aprobada, rechazada"
    bigint resuelta_por FK
  }
  clases_canceladas {
    bigint id PK
    varchar alcance "seccion, carrera, facultad"
    bigint seccion_id FK
    bigint carrera_id FK
    date fecha
    varchar tipo "cancelacion, cambio_modalidad"
    varchar modalidad_nueva
    text motivo
    varchar estado "solicitada, aprobada, rechazada"
    bigint aprobada_por FK
  }
  departamentos ||--o{ carreras : tiene
  carreras ||--o{ planes_estudio : tiene
  departamentos ||--o{ asignaturas : ofrece
  asignaturas ||--o{ asignatura_plan : "pertenece a"
  planes_estudio ||--o{ asignatura_plan : incluye
  asignaturas ||--o{ prerrequisitos : requiere
  periodos_academicos ||--o{ computos_plantilla : "por defecto"
  periodos_academicos ||--o{ secciones : contiene
  asignaturas ||--o{ secciones : "se dicta en"
  secciones ||--o{ seccion_docente : "impartida por"
  secciones ||--o{ horarios : tiene
  aulas ||--o{ horarios : ocupa
  secciones ||--o{ computos : define
  secciones ||--o{ matriculas : tiene
  matriculas ||--o{ solicitudes_cambio_grupo : genera
  secciones ||--o{ clases_canceladas : afecta
```

## Contenidos
```mermaid
erDiagram
  unidades {
    bigint id PK
    bigint seccion_id FK
    varchar titulo
    smallint orden
    timestamptz deleted_at "papelera de 30 días"
  }
  recursos {
    bigint id PK
    char ulid UK
    bigint unidad_id FK
    varchar tipo "archivo, carpeta, pagina, enlace, video"
    varchar titulo
    text descripcion
    varchar ruta_archivo
    text url
    text contenido_html "sanitizado"
    varchar modo_pdf "descarga, visor"
    varchar finalizacion "manual, automatica"
    jsonb regla_finalizacion "nota_minima, entrega, mensajes_foro, apertura"
    smallint orden
    timestamptz deleted_at "papelera de 30 días"
  }
  archivos_carpeta {
    bigint id PK
    bigint recurso_id FK
    varchar ruta
    varchar nombre
    bigint bytes
  }
  accesos_recurso {
    bigint id PK
    bigint recurso_id FK
    bigint user_id FK
    varchar tipo "apertura, descarga"
    int segundos "tiempo con la pestaña visible"
    timestamptz created_at
  }
  finalizaciones {
    bigint recurso_id FK
    bigint user_id FK
    varchar origen "manual, regla"
    timestamptz completado_en
  }
  unidades ||--o{ recursos : contiene
  recursos ||--o{ archivos_carpeta : "si es carpeta"
  recursos ||--o{ accesos_recurso : registra
  recursos ||--o{ finalizaciones : completa
```

## Actividades y evaluaciones
```mermaid
erDiagram
  actividades {
    bigint id PK
    char ulid UK
    bigint seccion_id FK
    bigint computo_id FK
    varchar tipo "tarea, cuestionario, manual"
    varchar titulo
    decimal peso "dentro del cómputo"
    boolean notas_publicadas
  }
  tareas {
    bigint id PK
    bigint actividad_id FK "1 a 1"
    text descripcion
    timestamptz abre_en
    timestamptz cierra_en
    varchar politica "estricta, gracia, gracia_penalizada"
    timestamptz gracia_hasta
    decimal penalizacion_pct
    smallint intentos_max
    boolean grupal
    jsonb extensiones
    int peso_max_mb
    bigint rubrica_id FK
  }
  equipos {
    bigint id PK
    bigint tarea_id FK "equipos por tarea"
    varchar nombre
  }
  equipo_miembros {
    bigint equipo_id FK
    bigint user_id FK
  }
  entregas {
    bigint id PK
    char ulid UK
    bigint tarea_id FK
    bigint user_id FK "individual"
    bigint equipo_id FK "grupal"
    smallint intento
    varchar estado "enviada, cancelada"
    boolean tardia
    varchar archivo_ruta
    timestamptz enviada_en
  }
  rubricas {
    bigint id PK
    bigint docente_id FK
    varchar titulo
  }
  rubrica_criterios {
    bigint id PK
    bigint rubrica_id FK
    varchar nombre
    decimal peso
  }
  rubrica_niveles {
    bigint id PK
    bigint criterio_id FK
    varchar nombre
    decimal puntaje
  }
  bancos_preguntas {
    bigint id PK
    bigint docente_id FK "dueño"
    varchar nombre
  }
  banco_compartido {
    bigint banco_id FK
    bigint user_id FK "docente con acceso"
  }
  preguntas {
    bigint id PK
    bigint banco_id FK
    varchar tipo "opcion_multiple, vf, corta, ensayo"
    text enunciado
    varchar tema
    varchar dificultad
    jsonb opciones
    jsonb respuesta_correcta
    text justificacion
  }
  cuestionarios {
    bigint id PK
    bigint actividad_id FK "1 a 1"
    bigint banco_id FK
    smallint num_preguntas
    timestamptz abre_en
    timestamptz cierra_en
    smallint limite_min
    smallint intentos_max
    varchar navegacion "libre, lineal"
    boolean revision_publicada
  }
  intentos {
    bigint id PK
    char ulid UK
    bigint cuestionario_id FK
    bigint user_id FK
    smallint numero
    timestamptz iniciado_en
    timestamptz vence_en
    timestamptz enviado_en
    varchar estado "en_curso, enviado, pendiente_calificar, calificado"
  }
  intento_preguntas {
    bigint intento_id FK
    bigint pregunta_id FK
    smallint orden "sorteado al iniciar"
    jsonb respuesta
    decimal puntaje
    timestamptz guardado_en
  }
  actividades ||--o| tareas : "es una"
  actividades ||--o| cuestionarios : "es un"
  tareas ||--o{ equipos : "si es grupal"
  equipos ||--o{ equipo_miembros : tiene
  tareas ||--o{ entregas : recibe
  equipos ||--o{ entregas : entrega
  rubricas ||--o{ rubrica_criterios : tiene
  rubrica_criterios ||--o{ rubrica_niveles : tiene
  tareas }o--o| rubricas : usa
  bancos_preguntas ||--o{ preguntas : contiene
  bancos_preguntas ||--o{ banco_compartido : "compartido con"
  cuestionarios }o--|| bancos_preguntas : "extrae de"
  cuestionarios ||--o{ intentos : tiene
  intentos ||--o{ intento_preguntas : contiene
  preguntas ||--o{ intento_preguntas : aparece
```

## Calificaciones y progreso
```mermaid
erDiagram
  calificaciones {
    bigint id PK
    bigint actividad_id FK
    bigint user_id FK
    decimal nota "0.00 a 10.00, con penalización aplicada"
    decimal nota_sin_penalizacion
    jsonb detalle_rubrica
    text comentario
    bigint calificado_por FK
    boolean publicada
  }
  notas_finales {
    bigint id PK
    bigint seccion_id FK
    bigint user_id FK
    decimal nota "1 decimal, mitad hacia arriba"
    varchar estado "aprobado, reprobado"
    timestamptz congelada_en "al cerrar el período"
  }
  actividades ||--o{ calificaciones : recibe
  users ||--o{ calificaciones : obtiene
  secciones ||--o{ notas_finales : consolida
  computos ||--o{ actividades : agrupa
```

## Asistencia
```mermaid
erDiagram
  areas_autorizadas {
    bigint id PK
    varchar nombre
    varchar tipo "circulo, poligono"
    decimal centro_lat
    decimal centro_lng
    int radio_m
    jsonb poligono
    boolean activo
  }
  sesiones_asistencia {
    bigint id PK
    char ulid UK
    bigint seccion_id FK
    bigint computo_id FK
    date fecha
    varchar modalidad "presencial, virtual"
    varchar token_hash "QR"
    timestamptz abierta_en
    timestamptz vence_en "abierta_en + 15 min"
    timestamptz cerrada_en
    smallint minutos_tardanza
    bigint abierta_por FK
  }
  registros_asistencia {
    bigint id PK
    bigint sesion_id FK
    bigint user_id FK
    varchar estado "presente, tardanza, ausente, justificado"
    varchar metodo "qr, codigo, manual, importacion, meet"
    timestamptz registrado_en "hora del servidor"
    decimal porcentaje_meet
    int distancia_m "sin coordenadas"
    int precision_m
    boolean dentro_area
    bigint corregido_por FK
    text motivo_correccion
  }
  rechazos_qr {
    bigint id PK
    bigint sesion_id FK
    bigint user_id FK
    varchar motivo "SIN_UBICACION, QR_VENCIDO, NO_MATRICULADO, YA_REGISTRADO, FUERA_DE_AREA, DISPOSITIVO_INVALIDO"
    int distancia_m
    timestamptz created_at
  }
  codigos_temporales {
    bigint id PK
    bigint sesion_id FK
    bigint user_id FK "solo ese estudiante"
    varchar codigo_hash
    timestamptz vence_en "+30 s"
    timestamptz usado_en
    bigint generado_por FK
  }
  justificaciones {
    bigint id PK
    bigint registro_id FK
    text motivo
    varchar archivo_ruta
    varchar estado "pendiente, aceptada, rechazada"
    bigint revisada_por FK
  }
  videoconferencias {
    bigint id PK
    bigint sesion_id FK "1 a 1"
    varchar google_event_id
    text meet_url
    varchar tema
    timestamptz inicio
    smallint duracion_min "base del 70 %"
    varchar estado "programada, en_curso, finalizada"
    text grabacion_url
  }
  reportes_meet {
    bigint id PK
    bigint videoconferencia_id FK
    varchar archivo_ruta "original"
    bigint subido_por FK
    timestamptz confirmado_en
    boolean vigente "false si fue reemplazado"
  }
  reporte_meet_filas {
    bigint id PK
    bigint reporte_id FK
    varchar nombre
    varchar correo
    int minutos
    bigint user_id FK "si se asoció"
    varchar estado "asociada, sin_asociar, descartada"
  }
  alertas_inasistencia {
    bigint user_id FK
    bigint seccion_id FK
    bigint computo_id FK
    smallint umbral "85, 78, 75"
    timestamptz enviada_en
  }
  sesiones_asistencia ||--o{ registros_asistencia : registra
  sesiones_asistencia ||--o{ rechazos_qr : rechaza
  sesiones_asistencia ||--o{ codigos_temporales : genera
  registros_asistencia ||--o{ justificaciones : justifica
  sesiones_asistencia ||--o| videoconferencias : "si es virtual"
  videoconferencias ||--o{ reportes_meet : recibe
  reportes_meet ||--o{ reporte_meet_filas : contiene
  computos ||--o{ sesiones_asistencia : agrupa
```

## Comunicación y notificaciones
```mermaid
erDiagram
  notifications {
    uuid id PK
    varchar type
    bigint notifiable_id FK
    jsonb data
    timestamptz read_at
  }
  preferencias_notificacion {
    bigint user_id FK
    varchar tipo_evento
    boolean correo
  }
  foros {
    bigint id PK
    bigint seccion_id FK
    varchar titulo
    boolean cerrado
  }
  mensajes_foro {
    bigint id PK
    bigint foro_id FK
    bigint user_id FK
    bigint padre_id FK "árbol de respuestas"
    text cuerpo_html "sanitizado"
    boolean oculto
    boolean fijado
  }
  mensajes_condicionales {
    bigint id PK
    bigint actividad_id FK
    jsonb condicion "no_entregaron, nota_menor_a"
    varchar asunto
    text cuerpo
    bigint enviado_por FK
    int destinatarios
  }
  foros ||--o{ mensajes_foro : contiene
  mensajes_foro ||--o{ mensajes_foro : responde
  users ||--o{ notifications : recibe
  users ||--o{ preferencias_notificacion : configura
```

## Dashboards, reportes y auditoría
```mermaid
erDiagram
  reportes_programados {
    bigint id PK
    bigint user_id FK
    varchar tipo
    jsonb filtros
    varchar frecuencia
    timestamptz proximo_envio
  }
  exportaciones {
    bigint id PK
    char ulid UK
    bigint user_id FK
    varchar tipo
    varchar ruta
    varchar estado "en_cola, lista, fallida"
  }
  audits {
    bigint id PK
    bigint user_id FK
    varchar event
    varchar auditable_type
    bigint auditable_id
    jsonb old_values
    jsonb new_values
    inet ip_address
    text user_agent
    timestamptz created_at
  }
  users ||--o{ reportes_programados : programa
  users ||--o{ exportaciones : solicita
  users ||--o{ audits : genera
```
Los **KPIs docentes** ([[RF33]]) y las **estadísticas de oferta** ([[RF10]]) se calculan con consultas sobre estas tablas; no tienen tablas propias.

## Reglas de integridad (RNF08)
| Regla | Implementación en PostgreSQL | RF |
|---|---|---|
| Un solo período en curso | `CREATE UNIQUE INDEX ON periodos_academicos ((true)) WHERE estado = 'en_curso'` | [[RF06]] |
| Correo institucional | `CHECK (email LIKE '%@ues.edu.sv')` y `UNIQUE (email)` | [[RF04]] |
| Un dispositivo activo por estudiante | `UNIQUE (user_id) WHERE estado = 'activo'` en `dispositivos_estudiante` | [[RF27]] |
| Un registro de asistencia por sesión | `UNIQUE (sesion_id, user_id)` en `registros_asistencia` | [[RF20]] |
| Sin choques de **aula** | `EXCLUDE USING gist (periodo_id WITH =, aula_id WITH =, dia_semana WITH =, int4range(inicio_min, fin_min) WITH &&)` (extensión `btree_gist`) | [[RF08]] |
| Sin choques de **docente** | Validación en el Service dentro de una transacción: la regla cruza `seccion_docente` con `horarios`, y una EXCLUDE no puede expresarla | [[RF08]] |
| Una matrícula por sección | `UNIQUE (seccion_id, user_id)`; una sección por asignatura y período se valida en el Service | [[RF09]] |
| Cupo | `SELECT … FOR UPDATE` sobre la sección al matricular | [[RF09]] |
| Una nota por actividad y estudiante | `UNIQUE (actividad_id, user_id)` en `calificaciones` | [[RF17]] |
| Nota en rango | `CHECK (nota BETWEEN 0 AND 10)` | [[RF17]] |
| Aviso único por umbral | `UNIQUE (user_id, seccion_id, computo_id, umbral)` en `alertas_inasistencia` | [[RF22]] |
| Pesos que suman 100 % | Validación en el Service (abarca varias filas) | [[RF17]] |
| Entrega individual o grupal | `CHECK ((user_id IS NULL) <> (equipo_id IS NULL))` | [[RF15]] |
| Auditoría inmutable | Rol `lms_app` sin UPDATE ni DELETE sobre `audits` y `login_logs` ([[Seguridad]]) | [[RF05]] |

> [!warning] En las pruebas con SQLite
> Los índices parciales y los `CHECK` sí existen en SQLite. `EXCLUDE`, `inet`, `jsonb` y `FOR UPDATE` no: esos casos se prueban por la lógica de la aplicación y se verifican en staging ([[ADR-013 Pruebas con Pest]]).

## Volumen esperado (ISI, por período)
| Tabla | Filas aproximadas | Nota |
|---|---|---|
| `accesos_recurso` | ~500 mil | La más grande: índice por (`recurso_id`, `user_id`); particionar por período si se extiende a la facultad |
| `registros_asistencia` | ~40 mil | 244 estudiantes × ~5 materias × ~32 clases |
| `audits` | ~100 mil | Crece siempre; la retención se define con la UES |
| `intento_preguntas` | ~60 mil | |
