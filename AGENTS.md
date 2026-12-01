# AGENTS.md — App de Comentarios

Reglas destiladas de `Requirements/requirements.md` y `design.md` para la v1
(Semana 3, SDD I). Cada regla está en imperativo y segunda persona, y lleva su origen.
Origen `requirements.md` = límite de alcance. Origen `design.md` = decisión de arquitectura.
Regla acotada = glob de archivos en lugar de una instrucción general.

---

## 1. Alcance (origen: requirements.md)

- Implementá solo tres capacidades: **crear un comentario**, **listar los comentarios de un
  artículo** y **responder a un comentario**. Origen: requirements.md §1 y §6 (DENTRO del alcance).
- No agregues nada fuera del alcance v1: autenticación, edición, borrado, moderación, likes,
  notificaciones, paginación, búsqueda, formato enriquecido, i18n ni anti-spam. Origen:
  requirements.md §6 (FUERA del alcance) y secciones "Fuera de alcance" de F-COM-001/002 y F-RES-001.
- No crees ni muestres atributos sin uso de negocio (`editado`, `likes`, `visto`, `ip`, `nivel`,
  `slug`). Origen: requirements.md §3 ("Atributos que NO se listan").
- No agregues requisitos nuevos por tu cuenta: la arquitectura contesta los requisitos, no los
  amplía. Origen: requirements.md §7 y design.md (encabezado).

## 2. Reglas de negocio (origen: requirements.md)

- Validá que `contenido` tenga entre **3 y 500 caracteres**; si no, no guardes nada. Origen: RN-001.
- Rechazá el contenido **vacío o solo con espacios**; no guardes nada. Origen: RN-002.
- Exigí `autor` **obligatorio, de 2 a 40 caracteres**; si falta o es inválido, no guardes nada.
  Origen: RN-003.
- Permití **un solo nivel** de respuestas: una respuesta nunca cuelga de otra respuesta. Origen:
  RN-004.
- Verificá que el comentario padre **exista realmente**; si no existe, no guardes la respuesta.
  Origen: RN-005.
- Verificá que el artículo **exista**; si no existe, no guardes el comentario. Origen: RN-006.
- Ordená comentarios y respuestas por `fechaCreacion` **descendente** y, en empate, por `id`
  **descendente**; no confíes en el orden natural de la base. Origen: RN-007.

## 3. Arquitectura (origen: design.md, ADR)

- Hacé que la validación viva en el **servidor** y sea la **única fuente de verdad**; el navegador
  solo puede avisar como comodidad. Origen: design.md D-01.
- Calculá el **orden en cada consulta**; no guardes campos de posición u orden precalculados.
  Origen: design.md D-02.
- Verificá la existencia del padre **dentro de la misma escritura**, en una operación de todo o nada.
  Origen: design.md D-03.
- Guardá comentarios y respuestas en **tablas separadas**; la tabla de respuestas apunta al
  comentario y **no se referencia a sí misma**. Origen: design.md D-04.
- Armá la conversación del artículo con una **cantidad fija de lecturas** y asociá cada respuesta a
  su comentario padre antes de entregarla. Origen: design.md D-05.
- Asigná `fechaCreacion` en el **servidor**; el navegador no manda la fecha. Origen: design.md D-06.

## 4. Límites entre módulos (origen: design.md §3)

- En el **módulo de presentación** no valides ni escribas: solo armá el formulario, mostrá el
  listado ya armado y los mensajes. Origen: design.md §3.
- En el **módulo de comentarios** aplicá RN-001, RN-002, RN-003 y RN-005, armá la entidad completa
  y, si una regla falla, devolvé el mensaje sin escribir nada. Origen: design.md §3 y D-01.
- En el **módulo de persistencia** concentrá todo el conocimiento del almacenamiento y confirmá o
  rechazá la operación como una sola unidad. Origen: design.md §3 y D-03.
- En el **módulo de consulta y orden** solo leé, asociá y ordená; no apliques validaciones. Origen:
  design.md §3, D-02 y D-05.

## 5. Reglas acotadas (globs)

- En `api/**/**.php` (capa de reglas): implementá toda la validación de RN-001, RN-002, RN-003 y
  RN-005 del lado del servidor; usá sentencias preparadas. Origen: design.md D-01.
- En `sql/schema.sql`: definí dos tablas (comentarios y respuestas); la de respuestas con clave
  foránea al comentario y sin auto-referencia. Origen: design.md D-04.
- En `js/app.js` e `index.html`: no implementes la validación como fuente de verdad; solo mostrá
  mensajes con el mismo texto que el servidor. Origen: design.md D-01 y §3.
