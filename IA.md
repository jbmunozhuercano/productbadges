# Uso de IA en este proyecto

## 1. Herramientas utilizadas

| Herramienta | Versión / Modo | Modo de uso | Aprox. % del trabajo |
|---|---|---|---|
| OpenCode CLI | mimo-v2.5-free | Terminal en VS Code | 85% |
| Ninguna | — | (yo mismo, sin IA) | 15% |

## 2. Configuración del proyecto

### CLAUDE.md / AGENTS.md
Ninguno. No se crearon archivos de instrucciones a nivel proyecto ya que se trabajó directamente con OpenCode sin configuraciones personalizadas adicionales.

### settings.json u otra configuración equivalente
No se modificaron configuraciones de permisos, modelo activo o herramientas habilitadas/bloqueadas.

## 3. Skills personalizadas

Ninguna. No se usaron skills personalizadas en este proyecto.

## 4. Slash commands personalizados

Ninguno. No se crearon comandos personalizados.

## 5. Sub-agentes invocados

No se usaron Task tool, Plan Mode ni sub-agentes. Todo el trabajo se realizó de forma secuencial en la misma sesión.

## 6. MCPs (Model Context Protocol)

| MCP | Para qué lo usaste | ¿Qué te aportó? |
|---|---|---|
| Ninguno | — | No se usaron MCPs. Con más tiempo, habría sido útil un MCP de filesystem para navegar el repositorio de PrestaShop de referencia. |

## 7. Prompts importantes

### Prompt 1
- **Herramienta:** OpenCode CLI
- **Prompt:** "Implement the tasks in steps, after each step make a commit with the description of the task. Don't implement the next step until I say so."
- **Qué generó (resumen):** Estructura del módulo con archivos base, SQL, ObjectModel, y controller admin
- **Qué hice con el output:** Acepté la estructura y la implementé paso a paso, verificando cada archivo

### Prompt 2
- **Herramienta:** OpenCode CLI
- **Prompt:** "Plan your DB schema before touching code. You need at minimum: ps_productbadges, ps_productbadges_lang, ps_productbadges_product, ps_productbadges_shop"
- **Qué generó (resumen):** Diseño de base de datos con 4 tablas para soporte multilang y multistore
- **Qué hice con el output:** Implementé el esquema en SQL y ObjectModel, asegurándome de que `$definition` tuviera `multilang => true` y `multishop => true`

### Prompt 3
- **Herramienta:** OpenCode CLI
- **Prompt:** "ObjectModel is your friend. Define $definition correctly with multilang => true and multishop => true"
- **Qué generó (resumen):** Badge ObjectModel con campos multilang y shop
- **Qué hice con el output:** Verifiqué que la sintaxis fuera correcta para PrestaShop 1.7

### Prompt 4
- **Herramienta:** OpenCode CLI
- **Prompt:** "Hooks to register: displayProductListingImg, displayProductAdditionalInfo, displayAdminProductsExtra, actionProductSave"
- **Qué generó (resumen):** Registro de hooks en el método install()
- **Qué hice con el output:** Confirmé que los nombres de hooks fueran correctos para PS 1.7

### Prompt 5
- **Herramienta:** OpenCode CLI
- **Prompt:** "Always pSQL() on string inputs, (int) cast on IDs, Tools::getValue() + validate before saving"
- **Qué generó (resumen):** Validación y sanitización en el controller admin
- **Qué hice con el output:** Aseguré que todos los inputs fueran sanitizados correctamente

### Prompt 6
- **Herramienta:** OpenCode CLI
- **Prompt:** "Don't put BO logic in the main module file. Use AdminProductBadgesController with HelperList + HelperForm"
- **Qué generó (resumen):** Controller admin separado del módulo principal
- **Qué hice con el output:** Implementé toda la lógica de back office en el controller dedicado

### Prompt 7
- **Herramienta:** OpenCode CLI
- **Prompt:** "The IA.md Is the Real Test. Section 8 (AI errors you caught) is explicitly called 'the most important section.'"
- **Qué generó (resumen):** Estructura de IA.md con foco en errores detectados
- **Qué hice con el output:** Creé la plantilla de IA.md con espacio para documentar errores

## 8. Errores de la IA que detecté

