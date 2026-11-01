---
tipo: desarrollo
estado: en-curso
actualizado: 2026-10-31
corte: 2026-10-31
adr_nueva: "[[ADR-062 Notas y entregas en un cambio de grupo]]"
rama: test
entrega: 2026-11-25
rf: ["[[RF04]]", "[[RF06]]", "[[RF07]]", "[[RF08]]", "[[RF09]]", "[[RF10]]", "[[RF13]]", "[[RF14]]", "[[RF15]]", "[[RF18]]", "[[RF19]]", "[[RF21]]", "[[RF24]]", "[[RF25]]", "[[RF32]]", "[[RF33]]"]
adr: ["[[ADR-020 Hosting y almacenamiento]]", "[[ADR-061 Verificación local sin GitHub Actions]]"]
rnf: ["[[RNF03]]", "[[RNF10]]", "[[RNF13]]", "[[RNF14]]"]
tags: [plan, release]
---

# Lo que falta para el release MVP 1.0

Revisión del repositorio contra el vault al **31/10/2026**, rama `test`. Entrega comprometida: **25/11/2026** ([[00 Plan de desarrollo]]). H1 cerró el 30/10; quedan H2 (3–11/11), H3 (12–17/11), **congelado el 18/11** y H4 de estabilización. Son **25 días calendario, unos 18 hábiles**.

Este documento lista **solo lo que falta**. El avance de las tareas vive en [[OpenProject]]; las decisiones, en la [[Bitácora]]; los planes de Contenidos y Calificaciones, en [[Planes de implementación pendientes]].

> [!important] El cuello de botella no es el código
> Las funciones que faltan son **13 casos de prueba repartidos en 7 RF**, no módulos enteros (eran 25 en 16 RF al empezar el 31/10; el mismo día se cerraron RF15-05, RF19-02, RF32-02 y RF21-01 contra el falso). Lo que pone en riesgo el 25/11 son los **cuatro requisitos de release** de la [[Definition of Done]] —cobertura, k6, flujos en navegador y notas de versión— y dos bloqueos que no se resuelven programando: el **hosting de producción** y las **23 ADR sin ratificar**.

## 1. Lo verificado en el repositorio

| Comprobación | Resultado |
|---|---|
| `vendor/bin/pint --test` | ✅ `passed` |
| `vendor/bin/phpstan analyse --level=5` | ✅ `No errors`, con **124 errores** en `phpstan-baseline.neon` (eran 126: la cadena de notas obligó a arreglar 6 de genéricos y dos entradas quedaron obsoletas) |
| `pest --parallel --testsuite=Unit,Feature,Arch` | ✅ **997 pasan, 33 saltadas**, 4234 aserciones, 30 s |
| La misma suite en **PostgreSQL 17**, 4 procesos | ✅ **1008 pasan, 5 saltadas**, 4261 aserciones, 159 s |
| Vistas de `config/vistas.php` con componente real | **75 de 76**; solo `perfil.google-calendar` sigue «En construcción» |
| Pruebas definidas | **783** bloques `it/test` en 63 archivos |
| Casos del vault | **129 `pasa` · 90 `automatizado` · 17 `pendiente`** (+ 2 `sustituido`, de 238) |
| Permisos de la [[Matriz RBAC]] sin uso en el código | 1: `progreso.ver` ([[RF18]]) |

**Ningún RF está sin empezar.** [[RF10]], [[RF13]] y [[RF14]] tienen Service y vista (`OfertaService`, `secciones.analitica`, `secciones.importar`): les faltan pruebas y partes concretas del criterio, no el módulo.

## 2. ✅ Hecho · Los casos que solo esperaban su prueba Pest

**Cerrado el 31/10/2026.** Seis casos automatizados, 13 pruebas nuevas, **sin tocar una línea de código de producción**: los seis los cumplía el código tal como estaba. Corrida de los cuatro archivos tocados y de la suite entera en verde.

