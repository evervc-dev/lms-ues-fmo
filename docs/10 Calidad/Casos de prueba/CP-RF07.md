---
tipo: prueba
rf: "[[RF07]]"
nombre: Gestión de asignaturas
prioridad: Alta
nivel: feature
casos: 4
estado: automatizado
---

# CP-RF07 · Gestión de asignaturas

Casos derivados de los criterios de aceptación de [[RF07]]. Nivel: **feature**. Ver [[Estrategia de pruebas]].

| ID | Caso (Dado / Cuando / Entonces) | Estado |
|---|---|---|
| CP-RF07-01 | **Dado** un código que ya existe, **cuando** se crea una asignatura, **entonces** se rechaza. | automatizado |
| CP-RF07-02 | **Dado** una asignatura con secciones en algún período, **cuando** se intenta eliminar, **entonces** se impide; solo se puede desactivar. | automatizado |
| CP-RF07-03 | **Dado** un prerrequisito, **entonces** no puede crear un ciclo (A requiere B y B requiere A). | automatizado |
| CP-RF07-04 | **Dado** el catálogo, **cuando** se filtra por departamento, créditos o nombre, **entonces** devuelve los resultados en menos de 3 s ([[RNF03]]). | automatizado |

> Al automatizar un caso, nombra la prueba Pest con su ID: `it('CP-RF07-01 …')`.
