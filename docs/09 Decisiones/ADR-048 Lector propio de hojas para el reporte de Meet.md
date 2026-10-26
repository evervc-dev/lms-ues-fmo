---
tipo: adr
id: ADR-048
estado: pendiente
fecha: 2026-10-24
afecta: ["[[RF21]]", "[[RF04]]", "[[ADR-016 Paquetes]]", "[[ADR-003 Asistencia virtual por reporte de Meet]]", "[[Flujo Asistencia virtual con reporte de Meet]]"]
fuentes: ["Decisión del usuario (24/10/2026)"]
---

# ADR-048 · Lector propio de CSV y Excel para el reporte de Meet

> [!warning] Pendiente de aceptar
> Se aparta de [[ADR-016 Paquetes]], que está **aceptada** y elige `maatwebsite/excel` para Excel. No la aplique como definitiva hasta que el equipo la acepte.

## Contexto
[[RF21]] pide leer el reporte de asistencia de Meet en **CSV o Excel** (la hoja de Google Sheets exportada). [[ADR-016 Paquetes]] eligió `maatwebsite/excel`, pero no está instalado: hoy el proyecto no tiene ninguna librería de hojas de cálculo. El reporte de Meet es una tabla simple: encabezados y filas de texto, sin fórmulas ni varias hojas.

## Opciones
- **A. Lector propio** en `App\Support\HojaCalculo`: CSV con `fgetcsv` (como `ImportacionService`) y `.xlsx` con `ZipArchive` + `XMLReader` (la primera hoja, con sus cadenas compartidas). No agrega dependencias.
- **B. Instalar `maatwebsite/excel`** como dice [[ADR-016 Paquetes]]. Trae PhpSpreadsheet, que es pesado, solo para leer una tabla.
- **C. Solo CSV.** Contradice el criterio «CSV o Excel» de [[RF21]].

## Decisión
**A.** *Decidido por el usuario el 24/10/2026, al planificar la entrega 1 de RF21.*

## Consecuencias
- Solo se lee `.xlsx` (no `.xls` antiguo ni `.ods`). Las fechas y las duraciones que Excel guarda como número de serie se convierten en `ReporteMeetService`.
- Las exportaciones a Excel pendientes ([[RF17]], [[RF33]], [[RF06]]) no quedan resueltas por este ADR: si necesitan Excel con formato, se vuelve a evaluar `maatwebsite/excel`.
- Si se acepta, [[ADR-016 Paquetes]] debe indicar que la **lectura** de Excel no usa `maatwebsite/excel`.

## Pendiente de decidir: la importación de estudiantes ([[RF04]])
*Anotado el 25/10/2026.* La pantalla de importación todavía dice que el `.xlsx` «se habilita cuando se apruebe su librería», y eso ya no describe la situación: `App\Support\HojaCalculo` lee `.xlsx` desde el 24/10 y está en uso en [[RF21]]. Habilitarlo en [[RF04]] es **un cambio de dos líneas** (`ImportacionService::leer()` pasa a `HojaCalculo::leer()` y la regla `mimes:csv,txt` admite `xlsx`), pero amplía el alcance de esta ADR más allá del reporte de Meet, así que **lo decide el equipo al aceptarla**, no la implementación.

Mientras tanto la pantalla ofrece **descargar la plantilla en CSV**, ya llena con una carrera y un plan reales del alcance de quien la descarga ([[CP-RF04]]-20). Se descarta escribir un `.xlsx` de verdad: `HojaCalculo` solo lee, y un escritor propio sí necesitaría librería.

> [!note] Tres nombres distintos en el vault
> [[ADR-016 Paquetes]] y [[Stack y paquetes]] dicen `maatwebsite/excel`; [[Plan de implementación]] dice `openspout/openspout`; esta ADR propone no usar ninguna para **leer**. Al aceptarla hay que dejar un solo nombre, y separar **leer** de **escribir**: las exportaciones con formato de [[RF17]], [[RF33]] y [[RF06]] siguen sin librería elegida.
