---
tipo: prueba
rf: "[[RF04]]"
nombre: Gestión de usuarios
prioridad: Alta
nivel: feature
casos: 6
estado: pendiente
---

# CP-RF04 · Gestión de usuarios

Casos derivados de los criterios de aceptación de [[RF04]]. Nivel: **feature**. Ver [[Estrategia de pruebas]].

| ID | Caso (Dado / Cuando / Entonces) | Estado |
|---|---|---|
| CP-RF04-01 | **Dado** el Coordinador, **cuando** importa un Excel, **entonces** solo puede dar de alta estudiantes de su carrera; el Administrador, de cualquiera. | pendiente |
| CP-RF04-02 | **Dado** un archivo Excel (o CSV) válido, **cuando** se importa, **entonces** se crean los usuarios y se muestra un resumen: creados, omitidos por duplicado y rechazados con el motivo por fila. | pendiente |
| CP-RF04-03 | **Dado** un correo que no termina en `@ues.edu.sv`, **entonces** la fila o el formulario se rechaza. | pendiente |
| CP-RF04-04 | **Dado** un correo que ya existe, **entonces** no se crea un duplicado. | pendiente |
| CP-RF04-05 | **Dado** un usuario desactivado, **entonces** no puede entrar pero su historial académico sigue consultable; al reactivarlo recupera el acceso. | pendiente |
| CP-RF04-06 | **Dado** cualquier alta, baja o cambio de rol, **entonces** queda en la auditoría ([[RF05]]). | pendiente |

> Al automatizar un caso, nombra la prueba Pest con su ID: `it('CP-RF04-01 …')`.