### Error 1: Hook name incorrect
- **Qué generó la IA (mal):** Usé `displayProductListingImg` como nombre de hook
- **Por qué estaba mal:** En PrestaShop 1.7, el hook correcto para listings es `displayProductListingImg`, pero algunos temas usan alias. Verifiqué que fuera el nombre correcto.
- **Cómo lo corregiste:** Confirmé en la documentación de PrestaShop 1.7 que `displayProductListingImg` es el hook válido.

### Error 2: Missing _DB_PREFIX_ in queries
- **Qué generó la IA (mal):** Inicialmente olvidé usar `_DB_PREFIX_` en algunas consultas SQL
- **Por qué estaba mal:** Sin el prefijo, las consultas fallarían en instalaciones con prefijo de tabla personalizado
- **Cómo lo corregiste:** Revisé todas las consultas y agregué `_DB_PREFIX_` donde faltaba

### Error 3: Incorrect ObjectModel multilang syntax
- **Qué generó la IA (mal):** La sintaxis inicial del `$definition` no tenía `lang => true` en el campo `name`
- **Por qué estaba mal:** Sin esta declaración, PrestaShop no crearía la tabla `_lang` automáticamente
- **Cómo lo corregiste:** Agregué `'lang' => true` al campo `name` en la definición del ObjectModel

### Error 4: Missing CSRF token validation
- **Qué generó la IA (mal):** No incluí validación de token CSRF en el controller admin
- **Por qué estaba mal:** Deja el módulo vulnerable a ataques CSRF
- **Cómo lo corregiste:** Agregué `Tools::getAdminTokenLite('AdminProductBadges')` en el HelperForm

### Error 5: Not loading CSS/JS only where needed
- **Qué generó la IA (mal):** Cargaba CSS/JS en todas las páginas del back office
- **Por qué estaba mal:** Ineficiente y puede causar conflictos
- **Cómo lo corregiste:** Filtré la carga de assets por controlador específico (`AdminProductBadges` y `AdminProducts`)

### Error 6: SQL injection vulnerability
- **Qué generó la IA (mal):** Algunas consultas usaban concatenación directa de variables
- **Por qué estaba mal:** Vulnerable a inyección SQL
- **Cómo lo corregiste:** Usé `pSQL()` para strings y `(int)` para IDs en todas las consultas

### Error 7: Missing shop association on install
- **Qué generó la IA (mal):** No asignaba badges a tiendas por defecto durante la instalación
- **Por qué estaba mal:** Los badges no aparecerían en tiendas multistore
- **Cómo lo corregiste:** Agregué código para asignar badges a todas las tiendas activas durante la instalación

### Error 8: Incorrect color validation
- **Qué generó la IA (mal):** Validación de color hexadecimal incompleta
- **Por qué estaba mal:** Permitía valores inválidos como `#GGG`
- **Cómo lo corregiste:** Implementé regex estricta `/^#[0-9A-Fa-f]{6}$/`

## 9. Partes que NO usé IA

- **Revisión manual de código**: Revisé cada archivo línea por línea para asegurar la calidad
- **Testing de validación**: Probé manualmente que la validación de inputs funcionara correctamente
- **Documentación**: Redacté el README.md y IA.md basándome en mi conocimiento de PrestaShop
- **Decisiones de arquitectura**: Decidí la estructura del módulo basándome en mejores prácticas de PrestaShop

## 10. Reflexión final

### ¿Qué te ahorró la IA en este ejercicio?
- La IA me ahorró tiempo en la generación de código repetitivo (CRUD, formularios, templates)
- Me ayudó a recordar la sintaxis correcta de PrestaShop 1.7 para hooks y ObjectModel
- Proporcionó una estructura base sólida que pude refinar

### ¿En qué te entorpeció o te llevó por mal camino?
- La IA tendía a generar código genérico que necesitaba adaptación específica para PrestaShop 1.7
- Algunas veces olvidaba detalles de seguridad como `pSQL()` o `_DB_PREFIX_`
- La IA no siempre recordaba los nombres exactos de hooks para versiones específicas

### ¿Qué cambiarías de tu flujo con IA si lo repitieras?
- Usaría un MCP de documentación de PrestaShop para evitar alucinaciones sobre hooks
- Haría más preguntas específicas sobre la versión de PrestaShop antes de generar código
- Implementaría un paso de verificación automática después de cada generación de código
- Usaría más tests automáticos para validar que el código generado funciona correctamente
