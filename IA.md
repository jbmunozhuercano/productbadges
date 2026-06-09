# Uso de IA en este proyecto

## 1. Herramientas utilizadas

| Herramienta | Versión / Modo | Modo de uso         | Aprox. % del trabajo |
| ----------- | -------------- | ------------------- | -------------------- |
| OpenCode    | mimo-v2.5-free | Terminal en VS Code | 90%                  |
| Ninguna     | —              | (yo mismo, sin IA)  | 10%                  |

## 2. Configuración del proyecto

### AGENTS.md

Creado al final del proyecto. Contiene especificaciones técnicas completas: estructura de archivos, esquema de BD, hooks, claves de configuración, convenciones de código y lecciones aprendidas de PrestaShop 1.7.

### settings.json u otra configuración equivalente

Se creó `.opencode/opencode.json` con la configuración del proyecto. OpenCode se usa de forma global, pero se añadió al proyecto para evaluación.

## 3. Skills personalizadas

No se usaron skills personalizadas en este proyecto.

## 4. Slash commands personalizados

No se crearon comandos personalizados. Se utilizó el comando `semantic-commits` de OpenCode para generar mensajes de commit siguiendo la convención Conventional Commits (feat, fix, docs, refactor, etc.).

## 5. Sub-agentes invocados

Se usó el tool `task` una vez para revisión completa del código (agente `general`), que generó un listado detallado de bugs, código muerto y mejoras en todos los archivos del módulo.

## 6. MCPs (Model Context Protocol)

| MCP    | Para qué lo usaste                                                          | ¿Qué te aportó?                                                                                                                         |
| ------ | --------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------- |
| Engram | Compartir memoria entre sesiones de agentes y mantener contexto persistente | Memoria compartida entre sesiones para que los agentes mantengan el contexto del proyecto sin tener que re-leer todo el código cada vez |

## 7. Prompts importantes

### Prompt 1

- **Herramienta:** OpenCode
- **Prompt:** "Implement the tasks in steps, after each step make a commit with the description of the task. Don't implement the next step until I say so."
- **Qué generó (resumen):** Estructura del módulo con archivos base, SQL, ObjectModel, controller admin, templates y assets
- **Qué hice con el output:** Acepté la estructura y la implementé paso a paso

### Prompt 2

- **Herramienta:** OpenCode
- **Prompt:** "Plan your DB schema before touching code. You need at minimum: ps_productbadges, ps_productbadges_lang, ps_productbadges_product, ps_productbadges_shop"
- **Qué generó (resumen):** Diseño de base de datos con 4 tablas
- **Qué hice con el output:** Implementé el esquema en SQL y ObjectModel
- **Nota:** El prompt original usaba nombres en plural (`productbadges`), lo cual causó problemas después. Los nombres correctos son singulares (`productbadge`).

### Prompt 3

- **Herramienta:** OpenCode
- **Prompt:** "Hooks to register: displayProductListingImg, displayAdminProductsExtra, actionProductSave"
- **Qué generó (resumen):** Registro de hooks en install()
- **Qué hice con el output:** Descubrí que `displayProductListingImg` no existe en PS 1.7 (usé `displayProductPriceBlock`) y que `displayAdminProductsExtra` no renderiza en ciertas instalaciones 1.7.8.x (usé `displayAdminProductsOptionsStepTop`)

### Prompt 4

- **Herramienta:** OpenCode
- **Prompt:** "Regenera el archivo IA.md añadiendo los fallos y cambios que se han realizado en este chat, intenta ser lo más sincera posible, no te inventes cosas. Usa el chat como referencia"
- **Qué generó (resumen):** Este archivo IA.md reescrito con errores reales documentados

## 8. Errores de la IA que detecté

### Error 1: Nombres de tablas en plural en vez de singular

