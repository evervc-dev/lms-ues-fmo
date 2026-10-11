---
tipo: prueba
rf: "[[RF01]]"
nombre: Autenticación con Google institucional
prioridad: Alta
nivel: browser + feature
casos: 6
estado: pendiente
---

# CP-RF01 · Autenticación con Google institucional

Casos derivados de los criterios de aceptación de [[RF01]]. Nivel: **browser + feature**. Ver [[Estrategia de pruebas]].

| ID | Caso (Dado / Cuando / Entonces) | Estado |
|---|---|---|
| CP-RF01-01 | **Dado** un usuario registrado y activo con cuenta `@ues.edu.sv`, **cuando** inicia sesión con Google, **entonces** entra al panel de su rol ([[RF24]]). | pendiente |
| CP-RF01-02 | **Dado** una cuenta Google de otro dominio (p. ej. `@gmail.com`), **cuando** intenta entrar, **entonces** se rechaza con el mensaje «Use su correo institucional @ues.edu.sv» y se registra un intento fallido. | pendiente |
| CP-RF01-03 | **Dado** una cuenta `@ues.edu.sv` que no existe en el sistema, **cuando** intenta entrar, **entonces** se rechaza con «Su cuenta no está habilitada; contacte al administrador». No hay autorregistro. | pendiente |
| CP-RF01-04 | **Dado** una cuenta desactivada, **cuando** intenta entrar, **entonces** se rechaza y se registra el intento. | pendiente |
| CP-RF01-05 | **Dado** cualquier intento, **entonces** se registra fecha, hora, IP, dispositivo (user agent) y resultado ([[RNF02]]). | pendiente |
| CP-RF01-06 | **Dado** una sesión sin actividad por 30 minutos, **entonces** expira ([[RNF01]]). | pendiente |

> Al automatizar un caso, nombra la prueba Pest con su ID: `it('CP-RF01-01 …')`.