| Caso | Prueba | Código que ya lo cumplía |
|---|---|---|
| CP-RF04-22 | 6 pruebas (dataset de 3 choques, pantalla de roles, convivencia compatible, cuentas antiguas intactas) | `JerarquiaService:41,175` ([[ADR-053 Roles incompatibles con el de Estudiante]]) |
| CP-RF07-05 | 1 prueba con dataset de 5 búsquedas, **sin salto**: corre en SQLite y en PostgreSQL | `CatalogoService:31,36` → `App\Support\Busqueda::sinTildes()` |
| CP-RF07-07 | 1 prueba: dos prerrequisitos por casillas y guarda contra el `<select multiple>` | `catalogo.blade.php:58-66` (H-11 de la QA del 27/10) |
| CP-RF08-06 | 2 pruebas: tercer docente y bloque que pasa las 10 h | `CargaAcademicaService:206,325` ([[ADR-054 Topes de la carga académica]]) |
| CP-RF25-04 | 1 prueba: fecha exacta más guarda de regresión sobre **los cuatro** tipos de reporte | `ReporteService:70` ([[RNF11]]) |
| CP-RF25-05 | 2 pruebas: rechazo del repetido y el índice único | `ReporteService::programar():97` ([[RNF12]]) |

Los seis pasan a `automatizado`; llegarán a `pasa` con la regresión de H4 en PostgreSQL, como el resto.

### Los otros dos casos de esta lista no eran «falta la prueba»
La revisión del código destapó que mi propia clasificación estaba mal en dos:

- **CP-RF09-05 → `sustituido`.** Pedía rechazar la matrícula de Soporte Técnico citando [[ADR-032 Ajustes por el documento de roles]], pero [[ADR-037 Jerarquía de creación y asignación de roles]] (punto 6 y nota final) **reemplaza expresamente ese punto** y le da `matricula.gestionar` con alcance **G**, como ya recoge la [[Matriz RBAC]] y como prueba CP-RF09-11, que está en `pasa`. Automatizarlo habría exigido revertir ADR-037.
- **CP-RF09-08 → ✅ hecho el 31/10, y era una función, no una prueba.** Pedía conservar «entregas y notas», y `MatriculaService::aprobarCambio()` llevaba escrito que faltaba definir cómo se trasladan. Se decidió y se implementó: [[ADR-062 Notas y entregas en un cambio de grupo]] —**no se mueve ni se copia ninguna fila**, la lectura recorre la cadena `transferred_to_id`, y **por cómputo, no por actividad**, porque las claves foráneas compuestas de `grades`, `submissions` y `attendance_records` obligan a que la nota, su actividad y la matrícula sean de la misma sección. El caso pasa a **`pasa`**, verificado en SQLite y en PostgreSQL 17. La cláusula del progreso se quitó de la ADR: `ProgresoService` no existe y los recursos son propios de cada sección (anotado en [[RF18]]).

## 2b. ✅ Hecho · Informe de QA de los roles Jefe y Soporte (31/10/2026)

El «Reporte de Pruebas» del 31/10 trae observaciones del **Jefe de Departamento**. Los hallazgos de Estudiante y Soporte vienen todos marcados como implementados. El detalle, con la causa de cada uno, está en [[Respuesta al informe de QA (sesión 5, roles Jefe y Soporte)]].

| Hallazgo del Jefe | Estado | PR |
|---|---|---|
| Auditoría ilegible («solo los programadores lo entienden») | ✅ En palabras: «Qué pasó», «Sobre», «Qué cambió»; también la exportación. Se corrigió un fallo con columnas JSON que solo se veía en PostgreSQL | #83, #84 |
| Oferta sin carrera ni año | ✅ Carrera y ciclo del plan por asignatura, con filtro por carrera | #83 |
| Reportes sin carrera | ✅ Columna «Carrera» y filtro por carrera (CP-RF25-06) | este PR |
| Por qué no se puede autorizar el cierre | ✅ Aviso con las actas que faltan | #83 |
| De quién es la asistencia del panel | ✅ Etiquetas de estudiantes | #83 |
| Emojis | ✅ La Ayuda dice «Atención:», «Consejo:»… en vez de ⚠️ 💡 | este PR |
| Retirar por error no se puede deshacer | ⏳ [[ADR-063 Reactivar una matrícula retirada por error]], pendiente y sin implementar | — |
| Formato estándar del Excel | ✅ Cabecera común en las seis exportaciones a Excel: facultad, reporte con período o filtros, quién y cuándo ([[ADR-049 Exportación a Excel y PDF]]) | este PR |
| Carreras sin materias; Física I en oferta y no en secciones | Datos de demostración, no defecto: solo el plan de ISI tiene asignaturas y 2026-II solo abre ciclos impares | — |

