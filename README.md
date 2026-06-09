# Módulo Product Badges para PrestaShop 1.7

Módulo de PrestaShop 1.7 que permite gestionar y mostrar insignias visuales en las imágenes de productos del catálogo.

## Características

- **Gestión de insignias**: Crear, editar y eliminar insignias desde el back office
- **Soporte multilang**: El texto de la insignia se puede traducir a todos los idiomas activos (mínimo: ES y EN)
- **Compatible con multistore**: Funciona correctamente en instalaciones multitienda
- **Asignación a productos**: Asignar múltiples insignias a productos desde la página de edición del producto
- **Visualización en frontend**: Las insignias aparecen en las imágenes de productos en:
  - Listados de categorías
  - Páginas de detalle de producto
  - Resultados de búsqueda (si el tema lo soporta)
- **Opciones configurables**:
  - Activar/desactivar el módulo globalmente
  - Mostrar/ocultar insignias en listados
  - Mostrar/ocultar insignias en páginas de producto
  - Máximo de insignias por producto (1-10)

## Instalación

### Requisitos

- PrestaShop 1.7.8.x (probado en 1.7.8.11)
- PHP 7.4
- MySQL 5.6+

### Pasos

1. Descargar o clonar este repositorio
2. Copiar la carpeta `modules/productbadges` al directorio `modules/` de PrestaShop
3. Iniciar sesión en el back office de PrestaShop
4. Ir a **Módulos > Gestor de módulos**
5. Buscar "Product Badges"
6. Hacer clic en **Instalar**

### Post-instalación

Después de la instalación, el módulo automáticamente:

- Crea las tablas de base de datos necesarias
- Añade un elemento de menú en **Catálogo > Product Badges**
- Crea 4 insignias por defecto: NEW, SALE, EXCLUSIVE, LAST UNITS
- Activa el módulo con la configuración predeterminada

## Uso

### Gestión de insignias

1. Ir a **Catálogo > Product Badges**
2. Hacer clic en **Añadir nueva insignia** para crear una insignia
3. Rellenar el formulario:
   - **Texto de la insignia**: Introducir el texto en cada idioma activo
   - **Color de fondo**: Seleccionar un color hexagonal
   - **Color del texto**: Seleccionar un color hexagonal
   - **Posición**: Elegir esquina superior izquierda o derecha
   - **Activa**: Activar/desactivar la insignia
   - **Asociación a tiendas**: Seleccionar en qué tiendas está disponible la insignia
4. Hacer clic en **Guardar**

### Asignar insignias a productos

1. Ir a **Catálogo > Productos**
2. Editar un producto
3. Desplazarse hasta la pestaña **Product Badges**
4. Marcar las insignias que se desean asignar
5. Hacer clic en **Guardar**

### Configurar el módulo

1. Ir a **Módulos > Gestor de módulos**
2. Buscar "Product Badges"
3. Hacer clic en **Configurar**
4. Ajustar la configuración:
   - **Activar módulo**: Activar/desactivar insignias globalmente
   - **Mostrar en listados**: Mostrar insignias en páginas de categoría/búsqueda
   - **Mostrar en página de producto**: Mostrar insignias en páginas de detalle de producto
   - **Máximo de insignias por producto**: Establecer el máximo de insignias mostradas (1-10)
5. Hacer clic en **Guardar**

## Detalles técnicos

### Esquema de base de datos

El módulo crea 4 tablas (nombres en singular, convención de PrestaShop):

- `ps_productbadge`: Definición de insignias (colores, posición, estado activo)
- `ps_productbadge_lang`: Texto multilang de la insignia (máx. 50 caracteres)
- `ps_productbadge_product`: Relación muchos a muchos entre insignias y productos
- `ps_productbadge_shop`: Asociaciones multitienda

### Hooks utilizados

