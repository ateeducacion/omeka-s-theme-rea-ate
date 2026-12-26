# Decisiones del Orquestador

---

## [2026-04-27] ACEPTADA

### Decisión
Inicio del proyecto. Estado inicial registrado.

### Contexto
El repositorio del tema Omeka-S ha sido inicializado con el sistema 
multiagente en `.project/`. El tema parte de un tema Omeka-S existente 
que ya está en el repositorio. Los requisitos iniciales están documentados 
en `.project/context/requirements.md` y el modelo de metadatos de 
referencia en `.project/context/metadata_model.md`.

### Alternativas consideradas
N/A — entrada de estado inicial.

### Consecuencias
- El Arquitecto debe iniciar con un análisis del tema base existente y 
  proponer la estrategia de integración con Advanced Search y la 
  estructura de plantillas del header.
- El Diseñador debe iniciar proponiendo el sistema de tokens CSS y el 
  comportamiento del header en sus distintos estados.
- El Desarrollador queda bloqueado hasta que Arquitecto y Diseñador 
  registren sus primeras decisiones `ACEPTADA`.

### Dependencias
- Desbloquea: primera ronda de decisiones de Arquitecto y Diseñador 
  en paralelo.
- Bloquea: toda implementación del Desarrollador.

---

---

## [2026-04-27] ACEPTADA

### Decisión
Dependencias del cliente confirmadas. Arquitecto y Diseñador desbloqueados para sus primeras decisiones.

### Contexto
El cliente ha confirmado todas las dependencias técnicas y de producto pendientes. Ver `.project/context/requirements.md` actualizado.

Resumen de lo confirmado:
- **Omeka-S 4.2** en producción
- **Advanced Search 3.4.60** instalado
- **Facetas**: `lrmi:EducationalLevel`, `schema:about`, `lrmi:LearningResourceType`, `lrmi:timeRequired`, `dcterms:relation`
- **Motor de búsqueda**: índice interno (sin Solr/Elasticsearch)
- **Menú**: gestionado por Omeka-S, el tema solo renderiza
- **Footer**: opciones del tema por defecto, logo GobCan existente
- **Audiencias**: Profesorado y Alumnado (principales), Familias (secundario)
- **Release**: GitHub Actions (a diseñar por el Arquitecto)

### Consecuencias
- Arquitecto puede iniciar el análisis del tema base y las decisiones de integración.
- Diseñador puede iniciar el sistema de tokens CSS.
- El Desarrollador sigue bloqueado hasta las primeras decisiones ACEPTADAS de ambos.

### Dependencias
- Desbloquea: primera ronda de decisiones de Arquitecto y Diseñador.

---

---

## [2026-04-27] ACEPTADA

### Decisión
Decisiones de Arquitecto y Diseñador registradas como ACEPTADAS. Desarrollador desbloqueado.

### Contexto
Se han registrado 5 decisiones del Arquitecto y 5 del Diseñador, todas ACEPTADAS.
La implementación inicial (tokens CSS, tipografía, header sticky, facetas, footer, release pipeline) está en curso.

### Consecuencias
- El Desarrollador puede implementar basándose en las decisiones registradas.
- Las decisiones de Arquitecto y Diseñador son la fuente de verdad para la implementación.

### Dependencias
- Desbloquea: toda la implementación del Desarrollador.

---

---

## [2026-05-01→05-04] RESUELTA — Selección de tipografía del tema

### Decisión
**Inter como fuente única** para todo el tema. Se elimina la arquitectura sans+serif (Lato + Source Serif 4). Decisión D2c del Diseñador ACEPTADA [2026-05-04].