Además se cerraron **R-11** (gráficos con Chart.js, CP-RF25-08) y **R-12** (selector de período en Reportes, CP-RF25-07), los dos hallazgos de Reportes que quedaban de la QA del Administrador.

Verificación del 31/10, tras este PR: SQLite **1012 pasan**, 33 saltadas; **PostgreSQL 18 local con 4 procesos: 1040 pasan, 0 fallan**; Pint y Larastan en verde, con dos entradas menos en `phpstan-baseline.neon`. El flujo de navegador del cuestionario (`ResolverExamenTest`) sigue colgándose sin salida (sección 4.5); el de QR pasa.

## 3. Falta la función, no solo la prueba

Cinco casos pendientes (las filas tachadas ya se cerraron: el 31/10, y RF14, RF13 y RF33 el 01/11). Ordenados por lo que de verdad cuestan.

| RF | Casos | Qué falta | Tamaño | Hito |
|---|---|---|---|---|
| [[RF21]] Meet y videoconferencias | 01 ✅ | **`CalendarGateway` hecho el 31/10** con `CalendarFalso` y el job `CrearEventoDeClase` en la cola `google`: CP-RF21-01 automatizado contra el falso. **Falta la implementación de Google**: OAuth incremental del docente (`calendar.events`) y refresh token cifrado ([[ADR-018 Calendar con OAuth del docente]]); hoy está registrado `CalendarDesactivado`. `perfil.google-calendar` sigue en construcción | **Grande** | H3 |
| ~~[[RF06]] Períodos~~ | ~~04~~ | ✅ **Hecho el 01/11** en el calendario del Administrador ([[ADR-068 Calendario de evaluaciones en el calendario del Administrador]]). RF06 → `implementado` | — | H3 |
| ~~[[RF33]] KPIs docentes~~ | ~~02, 03, 04~~ | ✅ **Hecho el 01/11**: retraso en minutos respecto al horario (con % a tiempo), revisión hasta la publicación de la nota (con las sin publicar aparte) y exportación con esas columnas. RF33 → `implementado` | — | H3 |
| ~~[[RF13]] Acceso a recursos~~ | ~~01, 02, 03~~ | ✅ **Hecho el 01/11**: la apertura se registra una vez (ventana de 5 min), la descarga como `download` y el tiempo con la pestaña visible por latidos de 30 s; el mapa de calor colorea por aperturas o por tiempo. RF13 → `implementado` | — | H2 |
| [[RF10]] Oferta académica | 01, 02 | Egresados, períodos históricos y la fórmula oficial de proyección: hoy la pantalla avisa que es provisional | Mediano | H3 |
| ~~[[RF14]] Reutilización~~ | ~~01, 02~~ | ✅ **Hecho el 01/11**: copia física de cada archivo, solo de un período anterior y una vez; las evaluaciones llegan sin programar y el docente las programa en Actividades ([[ADR-066 Evaluaciones sin programar al reutilizar]]). RF14 → `implementado` | — | H2 |
| ~~[[RF15]] Tareas~~ | ~~05~~ | ✅ **Hecho el 31/10**: el docente arma los equipos, la entrega de uno cuenta para todos y la nota se copia con ajuste individual (`EquipoService`). RF15 → `implementado` | — | H2 |
| [[RF18]] Progreso por unidad | 02 | `completion_rule`: su formato sigue sin ADR (Plan 5). El permiso `progreso.ver` está sembrado y sin uso | Mediano | H3 |
| ~~[[RF19]] Asistencia presencial~~ | ~~02~~ | ✅ **Hecho el 31/10**: importación por sesión (carné y estado) con vista previa; se rechazan las filas de quien no está en el grupo (`ImportacionAsistenciaService`). RF19 → `implementado` | — | H2 |
| [[RF24]] Paneles | 02 | Medir que el panel carga en menos de 3 s ([[RNF03]]). Depende de k6 | Chico | H3 |
| ~~[[RF32]] Clases canceladas~~ | ~~02~~ | ✅ **Hecho el 31/10**: con un cambio a virtual aprobado no se abre QR (va por el reporte de Meet); con uno a presencial, la sesión se abre presencial. RF32 → `implementado` | — | H2 |