- **Qué generó la IA (mal):** Creó tablas `ps_productbadges`, `ps_productbadges_lang`, `ps_productbadges_product`, `ps_productbadges_shop`
- **Por qué estaba mal:** PrestaShop deriva nombres de columnas del nombre de la tabla. Con tabla plural `productbadges`, el ObjectModel genera JOINs usando `id_productbadges` en vez de `id_productbadge`, causando `Unknown column` en cada consulta
- **Cómo lo corrigió la IA:** Renombré todas las tablas a singular (`productbadge`, `productbadge_lang`, `productbadge_product`, `productbadge_shop`). Actualicé `$definition['table']`, todas las queries raw en Badge.php, install.php y uninstall.php. Dropeé las tablas viejas y recreé las nuevas

### Error 2: Alias de tabla de idioma incorrecto (`bl` en vez de `b`)

- **Qué generó la IA (mal):** En `fields_list` del AdminController usó `filter_key => 'bl!text'`
- **Por qué estaba mal:** PrestaShop AdminController aliasa la tabla `_lang` como `b`, no `bl`. Esto causaba `Unknown column 'bl.text' in field list` porque el SELECT generaba `bl.text` pero el JOIN usaba alias `b`
- **Cómo lo corrigió la IA:** Cambié a `filter_key => 'b!text'`

### Error 3: Falta `is_default` en array de idiomas para HelperForm

- **Qué generó la IA (mal):** Pasó `$helper->languages = Language::getLanguages(true)` sin agregar `is_default`
- **Por qué estaba mal:** HelperForm espera que cada idioma tenga un flag `is_default`. Sin él, el template compilado de Smarty lanza `Undefined index: is_default` en `form.tpl.php`
- **Cómo lo corrigió la IA:** Agregué un loop que asigna `is_default = 1` al idioma por defecto y `0` al resto

### Error 4: `Configuration::get()` retorna `'0'` (truthy) para valores deshabilitados

- **Qué generó la IA (mal):** Usó `!Configuration::get($key)` para verificar si una config existía
- **Por qué estaba mal:** Si el usuario deshabilita el módulo (`PRODUCTBADGES_ENABLED = 0`), `Configuration::get()` retorna `'0'` (string truthy), `!` lo evalúa como `false`, y el valor se sobreescribe de vuelta a `1` en cada reinstalación. El módulo nunca podía deshabilitarse
- **Cómo lo corrigió la IA:** Cambié a `Configuration::get($key) === false`

### Error 5: `$this->_errors` en vez de `$this->errors`

- **Qué generó la IA (mal):** Usó `$this->_errors[]` (propiedad interna de Module)
- **Por qué estaba mal:** El array interno `_errors` no se muestra al usuario. El array público `errors[]` es el que PrestaShop renderiza
- **Cómo lo corrigió la IA:** Cambié a `$this->errors[]`

### Error 6: `require_once` redundante de install.php

- **Qué generó la IA (mal):** `productbadges.php` hacía `require_once 'sql/install.php'` al inicio del archivo
- **Por qué estaba mal:** `executeSqlFile('install')` también hace `require_once` del mismo archivo. Incluso si el primer require se eliminaba, el archivo solo contiene una función que se llama en contexto de instalación
- **Cómo lo corrigió la IA:** Eliminé el `require_once` redundante de la línea 14

### Error 7: Métodos `renderColorPreview` y `renderTextColorPreview` idénticos

- **Qué generó la IA (mal):** Creó dos métodos con exactamente el mismo código
- **Por qué estaba mal:** Duplicación innecesaria de código. Si cambia la lógica de preview, hay que actualizar dos sitios
- **Cómo lo corrigió la IA:**`renderTextColorPreview` ahora delega a `renderColorPreview`

### Error 8: Variable `$name_fields` construida pero nunca usada

- **Qué generó la IA (mal):** En `renderForm()`, construyó un array `$name_fields` con campos multilang que nunca se referenció
- **Por qué estaba mal:** Código muerto que confunde al leer el código. Además usaba prefijo `name_` en vez del `text_` que realmente usa el form
- **Cómo lo corrigió la IA:** Eliminé las 15 líneas de código muerto

