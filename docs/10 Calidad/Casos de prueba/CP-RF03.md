---
tipo: prueba
rf: "[[RF03]]"
nombre: Gestión de roles y permisos
prioridad: Alta
nivel: feature
casos: 6
estado: automatizado
---

# CP-RF03 · Gestión de roles y permisos

Casos derivados de los criterios de aceptación de [[RF03]]. Nivel: **feature**. Ver [[Estrategia de pruebas]].

| ID | Caso (Dado / Cuando / Entonces) | Estado |
|---|---|---|
| CP-RF03-01 | **Dado** el Administrador, **cuando** asigna o revoca un permiso a un rol, **entonces** el cambio aplica en la siguiente petición de los usuarios de ese rol y queda en la auditoría ([[RF05]]). | automatizado |
| CP-RF03-02 | **Dado** el docente responsable de una asignatura, **cuando** edita su contenido o configuración, **entonces** se permite; **dado** un docente que no está asignado a ella, **entonces** se rechaza con 403. | automatizado |
| CP-RF03-03 | **Dado** el último Administrador activo, **cuando** alguien intenta quitarle `roles.gestionar` o el rol, **entonces** se rechaza. | pasa |
| CP-RF03-04 | **Dado** un rol sin el permiso de corrección, **cuando** intenta corregir una nota o una asistencia, **entonces** se rechaza. | automatizado |
| CP-RF03-05 | **Dado** un rol autorizado, **cuando** corrige una nota o una asistencia, **entonces** la corrección queda en la auditoría con el valor anterior y el nuevo. | automatizado |
| CP-RF03-06 | **Dado** la matriz de permisos, **cuando** se busca por el nombre de un permiso o de su grupo, **entonces** quedan solo los que coinciden, con aviso si no hay ninguno, y «Limpiar filtros» la devuelve completa. | pasa |

> Al automatizar un caso, nombra la prueba Pest con su ID: `it('CP-RF03-01 …')`.