| Hook                                 | Propósito                                                               |
| ------------------------------------ | ----------------------------------------------------------------------- |
| `displayHeader`                      | Cargar CSS del frontend en páginas de catálogo y producto               |
| `displayProductAdditionalInfo`       | Mostrar insignias en páginas de detalle de producto                     |
| `displayProductPriceBlock`           | Mostrar insignias en miniaturas de listados de catálogo                 |
| `displayBackOfficeHeader`            | Cargar CSS del admin                                                    |
| `displayAdminProductsOptionsStepTop` | Interfaz de asignación de insignias en la página de edición de producto |
| `actionProductSave`                  | Guardar asociaciones insignia-producto al guardar el producto           |

### Seguridad

- Todas las entradas de usuario se sanitizan con `pSQL()` y casting `(int)`
- Las plantillas Smarty usan `|escape:'html':'UTF-8'` para escape de salida
- Protección CSRF mediante el sistema de tokens incorporado de PrestaShop
- La validación de colores asegura que solo se acepten colores hexadecimales válidos

### Rendimiento

- CSS/JS se cargan solo donde se necesitan (carga lazy)
- Consultas SQL eficientes con indexación adecuada
- Los datos de insignias se cachean por petición

### Convenciones de código

- `$this->l()` para todas las cadenas traducibles
- `pSQL()`, `(int)`, `Tools::getValue()` para sanitización de entradas
- `{$var|escape:'html':'UTF-8'}` en plantillas Smarty
- El ObjectModel usa el campo `text` (no `name`) para coincidir con la columna `productbadge_lang.text`
- El alias de la tabla `_lang` en AdminController es `b` (no `bl`)
- `$helper->languages` debe incluir el flag `is_default` para cada idioma

## Estructura de archivos

```
productbadges/
├── productbadges.php              # Entrada del módulo: install, uninstall, hooks, config, render
├── config.xml                     # Descriptor del módulo PS
├── logo.png                       # Icono del módulo (PNG)
├── classes/
│   └── Badge.php                  # ObjectModel: CRUD, asociación de tiendas, consultas
├── controllers/
│   └── admin/
│       └── AdminProductBadgesController.php  # CRUD admin de insignias (HelperList + HelperForm)
├── sql/
│   ├── install.php                # Esquema DB + datos por defecto
│   └── uninstall.php              # DROP de tablas
├── views/
│   ├── templates/
│   │   ├── admin/
│   │   │   └── product_tab.tpl    # Asignación de insignias en página de edición de producto
│   │   └── front/
│   │       └── badges.tpl         # Renderizado de insignias en frontend
│   ├── css/
│   │   ├── admin.css              # Estilos del BO (pestaña de producto, preview de formulario)
│   │   └── front.css              # Posicionamiento y estilos de insignias en FO
│   └── js/
│       └── admin.js               # Preview de insignias solo en página de formulario
├── README.md                      # Este archivo
├── IA.md                          # Documentación de uso de IA
└── AGENTS.md                      # Especificaciones técnicas del proyecto
```

## Lo que incluye

- Archivo principal del módulo (`productbadges.php`)
- Clase ObjectModel Badge
- Controller admin con HelperList y HelperForm
- Plantillas de frontend y backend
- Assets CSS/JS
- Scripts SQL de instalación/desinstalación
- Archivo de configuración XML

## Lo que NO incluye (por diseño)

- **Diferenciación de insignias por tienda**: Las insignias son iguales en todas las tiendas (según requisitos)
- **Tests unitarios**: No requeridos para este ejercicio
- **Dependencias Composer**: Sin dependencias PHP externas
- **Bibliotecas JS externas**: Solo usa jQuery (ya incluido en PrestaShop)

## Autor

**Jorge Muñoz Huércano**

## Licencia

Licencia MIT

## Versión

1.0.0

## Compatibilidad

- PrestaShop: 1.7.0.0 - 1.7.99.99 (probado en 1.7.8.11)
- PHP: 7.4 / 8.1
- MySQL: 5.6+

## Soporte

Para problemas o preguntas, abrir un issue en el repositorio de GitHub.