### Error 9: `processStatus()` ignoraba el valor enviado

- **Qué generó la IA (mal):** Capturaba `$active = Tools::getValue('active')` pero luego hacía `$badge->active = !$badge->active` (toggle ciego)
- **Por qué estaba mal:** Si el UI envía un valor específico (ej: activar), el toggle hace lo contrario. El valor capturado se descartaba
- **Cómo lo corrigió la IA:** Cambié a `$badge->active = $active`

### Error 10: `processBulk()` causaba doble procesamiento

- **Qué generó la IA (mal):** Sobreescribió `processBulk()`, manejó la acción manualmente, y luego llamó `parent::processBulk()` que procesa la misma acción de nuevo
- **Por qué estaba mal:** Podía intentar borrar los mismos badges dos veces
- **Cómo lo corrigió la IA:** Eliminé el override completo. El parent maneja el bulk via la definición de `$this->bulk_actions`

### Error 11: `conf=` vacío en la URL del currentIndex

- **Qué generó la IA (mal):** `$helper->currentIndex = AdminController::$currentIndex . '&conf=' . Tools::getValue('conf')`
- **Por qué estaba mal:** Cuando no hay parámetro `conf`, queda `&conf=` vacío en la URL
- **Cómo lo corrigió la IA:** Verifico si `conf` existe antes de concatenar

### Error 12: `isset($badge->active)` siempre es true

- **Qué generó la IA (mal):** `'active' => isset($badge->active) ? $badge->active : 1`
- **Por qué estaba mal:** `active` es una propiedad pública del ObjectModel, siempre está definida. Para badges nuevos vale `0`, no `1`. El ternario siempre toma la primera rama
- **Cómo lo corrigió la IA:** Cambié a `$id > 0 ? $badge->active : 1`

### Error 13: Selector JS incorrecto `input[name="name"]`

- **Qué generó la IA (mal):** `var text = $('input[name="name"]').val() || 'Preview'`
- **Por qué estaba mal:** El campo de texto del badge se llama `text` (con modo lang, se envía como `text_1`, `text_2`). El selector `name="name"` nunca coincide, así que el preview siempre muestra "Preview"
- **Cómo lo corrigió la IA:** Cambié a `input[name^="text_"]:first`

### Error 14: Preview se añadía al padre incorrecto

- **Qué generó la IA (mal):** `$container = $('.product-badges-panel').first()`
- **Por qué estaba mal:** `.product-badges-panel` solo existe en la pestaña del producto (product_tab.tpl), no en la página de crear/editar badge del admin. El preview nunca se añadía donde se necesitaba
- **Cómo lo corrigió la IA:** Cambié a `$container = $('.panel').first()`

### Error 15: Funciones JS muertas `isValidHexColor()` y `toggleBadgeStatus()`

- **Qué generó la IA (mal):** Definió dos funciones que nunca se invocaban
- **Por qué estaba mal:** Código muerto que增加了维护ención innecesaria
- **Cómo lo corrigió la IA:** Eliminé ambas funciones

### Error 16: Estilos CSS muertos en admin.css

- **Qué generó la IA (mal):** Incluyó `.table-badge-color` (nunca usado) y estilos de frontend duplicados de front.css
- **Por qué estaba mal:** El admin no renderiza el template frontend, esos estilos no hacían nada
- **Cómo lo corrigió la IA:** Eliminé 41 líneas de estilos muertos. Agregué `#badge-preview` para el preview del form

### Error 17: Enlace directo a archivo PHP en product_tab.tpl

- **Qué generó la IA (mal):** `<a href="{$module_path}controllers/admin/AdminProductBadgesController.php">`
- **Por qué estaba mal:** Enlaza directamente al archivo PHP en vez de usar el sistema de routing de PrestaShop
- **Cómo lo corrigió la IA:** Cambié a `$link->getAdminLink('AdminProductBadges')` y pasé `$link` al template via smarty assign