- En la capa de consulta (`api/**`): resolvé el orden por `fechaCreacion DESC, id DESC` en la
  consulta, no en el cliente. Origen: RN-007 y design.md D-02.

## 6. Preguntas abiertas (NO son reglas todavía)

Estos puntos están sin resolver en el spec. No los decidas solo: pedí la regla antes de implementar.
Origen: requirements.md §7 y design.md §5 (Dudas técnicas pendientes).

- Escapado de HTML / XSS (`htmlspecialchars` vs HTMLPurifier).
- Conteo de los 500 caracteres (con o sin saltos de línea y espacios).
- Doble envío del formulario.
- De dónde sale el `idArticulo` en la v1.
- Tope de resultados mientras no hay paginación.

---

## 7. Seguridad de la base (origen: consigna Semana 4 y plan de conexión MCP)

Estas reglas rigen el acceso del agente al Host de Supabase. La conexión quedó verificada el
día de hoy (paso 3 del tutorial): listado de esquemas y tablas de `public` vía MCP coincide con
el gestor.

- Conectate a Supabase **solo por el servidor MCP declarado en `opencode.json`** (transporte
  stdio, `@supabase/mcp-server-supabase`). No uses credenciales pegadas en el chat ni
  alternativas improvisadas. Origen: consigna Semana 4, predictor de conexión.
- Operá con el **rol de mínimo privilegio** (`agente_comentarios`: `USAGE` en `public`,
  `SELECT`; escrituras solo si se conceden explícitamente) y **nunca** con el rol dueño ni con
  superusuario (`CREATEROLE`, `CREATEDB`, `BYPASSRLS` prohibidos). Origen: consigna Semana 4
  ("nada de superusuarios"). Script: `sql/supabase/01_rol.sql`.
- Las credenciales viven **en variables de entorno de Windows a nivel usuario**
  (`SUPABASE_ACCESS_TOKEN`, `SUPABASE_PROJECT_REF`), que `opencode.json` referencia por
  **nombre** (`%SUPABASE_ACCESS_TOKEN%`). Nunca en el repositorio, en `Requirements/`, ni
  literalmente en el `opencode.json`. Si algo es sensible, escribí la **ruta de la variable**,
  no su valor. Origen: consigna Semana 4 ("nada de credenciales en el repo").
- Antes de cualquier escritura (`execute_sql`, `apply_migration`, `revert_migration`,
  `create_branch`, `delete_branch`) exigí **aprobación humana**: estos permisos están
  configurados en `"ask"` dentro de `opencode.json`; no los bajes a `allow` sin decisión
  explícita del humano. Origen: consigna Semana 4 (aprobación para escrituras).
- Tratá el entorno como **práctica sin datos reales**: no subas datos de personas reales ni
  capturas de datos privados a la base ni a los documentos. Origen: consigna Semana 4 ("nada
  de producción con datos reales").
- Para el mapeo, leé el esquema **directo del Host por MCP** (`information_schema`,
  `list_tables`) y citá el resultado real; no infieras el esquema desde los documentos.
  Origen: consigna Semana 4, paso 5.

## 8. Protocolo de memoria (Engram)

- Proyecto en la memoria: `app-comentarios`.
- AL INICIAR una sesión: buscar memorias del proyecto relacionadas con la tarea antes de
  proponer nada.
- AL DECIDIR algo de diseño: guardar tipo «decision» con qué, por qué y dónde.
- AL RESOLVER un bug: guardar tipo «bugfix» con causa raíz y cómo se detectó.
- AL TERMINAR una sesión: guardar un resumen (hecho, pendiente, próximos pasos).
- NUNCA guardar secretos, credenciales ni datos personales: los secretos viven en variables
  de entorno; en las memorias solo se escribe la ruta de la variable (`%ENGRAM_API_KEY%`).
- Si una memoria contradice la spec, gana la spec: avisar y proponer corregir la memoria.
- Regla propia: al cerrar una tarea con iteraciones de ajuste, guardar qué falló y cómo se
  arregló (tipo «bugfix») con la causa raíz, no solo el resultado final; y verificar con
  `get_conversation` lo que se guardó antes de dar por buena una memoria.
- Herramienta: servidor MCP `engram` en `opencode.json` (mcp-remote, key por variable de
  entorno). Borrar conversaciones de memoria requiere aprobación humana explícita
  (`mcp_engram_delete_conversation: "ask"`; en lote por CLI, visto bueno en el chat con
  inventario previo).