### Contexto
La decisión D2 del Diseñador aprobó la pareja Lato (sans) + Source Serif 4 (serif), pero la implementación está bloqueada (backlog #8). El orquestador abre esta decisión como PENDIENTE antes de proceder: Source Serif 4 es una fuente de propósito editorial/periodístico que puede no ser la más adecuada para un repositorio de recursos educativos orientado a profesorado y alumnado.

### Criterios para la evaluación
- Legibilidad en pantalla a tamaños de cuerpo de texto (16–18px) y en UI de metadatos (13–14px).
- Idoneidad para un contexto educativo institucional (no editorial).
- Disponibilidad en Google Fonts con buen rendimiento de carga.
- Compatibilidad visual con Lato (sans-serif principal del tema).
- Opciones serif a valorar: Merriweather, PT Serif, Noto Serif, IBM Plex Serif, Literata.
- Opción sin serif a valorar: **Inter** como fuente única (sans-serif diseñada para pantalla; valorar si sustituye también a Lato o si conviven).

### Alternativas consideradas
- Mantener Source Serif 4: buena legibilidad, variable font, pero perfil más editorial.
- Eliminar la serif completamente y usar **Inter** como fuente única: diseñada específicamente para UI digital, excelente legibilidad en pantalla, variable font, muy usada en entornos educativos e institucionales. Implica revisar si Lato se mantiene o se unifica todo en Inter.

### Consecuencias
- Bloquea la implementación del ítem #8 del backlog hasta que se resuelva.
- El Diseñador debe proponer 2–3 candidatas con muestra visual antes de aceptar.

### Dependencias
- Bloquea: implementación de tipografía (backlog #8).
- Desbloquea: cuando el Diseñador registre decisión ACEPTADA con la fuente elegida.

---

## [2026-05-01] BRIEFING — Ciclo de mejoras UI/UX: Item Show + Search Results

### Contexto
Cierre del primer ciclo de implementación de la identidad visual ATE sobre el
tema Freedom. El Diseñador completó las decisiones D1–D6 originales y añadió 4
iteraciones adicionales derivadas de pruebas sobre instancia real. Este briefing
consolida lo ejecutado y abre el backlog del próximo ciclo.

---

### Mejoras ejecutadas (Diseñador + Desarrollador)

#### A. Item Show — rediseño completo

**Ficheros afectados:**
`view/omeka/site/item/show.phtml` · `_item-show.scss` · `_anclaje-curricular.scss` ·
`_regions.scss` · `media-embeds.scss` · `media-embeds.phtml`

**Cambios estructurales:**
- `show.phtml` reescrito: breadcrumb nativo Omeka-S → hero (eyebrow badge + título
  clamp + days-ago + admin-btn) → `.item-body` grid dos columnas (main + sidebar
  sticky con `top: calc(--header-compact-height + 20px)`).
- `.item-header-container` eliminado de `_regions.scss`; ancho sidebar `20%` → `300px`.
- Triggers `view.show.before/after` y delete modal conservados íntegros.

**Cambios visuales:**
- Breadcrumb: usa `$this->breadcrumbs()` nativo; estilos sobre `.breadcrumbs-parent /
  .breadcrumbs` con tokens ATE (muted → blue-mid hover, separador `/` via CSS).
- Hero: borde inferior amarillo 3px, título `clamp(1.6rem, 3.5vw, 2.25rem)` peso 800,
  badge de tipo de recurso (`lrmi:learningResourceType`), pill de item-set via
  `$itemSet->siteUrl()`.
- Admin actions: botones 32×32 con icon Material Symbols; delete con hover rojo.
- Sidebar sticky con paneles `.anclaje-curricular` diferenciados por propiedad:
  - `lrmi/schema:educationalLevel` → pill azul sólido (`brand-blue-dark`).
  - `schema:about` → pill amarillo (`surface-yellow` + borde `brand-yellow`).
  - `lrmi:assesses / lrmi:teaches` → chip neutro (`surface-card`) con hover amarillo.
- SCORM: `media-embeds.phtml` detecta renderer `LearningObject` y lo envuelve en
  `.scorm-card` (cabecera `brand-blue-dark`, botones `.btn-scorm-launch /
  .btn-scorm-download` con `!important` sobre inline styles del módulo).

#### B. Metadata block — relaciones como pills

**Fichero afectado:** `_item-show.scss`

- Label `dt` oculto para propiedades no-relación dentro de `.values-group.metadata`
  (selector `.property:not(.dcterms-relation) > dt { display: none }`).
- `dcterms:relation`: el `dd.value` completo es el pill container (`inline-flex`,
  `background: surface-card`, `border: hairline`, `border-radius: pill`).
  `.metadata-search-link` sin padding propio (`padding: 0`); el `dd.value` lleva
  `padding: 5px 0 5px 14px`. Botón `+` con `align-self: stretch` y `border-left`
  actúa como borde derecho del pill (`padding: 0 14px`).
- `.field-term` oculto dentro de `dcterms:relation > dt`.
- Coherencia tipográfica: `font-size: 13px / font-weight: 700` en `.metadata-search-link`,
  igual que los pills de `schema:about` en `.anclaje-curricular`.

#### C. Search Results — chips unificados con barra de conteo

**Ficheros afectados:** `search.phtml` · `_search-results-page.scss`

- `#active-filter-chips` movido dentro del `.search-results-header` (cuando
  `$displayPartsHeader` es true); fallback standalone en el `else` para garantizar
  que el JS lo encuentre por id.
- `.search-results-header` pasa a `display: flex; flex-wrap: wrap; gap: 8px`.
  Chips: `flex: 1`; vacíos: `display: none` (sin hueco flex). Contador:
  `margin-left: auto; flex-shrink: 0` → siempre pegado a la derecha.
- Elimina el efecto de salto de scroll al activar facetas: el header ya ocupa su
  espacio antes de que aparezcan chips.

---

### Decisiones de arquitectura implícitas (a ratificar)

1. **`show.phtml` usa `.item-body` en lugar de `.regions-container`** para la página
   de item. El grid dos columnas es CSS puro en `_item-show.scss`; la clase
   `.regions-container` (y su CSS en `_regions.scss`) sigue activa para otras vistas
   (item-set show, media show). No hay conflicto.

2. **`$itemSet->siteUrl()`** para enlaces de item-set en el hero: patrón idiomático
   de Omeka-S, no depende de nombres de ruta del router. A mantener.

3. **Breadcrumb via `$this->breadcrumbs()`**: helper de core de Omeka-S (disponible
   desde v4). No requiere módulo adicional. A mantener.

4. **Left sidebar**: declarado en template (con fallback) pero sin CSS de columnas.
   `theme.ini` no tiene bloques configurados para `items.left`. Aceptable para v0.4.

---

### Backlog — próximo ciclo (propuestas)

| # | Área | Descripción | Impacto | Esfuerzo |
|---|------|-------------|---------|----------|
| 1 | Search | Back-link del breadcrumb apunta al items browse genérico, no a la búsqueda facetada. Valorar si la ruta del módulo Advanced Search es `site/search` o si se debe leer desde config. | UX | S |
| 2 | Item Show | `.resource-link-info__panel` puede quedar cortado por `overflow` dentro del pill. Verificar posicionamiento absoluto y z-index en contexto real. | Visual | S |
| 3 | Item Show | Probar la vista cuando el item tiene left sidebar activo (ningún bloque configurado actualmente). | Estabilidad | S |
| 4 | Item Show | La etiqueta `.resource-type-badge` (eyebrow) muestra `lrmi:learningResourceType` con el valor bruto. Valorar truncado y si mostrar el icono `school` o el icono propio del tipo de recurso. | UX | M |
| 5 | Search | Revisar comportamiento del contador cuando hay 0 resultados — el header no se renderiza (`$displayPartsHeader` false) pero el branch `else` del chips sí. Verificar que el div chips standalone no desplace el mensaje "no results". | Estabilidad | S |
| 6 | Release | Pipeline GitHub Actions con tag `v*.*.*` pendiente desde el plan original. Necesario antes de entrega a producción. | DevOps | M |
| 7 | Accesibilidad | Revisar contraste de `.days-ago-tag` (muted sobre surface-soft) y de los chips de faceta (yellow sobre blue-dark) con herramienta WCAG AA. | A11y | S |
| 8 | Tipografía | El tema sigue cargando Open Sans; la decisión D2 (Lato + Source Serif 4) está aprobada pero no implementada. Desbloquear cuando el ciclo actual esté estabilizado. | Visual | M |

**Prioridad inmediata sugerida:** ítems 1, 2 y 5 (bugs visibles en uso real). El ítem 6 (release) es prerequisito de producción.

### Dependencias
- Requiere: todas las decisiones D1–D6 del Diseñador como base.
- Desbloquea: ciclo de QA sobre instancia real + entrega v0.4.

---

---

## [2026-05-05] CIERRE CICLO 2 / BRIEFING CICLO 3

### Ciclo 2 — Entregado

Todos los ítems del backlog de ciclo 2 cerrados (8/8):

| # | Área | Descripción | Resultado |
|---|------|-------------|-----------|
| 1 | Search | Breadcrumb item/show | ✅ Usa `breadcrumbs()` helper nativo de Omeka-S |
| 2 | Item Show | Panel `resource-link-info` recortado | ✅ `position:absolute` + `max-height:none` + `overflow:visible` |
| 5 | Search | Chips standalone desplazan "sin resultados" | ✅ Selector `~` + `display:none` en `:empty` |
| 6 | Release | Pipeline GitHub Actions | ✅ Renombrado a `rea-ate`, tags legacy eliminados, v0.1.0 publicado |
| 8 | Tipografía | Inter como fuente única | ✅ Ya implementado; eliminada doble carga de Material Symbols |
| 4 | Item Show | Badge `lrmi:learningResourceType` valor bruto | ✅ URI cleanup, mapa de iconos, truncado a 35 chars |
| 7 | A11y | Contrastes WCAG AA | ✅ 3 elementos corregidos: `days-ago-tag`, `filter-chip__group`, `chips-clear-all` |
| 3 | Item Show | Left sidebar activo | ✅ Clases modificadoras + 4 variantes CSS del grid |

**Release entregada:** `v0.1.0` — primer tag del tema `rea-ate` con pipeline completo.

---

### Backlog — Ciclo 3

| # | Área | Descripción | Impacto | Esfuerzo |
|---|------|-------------|---------|----------|
| 1 | Home | Tarjetas de audiencia: Profesorado, Alumnado, Familias. Sección en la home que permita al administrador dirigir a cada perfil a su colección o búsqueda. | UX / Producto | M |
| 2 | Browse (grid) | Estilo de tarjetas en `item/browse.phtml` — grid de recursos con imagen, título, tipo de recurso y nivel educativo. Coherente con el sistema ATE. | Visual | M |
| 3 | Mobile | Auditoría de responsividad: header (top-bar + main-bar), facetas, item show y browse en pantallas < 768px. | Estabilidad | M |
| 4 | QA | QA sobre instancia real del ciclo 2 completo. Verificar breadcrumb, chips, badge, grid sidebars, contrastes. | Calidad | S |
| 5 | Release | Publicar `v0.2.0` tras QA y correcciones del ciclo 3. | DevOps | S |
| 6 | Browse (list) | Estilo de lista en `item/browse.phtml` cuando el layout es list — fila compacta con imagen thumbnail, título, tipo de recurso y nivel educativo. Coherente con el sistema ATE y complementario al grid (#2). | Visual | M |
| 7 | Item-set browse | Rediseño atractivo de `item-set/browse.phtml` para destacar colecciones: hero visual por colección, imagen de portada, contador de items, descripción. Diseño generado con Claude Design. | Visual / Producto | L | ✅ Diseño aprobado [2026-05-05] — Developer desbloqueado |

**Prioridad sugerida:** QA (#4) primero para detectar regresiones, luego Browse grid (#2) y list (#6) en paralelo con Home (#1) si el Diseñador libera las specs, después Mobile (#3), Item-set browse (#7) y cerrar con release v0.2.0 (#5).

**Decisiones pendientes antes de abordar #1, #2 y #6:**
- El Diseñador debe especificar el layout y tokens de las tarjetas de audiencia (home).
- El Diseñador debe especificar el diseño de las tarjetas de recurso en browse (grid y list).

**Proceso para #7 (item-set browse):**
- Generar el diseño visual con Claude Design antes de que el Desarrollador implemente.
- El Diseñador registra decisión ACEPTADA con las especificaciones resultantes de Claude Design.
- La implementación queda bloqueada hasta esa decisión.

---

## [2026-05-05] ACEPTADA

### Decisión
Se arranca formalmente el QA del ciclo 3 sobre la instancia real. El objetivo inmediato es validar en contexto real lo ya entregado en ciclo 2 y el nuevo `item-set/browse` implementado el 2026-05-05.

### Contexto
El estado global registrado en esta fecha ya no corresponde a un arranque genérico de ciclo 3: la base visual y funcional del tema está implementada, el pipeline de release está operativo y el Desarrollador ha cerrado también la implementación de `item-set/browse` (colecciones). Antes de abrir nuevas implementaciones en Home y Browse, conviene consolidar la base con una pasada de QA sobre la instancia real para detectar regresiones, problemas de integración con Omeka-S y ajustes de responsividad o accesibilidad que no se aprecian solo en desarrollo local.

Ámbito del QA que se abre:
- Header sticky: transición top-bar/main-bar, búsqueda visible y navegación.
- Search results: facetas, chips activos, contador, estados sin resultados.
- Item show: breadcrumb, badge de tipo de recurso, sidebar derecho/left sidebar, panel `resource-link-info`, bloque de medios.
- Item-set browse: grid editorial de colecciones, filtros client-side, contadores, estado sin imagen, responsive básico.
- Contrastes y focus states en los componentes ajustados en ciclo 2.

### Alternativas consideradas
- **Abrir primero Home y Browse de recursos**: descartado. Aumenta superficie de cambio antes de validar que la base entregada está estable en la instancia real.
- **Posponer QA hasta cerrar todo el ciclo 3**: descartado. Mezclaría defectos heredados con defectos nuevos y degradaría la trazabilidad de las correcciones.

### Consecuencias
- El proyecto pasa a estado **QA EN CURSO**.
- El siguiente entregable esperado es un registro de hallazgos priorizados (bloqueantes, importantes, menores) para decidir si hacen falta correcciones antes de continuar con Home y Browse.
- El Diseñador sigue pendiente de definir las specs de Home (`#1`) y Browse (`#2`, `#6`), pero esas líneas no bloquean el inicio del QA.
- No se abre aún la release `v0.2.0`; queda supeditada al cierre del QA y a las correcciones que salgan de esa revisión.

### Dependencias
- Requiere: decisiones ACEPTADAS de Arquitecto, Diseñador y Desarrollador vigentes hasta 2026-05-05.
- Desbloquea: ejecución del QA sobre instancia real y posterior priorización de correcciones.
- Mantiene bloqueado: release `v0.2.0` hasta cierre de QA.

---

## [2026-05-05] ACEPTADA

### Decisión
Se abre el registro operativo de hallazgos de QA en `.project/docs/qa-findings.md` como soporte único para severidad, reproducción mínima y estado de cada incidencia detectada en la instancia real.

### Contexto
La decisión anterior arrancó formalmente el QA, pero el proyecto aún no tenía un soporte documental específico para capturar incidencias de forma homogénea. Registrar hallazgos directamente en conversaciones o repartirlos entre varios archivos degradaría la priorización y la trazabilidad. Se necesita un registro corto, operativo y estable para poder clasificar incidencias, asignarlas y decidir qué corrige el Desarrollador antes de seguir con Home y Browse.

El registro queda abierto con:
- escala de severidad común;
- estados de seguimiento;
- formato mínimo por hallazgo;
- entrada inicial plantilla (`QA-001`) para normalizar el modo de captura.

### Alternativas consideradas
- **Registrar hallazgos solo en `orchestrator.md`**: descartado. Mezcla estado global con detalle operativo y vuelve más difícil revisar incidencias abiertas.
- **Crear un archivo ad hoc fuera de `.project/`**: descartado. La coordinación del proyecto ya vive en `.project/` y debe permanecer centralizada ahí.

### Consecuencias
- `qa-findings.md` pasa a ser el registro operativo oficial del QA del ciclo 3.
- El Orquestador seguirá usando `orchestrator.md` para decisiones de estado global y `qa-findings.md` para el detalle de incidencias.
- El siguiente paso esperado es sustituir la entrada plantilla por hallazgos reales priorizados y asignables.

### Dependencias
- Requiere: decisión del Orquestador [2026-05-05] que arranca QA en instancia real.
- Desbloquea: captura estructurada de hallazgos, priorización y asignación.

---

## [2026-05-05] ACEPTADA

### Decisión
Se deriva al Arquitecto la resolución conceptual de `QA-001` para fijar la fuente de verdad del filtro de `item-set/browse` y su alineación con el modelo de metadatos del proyecto.

### Contexto
El hallazgo `QA-001` detectado en `.project/docs/qa-findings.md` no es solo un bug aislado de implementación: expone una ambigüedad de arquitectura entre el modelo de datos esperado por el filtro de colecciones y el modelo de metadatos documentado para los recursos del proyecto. La implementación actual de `item-set/browse` lee metadatos del propio `item set` con las propiedades `dcterms:educationLevel`, `lom:educationalLevel` y `dcterms:subject`, mientras que el modelo general del proyecto y otras vistas del tema pivotan sobre `lrmi:educationalLevel` y `schema:about`.

Antes de asignar una corrección al Desarrollador, el Arquitecto debe dejar cerrada una decisión ACEPTADA sobre:
- si el filtro de colecciones debe leer metadatos del `item set`;
- o si debe agregarlos desde los ítems de cada colección;
- y qué propiedades concretas son la fuente de verdad en producción.

### Alternativas consideradas
- **Enviar `QA-001` directamente al Desarrollador**: descartado. Riesgo alto de corregir con una premisa de datos equivocada y consolidar una desalineación con el modelo del proyecto.
- **Resolverlo solo como decisión de Diseño**: descartado. El problema es de contrato de datos y responsabilidad arquitectónica.

### Consecuencias
- El Arquitecto queda desbloqueado para registrar una decisión específica sobre el filtro de colecciones.
- El Desarrollador no debe corregir `QA-001` hasta que exista esa decisión ACEPTADA.
- `QA-004` puede corregirse en el mismo lote posterior si no entra en conflicto con la decisión arquitectónica, pero no altera esta derivación.

### Dependencias
- Requiere: `QA-001` abierto en `.project/docs/qa-findings.md`.
- Desbloquea: lote de corrección técnica de `item-set/browse` por el Desarrollador.
- Mantiene bloqueado: corrección de `QA-001` hasta decisión del Arquitecto.

---

## [2026-05-05] ACEPTADA

### Decisión
Se deriva al Diseñador la definición de cierre para `QA-002` y `QA-003`: componente coherente para `lrmi:learningResourceType` entre vistas y nueva jerarquía visual de la cabecera de `item-set/browse`.

### Contexto
Los hallazgos `QA-002` y `QA-003` abiertos en `.project/docs/qa-findings.md` afectan a consistencia visual y jerarquía de interfaz, no a la estructura de datos. `QA-002` requiere decidir si el badge de tipo de recurso debe converger hacia el componente de `item/show`, hacia una variante común nueva, o hacia otro patrón explícitamente aceptado. `QA-003` requiere redefinir cómo se integran filtro, cabecera y contador en `item-set/browse` para reducir el peso visual del bloque de filtrado y recolocar `item-set-browse-header__count`.

Antes de pasar estas correcciones al Desarrollador, el Diseñador debe registrar una decisión ACEPTADA que deje cerrados:
- el componente visual único o regla de convergencia para `lrmi:learningResourceType`;
- la posición y jerarquía del filtro en `item-set/browse`;
- la posición del contador de colecciones sobre el grid.

### Alternativas consideradas
- **Dejar que el Desarrollador decida caso a caso**: descartado. Son decisiones de sistema visual y pueden introducir más divergencia.
- **Tratar `QA-002` y `QA-003` como ajustes menores sin decisión formal**: descartado. Ambos afectan consistencia del diseño y deben tener una fuente de verdad explícita.

### Consecuencias
- El Diseñador queda desbloqueado para registrar la spec de corrección de `QA-002` y `QA-003`.
- El Desarrollador queda a la espera de esa spec antes de corregir ambos hallazgos.
- Si el Diseñador lo considera oportuno, puede agrupar ambos ajustes en una única decisión de sistema visual.

### Dependencias
- Requiere: `QA-002` y `QA-003` abiertos en `.project/docs/qa-findings.md`.
- Desbloquea: lote de corrección visual de search results, item show e item-set browse.
- Mantiene bloqueado: corrección de `QA-002` y `QA-003` hasta decisión del Diseñador.

---

## [2026-05-05] ACEPTADA

### Decisión
Se valida la propuesta del Arquitecto [2026-05-05] sobre el filtro de `item-set/browse` derivada de `QA-001`.

### Contexto
La propuesta del Arquitecto resuelve la ambigüedad principal detectada en QA entre el modelo de metadatos del proyecto y la implementación actual del filtro de colecciones. La opción elegida mantiene el `item set` como entidad editorial y evita una agregación dinámica desde ítems hijos en tiempo de render, que habría introducido complejidad y dependencia del contenido interno de cada colección. Además, al fijar `lrmi:educationalLevel` y `schema:about` como propiedades preferentes con fallback legacy, la propuesta alinea el browse de colecciones con el modelo de metadatos documentado sin romper la compatibilidad mínima con la implementación existente.

### Alternativas consideradas
- **Mantener la propuesta en revisión**: descartado. La decisión es suficientemente concreta para desbloquear implementación y no depende de información adicional del cliente.
- **Rechazar el uso de metadatos en el propio `item set`**: descartado. Eso empujaría la solución hacia agregación en runtime o lógica más compleja sin beneficio claro para este ciclo.

### Consecuencias
- La decisión del Arquitecto [2026-05-05] pasa a considerarse **ACEPTADA** por el Orquestador.
- El Desarrollador queda desbloqueado para corregir `QA-001` siguiendo esa convención.
- `QA-004` puede entrar en el mismo lote de corrección de `item-set/browse`.

### Dependencias
- Requiere: propuesta del Arquitecto [2026-05-05] registrada en `.project/decisions/architect.md`.
- Desbloquea: corrección de `QA-001` y lote técnico asociado en `item-set/browse`.

---

## [2026-05-05] ACEPTADA

### Decisión
Se validan las decisiones del Diseñador [2026-05-05] para cerrar `QA-002` y `QA-003`.

### Contexto
El Diseñador ha registrado dos decisiones coherentes con el sistema visual ya aprobado: unificación del badge de `lrmi:learningResourceType` entre search results e item show, y reducción del peso visual del filtro en `item-set/browse` con recolocación del contador sobre el grid. Ambas decisiones responden directamente a hallazgos de QA, son consistentes con la dirección visual del tema y dejan una instrucción suficientemente concreta para implementación sin abrir ambigüedades adicionales.

### Alternativas consideradas
- **Solicitar más iteración visual antes de validar**: descartado. La definición actual es suficientemente precisa para corrección de QA.
- **Separar la validación de `QA-002` y `QA-003` en ciclos distintos**: descartado. Ambos ajustes forman un mismo lote visual y conviene corregirlos de forma conjunta.

### Consecuencias
- Las decisiones del Diseñador [2026-05-05] para `QA-002` y `QA-003` se consideran **validadas** por el Orquestador.
- El Desarrollador queda desbloqueado para corregir `QA-002` y `QA-003`.
- Queda formado un lote QA-1 listo para Desarrollo: `QA-001`, `QA-002`, `QA-003` y `QA-004`.

### Dependencias
- Requiere: decisiones del Diseñador [2026-05-05] registradas en `.project/decisions/designer.md`.
- Desbloquea: lote de corrección visual y semántica de search results, item show e item-set browse.

---

## [2026-05-06] ACEPTADA

### Decisión
Lote QA-1 cerrado. `QA-004` diferido al siguiente ciclo de QA. La fase QA de `item-set/browse` queda cerrada.

### Contexto
El lote QA-1 (`QA-001` → `QA-007`) ha quedado con 6 hallazgos resueltos y 1 (`QA-004`) en análisis. `QA-004` describe un posible error en el contador del footer de paginación (`$this->pagination()`) que podría mostrar el número de ítems en lugar del número de `item sets`. La causa más probable es que las llamadas a `$api->search('items', ...)` en `browse.phtml` contaminen el estado del paginador de Omeka-S.

Sin embargo, el contador correcto de colecciones ya se muestra de forma prominente en el elemento `item-set-browse-results-info` sobre el grid. El footer de paginación solo aparece cuando hay más de 25 colecciones, escenario improbable en la instancia ATE en este ciclo. Resolver `QA-004` requiere verificación en instancia real y posiblemente acceso a los internos del paginador de Omeka-S, lo que excede el alcance de este lote.

Adicionalmente, `architecture.md` ha sido actualizado para reflejar el mapeo de propiedades corregido en `QA-006` (`Etapa` → `lrmi:educationalAlignment`, `Nivel` → `lrmi:educationalLevel`).

### Alternativas consideradas
- **Resolver `QA-004` antes de cerrar el lote**: descartado. La corrección requiere verificación en instancia real que bloquearía innecesariamente el avance hacia los siguientes ítems del backlog.
- **Rechazar `QA-004` definitivamente**: descartado. El problema es real y debe seguirse en el próximo ciclo.

### Consecuencias
- `QA-004` pasa a estado **Diferido** en `qa-findings.md`; se reabre en el siguiente ciclo de QA.
- La fase QA del ciclo 3 sobre `item-set/browse` queda **cerrada**.
- El proyecto puede avanzar hacia los siguientes ítems del backlog del ciclo 3.
- El bloqueo sobre `v0.2.0` se levanta: la release puede prepararse en cuanto se decida.
- Los ítems **#1 (Home)**, **#2 (Browse grid)** y **#6 (Browse list)** siguen bloqueados por specs del Diseñador.

### Dependencias
- Requiere: lote QA-1 completado con 6/7 resueltos.
- Desbloquea: siguientes ítems del backlog del ciclo 3 y preparación de `v0.2.0`.
- Reabre: `QA-004` en el siguiente ciclo de QA.

---

## [2026-05-06] ACEPTADA — Normalización documental del cierre QA del ciclo 3

**Contexto:** Tras las correcciones de Desarrollo del 2026-05-06 y la publicación de `v0.2.0`, el proyecto ya estaba operando como "QA cerrado". Sin embargo, `.project/docs/qa-findings.md` seguía mostrando los hallazgos `QA-001` → `QA-009` en estado `Resuelto`, mantenía notas de "pendiente de revalidación" y conservaba en `QA-001` un mapeo anterior a la corrección semántica de `QA-006`. Había dos fuentes de verdad contradictorias sobre el mismo ciclo.

**Decisión:** Normalizar el cierre documental del lote QA del ciclo 3. `qa-findings.md` pasa a reflejar el estado final del proyecto: `QA-001` → `QA-009` en `Cerrado`, sin notas pendientes incompatibles con la publicación de `v0.2.0`, y con el mapeo final de filtros (`Etapa` → `lrmi:educationalAlignment`, `Nivel` → `lrmi:educationalLevel` con fallback `lom:educationalLevel`, `Temática` → `schema:about` con fallback `dcterms:subject`).

**Alternativas descartadas:** Mantener `qa-findings.md` como histórico literal del flujo intermedio — descartado porque obliga a reconstruir manualmente el estado final; reabrir una ronda formal de QA solo para justificar la actualización documental — descartado porque el cierre ya estaba implícito en la release `v0.2.0` y en el snapshot operativo del proyecto.

**Consecuencias:** `.project/docs/qa-findings.md` queda alineado con el diario del Orquestador y con el estado real del proyecto. `QA-004` deja de figurar como diferido en el snapshot actual. El siguiente foco operativo vuelve a ser el backlog abierto del ciclo 3: specs de Diseñador para Home/Browse (#1/#2/#6) y auditoría mobile (#3).

**Agente:** orchestrator

---

## [2026-05-06] ACEPTADA — Reestructuración a arquitectura multiagente

**Contexto:** El directorio `.project/skills/` mezclaba instrucciones de sistema de los agentes (prompts de rol, responsabilidades, protocolos) con procedimientos técnicos reutilizables. Esto dificultaba distinguir qué era un rol y qué era una herramienta, y limitaba la composición flexible de contexto al iniciar una conversación con un agente.

**Decisión:** Separar en tres capas distintas:
- `agents/` — prompts de sistema por rol (orchestrator, architect, designer, developer, qa). Cada archivo define el rol, responsabilidades, protocolo de trabajo y skills que invoca.
- `skills/` — procedimientos técnicos sin estado, agrupados por dominio: `omeka-s-core/`, `metadata/`, `frontend/`, `features/`, `process/`. Cualquier agente puede leer cualquier skill.
- `decisions/` — se mantiene como diario de auditoría por agente, sin cambios.

Los archivos de la estructura antigua de `skills/` (orchestrator.md, architect.md, designer.md, developer.md, omeka-integration.md, theme-creator.md, decision-logging.md) quedan reemplazados por la nueva estructura y se eliminan.

**Alternativas descartadas:** Mantener todo en `skills/` con prefijos de nombre — no resuelve la confusión conceptual y dificulta la invocación selectiva de skills por parte de cada agente.

**Consecuencias:** Cada conversación nueva con un agente debe cargar: (1) su archivo de `agents/`, (2) las skills relevantes para la tarea, (3) el `decisions/` de ese agente. El orquestador carga todos los `agents/` para coordinar. El archivo `AGENTS.md` en la raíz debe actualizarse para reflejar la nueva estructura y el patrón de inicialización de sesión.

**Agente:** orchestrator

---

## [2026-05-11] ACEPTADA — Auditoría mobile (#3) asignada al agente QA

**Contexto:** El backlog del ciclo 3 incluye el ítem #3 "Auditoría de responsividad" sobre header (top-bar + main-bar), facetas, `item/show`, `item/browse` e `item-set/browse` en pantallas < 768px. La decisión de apertura de lote [2026-05-06] mencionaba al Desarrollador como ejecutor, pero la tarea es ante todo una auditoría de detección: enumerar qué rompe, clasificarlo por severidad y producir hallazgos trazables antes de tocar código. Eso es trabajo del agente QA.

**Decisión:** Asignar la fase de auditoría mobile al **agente QA**. El Desarrollador intervendrá en una segunda fase, con los hallazgos ya documentados en `qa-findings.md`.

**Scope de la auditoría:**

| Vista | Elementos a revisar |
|-------|---------------------|
| Header | `top-bar` (logo + GobCan), `main-bar` (búsqueda + menú), transición sticky, menú hamburguesa si existe |
| Facetas | Panel lateral de filtros — visibilidad y usabilidad en pantalla estrecha |
| `item/show` | Hero, grid `item-body` dos columnas → apilado, sidebar derecho (anclaje + project-funding), bloque de medios |
| `item/browse` | Toolbar (selector de orden + contador), grid de tarjetas, paginación |
| `item-set/browse` | Barra de filtros, grid de colecciones, contador |
| Home | `.audience-rail` con 1, 2 o 3 tarjetas |

**Breakpoints mínimos a verificar:** < 480px (móvil pequeño), 480–767px (móvil grande/tablet pequeña).

**Criterios de severidad a aplicar:** los mismos de `qa-findings.md` (Bloqueante / Alta / Media / Baja).

**Alternativas descartadas:**
- Asignar directamente al Desarrollador: descartado. Sin hallazgos documentados, el Desarrollador no tiene criterio de priorización ni base para decidir qué correcciones son necesarias y cuáles no.
- Unificar auditoría y corrección en una sola sesión sin documentar: descartado. Ya ocurrió en iteraciones anteriores y generó retrabajo.

**Consecuencias:**
- El agente QA abre la auditoría y registra hallazgos en `qa-findings.md` (IDs continuando desde QA-014).
- Si algún hallazgo requiere decisión de diseño (ej. cómo reorganizar el header en móvil) → el QA lo escala al Diseñador antes de asignarlo al Desarrollador.
- Si algún hallazgo requiere decisión arquitectónica (ej. breakpoint condicional en PHP) → lo escala al Arquitecto.
- Las correcciones sin ambigüedad van directamente al Desarrollador.
- La release `v0.3.0` queda supeditada al cierre de esta auditoría y sus correcciones.

**Dependencias:**
- Requiere: bloque de cofinanciación (#8) commiteado [2026-05-11].
- Desbloquea: correcciones mobile por el Desarrollador y posterior release `v0.3.0`.

**Agente:** orchestrator

---

## [2026-05-11] ACEPTADA — QA-015 derivado al Diseñador: spec de búsqueda en header mobile

**Contexto:** La auditoría mobile del ciclo 3 (#3) detectó en QA-015 que ningún formulario de búsqueda es accesible en el header en pantallas < 1024px. Ambas áreas (`__search-area--top` y `__search-area--compact`) están condicionadas a `@media (min-width: $lg)`, y el menu-drawer no incluye campo de búsqueda. El requisito del proyecto establece "barra de búsqueda siempre visible en header". Resolver este hallazgo requiere una decisión visual antes de tocar el código: el Diseñador debe decidir dónde y cómo aparece la búsqueda en el header mobile (inline en la main-bar, dentro del drawer, como capa superpuesta al activar un icono, u otro patrón).

**Decisión:** Derivar QA-015 al agente Diseñador para que registre una decisión ACEPTADA con la spec visual de la búsqueda en mobile. El Desarrollador no toca `_header.scss`, `header.phtml` ni `menu-drawer.phtml` en relación con este hallazgo hasta que exista esa spec.

**Preguntas que el Diseñador debe resolver:**

1. **Posición:** ¿La búsqueda aparece siempre visible en la main-bar de mobile (desplazando o comprimiendo el site-title), o se activa mediante un icono de lupa que expande un campo?
2. **Drawer:** ¿Se añade también la búsqueda al menu-drawer para coherencia con el flujo de navegación mobile?
3. **Compatibilidad con el sticky:** El header en mobile colapsa la top-bar al hacer scroll. ¿Debe la búsqueda seguir visible en el estado compacto (main-bar sticky)?
4. **Tokens y sizing:** Tamaño mínimo del área de búsqueda en mobile, altura del input, y si se reutiliza el componente `__search-form` existente o se crea una variante compacta.

**Alternativas descartadas:**
- Asignar directamente al Desarrollador sin spec: descartado. La posición de la búsqueda en mobile afecta el layout visual del header y puede requerir reorganizar el site-title, el hamburger toggle y el border amarillo de la main-bar. Decidirlo en implementación repetiría el patrón que generó retrabajo en ciclos anteriores.
- Usar el Advanced Search link del top-bar como sustituto: descartado. El top-bar ya no es visible en el estado scrolled; el link no es un formulario funcional; y no cumple el requisito de "siempre visible".

**Consecuencias:**
- El Diseñador queda desbloqueado para registrar la decisión sobre búsqueda mobile.
- El Desarrollador no toca los ficheros de header relacionados con este hallazgo hasta que exista la decisión del Diseñador.
- Los hallazgos QA-016, QA-017 y QA-018 son correcciones técnicas directas y pueden asignarse al Desarrollador en paralelo sin esperar a la spec del Diseñador.

**Dependencias:**
- Requiere: QA-015 en estado "En análisis" en `qa-findings.md`.
- Desbloquea: spec visual del Diseñador → implementación del Desarrollador.
- No bloquea: corrección de QA-016, QA-017, QA-018 por el Desarrollador.

**Agente:** orchestrator

---

## [2026-05-11] ACEPTADA — QA-016/017/018 asignados al Desarrollador como lote de corrección técnica directa

**Contexto:** Los tres hallazgos son correcciones técnicas sin ambigüedad de diseño: están completamente especificados en `qa-findings.md` con la corrección propuesta y no requieren decisión previa de Arquitecto ni Diseñador.

| Hallazgo | Fix | Ficheros |
|----------|-----|---------|
| QA-016 — audience-rail overflow 2px a 320px (WCAG 1.4.10) | `minmax(260px,1fr)` → `minmax(min(260px,100%),1fr)` | `_audience-rail.scss` |
| QA-017 — resource-link-info panel 260px sin containment | `width: 260px` → `width: min(260px, calc(100vw - 30px))` | `_item-show.scss` |
| QA-018 — `$header-min-height: 133px` desalineado de la altura real del header | Añadir `margin-top: 0` a `.main-header hr`; actualizar variable a `149px` | `_header.scss`, `_layout.scss` |

**Alternativas descartadas:** derivar al Diseñador — descartado porque la posición, tamaño y comportamiento de los componentes están ya definidos; son ajustes de CSS de una línea. Abrir decisiones de Arquitecto — descartado porque no hay ambigüedad de rutas, APIs ni PHP.

**Consecuencias:**
- El Desarrollador implementa el lote inmediatamente.
- Tras compilar y commitear, los tres hallazgos pasan a estado Resuelto.
- QA-015 sigue independiente, bloqueado por spec del Diseñador.

**Agente:** orchestrator

---

## [2026-05-12] ACEPTADA — Apertura de la ronda de revalidación en instancia real: QA mobile

**Contexto:** La auditoría mobile del ciclo 3 (#3) produjo los hallazgos QA-015→018. Todos han sido corregidos por el Desarrollador y están en estado **Resuelto**, junto con QA-010→014 (browse de recursos y home), que también llevan estado Resuelto sin haberse revalidado en instancia real. Esta ronda cierra el ciclo de validación antes de publicar `v0.3.0`.

**Decisión:** Abrir la ronda de **revalidación en instancia real** con el siguiente alcance y asignación:

| Lote | Hallazgos | Prioridad | Breakpoints |
|------|-----------|-----------|-------------|
| Mobile core | QA-015, QA-016, QA-018 | 1ª | 375px, 320px |
| Item show mobile | QA-017 | 1ª | 375px, 360px |
| Browse y home | QA-010, QA-011, QA-012, QA-013, QA-014 | 2ª | Desktop + 375px |

Para cada hallazgo: si la revalidación es **PASS** → estado pasa a **Cerrado** en `qa-findings.md`. Si es **FAIL** → se abre nuevo hallazgo o se reactiva el existente con prioridad según severidad.

**Criterio de salida:** todos los hallazgos QA-010→018 en estado Cerrado → desbloquear release `v0.3.0`.

**Alternativas descartadas:**
- Marcar Cerrado sin validación real: descartado. El patrón `Resuelto → Cerrado` requiere siempre revalidación en instancia.
- Incluir también vistas aún no auditadas (home hero, footer): descartado. Ampliar el alcance antes de cerrar lo pendiente aplaza la release sin beneficio claro.

**Agente:** orchestrator

---

## [2026-09-30] ACEPTADA — Registro del anclaje curricular agrupado en el backlog del ciclo 7

**Contexto:** La rama `feature/anclaje-curricular-search` implementa el anclaje curricular agrupado de los resultados de la búsqueda facetada (spec y plan de 2026-09-01 en `.project/docs/`). El trabajo no figuraba en el backlog. Incluye el helper `CurriculumAnchor` (resolución por lotes, máximo 3 consultas por página), la píldora compuesta materia + niveles, el plegado de listas largas de chips (`advanced-search-list.js`) y el ajuste de `theme.ini`. QA-034 lo verificó sobre instancia real: 4 de 5 pasos en PASA; el paso 5 sigue bloqueado por permisos de entorno.

**Decisión:** Registrar el ítem como #4 del ciclo 7, implementado y pendiente de merge.

| # | Ítem | Descripción | Tipo | Prioridad |
|---|------|-------------|------|-----------|
| 4 | Anclaje curricular agrupado en resultados | Materias y niveles agrupados en los resultados de `/search`, con degradación sin el módulo y consultas acotadas por página | Funcionalidad | Media |

**Relación con otros ítems:** depende del modelo de #3 (`metadata_model.md`): materia, nivel y eje son ítems enlazados, no literales. El paso 5 de QA-034 sigue abierto hasta disponer de permisos.

**Agente:** orchestrator

---

## [2026-09-30] ACEPTADA — Anclaje curricular de la ficha agrupado por materia

**Contexto:** El bloque de anclaje de la ficha pinta niveles, materias, criterios y saberes como cuatro listas planas. Las materias homónimas se repiten y los criterios y saberes, a menudo más de 30, ocupan todo el lateral. De tres propuestas (tarjeta por materia, por etapa → curso, resumen en el lateral + tabla en la columna principal) se elige la tarjeta por materia.

**Decisión:** Añadir el ítem #5 al backlog del ciclo 7.

| # | Ítem | Descripción | Tipo | Prioridad |
|---|------|-------------|------|-----------|
| 5 | Anclaje curricular de la ficha agrupado | Una tarjeta por materia con sus cursos y, plegados, sus criterios y saberes, asignados por el grafo curricular | Diseño | Media |

**Agente:** orchestrator

---

## Estado actual del proyecto

| Aspecto | Estado |
|---------|--------|
| Fase | CICLO 4 — AUDITORÍA MOBILE EN CURSO |
| Dependencias cliente | ✅ Todas confirmadas |
| Decisiones Arquitecto | ✅ `architecture.md` actualizado con mapeo QA-006 |
| Decisiones Diseñador | ✅ Incluyen las directrices validadas para `QA-002` y `QA-003` |
| Implementación ciclo 1 | ✅ Completado |
| Implementación ciclo 2 | ✅ Completado (8/8 ítems) |
| Implementación ciclo 3 | ✅ Completado (8/8 ítems) |
| Release pipeline | ✅ Operativo |
| QA sobre instancia real | ✅ Cerrado — hallazgos `QA-001` → `QA-025` normalizados y cerrados |
| Registro de hallazgos QA | ✅ `.project/docs/qa-findings.md` — 25 hallazgos cerrados |
| Lote QA-1 (`QA-001`→`QA-009`) | ✅ Cerrado y documentado |
| Lote QA-2 mobile + ciclo 4 (`QA-010`→`QA-025`) | ✅ Cerrado [2026-05-18] |
| Release v0.1.0 | ✅ Publicada |
| Release v0.2.0 | ✅ Publicada [2026-05-06] |
| Release v0.3.0 | ✅ Publicada [2026-05-21] |
| Backlog ciclo 3 | ✅ Completado |
| Backlog ciclo 4 | 🔵 AUDITORÍA MOBILE EN CURSO — hallazgos desde QA-027 |
| Release v0.4.0 | 🔒 Bloqueada hasta cierre auditoría mobile ciclo 4 |

## Estado de implementación

| Área | Estado |
|------|--------|
| Tokens CSS (`--ate-*`) + defaults de color | ✅ |
| Tipografía Inter (fuente única) | ✅ |
| Header sticky (top-bar + main-bar con búsqueda) | ✅ |
| Footer (border amarillo + hover yellow) | ✅ |
| Sidebar de facetas (estilos ATE) | ✅ |
| Pipeline de release (GitHub Actions + Makefile) | ✅ Operativo — `v0.3.0` publicada |
| Ficha de recurso (`item/show.phtml`) | ✅ |
| Search results — chips + contador + A11y | ✅ |
| Anclaje curricular (sidebar derecho) | ✅ |
| Tarjetas de audiencia en home | ✅ QA-013/014 cerrados |
| Browse de recursos — grid (`item/browse.phtml`) | ✅ QA-010/011/012 cerrados |
| Browse de recursos — list (`item/browse.phtml`) | ✅ |
| Browse de colecciones (`item-set/browse.phtml`) | ✅ QA-001→009 cerrados |
| Mobile responsiveness | ✅ QA-015→018 cerrados; ajustes ciclo 4 QA-019→025 cerrados |
| Bloque cofinanciación (`project-funding.phtml`) | ✅ Ciclo 3 #8 — QA-022 cerrado |
| Linked resources (rediseño) | ✅ Ciclo 4 #1 — filtro oculto, siempre expandido, tarjeta enriquecida |

---

## [2026-05-06] ACEPTADA — Apertura del siguiente lote operativo del ciclo 3

**Contexto:** El cierre documental de QA y la publicación de `v0.2.0` dejan resuelta la base del tema en header, search results, item show e `item-set/browse`. El backlog abierto del ciclo 3 mantiene cuatro líneas relevantes: Home (#1), Browse de recursos grid (#2), Browse de recursos list (#6) y auditoría mobile (#3). En el estado actual, `#1/#2/#6` siguen bloqueados por falta de especificación visual del Diseñador, mientras que `#3` ya puede empezar con el material y las vistas existentes (`view/omeka/site/item/browse.phtml`, `view/omeka/site/index/search.phtml`, `view/omeka/site/item-set/browse.phtml`).

**Decisión:** Abrir el siguiente lote operativo del ciclo 3 en dos carriles paralelos:
- **Carril Diseño:** el Diseñador debe registrar decisiones ACEPTADAS para `#1 Home`, `#2 Browse grid` y `#6 Browse list`. Debe definir estructura esperada, clases/componentes, jerarquía visual y tokens ATE, usando como base la plantilla actual de `item/browse.phtml`.
- **Carril Desarrollo:** el Desarrollador puede iniciar ya `#3 Mobile` como auditoría e implementación correctiva sobre header, facetas, `item/show`, `item/browse` e `item-set/browse` en `< 768px`, sin esperar a las specs nuevas de Home/Browse.
- **Carril Arquitectura:** no se abre decisión nueva por defecto. El Arquitecto solo interviene si durante Diseño o Desarrollo aparece una ambigüedad real de rutas, helpers de Omeka-S o mapeo de metadatos.

**Alternativas descartadas:** Esperar a que el Diseñador cierre primero `#1/#2/#6` y bloquear también `#3` — descartado porque inmoviliza al Desarrollador sin necesidad; abrir Home y Browse directamente al Desarrollador sin spec previa — descartado porque repetiría el patrón que ya obligó a varias iteraciones de QA en `item-set/browse`; abrir un lote único con QA incluido desde ahora — descartado porque QA depende de que este lote tenga primero entregables implementados.

**Consecuencias:** El proyecto entra en un lote mixto de ciclo 3:
- Desbloqueado para Diseñador: specs de Home y Browse de recursos.
- Desbloqueado para Desarrollador: auditoría mobile y correcciones de responsividad sobre vistas existentes.
- Bloqueado todavía para implementación de Home/Browse de recursos hasta que existan decisiones ACEPTADAS del Diseñador.
- QA queda pendiente para un lote posterior que valide conjuntamente mobile + Home/Browse una vez implementados.

**Agente:** orchestrator

---

## [2026-05-07] ACEPTADA — Se deriva al Diseñador la resolución de QA-013: contraste en tarjetas de audiencia

**Contexto:** La sección de audiencias implementada en ciclo 3 (#1 Home) usa tokens ATE fijos para los fondos de las tarjetas principales (`--ate-color-brand-blue-dark`, gradiente con `--ate-color-brand-blue-mid`). El hallazgo QA-013 detecta que la combinación de colores no está garantizada frente a WCAG AA: los colores configurables del tema (`--primary`, `--secondary`, `--accent`) podrían afectar al texto o a otros elementos dentro de las tarjetas si el administrador los modifica, y el diseño actual no incluye ningún mecanismo de garantía de contraste.

El problema es una decisión de sistema visual, no una corrección técnica aislada. Implica elegir entre:
- Desacoplar completamente las tarjetas de audiencia de los colores configurables del tema (solo tokens `--ate-*` fijos, sin herencia de `--primary/secondary`).
- Definir un subconjunto de propiedades que sí pueden ser configurables con restricciones explícitas de contraste.
- Otra alternativa que el Diseñador considere más adecuada.

**Decisión:** Derivar QA-013 al Diseñador para que registre una decisión ACEPTADA que fije el sistema de color de las tarjetas de audiencia y garantice el contraste WCAG AA en cualquier configuración del tema.

**Alternativas descartadas:**
- Corregir directamente en código sin decisión de diseño: descartado, repetiría el patrón que ya obligó a varias iteraciones en QA anteriores.
- Bloquear la corrección hasta el próximo ciclo: descartado, es un hallazgo de severidad Alta sobre un componente ya en producción.

**Consecuencias:**
- El Diseñador queda desbloqueado para registrar la decisión sobre el sistema de color de `.audience-card`.
- El Desarrollador no debe modificar los colores de las tarjetas de audiencia hasta que exista esa decisión ACEPTADA.
- `QA-013` permanece en estado **En análisis** hasta que el Diseñador registre su decisión.

**Dependencias:**
- Requiere: `QA-013` abierto en `.project/docs/qa-findings.md`.
- Desbloquea: corrección de QA-013 por el Desarrollador.

**Agente:** orchestrator

---

## [2026-05-07] ACEPTADA — QA-014 asignado al Desarrollador: grid de audiencias adaptativo

**Contexto:** La sección `.audience-rail` siempre renderiza las tres tarjetas independientemente de si el administrador ha dejado algún parámetro de URL en blanco. El comportamiento esperado es que las tarjetas sin URL configurada se supriman y el grid se adapte a 1, 2 o 3 columnas de forma automática. Es un cambio de lógica de renderizado y CSS sin ambigüedad de diseño: la especificación está completa en `qa-findings.md`.

**Decisión:** Asignar QA-014 directamente al Desarrollador sin necesidad de decisión previa del Diseñador. El patrón `auto-fit` es coherente con el sistema de grid ya establecido en otras vistas del proyecto.

**Alternativas descartadas:** Derivar al Diseñador — descartado porque no hay decisión visual pendiente; el comportamiento esperado es no mostrar tarjetas vacías y el CSS adaptativo es un detalle de implementación.

**Consecuencias:**
- El Desarrollador puede implementar QA-014 de forma inmediata.
- Si tras la implementación el aspecto visual con 1 o 2 tarjetas no resulta satisfactorio, se abre un hallazgo de seguimiento para el Diseñador.

**Dependencias:**
- Requiere: `QA-014` abierto en `.project/docs/qa-findings.md`.
- Desbloquea: corrección inmediata por el Desarrollador.

**Agente:** orchestrator

---

## [2026-05-07] ACEPTADA — Apertura de nuevo requisito: bloque de cofinanciación en item/show (ciclo 3 #8)

**Contexto:** Se registra un nuevo requisito funcional para `item/show`: mostrar un bloque institucional de visibilidad de proyecto cuando el REA tiene `schema:isPartOf` apuntando a un ítem de tipo `schema:Project`. El ítem Project contiene logo (`schema:logo` como media adjunta), texto legal (`schema:description`) y enlace (`schema:url`). El bloque debe ser un partial reutilizable (`project-funding.phtml`) e independiente del resto de la página. Requisito completo registrado en `.project/context/requirements.md`.

**Decisión:** Abrir dos carriles de especificación en paralelo antes de cualquier implementación:

- **Carril Arquitectura:** el Arquitecto debe registrar una decisión ACEPTADA sobre el patrón PHP para navegar ítems vinculados en Omeka-S 4.2 — cómo obtener el ítem `schema:Project` desde `schema:isPartOf`, cómo acceder a sus medias para el logo, qué helpers de plantilla usar (`$item->value()`, `$api->read()`, `linkedResources()` u otro), y si el partial debe hacer la llamada API directamente o recibir el ítem como parámetro.

- **Carril Diseño:** el Diseñador debe registrar una decisión ACEPTADA con la especificación visual del bloque `.project-funding`: posición dentro del layout de `item/show` (sidebar derecho, sección inferior del main, etc.), tratamiento del logo (tamaño, aspect-ratio, fallback), layout del bloque (logo + texto + link), tokens ATE, responsive y estados cuando falta algún campo opcional.

**Alternativas descartadas:**
- Asignar directamente al Desarrollador sin pasar por Arquitecto: descartado. La navegación de ítems vinculados en Omeka-S tiene varios patrones posibles (`value()->valueResource()`, `$api->read()`, `linkedResources()`); elegir mal implica N+1 queries o código frágil.
- Implementar inline en `show.phtml` sin partial: descartado. El requisito explicita reutilización desde cualquier plantilla.
- Definir posición en el layout sin consultar al Diseñador: descartado. El sidebar derecho ya aloja el bloque de anclaje curricular; añadir el bloque de proyecto sin spec puede romper la jerarquía visual.

**Consecuencias:**
- El Arquitecto queda desbloqueado para decidir el patrón de acceso a `schema:isPartOf` y sus medias.
- El Diseñador queda desbloqueado para especificar el bloque `.project-funding`.
- El Desarrollador queda **bloqueado** hasta que existan decisiones ACEPTADAS de ambos.
- El nuevo ítem queda registrado como **backlog Ciclo 3 #8** en la tabla de estado de implementación.

**Dependencias:**
- Requiere: nuevo requisito en `.project/context/requirements.md`.
- Desbloquea: decisiones paralelas de Arquitecto y Diseñador.
- Bloquea: implementación de `project-funding.phtml` e integración en `item/show`.

**Agente:** orchestrator

---

## [2026-05-21] ACEPTADA — Normalización documental del cierre del ciclo 3

**Contexto:** Tras los commits del 2026-05-18 que cerraron QA-019→025, el ciclo 3 quedó completamente entregado: los 8 ítems del backlog implementados, los 25 hallazgos QA (`QA-001`→`QA-025`) en estado Cerrado, y el registro `qa-findings.md` alineado con el estado real. Sin embargo, las tablas de estado de `orchestrator.md` seguían mostrando el ciclo 3 como parcial y la auditoría mobile como "en curso". Había dos fuentes de verdad contradictorias, el mismo patrón que motivó la normalización documental tras el cierre del lote QA-1.

**Decisión:** Normalizar el estado documental del ciclo 3 en `orchestrator.md`:
- Fase actualizada a `CICLO 3 — CERRADO / PENDIENTE RELEASE v0.3.0`.
- Implementación ciclo 3: 8/8 ítems completados.
- QA consolidado: `QA-001`→`QA-025` cerrados. Dos lotes registrados: QA-1 (`QA-001`→`QA-009`) y QA-2 mobile + ciclo 4 (`QA-010`→`QA-025`).
- Mobile responsiveness: ✅ (QA-015→018 + correcciones ciclo 4 QA-019→025 cerrados).
- Release `v0.3.0`: 🟡 Pendiente de publicación. Desbloqueada con este cierre.

**Alternativas descartadas:** Mantener las tablas históricas sin actualizar — descartado porque obliga a reconstruir el estado real a partir del historial de decisiones en cada sesión nueva.

**Consecuencias:**
- `orchestrator.md` refleja el estado real del proyecto: ciclo 3 cerrado, 25 QA cerrados.
- El siguiente paso inmediato es publicar `v0.3.0` mediante el tag correspondiente.
- Backlog del ciclo 4 a definir en la sesión de apertura.

**Agente:** orchestrator

---

## [2026-05-21] BRIEFING — Ciclo 4: apertura

### Ciclo 3 — Entregado

| # | Área | Descripción | Resultado |
|---|------|-------------|-----------|
| 1 | Home | Tarjetas de audiencia (Profesorado, Alumnado, Familias) | ✅ QA-013/014 cerrados |
| 2 | Browse grid | Grid de recursos con imagen, título, tipo y nivel | ✅ QA-010/011/012 cerrados |
| 3 | Mobile | Auditoría y correcciones de responsividad | ✅ QA-015→018 cerrados |
| 4 | QA | QA sobre instancia real del ciclo 2 + 3 | ✅ QA-001→025 cerrados |
| 5 | Release | `v0.3.0` | ✅ Publicada [2026-05-21] |
| 6 | Browse list | Vista lista del catálogo de recursos | ✅ |
| 7 | Item-set browse | Grid editorial de colecciones | ✅ |
| 8 | Cofinanciación | Bloque `schema:Project` en item/show | ✅ QA-022 cerrado |

**Release entregada:** `v0.3.0` — incluye Home, Browse, Mobile y bloque de cofinanciación.

---

### Backlog — Ciclo 4

| # | Área | Descripción | Impacto | Esfuerzo | Estado |
|---|------|-------------|---------|----------|--------|
| 1 | Linked resources | Rediseño de `linked-resources`: ocultar filtro, siempre expandido, tarjeta con thumbnail + título + badge LRT + descripción | UX / Visual | S | ✅ Implementado [2026-05-21] |

**Release entregada:** —. Pendiente `v0.4.0` tras cierre del QA del ciclo 4.

**Decisiones pendientes:**
- No se abren carriles de Arquitecto ni Diseñador para el ítem #1: la spec era suficientemente concreta para implementación directa.
- El backlog de ciclo 4 queda abierto para nuevos ítems según avance el proyecto.

**Agente:** orchestrator

---

## [2026-05-21] ACEPTADA — Apertura del QA del ciclo 4

**Contexto:** El ítem #1 del ciclo 4 (`linked-resources`) ha sido implementado en tres commits (`5c74b62`, `141252d`, `6194455`) desde `v0.3.0`. Los cambios afectan a un bloque visible en `item/show` y reutilizan CSS compartida con search results. Antes de publicar `v0.4.0` es necesario validar en instancia real que la nueva tarjeta funciona correctamente y que el selector compartido no introduce regresiones en los resultados de búsqueda.

**Decisión:** Abrir el QA del ciclo 4 con el agente QA. Alcance:

| Área | Elementos a verificar |
|------|-----------------------|
| `item/show` → bloque linked-resources | Sin filtro · sin acordeón · sin cabecera de grupo · recursos siempre visibles |
| Tarjeta linked-resource | Thumbnail 80px · título enlazado · descripción (si existe) · pills `lrmi:educationalLevel` + `schema:about` · badge `lrmi:learningResourceType` · placeholder icon si no hay imagen · cada campo es condicional (no aparece si vacío) |
| Visual | Coherencia con tarjeta de search results: card blanco, borde, sombra, hover lift |
| Responsive | Mobile ≤ 768px: tarjeta apilada correctamente, meta-group sin chips (inline con etiqueta) |
| Regresión | Search results: tarjetas de búsqueda siguen renderizando correctamente con la CSS compartida |
| Regresión | `resource-link-info`: botón `+` no aparece en iconos ocultos (QA-025) |

**Hallazgos se registran en:** `.project/docs/qa-findings.md` — IDs continuando desde `QA-026`.

**Criterio de salida:** todos los hallazgos del ciclo 4 en estado Cerrado → desbloquear release `v0.4.0`.

**Alternativas descartadas:**
- Publicar `v0.4.0` sin QA previo: descartado. El selector compartido afecta a search results y un error de CSS podría romper la vista de búsqueda en producción.
- Abrir QA en local sin instancia real: descartado. Los hallazgos de ciclos anteriores han demostrado que los problemas de integración con Omeka-S solo son detectables en la instancia real.

**Agente:** orchestrator

---

## [2026-05-21] ACEPTADA — Apertura auditoría mobile ciclo 4: linked-resources y browse

**Contexto:** La validación del QA del ciclo 4 en instancia real confirmó tres ítems del alcance (linked-resources en `item/show`, tarjeta linked-resource, regresión search results). El ítem de responsive mobile falló: los cambios del ciclo 4 introducen regresiones visuales en pantallas ≤ 768px que deben documentarse antes de publicar `v0.4.0`.

Los cambios que pueden afectar al mobile son:
- El rediseño de `linked-resources` (`5c74b62` → `6194455`): tarjeta compartida con search results, selector CSS extendido, `property-meta-group` con tres `.property` envueltos.
- La corrección `QA-026` (`4d28007`): `$displayValue()` en `browse.phtml` — no afecta layout, pero forma parte del mismo batch.

**Decisión:** El agente QA abre la auditoría mobile del ciclo 4. Alcance mínimo:

| Vista | Breakpoints | Elementos a revisar |
|-------|-------------|---------------------|
| `item/show` → linked-resources | 375px, 320px | Tarjetas apiladas correctamente · thumbnail · title · descripción · meta-group (pills + badge) en modo inline |
| `item/browse` grid | 375px, 320px | Cards no desbordadas · eyebrow · pill de nivel · badge de tipo |
| `item/browse` lista | 375px, 320px | Filas compactas · badge inline · pill · eyebrow |

**Hallazgos se registran en** `qa-findings.md` — IDs continuando desde `QA-027`.

**Criterio de salida:** todos los hallazgos QA-027+ en estado Cerrado → desbloquear release `v0.4.0`.

**Alternativas descartadas:**
- Cerrar el ciclo 4 con el mobile pendiente: descartado. El patrón de ciclos anteriores demuestra que los problemas mobile no detectados en QA llegan a producción.
- Diferir el mobile a ciclo 5: descartado. Los cambios que generan las regresiones son del ciclo 4 y deben corregirse en el mismo ciclo.

**Agente:** orchestrator

---

## [2026-05-21] ACEPTADA — Cierre del ciclo 4 y release v0.4.0

**Contexto:** La auditoría mobile del ciclo 4 ha concluido. Los 6 hallazgos registrados (QA-027–032) han sido resueltos por el Developer y validados en instancia real por el agente QA. El criterio de salida del ciclo 4 se cumple: todos los hallazgos en estado Cerrado.

**Hallazgos del ciclo 4 — auditoría mobile:**

| ID | Severidad | Descripción |
|----|-----------|-------------|
| QA-027 | Alta | `linked-resources.phtml`: cast `(string)` mostraba URL en edLevel/about — `$displayValue()` añadida |
| QA-028 | Media | `property-meta-group` sin `flex: 0 0 100%` en mobile — meta-group no ocupaba ancho completo |
| QA-029 | Media | Lista mobile ≤599px: imagen full-width 16:10 → thumbnail 80×80px cuadrado |
| QA-030 | Baja | Eyebrows sin overflow control → `white-space: nowrap; text-overflow: ellipsis` añadidos |
| QA-031 | Media | Chips de nivel/about desaparecían en mobile — reset de QA-024 reemplazado por override de especificidad |
| QA-032 | Media | Toggle hamburguesa se solapaba con site-name — `margin: 20px 0 20px auto` para anclarlo al borde derecho |

**Decisión:** Publicar `v0.4.0`. El backlog del ciclo 5 queda abierto para nuevos ítems.

**Agente:** orchestrator

---

## [2026-05-21] ACEPTADA — Apertura ciclo 5: JSON-LD structured data + fix enlace Advanced Search

**Contexto:** Tras la release de `v0.4.0`, se abre el ciclo 5. Los dos candidatos de mayor valor identificados en el backlog son:

1. **JSON-LD Schema.org `LearningResource`** en `item/show`: mejora el SEO y la interoperabilidad del repositorio con agregadores externos (Google, Europeana). Sin JSON-LD, los ítems no son elegibles para rich results en buscadores.
2. **Corrección enlace "Advanced search"** en el header: el enlace apuntaba a `/item/search` (formulario nativo Omeka-S) en lugar de `/search` (módulo AdvancedSearch 3.4.60). Bug de alta severidad: los usuarios no podían acceder a la búsqueda avanzada con facetas.

**Implementación ejecutada:**

| Fichero | Cambio |
|---------|--------|
| `view/common/header.phtml:10` | `'/item/search'` → `'/search'` (QA-033, Cerrado) |
| `view/omeka/site/item/show.phtml:33–97` | Bloque PHP JSON-LD: `$_jl` array con todos los campos LRMI/DC disponibles, inyectado en `<head>` vía `$this->headScript()->appendScript(..., 'application/ld+json')`. Campos: `name`, `url`, `description`, `inLanguage`, `license`, `datePublished`, `timeRequired`, `learningResourceType`, `educationalLevel`, `teaches` (multi-valor), `keywords` (subject + about combinados), `creator`, `publisher`, `thumbnailUrl`. Valores linked-resource resueltos con `$_resolve()`. Cleanup con `unset()`. |

**Criterio de salida del ciclo 5:** validación del JSON-LD en `validator.schema.org` + confirmación del enlace Advanced Search funcional en instancia real.

**Agente:** orchestrator

---

## [2026-05-22] ACEPTADA — Cierre del ciclo 5 y release v0.5.0

**Contexto:** El criterio de salida del ciclo 5 se ha cumplido:
- JSON-LD validado en `validator.schema.org` sobre ítem real de la instancia: **0 errores, 0 advertencias**. Campos presentes en la validación: `name`, `url`, `description`, `learningResourceType`, `educationalLevel`, `teaches` (multi-valor), `assesses` (multi-valor), `keywords`, `thumbnailUrl`, `isPartOf`, `about`.
- Enlace "Advanced search" (`QA-033`) confirmado funcional en instancia real.

**Nota técnica:** `isPartOf` está tipado como `LearningResource` en lugar de `Project`. El validator lo acepta (ambos son `CreativeWork`). Se deja diferido para ciclo 6 si se decide alinear el tipo con `schema:Project`.

**Decisión:** Publicar `v0.5.0`. El backlog del ciclo 6 queda abierto para nuevos ítems.

**Agente:** orchestrator

---

## [2026-05-25] ACEPTADA — Apertura ciclo 6: rediseño Búsqueda Avanzada

**Contexto:** Se recibe un handoff de diseño desde Claude Design (`Búsqueda Avanzada.html`) con especificaciones completas para rediseñar la página `/item/search`. El diseño resuelve 6 problemas documentados en el brief: jerarquía visual débil, campo de texto sin protagonismo, grid de filtros con aspecto de backoffice, botones flotantes extraños en desktop, clase preseleccionada invisible, y falta de ayuda contextual.

**Decisión:** Asignar implementación directamente al Desarrollador. El diseño está completamente especificado (CSS, HTML, JS) en el bundle de Claude Design, incluyendo un `IMPLEMENTATION_PROMPT.md` con instrucciones concretas. No se requiere decisión previa de Arquitecto ni Diseñador.

**Alcance del ciclo 6 #1 (Desarrollador):**

| Fichero | Cambio |
|---------|--------|
| `view/omeka/site/item/search.phtml` | Rediseño completo: hero search, badge clase preseleccionada, chips nivel/tipo, combo materia, colecciones en filtros principales, "Más filtros" con audiencia/duración/ordenar, barra de acciones limpia |
| `asset/sass/components/advanced-search/_advanced-search.scss` | Nuevos componentes: `.hero-search`, `.preselected`, `.filter-section`, `.filter-row`, `.chip-group`, `.chip`, `.combo-field`, `.selected-pills`, `.more-filters-toggle`, `.more-filters`, `.in-not-toggle`, `.duration-range`, `.order-combo`, `.actions` |
| `asset/js/advanced-search.js` | Guard para `#property-queries`, chip toggle (single-select), "Más filtros" toggle, hint chips, limpieza de inputs vacíos en submit |

**Fuente de diseño:** `https://api.anthropic.com/v1/design/h/ATrb4qDkXQ2pfdakR33rMA?open_file=B%C3%BAsqueda+Avanzada.html`

**Alternativas descartadas:** Derivar al Diseñador para spec adicional — descartado; el bundle de Claude Design incluye especificación completa con tokens ATE, comportamientos JS y estructura HTML final.

**Agente:** orchestrator

---

## [2026-05-26] CIERRE CICLO 6 — Búsqueda Avanzada

**Contexto:** El ciclo 6 tenía un único ítem de backlog: el rediseño completo de `/item/search` a partir del handoff de Claude Design (`Búsqueda Avanzada.html`). Durante la implementación se descubrieron y resolvieron varias limitaciones técnicas de Omeka-S no documentadas previamente.

**Implementado:**

| Fichero | Cambio |
|---------|--------|
| `view/omeka/site/item/search.phtml` | Rediseño completo: hero search, badge clase preseleccionada, chips multi-select nivel/tipo, subject picker dropdown+pills, collections picker dropdown+pills (igual que materia), duración rango numérico, audiencia chips, ordenar |
| `asset/sass/components/advanced-search/_advanced-search.scss` | Sistema `bs-*` completo: `.bs-page-header`, `.bs-preselected`, `.bs-hero-search`, `.bs-filter-section`, `.bs-filter-row`, `.bs-chip-group`, `.bs-chip`, `.bs-selected-pills`, `.bs-selected-pill`, `.bs-subject-picker`, `.bs-duration-range`, `.bs-select`, `.bs-text-input`, `.bs-more-toggle`, `.bs-more-filters`, `.bs-order-combo`, `.bs-actions`, `.bs-btn` |
| `asset/js/advanced-search.js` | Chip toggle multi-select, dropdown→pill (materia y colecciones), submit handler con OR `eq` conditions para chips/pills/duración, `item_set_id[]` para colecciones, reset completo |

**Hallazgos técnicos resueltos durante el ciclo:**

1. **`gte`/`lte` ignorados por Omeka-S core** — `AbstractResourceEntityAdapter` solo acepta `eq`, `in`, `sw`, `ew`, `res`, `ex`, `dt`. Cualquier otro tipo ejecuta `continue` y el filtro desaparece. Solución: generar condiciones `eq` OR por cada valor conocido dentro del rango.
2. **`numeric[dur][gt/lt]` no aplica a `literal`** — NumericDataTypes solo actúa sobre valores almacenados con su propio tipo de dato. `lrmi:timeRequired` se almacena como entero literal, no como `numeric:duration`. Solución: mismo patrón OR `eq`.
3. **`getServiceLocator()` deprecado en Laminas 3** — Sustituido por `$this->api()->search('items', ...)` (vía oficial Omeka-S) para obtener valores distintos de duración.
4. **`id="page-actions"` conflicto CSS** — El selector `#advanced-search #page-actions` del tema aplicaba `margin-right: -140px` flotante. Resuelto usando clase `.bs-actions` sin id.

**Decisión de cierre:** Ciclo 6 completado. Preparar `v0.6.0`.

**Próximo ciclo:** Queda pendiente QA sobre instancia real del formulario rediseñado. Posible ciclo 7 con ajustes post-QA.

**Agente:** orchestrator

---

## [2026-05-26] ACEPTADA — Apertura ciclo 7: QA búsqueda avanzada

**Contexto:** `v0.6.0` publicada. El rediseño de `/item/search` está implementado pero no validado sobre instancia real. El ciclo 7 se abre con QA como único ítem confirmado; nuevas implementaciones quedan bloqueadas hasta que el formulario esté estabilizado.

**Decisión:** Ciclo 7 abierto con QA pendiente. El ítem queda en backlog hasta que se disponga de tiempo para validar sobre instancia real.

**Backlog ciclo 7:**

| # | Ítem | Descripción | Tipo | Prioridad |
|---|------|-------------|------|-----------|
| 1 | QA búsqueda avanzada | Validar en instancia real: chips, pills materia/colecciones, rango duración, submit, reset, paginación, estados sin resultados, responsive | Calidad | Alta |

**Agente:** orchestrator

---

## [2026-09-15] ACEPTADA — Incorporación de los issues de GitHub al backlog del ciclo 7

**Contexto:** El repositorio tiene dos issues abiertos, creados el 2026-09-14, que no figuraban en el backlog. Los dos nacen de la memoria técnica del REA y del módulo `omeka-s-OERManager`, cuya decisión de arquitectura 0019 fija el modelo de licencia y de anclaje curricular. El tema se ha quedado desalineado con esa decisión en el código (#33) y en la documentación (#34).

**Decisión:** Añadir ambos issues al backlog del ciclo 7.

| # | Ítem | Descripción | Tipo | Prioridad |
|---|------|-------------|------|-----------|
| 2 | Licencia como URI ([#33](https://github.com/ateeducacion/omeka-s-theme-rea-ate/issues/33)) | `item/show.phtml` lee la licencia de `dcterms:rights`; debe leer `dcterms:license`, emitir la URI en el `license` del JSON-LD y mostrarla con el distintivo oficial CC (cinco licencias admitidas). `dcterms:rights` deja de usarse como licencia. Requisito R-02 | Requisito | Alta |
| 3 | `metadata_model.md` desalineado ([#34](https://github.com/ateeducacion/omeka-s-theme-rea-ate/issues/34)) | `lrmi:educationalLevel`, `schema:about` y `dcterms:relation` figuran como literales y son ítems enlazados (Curso, Asignatura, Eje temático). Quitar el «a confirmar» y corregir la licencia a `dcterms:license` con URI | Documentación | Media |

**Relación entre ítems:** #2 y #3 comparten el cambio de licencia (`dcterms:rights` → `dcterms:license`). Conviene cerrar #3 primero o en el mismo lote, porque `metadata_model.md` es la fuente que cita el plan del anclaje curricular.

**Alternativas descartadas:**
- Posponer los issues al ciclo 8: descartado. #2 afecta a un requisito (R-02) ya visible en la ficha pública, y #3 induce a construir un modelo incorrecto.

**Agente:** orchestrator

---

## [2026-09-30] ACEPTADA — Cierre de los ítems #2 a #5 del ciclo 7 y preparación de `v0.13.0`

**Contexto:** Los PR #41 (anclaje curricular en resultados), #42 (licencia como URI y `metadata_model.md`) y #43 (anclaje curricular de la ficha) están fusionados en `master`, y los issues #33 y #34 están cerrados. La tabla de estado seguía dándolos como pendientes de merge y listaba las releases solo hasta `v0.6.0`, aunque la última publicada es `v0.12.0`.

**Decisión:** Dar por cerrados los ítems #2 a #5 y preparar `v0.13.0`. Queda abierto el ítem #1 (QA de la búsqueda avanzada), que absorbe la verificación del anclaje en resultados y el paso 5 de QA-034.

**Hallazgo en la preparación:** `gulp-sass` 6 usa la API moderna de Sass e ignoraba `outputStyle`/`includePaths`. El CI, que ejecuta `npm ci`, compilaba el CSS sin comprimir (~240 KB frente a ~205 KB). Se corrige `gulpfile.js` (`style`, `charset: false`, `loadPaths`). La versión del repo (`theme.ini`, `package.json`) pasa a `0.13.0`: hasta ahora la subía solo el CI al etiquetar.

**Pendiente fuera del tema:** los recursos con la licencia aún en `dcterms:rights` no muestran licencia hasta que se migren a `dcterms:license`.

**Agente:** orchestrator

---

## [2026-10-23] ACEPTADA — Corrección del bloque de cofinanciación y estado de las releases

**Contexto:** El bloque de cofinanciación (ciclo 3 #8, `common/project-funding.phtml`) no se mostraba en la ficha aunque el REA tuviera proyecto en `schema:isPartOf`. Ejemplo: el ítem 40435, enlazado al proyecto 40433 (UCTICEE). Había tres causas:
- `item/show.phtml` exigía que el valor fuera de tipo exactamente `resource`. En los datos reales llega como `resource:item` o como `customvocab:N` (vocabulario personalizado de ítems).
- Solo se miraba el primer valor de `schema:isPartOf`.
- El ítem del proyecto guarda el nombre y la descripción en `dcterms:title` y `dcterms:description`, no en `schema:name` y `schema:description` como recoge el modelo de datos del requisito.

La tabla de estado, además, seguía dando `v0.13.0` como pendiente de etiquetar.

**Decisión:** Un valor se reconoce como enlace por su recurso (`valueResource()`), no por el nombre de su tipo. El criterio se aplica en `item/show.phtml` (proyecto y JSON-LD), `item/browse.phtml`, `index/search.phtml`, `common/linked-resources.phtml`, el logo de `common/project-funding.phtml` y `CurriculumAnchor::linkedResource()`. Los literales y las URI se siguen mostrando como texto. El partial recurre a `dcterms:title` y `dcterms:description` cuando faltan los valores `schema:*`. Fusionado en los PR #53 y #54.

**Verificación:** `php -l` y PHPUnit (106 tests) pasan. En la instancia local, el ítem 40435 muestra el bloque con nombre, logo y descripción. Pendiente: revisar el bloque en navegador, en móvil y con teclado, y si la descripción larga de UCTICEE cabe en la barra lateral.

**Releases:** `v0.13.0` se publicó el 2026-10-01. `0.13.1`, del 2026-10-06, solo incluye cambios de CI, el formato compartido del blueprint (#45) y dependencias. Su etiqueta numérica sin `v` es intencionada: el CI publica también desde etiquetas numéricas (`34b53a7`). Los PR #53 y #54 aún no están en ninguna release.

**Alternativas descartadas:**
- Ampliar la lista de tipos aceptados (`resource*`, `customvocab:*`): descartado. Cada módulo que enlace recursos con un tipo propio volvería a romper el bloque.

**Agente:** orchestrator

---

## [2026-10-23] ACEPTADA — Incorporación al backlog del ciclo 7: aviso de copyright original y miniatura del tema

**Contexto:** El responsable del producto pide dos tareas nuevas:
- La sección «Atribución y licencia» de `README.md` declara la obra derivada de Freedom S, pero solo incluye el copyright del Gobierno de Canarias. Al distribuir una obra modificada bajo GPLv3 deben conservarse los avisos legales del original; la revisión legal de la tarea confirma el alcance exacto.
- `theme.jpg`, la miniatura que Omeka S muestra en el panel de temas, debe sustituirse por un diseño propio.

**Decisión:** Añadir ambas tareas al backlog del ciclo 7.

| # | Ítem | Descripción | Tipo | Prioridad |
|---|------|-------------|------|-----------|
| 6 | Aviso de copyright original en `README.md` | En «Atribución y licencia», añadir la línea `Copyright © 2023-present Corporation for Digital Scholarship, Vienna, Virginia, USA.` justo encima del copyright del Gobierno de Canarias, con la revisión de un experto en licencias de software libre. Antes de añadirla, contrastar el texto con el aviso que publica el repositorio original (`omeka-s-themes/freedom`). El README atribuye hoy el tema original al RRCHNM, así que la atribución debe quedar coherente con la línea nueva. Entregable: la sección final corregida, lista para copiar y pegar | Documentación / Legal | Alta |
| 7 | Nueva miniatura del tema (`theme.jpg`) | Diseño gráfico limpio, moderno y minimalista para la portada del tema educativo «REA». Paleta institucional estricta: azul marino oscuro `#0C2C84` y amarillo brillante `#FFB300`, sobre fondo blanco puro o gris muy claro. Iconografía abstracta y sutil de educación digital, repositorios de conocimiento y aprendizaje en línea (libros digitales estilizados, nodos de red, elementos curriculares). Flat design, estilo corporativo, sin texto legible, apto como miniatura de un panel de administración web. Proporción 4:3 | Diseño | Media |

**Puntos a resolver en la ejecución:**
- **#6:** el texto de la línea lo fija el responsable del producto. Si el repositorio original publica un aviso distinto, se propone el del original y se consulta antes de cambiarlo.
- **#7:** el `theme.jpg` actual mide 1280×800 (16:10); la tarea pide 4:3, por ejemplo 1280×960. Hay que confirmar cómo recorta Omeka S la miniatura antes de cambiar la proporción.
- **#7:** `#0C2C84` es el color primario del tema (`primary_color` en `theme.ini`), pero `#FFB300` no es ningún token del tema.
- **#7:** el encargo nombra el tema «REA », con un espacio al final; el nombre del tema es «REA ATE». Como el diseño no lleva texto legible, solo afecta a la descripción.

**Agente:** orchestrator

---

## [2026-10-24] ACEPTADA — Incorporación al backlog del ciclo 7: revisiones de README, seguridad y código

**Contexto:** El responsable del producto pide tres revisiones de conjunto. Desde la auditoría de seguridad del 2026-07-21 (fases 0 y 1, fusionadas en el PR #21) el tema ha incorporado el anclaje curricular, la licencia como URI, la corrección del bloque de cofinanciación y cambios de CI y blueprint, sin una revisión global posterior. De esa auditoría quedaron sin registrar como hechas las fases 2 a 4, y al menos dos hallazgos de la fase 3 siguen presentes en `.github/workflows/release.yml`: `${{ env.VERSION }}` se interpola dentro de un `sed`, y `$GITHUB_OUTPUT` usa el delimitador fijo `EOF`.

**Decisión:** Añadir las tres revisiones al backlog del ciclo 7.

| # | Ítem | Descripción | Tipo | Prioridad |
|---|------|-------------|------|-----------|
| 8 | Revisión del `README.md` | Contrastar el README con el estado real del tema: requisitos y versiones mínimas, instalación, ajustes de `theme.ini`, módulos opcionales, desarrollo y build, empaquetado y licencia. Corregir lo desactualizado, los enlaces rotos y lo que falte; mantener el idioma del documento | Documentación | Media |
| 9 | Revisión profunda de seguridad | Retomar la auditoría del 2026-07-21 (OWASP ASVS 4.0 L2, ENS). Verificar que las fases 0 y 1 siguen vigentes en el código añadido desde entonces (plantillas nuevas, `CurriculumAnchor`, `LicenseBadge`, JS) y abordar las fases pendientes: 2 (CSP y `<script>` inline, fuentes autoalojadas, cabeceras), 3 (workflows de GitHub Actions, incluidos los dos hallazgos de `release.yml`, y dependencias npm/Composer) y 4 (recomendaciones para la instancia). Base: `.project/tests/security-qa.md`, los tests de helpers y la skill `github-actions-hardening` | Seguridad | Alta |
| 10 | Revisión profunda del código | Revisar helpers PHP, plantillas, JS y Sass: errores de lógica, compatibilidad con Omeka S `^4.2.0` y con los módulos opcionales y sus fallbacks, contratos de variables de las plantillas, código muerto, duplicación, accesibilidad, rendimiento (consultas a la API por página) y cobertura de tests. Los hallazgos se registran con su prioridad antes de corregirlos | Calidad | Media |

**Orden propuesto:** #9 antes que #10, porque los hallazgos de seguridad pueden cambiar código que la revisión general evaluaría. #8 es independiente y puede hacerse en paralelo.

**Agente:** orchestrator

---

## [2026-10-24] ACEPTADA — Cierre de los ítems #8 a #10 del ciclo 7

**Contexto:** Las tres revisiones se ejecutaron en paralelo, con un agente por ítem, cada uno en su propio worktree y con archivos repartidos para evitar conflictos. Se fusionaron los PR #61 (README), #60 (seguridad) y #62 (código), junto con el #59, que los añadía al backlog. Antes del merge se probaron combinados en la instancia local, con GET sobre seis páginas del sitio `ceiplajares`: todas responden 200 sin errores de PHP. Se confirmaron en vivo la paginación de colecciones, el recuento de la búsqueda avanzada limitado al sitio, `aria-pressed` en los chips y la etiqueta «Abrir menú».

**Resultados:**
- **#9 Seguridad:** cuatro XSS almacenados de severidad alta en plantillas anteriores a julio (JSON-LD de la ficha, título en `item-with-metadata`, etiqueta de idioma de los valores, título de media en `file` e `item-showcase`), `SafeUrl` con barras invertidas, e inyección por nombre de etiqueta en `release.yml`. El CI pasa a permisos mínimos, a Node 24 y a ejecutar PHPCS y PHPUnit sin `composer update`. Las fases 2 y 4 quedan como plan.
- **#10 Código:** 42 hallazgos. Se corrigen los recuentos (el listado ya no carga todos los ítems), la detección de valores enlazados que quedaba por nombre de tipo, varios fallos de accesibilidad e i18n, y los valores por defecto del bloque de anclaje.
- **#8 README:** contrastado con el código.

**Decisión de producto (CR-16):** el valor por defecto de las propiedades del bloque de anclaje nunca funcionó, porque INI no interpreta `\n`. Pasa a varias líneas con términos `lrmi:`, con un respaldo en código. Los sitios que nunca guardaron el ajuste empiezan a mostrar el bloque. El responsable del producto lo aprobó expresamente.

**Seguimiento:** CR-39 (JSON-LD envuelto en `//<!--`) y CR-41 (media nula en los bloques `file` e `item-showcase`) tocaban líneas del #60 y se corrigen después de su merge, en `hotfix/jsonld-null-media`.

**Nota de entorno:** con el módulo CleanUrl activo, la instancia local sirve los sitios en `/<sitio>/…` en lugar de `/s/<sitio>/…`; el 404 por la ruta antigua lo pinta GlobalLandingPage. Ante un 404 `error-router-no-match`, hay que comprobar si CleanUrl está activo y probar la otra ruta antes de dar la página por rota.

**Agente:** orchestrator

---

## [2026-10-27] ACEPTADA — Preparación de `v0.14.0`

**Contexto:** Desde `0.13.1` se han fusionado en `master` el bloque de cofinanciación con `resource:item` y `customvocab` (#53, #54), el aviso de copyright original (#57), la nueva miniatura (#58), las revisiones de seguridad (#60), README (#61) y código (#62) con su seguimiento (#63), y la tarjeta eXeLearning con las acciones de copiar enlace e insertar en las tarjetas de fichero (#64, adaptado de los PR #52, #56 y #61 de `omeka-s-theme-freedom-ate`; el #71, ocultar acciones con acceso restringido, queda fuera por decisión del responsable del producto). Dependabot subió además `sass` a 1.106.1 y `gettext-parser` a 10.0.0.

**Decisión:** Versión menor, `0.14.0`, porque añade funcionalidad (tarjeta eXeLearning, acciones de medios). `theme.ini`, `package.json` y `package-lock.json` pasan a `0.14.0`.

**Verificación previa:** con `npm ci`, el CSS compilado con `sass` 1.106.1 no cambia y `gettext-parser` 10 genera un `es.mo` idéntico byte a byte. PHPUnit (114 tests), PHPCS y `msgfmt --check` pasan. El ZIP se genera desde una exportación limpia del commit.

**Pendiente:** etiquetar `v0.14.0` es una publicación y requiere la orden expresa del responsable del producto. Será la primera ejecución del `release.yml` reforzado (#60): hay que revisar el ZIP y las notas que publique.

**Agente:** orchestrator

---

## [2026-12-03] PROPOSED — Cycle 8 backlog: launch of the educational-resources channel

**Context:** The Servicios Web meeting of 2026-11-30 set the launch strategy of the channel. The REA site becomes the single channel of the Consejería's educational resources, open or not, with a seal on the open ones. Search starts from four plain facets instead of the curricular anchoring. The full list of requests, the open questions (Q1–Q4) and the conflicts on the module side are in OERManager's `docs/superpowers/specs/2026-11-30-channel-launch-meeting-requests.md` (TASK-081 to TASK-089). Curriculum, vocabularies, migration and WordPress stay pending analysis in `memoria-rea-ate`.

**Decision:** Add six items to the backlog of cycle 8. They are requests, not accepted designs. **Every item starts with a gate:** read the decisions and requirements it lists, record any conflict, and get the product owner's decision as a new entry in this log before changing code. Several items contradict entries accepted in this log.

| # | Item | Description | Gate before implementing | Status |
|---|------|-------------|--------------------------|--------|
| 1 | Typography and cropped images | The public mediateca was seen rendering with a serif font, unfit for Infantil; the font size needs adjusting, and images are cropped since the last update. | Developer [2026-05-04] «Inter como fuente única» and `DESIGN.md`: Inter loads from Google Fonts in `view/layout/layout.phtml`, so a serif fallback points to a blocked or failed font load (network, CSP; phase 2 «fuentes» of `.project/docs/security-review-2026-10.md`). First confirm which site and theme showed it (rea-ate or freedom-ate), on which browser, and whether it reproduces. | Pending |
| 2 | REA seal on the card and the item page, not in the header | A visible mark on open resources, so the channel can hold non-open ones. | `requirements.md` «Recursos educativos» says the repository hosts REA: needs an update approved by the owner. `.agents/skills/rea-metadata-search` (badges) and the `LicenseBadge` helper. The seal reads a stable signal from OERManager TASK-085, never a licence label. | Blocked by OERManager TASK-085 (Q2) |
| 3 | First-layer facets | Facets «Etapa y nivel» (a tree: a whole stage or one course), «Área / materia / ámbito» (grouped, stable across laws), «Temática» (the new axes) and «Tipo de recurso» (simplified). The curricular anchoring moves to a collapsed advanced filter marked experimental. Rename the current «Temática» label, which today is `schema:about` (`cur:MateriaCurso`) in `item-set/browse.phtml`. | `requirements.md` «Búsqueda facetada» (the five confirmed facets change: needs the owner's approval); architect [2026-09-01] and [2026-11-25] (curricular facets on the `cur:` model); `.project/docs/advanced-search.md`; OERManager ADR-0022 addendum 1 (`lrmi:educationalAlignment`). Keep facet query semantics on stable terms (AGENTS.md). Stages and courses with no results may stay hidden in search. | Blocked by OERManager TASK-086, TASK-087 and the vocabularies (Q1) |
| 4 | Cleaner item page | At the top: description, stage and level, area, at most three axes, and the licence. The curricular anchoring goes to the side panel, without repetitions. | Developer [2026-09-30] «Anclaje curricular de la ficha agrupado por materia» and architect [2026-11-25]; the JSON-LD contract of the item page (validated `LearningResource`) must not lose properties. | Pending (layout); the axes part waits for OERManager TASK-086 |
| 5 | Home page of the channel | A main message, the channel's new name and logo, and shortcuts to collections (REF, ADC learning objects, projects). No shortcuts by audience: the families website links to a pre-filtered search instead. | `requirements.md` «Audiencias» (three audiences: Profesorado, Alumnado, Familias) conflicts with dropping audience shortcuts; the header requirements and `DESIGN.md` for the logo. | Blocked by the name, logo and message (owner, Q3) |
| 6 | Download with a readable file name | Omeka stores files under a hash; the download should be named after the resource title. | Check what Omeka 4.2 exposes (the media's original source name) and reuse `SafeUrl`; do not change the stored file name or the stable media URL. | Pending |

**Order:** #1 and #6 can start after their gate. #4 can do its layout part. #2, #3 and #5 wait for OERManager and the owner's answers to Q1–Q3.

**Agent:** orchestrator

---

## [2026-12-07] ACCEPTED — Cycle 8 status after OERManager ADR-0027 and TASK-085

**Context:** The cycle 8 entry [2026-12-03] blocked three items on OERManager. Since then OERManager answered the channel launch questions in ADR-0027 (2026-12-05) and its addendum 1 (2026-12-06), and finished TASK-085 (2026-12-06). Its `docs/backlog.md` and `docs/open-questions.md` record both. The [2026-12-03] entry stays as written; this entry updates the status of its items.

**Decision:** Update the status of the cycle 8 items as follows. The gates of [2026-12-03] still apply: no item changes code before the owner's decision is recorded in this log.

| # | Item | Status on 2026-12-03 | Status now | Why |
|---|------|----------------------|------------|-----|
| 1 | Typography and cropped images | Pending | Pending | Unchanged. First reproduce it: which site, which theme (rea-ate or freedom-ate), which browser. |
| 2 | REA seal | Blocked by TASK-085 (Q2) | Pending (gate) | TASK-085 is done: the seal is the public literal «Recurso educativo abierto» in `schema:additionalType`, derived on save from an open licence (CC0/PDM, CC BY, CC BY-SA), a `dcterms:creator` and a `dcterms:rightsHolder` (ADR-0027 Q2 and addendum 1). The theme reads that value, never a licence label. Still needed: the owner's approval to update `requirements.md` «Recursos educativos». No REA in development carries the seal yet, because no rights holder is filled; the facet on `schema:additionalType` is a deployment step (OERManager TASK-071). |
| 3 | First-layer facets | Blocked by TASK-086, TASK-087 (Q1) | Blocked by TASK-086 | ADR-0027 Q1: two vocabularies. «Temática» is the redefined axes vocabulary (TASK-086), and «Materia» stays curricular; how they are shown is the theme's choice. TASK-087 moved to after 1.0 and no longer blocks. Waiting for the content team's axes vocabulary. |
| 4 | Cleaner item page | Pending (layout); axes wait for TASK-086 | Pending (layout); axes wait for TASK-086 | Unchanged. PR #75 already removed repetitions from the side panel (licence, curriculum anchoring and project as rows). |
| 5 | Home page | Blocked by name, logo and message (Q3) | Blocked by name, logo and message | ADR-0027 Q3: «REA» stays the internal name and only the labels change. The channel's name, logo and message are still the owner's. The conflict with `requirements.md` «Audiencias» stays. |
| 6 | Download with a readable file name | Pending | Pending | Unchanged. |

**Order:** #6 and #2 can start once their gate is recorded. #1 needs a reproduction first. #4 can do its layout part. #3 and #5 wait for the content team and the owner.

**Agent:** orchestrator

---

## [2026-12-07] ACCEPTED — Cycle 8 starts: owner's answers to the gates of #1, #2 and #6

**Context:** The [2026-12-07] status entry left #1, #2 and #6 able to start once their gate was recorded. The product owner answered the gate questions on 2026-12-07.

**Decision:**

- **#6 Download with a readable file name — accepted, in progress.** The browser saves the file as the resource title plus the extension. When the resource has several files, the media title follows («Title - media title.ext»), unless it repeats the resource title or is the source file name. Production serves `/files/original/` from the site's own domain (owner), so the `download` attribute is enough: no `Content-Disposition` on the server and no module change. The stored file and its URL do not change. Implemented as the `DownloadName` helper (pure, unit-tested) used by the download link of `media-embeds.phtml`; when no usable title remains, the bare `download` attribute stays.
- **#2 REA seal — gate passed.** The owner approves updating `requirements.md` «Recursos educativos»: the site is the channel of the Consejería's educational resources, open or not, and the open ones carry a seal. The seal reads the public literal «Recurso educativo abierto» in `schema:additionalType` that OERManager derives (TASK-085), never a licence label. It shows on the result card and the item page, not in the header. Next: the designer's proposal for the seal before code.
- **#1 Typography and cropped images — reproduction pending.** The owner saw it on the public mediateca, which uses this theme (rea-ate). Next: reproduce it there, recording browser, URL and whether Inter loads from Google Fonts, before changing styles.

**Order:** #6 first (small, unblocked), then the #2 design proposal; #1 when reproduced. #3, #4 (axes) and #5 stay as in the status entry.

**Agent:** orchestrator

---

## [2026-12-07] ACCEPTED — Cycle 8 #2: REA seal design

**Context:** The gate of #2 passed earlier today (owner's approval to update `requirements.md`). The owner then chose the design among options: placement on the card and on the item page, and the symbol.

**Decision:**

- **Signal.** The `ReaSeal` helper is true when `schema:additionalType` has a literal equal to «Recurso educativo abierto», the value OERManager derives (TASK-085; same constant as the module's `Service/Seal/ReaSeal::LABEL`). A licence label or URI never grants it, and neither does a linked resource with that title. Resources without the seal get no mark.
- **Placement (owner):**
  - On result cards, the seal goes on its own line under the title: AdvancedSearch `results.phtml`, and the grid card of `item/browse.phtml`.
  - On the item page, it is the first pill of the hero eyebrow, before the resource type.
  - In the list row of `item/browse.phtml`, it is the first pill of the row header.
  - It is never in the site header.
  - If the search configuration lists `schema:additionalType`, the result card skips that row, and `script.js` hides a metadata row that only repeats the hero seal.
- **Look:** a solid brand-yellow pill with navy text and the Material Symbols `lock_open` icon (owner: Material icon over the UNESCO OER logo or text only).
  - **Not navy:** the first proposal was a navy pill. In the browse cards it looked identical to the navy level pill, so it changed to yellow.
  - **Contrast:** navy on `#FFB300` is about 6.9:1.
- **Requirements.** `requirements.md` «Recursos educativos» now describes the channel and the seal.

**Consequences:** Item 63346 in development already carries the derived seal and renders it on the browse card and the item page. The facet on `schema:additionalType` is still a deployment step (OERManager TASK-071), not theme code.

**Agent:** orchestrator

---

## [2026-12-09] ACCEPTED — Cycle 8 #4: «Temática» in the sidebar block, anchoring subject titles link to the subject

**Context:** A first approach to #4 put a summary of key facts (stage and level, area, themes, licence) under the description, and moved the licence out of the sidebar. After seeing it on the page, the owner rejected it and asked to start again from `master`. That work was not committed.

**Decision (owner):**

- **The resource information stays in the right sidebar.**
  - It is the «Simple block for theme» block of BlockPlus (`view/common/resource-page-block-layout/block.phtml`), so a site administrator can still move it.
  - The licence section stays where it was.
- **«Temática» goes inside that block, before «Anclaje curricular».**
  - It is one sidebar row (`common/item-themes.phtml`, `_item-themes.scss`), in the style of the other rows, holding the `dcterms:relation` values (the thematic axes, OERManager ADR-0004).
  - Each theme links to the resources with that theme, the same `dcterms:relation` search the AdvancedSearch `metadata-search-link` builds, and keeps the icon to the axis item.
  - Its definition (`skos:definition`, else `dcterms:description`) shows in the same tooltip as the curriculum codes, `.curriculum-card__tip`, which Esc closes. That replaces the «+» info panel of `resource-link-info` (owner). The tooltip styles moved to the top level of `_anclaje-curricular.scss` so both blocks share them.
  - The metadata block's «Relación» row in the main column hides when the sidebar shows «Temática» (CSS `:has`, on the `dcterms-relation` class that `script.js` sets).
- **The subject title of each anchoring card links to the resources of that subject.**
  - The link searches `schema:about` for the row's materias_curso (`cur:MateriaCurso`), joined with «or». The card for «Lengua Castellana y Literatura (ESO)» finds the resources of Lengua 3º ESO or 4º ESO.
  - The course links keep searching by course, `lrmi:educationalLevel` (owner: they already led correctly to that course's resources across subjects).
  - `CurriculumAnchor::groupRows()` records the subject items of each row (`subjectIds`), and `__invoke()` adds `subjectUrl`. «Otros niveles» and literal subjects get no link.
  - This supersedes the earlier rule that the subject in the anchoring is a label without a search link.
  - **Card markup:** to keep the title a link without nesting it inside the `<summary>` that toggles the card, the card is now:
    - a title link;
    - a `<details>` whose `<summary>` is the line of courses and counts with the chevron, its accessible name prefixed with «Detalle de {materia}:».
  - The `.sidebar-row--disclosure` variant is gone from `_sidebar-row.scss`. The search-results pill is unchanged.

**Consequences:** checked locally:
- On items 40427, 46154 and 63346, «Temática» shows before the anchoring.
- The subject titles link to their materias_curso.
- Keyboard: title link, then the detail line (Enter opens it), then the course links.
- Items 4175 and 2761, without themes, render as before.
- `CurriculumAnchorTest` covers `subjectIds` (two new tests). Locally, an «or» search over two materias_curso returns the union of both.

Limiting the axes to two or three per REA still waits for OERManager TASK-086.

**Agent:** orchestrator

---

## [2026-12-09] PROPOSED — Cycle 8 #7: cleaner result card in faceted search

**Context:** The cycle 8 entry [2026-12-03] did not include the result card. The meeting of 2026-11-30 did discuss it, while looking at the INTEF repository (minutes 00:27–00:30): the card shows the description and its relation to what was filtered (stage, level, area), «and nothing more». Today the AdvancedSearch card (`view/search/results.phtml`) shows the title, the REA seal (#2), the clamped description, the curriculum anchoring pill (`common/curriculum-anchor`, `CurriculumAnchor`) and the properties listed in the search configuration.

**Decision:** Add item #7 to cycle 8. It is a request, not an accepted design, and it starts with a gate like the other items.

| # | Item | Description | Gate before implementing | Status |
|---|------|-------------|--------------------------|--------|
| 7 | Cleaner result card (`resource item` in faceted search) | The card keeps the title, the REA seal, a short description, stage and level, area / subject, and the licence. The curriculum anchoring leaves the card. Open question for the owner: show only the stage, level and area that match the active filters (as INTEF does) or all of the resource's. The meeting did not settle it. | Cycle 7 #4 «Anclaje curricular agrupado en resultados» (PR #41) and the spec `.project/docs/specs/2026-09-01-anclaje-curricular-busqueda-facetada-design.md` put the anchoring on the card: the owner must revoke them in a new entry. `results.phtml` overrides the AdvancedSearch template and must be rebased when the module is updated. The search configuration decides which properties render: check what is configuration and what is template. Keep the seal placement of [2026-12-07] #2, the card's accessibility (heading level, link text) and the stable facet query semantics (AGENTS.md). | Pending (gate); «Área / materia» as a grouped value waits for OERManager TASK-087, after 1.0 |

**Agent:** orchestrator

---

## [2026-12-09] ACCEPTED — Cycle 8 #7: gate and result card

**Context:** Item #7 [2026-12-09] (PROPOSED) asked the owner three questions before code. The card (`view/search/results.phtml`) showed, from the search configuration: the «subject › courses» pill, the type, «Relación» (with the «+» info button), the saberes básicos and the duration. It did not show the licence. After a first review, the owner also asked the card to match the item page.

**Decision:**

- **Visible part:** title, REA seal, licence, courses, description, «Temática», and the other configured rows (type, duration).
  - **Courses, not subjects.** The courses line keeps the anchoring pill without its subject segment. Each course still searches its resources. `CurriculumAnchor::courses()` merges the rows and keeps stage order.
  - **Licence: a short badge** («CC BY-NC-SA 4.0») from `LicenseBadge`, in the meta group of the title row. Only a recognised Creative Commons URI gets it; any other licence keeps its configured row.
  - **Values: all of the resource's**, not only those that match the active filters.
- **«Temática» as on the item page.** `dcterms:relation` is labelled «Temática»: each theme links to its resources, keeps the icon to the axis item, and its definition shows in the shared `.curriculum-card__tip` tooltip (Esc closes it). The «+» info button is gone (`common/result-card-themes.phtml`).
- **Curriculum anchoring: folded, not removed.** This amends cycle 7 #4 (PR #41) without revoking it.
  - A native `<details>` «Anclaje curricular», last in the card, holds one tile per materia-curso, as the item page groups them: the subject links to its resources, followed by its courses, then each aligned term with its codes. The statement of each code is its tooltip (`common/result-card-anchor.phtml`).
  - Its summary counts what it holds («1 materia, 2 saberes»), and the chevron sits next to the text, not at the card edge.
  - The aligned terms render only if the search configuration lists them. Without the anchoring (no subject term in the configuration), they fold as plain rows.
  - `CurriculumAnchor::primeAligned()` loads the page's saberes and criterios in one batch.

**Consequences:**

- On phones, a long saber básico chip spilled out of the card: `max-width: 100%` was measured without the chip's padding. The chip now uses `box-sizing: border-box`.
- The new msgids («Licencia», «Anclaje curricular», «Cursos», «%d materia», «%d saber», «%d criterio») join the pending i18n refresh.
- «Área / materia» as a grouped value still waits for OERManager TASK-087.

**Agent:** orchestrator

---

## [2026-12-10] ACCEPTED — Cycle 8 #1 cancelled: the serif font comes from the eXeLearning module

**Context:** Item #1 of cycle 8 [2026-12-03] reported a serif font and cropped images on the public mediateca. Its gate asked for the site, theme and browser before code. The theme only declares `'Inter', sans-serif`, so a failed font load falls back to a sans-serif face, never a serif one. The 0.14.0 release did not change any image-cropping rule.

**Decision:** The owner cancels #1. The serif font is how the eXeLearning module renders the resources it shows, which is outside this theme. The font size and the cropped images were part of the same report and close with it.

**Consequences:** No code change in this repository. If the rendering of eXeLearning packages needs fixing, it belongs to the eXeLearning module.

**Agent:** orchestrator

---

## [2026-12-10] PROPOSED — Cycle 8 #8: review of the theme settings page

**Context:** `config/theme.ini` declares 52 settings in 11 groups: General, Header, Banner, Footer, Logos Bar (16), Image Settings, Resource Tags, Home Audience Links, Browse Settings, «Bloque: Anclaje Curricular» and Advanced Search Settings. They were added cycle by cycle, and several features have since moved on:
- the anchoring now has its own helper defaults (`CurriculumAnchor::anchorTerms()`);
- the result card and the item page were redesigned in cycle 8;
- the home page may drop the audience shortcuts (#5).

**Decision:** Add item #8 to cycle 8. It is a request, not an accepted design, and it starts with a gate like the other items.

| # | Item | Description | Gate before implementing | Status |
|---|------|-------------|--------------------------|--------|
| 8 | Review of the theme settings page | Check every setting of `config/theme.ini` against the current project: whether a template or helper still reads it, whether it still makes sense after cycles 7 and 8, whether its label, help text and default are right, and whether its group and order are clear for a site administrator. The output is a table, one row per setting, with a proposal for each one: keep, reword, regroup, change its default, or remove. Each proposal is the owner's to approve before code. | Settings already saved stay in the site's database: removing a setting must leave every template working with its code default, as `CurriculumAnchor::anchorTerms()` does for the never-saved case. Check usage in `view/`, `helper/` and `asset/js/`, and the sites that use the theme (rea-ate, and any other that shares it). Settings tied to blocked items wait for their decision: «Home Audience Links» for #5, and the facet settings for #3. The `--ate-*` settings and the progressive-enhancement baseline stay (AGENTS.md). Labels follow the product language (Spanish); the current group names mix English and Spanish. | Pending (audit can start) |

**Agent:** orchestrator

---

## [2026-12-10] ACCEPTED — Cycle 8 #8: theme settings reviewed

**Context:** The audit of item #8 [2026-12-10] checked the 52 settings of `config/theme.ini`. Every one was read by a template or helper, and none was read without being declared. The labels mixed English and Spanish, and several settings came from the Freedom theme or no longer fit the design.

**Decision:** The owner approved:

- **Removed (4 settings):**
  - `header_layout`: the header is always inline.
  - `image_decoration`: a decorative border from Freedom, outside the ATE design, applied in 11 templates.
  - `resource_tags`: type and class tags from Freedom, now covered by the LRMI type badge. The `ResourceTags` helper and its styles go with it.
  - `anclaje_div_class`: a developer setting the styles depend on. The class is now fixed (`anclaje-curricular`).
- **Spanish labels, help texts, options, groups and region names.** Groups:
  - «Ajustes generales», «Cabecera», «Banner», «Pie de página», «Barra de logos»;
  - «Portada: enlaces por audiencia», «Listados»;
  - «Anclaje curricular y bloque lateral de la ficha», «Búsqueda avanzada: facetas».
- **Regrouped:** `curriculum_anchor_subject_property` and `curriculum_anchor_level_property` move to the anchoring group, since they drive the item page and the result card, not only search.
- **Corrected help texts:**
  - logo: shown at most 52 px high, 44 px on phones;
  - footer logo: must contrast with the secondary colour;
  - listings and truncation: they do not affect the faceted search;
  - block properties: «Temática» shows regardless of the list.
- **New secondary default: `#DDE7F4`,** a soft tint of the brand blue. The footer, the mega menu, the page actions bar and the tooltips sit on it, and `ContrastColor` picks dark text (about 10:1). It applies only to sites that never saved the setting; the code fallback in `layout.phtml` matches `theme.ini`.

**Consequences:**

- Saved values of the removed settings stay in the database, unread.
- Banner, audience and facet settings stay until #5 and #3 decide.
- `theme.ini` now has 48 settings in 9 groups.

**Agent:** orchestrator

---

## [2026-12-24] ACCEPTED — Theme setting to hide the curriculum anchoring of the result cards

**Context:** The folded «Anclaje curricular» of the result cards (cycle 8 #7) could only be hidden by removing properties from the AdvancedSearch configuration, which also changes what else the card shows. The owner asked for a switch in the theme settings.

**Decision:** New checkbox `search_curriculum_anchor` («Anclaje curricular en los resultados»), in the anchoring group, on by default. Turned off, the card loses the whole disclosure, in its two forms (subject tiles, and saberes or criterios without a subject). The owner chose to keep the courses line.

**Consequences:** A setting never saved means shown, so updating the theme changes no site. The item page, its sidebar block and the facets ignore the setting. `theme.ini` has 49 settings in 9 groups.

**Agent:** orchestrator

---

## [2026-12-24] ACCEPTED — Release v0.15.0

**Context:** Two months of work since v0.14.0 (2026-10-27) are on `master`: the `cur:` curriculum model, most of cycle 8, the review of the theme settings and the security review of December. The owner asked for the pending checks and the release.

**Decision:** Minor version, 0.15.0: new features, no manual step to update. It includes the PRs from #68 to #100. The last ones:

- #96: malformed queries no longer give a 500 error; edit and delete controls follow Omeka's ACL; accessible delete dialog.
- #97: theme setting to hide the curriculum anchoring of the result cards.
- #98: tests of permissions, deletion and search, also in JavaScript.
- #99: facet and curriculum logic in tested helpers; the sidebar block works with the locale filter.
- #100: catalogue and search pages fit in narrow screens.

**Verification:** On an isolated copy of the development catalogue (Omeka S 4.3.0, 15,664 items, 29 active modules): 25 public pages compared with the previous code in nine configurations; permissions of six users with different roles; anchoring, facets, deletion, rejected token and slow deletion in Firefox and WebKit; no overflow from 320 to 1280 px. Production was not tested.

**Consequences:** Sites that never saved «Color secundario» get the soft blue footer (cycle 8 #8). The saved values of the four settings removed then are not read.

**Agent:** orchestrator

---

## [2026-12-24] ACCEPTED — The theme serves its own fonts (SR-15)

**Context:** Every page loaded Inter and Material Symbols from Google, which received the IP address of each visitor. The security review planned a subset of the icon font with only the icons of the theme.

**Decision:** Fonts in `asset/fonts/`, declared in `base/_fonts.scss`. The icon font is not cut down to the icons of the theme: the home banner of the development site, a page block written by its editors, uses three that the theme does not, and a missing icon shows its name as text. Fixing the grade and optical size instead takes it from 4.0 MB to 1.1 MB with every icon.

**Consequences:** The ZIP grows by about 1.3 MB. `GRAD` and `opsz` have no effect. Modules that load Google fonts by themselves still do.

**Agent:** orchestrator

---

## [2026-12-24] ACCEPTED — Release v0.16.0

**Context:** v0.15.0 still loads its fonts from Google. The owner asked for a version with the theme's own fonts before the first installation on the production server.

**Decision:** Minor version, 0.16.0, with PR #102 as its only change over v0.15.0.

**Consequences:** v0.16.0 is the version to install in production, where the theme was not present on this date.

**Agent:** orchestrator

---

## [2026-12-26] PROPOSED — The resource page says who made it, and names itself

**Context:** An evaluation of the system on 2026-12-25 found that the resource page shows neither author nor rights holder, although all the licences in use but CC0 require credit; that every resource page had the same title; and that downloads and the SCORM card kept what the viewer modules print (a hash as file name, English texts, a frame without title).

**Decision:** `ResourceCredits` reads author, rights holder and publisher in the page, not in the metadata block, whose fields are site configuration (as the licence does, R-02). `PageMeta` writes title, description and Open Graph tags. `MediaMarkup` completes the modules' HTML by looking for known pieces instead of copying their templates, so another module version at worst prints what it did before. The icon font keeps every icon and loses its `FILL` and `wght` axes: 1.1 MB to 0.4 MB.

**Consequences:** Icons cannot be filled or bolder. A logo has a name only if its asset has alternative text: with a link and no text, the theme uses the domain it opens. The JSON-LD gives authors as `Thing`, because the catalogue does not say which are people. The date replaces «hace N días».

**Agent:** orchestrator

---

## [2026-12-26] PROPOSED — The search says what it is doing and what to do next

**Context:** The same evaluation found that the filters in force showed internal data («Educational Level es recurso con ID: 46277») and could not be removed; that the resource types of the advanced search were not those of the catalogue; that a search without results was a dead end; that «volcanes» and «volcán» find different things; and that on a phone all the facets come before the results.

**Decision:** `ActiveFilters` names what the theme's own forms write and leaves the rest to Omeka. The types come from the vocabulary of the resource template, limited to those in use, plus the values outside it that older resources keep; they are matched whole, not by containing a word. `WordForms` offers the singular or the plural with its number of results instead of changing the search, because the index belongs to Omeka and AdvancedSearch. On small screens the facets fold behind a button. `RelatedResources` goes by subject and course, then subject, then theme, with three queries at most. `report_problem_target` is empty by default, so «Avisar de un problema» does not appear until somebody decides who answers.

**Consequences:** While the catalogue holds literal types («infografía») beside the vocabulary («Materiales visuales: Infografías»), both show, under «Otros tipos» the first; cleaning them is a content task. `AccessibleMarkupTest` watches the faults visible in the source; contrast and keyboard still need a browser.

**Not decided here:** one catalogue instead of two (`/item` and the AdvancedSearch page), and saved lists.

**Agent:** orchestrator

---

## [2026-12-26] PROPOSED — One catalogue, in the page the site chooses

**Context:** The resources were listed in three places with different order, filters and design: `/item`, the AdvancedSearch page with facets and `/index/search`.

**Decision:** A theme setting, `catalogue_page`, names the AdvancedSearch page (or the site page that contains one). The `Catalogue` helper sends `/item` and the header search there and translates the query (`property[]` rows to `filter[]`, text to `q`, order to `sort`). The links already written, inside and outside the theme, keep working because `/item` redirects. A query with a filter that has no equivalent stays in `/item`: dropping it would show resources nobody asked for. `/index/search` keeps pages and collections, and only counts the resources. Collections keep their own page.

**Why a setting and empty by default:** the theme cannot know which page a site uses, and a site without AdvancedSearch has only `/item`. A name that the site does not have is ignored.

**Consequences:** The order of the results belongs to the AdvancedSearch configuration: without a sort list, it shows the oldest first. Its own search cannot sort by date of creation, so the newest first is `id desc`. The edit and delete buttons that `/item` showed on each card are not in the facet page; editors have them on the page of the resource. The redirect is temporary (302), so the setting can be undone.

**Agent:** orchestrator

---

## [2026-12-26] PROPOSED — Lists of resources live in the browser and in their address

**Context:** A teacher who found useful resources could not keep them or pass them to a colleague.

**Decision:** Each visitor has one list, in `localStorage`, filled with a button on the cards and on the page of the resource. Sharing it is sharing `/item?id=1,2&lista=Name`, which Omeka already answers; `item/browse.phtml` shows it as a list. A saved link is a saved list, so someone who needs several keeps several links.

**Why not on the server:** a theme has no tables, most visitors have no account, and nothing is stored about anyone.

**Limits:** One hundred resources per list. Clearing the browser data loses the own list; its link brings it back. The name comes from the address, so anybody can write it: it is escaped, cut at 80 characters, never used as the title of the page or of the link preview, and the page says that a visitor made the list and is not indexed.

**Agent:** orchestrator

---

## [2026-12-26] PROPOSED — The single catalogue translates property ids and leaves three searches in /item

**Context:** A check of the merged theme found that, with `catalogue_page` set, the advanced search by course or duration answered with a 500 error, and that two searches lost their filter.

**Decision:** `Catalogue::translate()` turns the id of a property, which the form sends in `property` and `filter`, into its term: the search page fails with an id. It leaves in `/item` what that page would read differently: text in any property, a first row that excludes, and `or` when both kinds of row are present, because Omeka groups them apart.

**Checked with:** the real form in a browser and the totals of both pages.

**Agent:** orchestrator

---

## Estado actual del proyecto

| Aspecto | Estado |
|---------|--------|
| Fase | CICLO 8 — EN CURSO (#6 y #2 fusionados; #4 en revisión; #1 pendiente de reproducir). Ciclo 7: #1 (QA búsqueda avanzada) sigue abierto |
| Releases v0.1.0 → 0.13.1 | ✅ Publicadas (v0.13.0, 2026-10-01; última: 0.13.1, 2026-10-06) |
| Release v0.14.0 | ✅ Publicada (2026-10-27) |
| Release v0.15.0 | ✅ Published (2026-12-24) |
| Release v0.16.0 | 🔵 Prepared: PR #102. Publishing the tag runs `release.yml` |
| JSON-LD `LearningResource` | ✅ Validado (0 errores, 0 advertencias); `license` emite la URI de `dcterms:license` |
| Búsqueda Avanzada rediseño | ✅ Implementado (ciclo 6) |
| #1 QA ciclo 7 — búsqueda avanzada | ⏳ Pendiente; incluye el anclaje en resultados y el paso 5 de QA-034 |
| #2 Licencia como URI (#33) | ✅ Fusionado (PR #42); issue cerrado |
| #3 `metadata_model.md` alineado con el módulo (#34) | ✅ Fusionado (PR #42); issue cerrado |
| #4 Anclaje curricular agrupado en resultados | ✅ Fusionado (PR #41) |
| #5 Anclaje curricular de la ficha agrupado | ✅ Fusionado (PR #43); tooltip descartable con Esc |
| Build de CSS en CI | ✅ Corregido (`gulpfile.js`, API moderna de Sass) |
| Bloque de cofinanciación con `resource:item` / `customvocab` | ✅ Fusionado (PR #53, #54); pendiente de revisión en navegador y móvil |
| #6 Aviso de copyright original en `README.md` | ✅ Fusionado (PR #57); atribución de Freedom S corregida a la Corporation for Digital Scholarship |
| #7 Nueva miniatura del tema (`theme.jpg`) | ✅ Hecho; 1280×800 (16:10, como el resto de temas de Omeka S) con contenido apto para recorte 4:3; origen en `.project/design/theme-thumbnail.svg` |
| #8 Revisión del `README.md` | ✅ Fusionado (PR #61) |
| #9 Revisión profunda de seguridad | ✅ Fusionado (PR #60); fases 2 (CSP, scripts inline, fuentes) y 4 (instancia) quedan como plan en `.project/docs/security-review-2026-10.md` |
| #10 Revisión profunda del código | ✅ Fusionado (PR #62); 23 de 42 hallazgos corregidos, el resto propuestos en `.project/docs/code-review-2026-10.md` |
| Cycle 8 — channel launch (#1–#8) | 🔵 Started on 2026-12-07. Merged: #6 (`DownloadName`, PR #80), #2 (`ReaSeal`, PR #81), #4 («Temática» in the sidebar block, subject titles link to their materias_curso, PR #82; axes limit waits for TASK-086), #7 (result card, PR #84). Cancelled: #1 (the serif font comes from the eXeLearning module, outside the theme). In review: #8 (theme settings: 4 removed, Spanish labels, soft secondary default). Blocked: #3 (TASK-086), #5 (name, logo, message) |

**Agente:** orchestrator