## 4. Requisitos de release que no están listos

La [[Definition of Done]] exige cuatro cosas extra para un release a `main`. **Ninguna de las cuatro está hecha.**

### 4.1 La cobertura no se puede medir
`php -m` no trae **ni pcov ni xdebug**, así que el tercer paso de `composer check` (`pest --coverage --min=70`) no puede completarse en esta máquina. Sin CI ([[ADR-061 Verificación local sin GitHub Actions]]) no hay otro sitio donde medirla. **Es el único punto que puede invalidar todo lo demás: instalar pcov primero.** Que la suite pase ya está comprobado (997 en SQLite y **1008 en PostgreSQL 17 con 4 procesos** el 31/10); lo que sigue sin medirse es el **porcentaje cubierto**.

### 4.2 k6 no existe
`tests/load/` tiene solo `.gitkeep`. Los cuatro escenarios están especificados en [[Pruebas de carga]] —500 usuarios ([[RNF03]]), 100 exámenes simultáneos ([[RNF10]]), pico de QR y notificación masiva ([[RNF12]])— pero sin un solo script. Es además el único modo de cerrar CP-RF24-02.

### 4.3 Flujos críticos en navegador: 2 de 5
La [[Estrategia de pruebas]] exige cinco. Hay QR (6 pruebas) y examen (3).

- [ ] Flujo 1 · Inicio de sesión con Google: dominio válido, rechazado y usuario sin registrar ([[RF01]])
- [x] Flujo 2 · Asistencia con QR ([[RF20]]) — `tests/Browser/AsistenciaQrTest.php`
- [ ] Flujo 3 · Entrega de tarea: a tiempo, en gracia y rechazada ([[RF15]])
- [x] Flujo 4 · Cuestionario ([[RF16]]) — `FlujoExamenTest.php`, `ResolverExamenTest.php`; **sin el corte de red y la reconexión** que pide [[RNF10]]
- [x] Flujo 5 · Subida del reporte de Meet con filas sin asociar ([[RF21]]) — `tests/Browser/ReporteMeetTest.php`, desde la vista previa: Pest Browser 4.3 no pasa archivos *multipart* a la app, así que la lectura del archivo la cubre la prueba de feature (CP-RF21-02)

Las tres pruebas del examen están **en inglés y sin su ID `CP-RFxx`**, contra la convención de [[Directrices de IA]].

### 4.4 Sin etiqueta semver ni notas de versión
`git tag` está vacío y el repositorio no tiene CHANGELOG.

### 4.5 ✅ El comando de verificación se colgaba (corregido el 31/10)
`phpunit.xml` incluía la suite `Browser` en cualquier corrida sin filtro, así que `composer test`, `composer check` y `php artisan test` arrastraban las pruebas de Playwright y **se quedaban colgados sin decir por qué**: una corrida de `php artisan test` estuvo 29 minutos sin escribir una línea.

**Corregido:** `phpunit.xml` declara `defaultTestSuite="Unit,Feature,Arch"`. Sin argumentos se seleccionan 0 pruebas de navegador. `composer test` termina en **33 s** (1014 pasan, 33 saltadas). Las de navegador se corren aparte con `vendor/bin/pest tests/Browser`, `--testsuite=Browser` o `composer test:browser`, como ya decía la [[Estrategia de pruebas]].