### Error 18: Botón "Add new" duplicado

- **Qué generó la IA (mal):** Tanto `renderList()` como `renderPageHeader()` configuraban el mismo botón
- **Por qué estaba mal:** Duplicación innecesaria. `renderList()` ya configura `$this->toolbar_btn`
- **Cómo lo corrigió la IA:** Eliminé `renderPageHeader()` completo

### Error 19: `PRODUCTBADGES_MAX_BADGES` sin validación de rango

- **Qué generó la IA (mal):** El formulario dice "1-10" pero `saveConfiguration()` solo hacía `(int)` sin rango
- **Por qué estaba mal:** Permitía valores negativos, 0 o mayores de 10
- **Cómo lo corrigió la IA:** Agregué `max(1, min(10, $value))` en la validación

### Error 20: `product_badges` sin cast a array

- **Qué generó la IA (mal):** `$assigned_badges = Tools::getValue('product_badges', [])`
- **Por qué estaba mal:** Si el campo POST viene corrupto o como string, fallaba silenciosamente
- **Cómo lo corrigió la IA:** Agregué `(array)` cast y `array_map('intval', ...)`

### Error 21: Badge preview visible en la página de listado

- **Qué generó la IA (mal):** `initBadgePreview()` y `initColorPickers()` se ejecutaban en todas las páginas del admin
- **Por qué estaba mal:** El preview se añadía al listado de badges sin sentido
- **Cómo lo corrigió la IA:** Agregué guards: `if ($('select[name="position"]').length === 0) return;` para preview y similar para color pickers

## 9. Partes que NO usé IA

- **Corrección de spacing CSS**: El usuario ajustó manualmente el margen entre badges y título del producto
- **Testing manual**: Probé cada cambio directamente en el navegador contra PrestaShop corriendo en Docker
- **Decisiones de arquitectura final**: Elegí el hook `displayAdminProductsOptionsStepTop` tras probar y descartar `displayAdminProductsExtra`

## 10. Reflexión final

### ¿Qué te ahorró la IA en este ejercicio?

- Generación de estructura base del módulo (archivos, SQL, ObjectModel, controller)
- Templates Smarty con escapes correctos
- Recordatorios de sanitización (`pSQL`, `(int)`, `Tools::getValue`)
- Revisión exhaustiva de código al final (encontró 21 problemas reales)

### ¿En qué te entorpeció o te llevó por mal camino?

- **Nombres de tablas en plural**: El prompt original pedía `productbadges`, la IA obedeció sin cuestionar la convención PS de nombres singulares. Esto causó el error más grave del proyecto (JOINs con columna incorrecta)
- **Alias de tabla incorrecto**: La IA no recordaba que PS usa `b` para `_lang`, no `bl`. Esto causó un error SQL visible en el admin
- **Código muerto**: Creó variables y funciones que nunca se usaron ($name_fields, isValidHexColor, toggleBadgeStatus)
- **Duplicación**: Métodos idénticos (renderColorPreview/renderTextColorPreview), botones duplicados, estilos CSS duplicados
- **Hooks incorrectos**: `displayProductListingImg` no existe en PS 1.7.8.x, `displayAdminProductsExtra` no renderiza en todas las instalaciones
- **Lógica de toggle ciega**: processStatus() ignoraba el valor enviado y siempre hacía toggle
- **Selector JS incorrecto**: No recordaba el patrón de naming de campos multilang en PS (`text_<lang_id>`)

### ¿Qué cambiarías de tu flujo con IA si lo repitieras?

- Daría instrucciones más específicas sobre convenciones de PrestaShop antes de generar código (nombres singulares de tablas, alias `b` para \_lang, hooks exactos para PS 1.7.8.x)
- Haría que la IA verificara los nombres de hooks contra la documentación real antes de registrarlos
- Pediría que la IA marque explícitamente el código que genera como "necesita verificación" en áreas donde PS tiene gotchas conocidos
- Haría revisión de código por la IA después de CADA paso, no solo al final
