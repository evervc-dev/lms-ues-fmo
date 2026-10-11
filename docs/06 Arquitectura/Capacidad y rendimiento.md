---
tipo: arquitectura
estado: borrador
rnf: ["[[RNF03]]", "[[RNF10]]"]
---

# Capacidad y rendimiento

| Objetivo | Diseño |
|---|---|
| 500 concurrentes, p95 ≤ 3 s ([[RNF03]]) | Caché Redis de catálogos, paneles y permisos; eager loading obligatorio (`Model::preventLazyLoading()` fuera de producción); índices por FK y filtros; trabajo pesado en colas |
| 100 exámenes simultáneos, carga ≤ 2 s ([[RNF10]]) | Preguntas sorteadas y guardadas al iniciar; autoguardado que solo hace un upsert de la respuesta; tiempo en el servidor; Reverb para el contador |
| Pico de QR (60 escaneos en 2 min por sección) | Validación en memoria; restricción única en PostgreSQL; sin llamadas externas |
| Choques de horario | **Aula:** `EXCLUDE USING gist` con `int4range` de minutos por día y período. **Docente:** validación en el Service dentro de una transacción ([[Modelo entidad-relación]]) |

> [!warning] Pruebas en SQLite
> Las restricciones `EXCLUDE` solo existen en PostgreSQL. Como las pruebas corren en SQLite ([[ADR-013 Pruebas con Pest]]), los choques de horario se prueban por la **validación de la aplicación**; la restricción de PostgreSQL se verifica en staging.

## Dimensionamiento inicial (orientativo)
Unos 250 usuarios activos de ISI: **1 servidor de 4 vCPU y 8 GB** basta para web, Horizon, Reverb, PostgreSQL y Redis. Se confirma con k6 en staging antes del primer release. Si el piloto se extiende a la facultad (11 departamentos), se separa PostgreSQL y se agregan instancias `web`.