> [!warning] Sigue abierto otro defecto
> `tests/Browser/ResolverExamenTest.php` **se cuelga solo**, sin salida, aunque se corra aparte (150 s sin escribir nada el 31/10); `AsistenciaQrTest.php` pasa en 9 s. Es el flujo crítico 4 de la sección 4.3.

## 5. Bloqueos que no se resuelven programando

| # | Bloqueo | Por qué importa |
|---|---|---|
| 1 | **23 ADR en `pendiente`** de aceptar | Entre ellas, las que sostienen reglas **ya implementadas**: [[ADR-052 Prerrequisitos exigidos al matricular]], [[ADR-053 Roles incompatibles con el de Estudiante]], [[ADR-054 Topes de la carga académica]], [[ADR-057 Pesos de los cómputos por el docente]], [[ADR-058 Fórmula del riesgo académico]], [[ADR-059 Reapertura de un período cerrado]], [[ADR-060 Formato de los nombres de usuario]] y [[ADR-061 Verificación local sin GitHub Actions]], más la [[ADR-062 Notas y entregas en un cambio de grupo]], la [[ADR-063 Reactivar una matrícula retirada por error]] y la [[ADR-064 Duración del ciclo académico]] del 31/10. El release iría sobre decisiones sin ratificar |
| 2 | **Hosting de producción sin decidir** ([[ADR-020 Hosting y almacenamiento]]) | Staging existe y la QA probó ahí, pero producción no tiene destino. Bloquea `Storage::disk('archivos')`, los respaldos ([[RNF04]]) y la disponibilidad ([[RNF03]]) |
| 3 | **Los 14 RNF están en `borrador`** | Ninguno aceptado ni verificado |
| 4 | **Manuales en `esqueleto`** | Los 6 de rol, la [[Guía de bienvenida]] y [[Despliegue]]. La QA ya lo reportó (A-03, A-05): la Ayuda **expone notas internas de desarrollo** al usuario final ([[RNF13]]) |
| 5 | **H-01 sin reproducir** | Único hallazgo de gravedad **Alta** abierto: recuadro negro al exportar «Estudiantes en riesgo» a PDF. Primer paso: confirmar qué versión sirve staging |
| 6 | **33 pruebas se saltan fuera de PostgreSQL** | Triggers, RLS, CHECK y EXCLUDE. El 31/10 se hizo una pasada completa en **PostgreSQL 17 con 4 procesos: 1008 pasan, 5 saltadas** (solo las de RLS, que `rlsNoVerificable()` salta porque el rol `lms` es superusuario). Hay que repetirla antes de cada `main` ([[RNF14]]). **El 31/10 se verificó la de RLS con un rol no superusuario (`lms_app`): pasa**; la receta está en la [[Estrategia de pruebas]] |
| 7 | **Sin CI** | Toda la verificación es manual antes de cada PR ([[ADR-061 Verificación local sin GitHub Actions]]) |

## 6. Documentación por corregir (sin escribir código)

- ~~**[[RF05]], [[RF26]] y [[RF09]] en `en-desarrollo` con 0 casos pendientes**~~ → **pasaron a `implementado` el 31/10**: hay **23 de 35 RF** implementados (el vault tiene RF01 a RF35; las cuentas anteriores decían 34). Cada caso no sustituido tiene su prueba y pasa: SQLite 52 y PostgreSQL 55. Las de RLS de [[RF05]] (CP-RF05-03) solo corren en PostgreSQL con un rol que no sea superusuario ni evite la RLS; se verificaron así con un rol `lms_app` (`NOSUPERUSER NOBYPASSRLS`). `CP-RF09.md` pasa de `pendiente` a `automatizado`.
- ~~**[[RF04]], [[RF07]], [[RF08]] y [[RF25]] están `implementado` pero con casos `pendiente`**~~ — **resuelto el 31/10** (sección 2): los cuatro quedaron sin casos pendientes, así que su `implementado` ya es cierto.
- **RF36 y ADR-056 no existen como documento.** El código y la prueba sí: `PerfilContextualService`, `tests/Feature/Identidad/PerfilContextualTest.php` y la rama `identidad-rf36-perfiles`; la [[Matriz RBAC]] los cita en `perfiles.ver`. **Hoy es la única funcionalidad del sistema sin especificación.** Faltan `RF36.md`, `CP-RF36.md` y `ADR-056 Visibilidad contextual de perfiles`.
- **90 casos en `automatizado`** esperan una corrida verificada (con PostgreSQL) para pasar a `pasa`. Es trabajo de H4, pero mientras tanto el avance se ve peor de lo que es.
- El [[Roadmap]] tiene **corte del 22/10** (`commit 5e7beed`) y da cifras muy desfasadas: M6 Asistencia al 45 % cuando [[RF20]] ya está completo.
- ~~`perfil.google-calendar` es la única vista del registro todavía en «En construcción».~~ Hecha el 01/11 (RF21): ya no queda ninguna.

## 7. Orden sugerido

### Esta semana, antes de que arranque H2 el 3/11
1. ~~Las pruebas de la sección 2~~ → **hecho el 31/10**: cierra los casos sueltos de [[RF04]], [[RF07]], [[RF08]] y [[RF25]].
2. **Instalar pcov** y correr `composer check` completo. Sigue siendo lo primero.
3. ~~Cambiar el estado de [[RF05]] y [[RF26]]~~ → **hecho el 31/10**, junto con [[RF09]]. Con la sección 2 cerrada, [[RF04]], [[RF07]], [[RF08]] y [[RF25]] ya no tienen casos pendientes: su `implementado` es cierto.
4. Escribir **RF36, CP-RF36 y ADR-056**.
5. Convocar la **votación de las ADR pendientes**, que con ADR-062, ADR-063 y ADR-064 ya son **23**. No se puede hacer en código ni dejar para el 24/11.
6. ~~El defecto de `phpunit.xml` (sección 4.5)~~ → **corregido el 31/10**. Queda el cuelgue de `ResolverExamenTest`.

### H2 · 3–11/11
[[RF13]], [[RF14]], CP-RF15-05, CP-RF19-02 y CP-RF32-02. **Arrancar `CalendarGateway` con un *fake* ya**, no en H3. Reproducir y cerrar **H-01**.

### H3 · 12–17/11
[[RF21]], CP-RF06-04, [[RF10]], [[RF33]] y CP-RF18-02. Los **3 flujos de navegador** que faltan. Los **4 escenarios de k6**.

### H4 · 18–24/11
Regresión en PostgreSQL 17 con 4 procesos (los 84 `automatizado` → `pasa`), k6 en staging, los **8 manuales** con capturas, notas de versión y la etiqueta `v1.0.0`.

## 8. Riesgo singular: Google Calendar

[[RF21]] y CP-RF06-04 dependen de una integración de la que **no existe ni una línea**, con sus días asignados a H3 (4 días) y la vista todavía en construcción.

> [!warning] Decisión que conviene tomar temprano
> Si Calendar no entra, lo honesto es declararlo **fuera del 1.0** y entregar [[RF21]] con el reporte de Meet solo —que sí funciona: 7 de 8 casos automatizados ([[ADR-003 Asistencia virtual por reporte de Meet]])— en vez de descubrirlo el 17/11.

## 9. No verificado en esta revisión

- **[[OpenProject]]:** sin `OP_TOKEN` en el entorno, no se leyó el avance oficial de las tareas ni los *bugs* abiertos. Los `OP#` de esta sesión quedan pendientes.
- **PostgreSQL:** ya corrido el 31/10 (**1008 pasan, 5 saltadas**, 4 procesos). Solo quedan sin ejercer las 5 de RLS, que necesitan el rol `app_rw` de [[Seguridad]] y una conexión restringida, no el superusuario `lms`.
- **Navegador:** no se corrió `tests/Browser` (ver la sección 4.5).
- **Cobertura:** no medible sin pcov (sección 4.1).
