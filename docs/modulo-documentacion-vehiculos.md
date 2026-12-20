# Módulo de gestión documental — contexto técnico

Documento de referencia para extender el módulo de **Documentaciones** (hoy acoplado a
`equipos`/vehículos) a nuevos tipos de titular: **Persona**, **Empresa**, **Cliente**.

No confundir con el módulo de **Certificados** (`app/Controllers/Certificados.php`), que es
similar pero cuelga de `componentes` (accesorios de un vehículo), no del vehículo en sí.
Ambos comparten patrón pero son código independiente — no reutilizan modelos entre sí.

---

## 1. Resumen funcional

Una **Documentación** es un trámite/papel asociado a un vehículo con fecha de emisión,
fecha de vencimiento opcional, un tipo (de un catálogo global) y hasta 5 archivos adjuntos
(PDF/imagen). El sistema calcula automáticamente si está vigente, por vencer o vencida, y
manda un resumen diario por mail a los administradores de la cuenta con lo que vence o venció.

Ejemplos de uso actual: Habilitación Municipal, Seguro del Vehículo, Verificación Técnica,
Permiso de Ruta, Permiso de Carga (ver `tipo_documentaciones` seed en
`app/Database/produccion_acces1.sql`).

---

## 2. Stack y carpetas del módulo

CodeIgniter 4 / PHP 8.2, MySQL/MariaDB, sin frontend framework (Bootstrap 5 + jQuery +
DataTables, todo server-rendered con vistas `.php`).

```
app/Controllers/Documentaciones.php         # CRUD + archivos
app/Controllers/TipoDocumentaciones.php     # catálogo de tipos (CRUD simple)
app/Models/DocumentacionModel.php           # tabla documentaciones
app/Models/DocumentacionArchivoModel.php    # tabla documentacion_archivos
app/Models/TipoDocumentacionModel.php       # tabla tipo_documentaciones
app/Views/documentaciones/
    index.php      # listado (DataTable + filtros + export Excel/PDF)
    form.php        # alta/edición
    archivos.php    # gestión de adjuntos de una documentación puntual
app/Views/tipo_documentaciones/index.php    # CRUD del catálogo de tipos
app/Commands/EnviarAlertas.php              # digest diario por mail (todo el sistema, no solo documentaciones)
app/Services/EmailService.php               # wrapper de PHPMailer, genérico
uploads/documentaciones/                    # archivos subidos (fuera de /writable, servidos vía controller)
```

Rutas en `app/Config/Routes.php` (bloque `// Documentaciones`, líneas ~224-236) y
`// Tipos de Documentación` (líneas ~158-162). Todas dentro del grupo autenticado estándar
(filtros `auth` + `conductor` + `modulo`), sin filtro propio adicional.

Entrada en `app/Config/Modulos.php`: `'documentaciones' => [... 'prefijos' => ['documentaciones']]`
— controla visibilidad en el sidebar y el toggle por cuenta desde Superadmin. El catálogo
`tipo_documentaciones` **no** tiene entrada propia en `Modulos.php` ni ítem en el sidebar
(`Layouts/main.php`): se accede únicamente desde un link `target="_blank"` dentro del
formulario de Documentaciones (`documentaciones/form.php:47`, junto al combo de tipo). Si el
nuevo alcance necesita gestionar tipos documentales de forma más visible, hoy no hay una
pantalla de acceso directo para eso.

---

## 3. Modelo de datos

```
equipos (1) ──────< documentaciones (N) >────── (1) tipo_documentaciones
                           │
                           └──< documentacion_archivos (N, hasta 5 por documentación)
```

### `documentaciones`
| Campo | Tipo | Notas |
|---|---|---|
| `iddocumentacion` | INT PK AI | |
| `id_equipo` | INT NOT NULL | **FK dura** a `equipos.id_equipo`, `ON DELETE CASCADE`. Punto de acoplamiento principal. |
| `id_cuenta` | INT NULL | FK a `cuentas`, `ON DELETE SET NULL`. Se usa para scoping multi-tenant (ver §11). |
| `idtipodocumentacion` | INT NOT NULL | FK a `tipo_documentaciones` |
| `fecha` | DATE NOT NULL | fecha del trámite/emisión |
| `fecha_vencimiento` | DATE NULL | si es NULL, el documento nunca vence (siempre `vigente`) |
| `descripcion` | TEXT NULL | libre |
| `estado` | ENUM('vigente','critico','vencido','deshabilitado') DEFAULT 'vigente' | ver §5 y §6 |
| `email_alerta_enviado` | DATE NULL | último día que se mandó el aviso "por vencer" (dedupe, ver §9) |
| `email_vencido_enviado` | DATE NULL | ídem para el aviso "vencido" |
| `created_at` | DATETIME | sin `updated_at` (`$updatedField = ''` en el modelo) |

Sin `UNIQUE KEY` sobre `(id_equipo, idtipodocumentacion)`: nada impide cargar el mismo tipo
de documento dos veces para el mismo vehículo. No hay versionado real — ver §7.

### `documentacion_archivos`
| Campo | Tipo | Notas |
|---|---|---|
| `idarchivo` | INT PK AI | |
| `iddocumentacion` | INT NOT NULL | FK `ON DELETE CASCADE` |
| `nombre_original` | VARCHAR(255) | nombre tal como lo subió el usuario |
| `nombre_archivo` | VARCHAR(255) | nombre físico en disco (ver §8, no es igual al original) |
| `tipo_mime` | VARCHAR(100) | |
| `tamanio` | INT DEFAULT 0 | bytes |
| `created_at` | DATETIME | |

Esta tabla **ya es genérica**: solo conoce `iddocumentacion`, no sabe nada de vehículos.

### `tipo_documentaciones`
| Campo | Tipo | Notas |
|---|---|---|
| `idtipodocumentacion` | INT PK AI | |
| `codigo` | VARCHAR(20) UNIQUE | ej: `SEGURO`, `VTECNIC` |
| `descripcion` | VARCHAR(150) | ej: "Seguro del Vehículo" |

Catálogo **global para todo el sistema, no multi-tenant** (no tiene `id_cuenta`, a
diferencia de `marcas`/`tipo_accesorios`/`secciones`, que sí tienen el modelo híbrido
"catálogo base global + propio de cada cuenta" desde `migracion_catalogos_cuenta.sql`).
Cualquier cuenta que agregue un tipo nuevo (ej. "DNI", "CUIT") lo agrega **para todas las
cuentas del sistema**. Esto es importante para la extensión: si Persona/Empresa/Cliente
necesitan tipos documentales propios o no compartidos con "vehículo", este catálogo necesita
el mismo tratamiento híbrido que ya se le dio a `marcas` (columna `id_cuenta` NULL=base).

---

## 4. Cómo se definen los tipos documentales

CRUD simple en `TipoDocumentaciones.php` — sin lógica de negocio. `codigo` es único a nivel
sistema y se guarda en mayúsculas (`strtoupper(trim(...))`). No hay concepto de "tipo
aplicable solo a X titular": cualquier tipo del catálogo es seleccionable en el combo del
formulario de Documentaciones sin ningún filtro (`TipoDocumentacionModel::getListado()`
trae todos, ordenados por descripción, sin `WHERE`).

Si al extender el módulo se necesita que un tipo documental (ej. "DNI") solo tenga sentido
para `Persona` y no para `Vehículo`, hay que agregar algún campo de aplicabilidad al
catálogo (ej. `aplica_a` ENUM/CSV, o una tabla puente `tipo_documentacion_titular_tipo`).
Hoy no existe nada de eso.

---

## 5. Cálculo de estados y vencimientos

Hay **dos lugares que calculan el estado**, y no son 100% consistentes entre sí:

1. **`Documentaciones::_calcularEstado(string $fechaVenc)`** (controller, se usa al
   guardar/actualizar un registro desde el formulario):
   ```php
   $critico = (new \DateTime())->modify('+10 days');
   if ($venc < $hoy)      return 'vencido';
   if ($venc <= $critico) return 'critico';
   return 'vigente';
   ```
   Ventana de "crítico" = **10 días**.

2. **`DocumentacionModel::recalcularEstados()`** (SQL directo, se corre en **cada carga**
   de `Documentaciones::index()`, `Equipos::index()` y `Home::index()` — no hay un cron que
   lo actualice de forma proactiva, es "lazy", recalculado on-read):
   ```sql
   UPDATE documentaciones SET estado = CASE
       WHEN fecha_vencimiento IS NULL THEN 'vigente'
       WHEN fecha_vencimiento < CURDATE()                     THEN 'vencido'
       WHEN fecha_vencimiento <= CURDATE() + INTERVAL 10 DAY  THEN 'critico'
       ELSE 'vigente'
   END WHERE estado != 'deshabilitado'
   ```
   Misma ventana de 10 días, consistente con el punto 1. **Nunca pisa** filas en
   `deshabilitado` (ver §6).

3. **`app/Commands/EnviarAlertas.php`** (el digest de mail, ver §9) **no usa la columna
   `estado` en absoluto** — recalcula todo de nuevo comparando `fecha_vencimiento`
   directamente contra `hoy` y `hoy + 15 días`. Esa ventana es de **15 días**, no 10. Es
   decir: el badge en pantalla dice "vigente" hasta 10 días antes de vencer, pero el mail
   de alerta ya avisa desde 15 días antes. Es una diferencia real en el código actual, no un
   bug a simple vista, pero hay que tenerla en cuenta si se migra esta lógica a un servicio
   común para todos los titulares — conviene unificar a una sola constante.

`app/Commands/ActualizarEstados.php` (el comando que sí corre por cron para recalcular
`componentes`/`servicios`) **no toca `documentaciones`** — la tabla depende exclusivamente
del recálculo lazy del punto 2.

---

## 6. Regla de "habilitación"

No existe una regla automática que deshabilite un vehículo por tener documentación vencida
(el campo `equipos.estado` es un flag manual de alta/baja, totalmente independiente). Lo que
sí existe es un **toggle manual por documentación individual**:

- `Documentaciones::cambiarEstado($id)` permite pasar un registro a `estado = 'deshabilitado'`
  ("Deshabilitar" en el menú de acciones) o volverlo a `'vigente'` ("Rehabilitar").
- Un registro `deshabilitado` queda excluido del recálculo automático de §5 punto 2 (no se
  le vuelve a tocar el estado aunque venza), y visualmente se le pone badge gris.
- **Gap real encontrado**: `cambiarEstado` NO resetea `email_alerta_enviado` /
  `email_vencido_enviado`, y el digest de `EnviarAlertas.php` (§9) tampoco filtra por
  `estado != 'deshabilitado'`. Es decir: una documentación "deshabilitada" manualmente
  puede seguir generando mails de alerta si su `fecha_vencimiento` cae en la ventana — solo
  deja de mostrarse como alerta en la UI. Si se replica esta función para otros titulares,
  vale la pena corregir esto agregando el filtro de estado también en el comando.

No hay ninguna otra "regla de habilitación" (por ejemplo, no hay bloqueo de circuitos,
servicios ni ningún otro módulo por falta de documentación vigente del vehículo).

---

## 7. Historial de versiones

**No existe.** Cada fila de `documentaciones` es un registro editable in-place: al
"Editar" un trámite y cambiarle la fecha de vencimiento, se pierde el valor anterior (no
hay tabla de auditoría ni versionado). El único efecto secundario de cambiar
`fecha_vencimiento` es que `DocumentacionModel::resetearFlagsSiCambioVencimiento()`
(hook `beforeUpdate`) resetea los flags de mail `email_alerta_enviado`/`email_vencido_enviado`
a NULL, para que el sistema vuelva a avisar con la nueva fecha.

Lo más parecido a un "historial" hoy es que nada impide cargar **una segunda fila** para el
mismo vehículo + mismo tipo de documento (sin `UNIQUE KEY`), lo cual en la práctica algunos
usuarios podrían usar como "renovación = registro nuevo", pero no es un flujo guiado por la
UI ni hay forma de ver "versión anterior de este documento" vinculada a la nueva.

Si la extensión necesita versionado real, es una tabla nueva (o un `version`/`reemplaza_a`
en `documentaciones`) — no hay nada que reutilizar hoy.

---

## 8. Almacenamiento de archivos y descarga

- Carpeta física: `uploads/documentaciones/` en la raíz del proyecto (⚠️ **fuera** de
  `writable/`, a diferencia de otros módulos — revisar si conviene unificar al extender).
  Constante `Documentaciones::UPLOAD_PATH = FCPATH . 'uploads/documentaciones/'`.
- Límites: máximo **5 archivos por documentación** (`MAX_ARCHIVOS`), **10 MB** por archivo,
  tipos permitidos `jpg/jpeg/png/pdf` (`MIMES_ALLOWED`/`EXT_ALLOWED` en el controller).
- Nombre físico generado para evitar colisiones y no exponer el nombre original en la URL:
  `doc_{iddocumentacion}_{timestamp}_{4 bytes random hex}.{ext}` — el nombre original queda
  guardado aparte en `nombre_original` para mostrarlo/descargarlo con ese nombre.
- Descarga/visualización: `Documentaciones::verArchivo($idarchivo)` lee el archivo del disco
  y lo devuelve con `Content-Disposition: inline`, **no hay URL pública directa** al archivo
  (no se sirve con `base_url('uploads/...')` desde la vista — todo pasa por el controller,
  que valida pertenencia a la cuenta vía `_getArchivo()` antes de servirlo). Esto es lo
  correcto para no filtrar documentos de otra cuenta por URL adivinada.
- **No existe "descarga de legajo"** (zip con todos los documentos de un vehículo, o PDF
  consolidado). Lo que pide el enunciado como "legajo" no está implementado hoy — cada
  archivo se descarga/visualiza de a uno desde `documentaciones/archivos/{id}`. Si se quiere
  agregar, es funcionalidad nueva (ej. `ZipArchive` armando un zip on-the-fly con todos los
  `documentacion_archivos` de un titular).

---

## 9. Proceso de alertas por mail

`app/Commands/EnviarAlertas.php` (`php spark alertas:vencimientos`) es **un comando único
para todo el sistema** — no es exclusivo de Documentaciones, en la misma corrida también
recolecta Componentes (accesorios), Certificados y Servicios. Documentaciones es solo una
de las 5 categorías (`recolectarDocumentaciones()`).

Flujo:
1. Por cada categoría, arma una query que junta la tabla correspondiente con
   `cuenta_usuarios` filtrado a `rol = 'administrador'` — **el mail va siempre a todos los
   administradores de la cuenta dueña del registro**, nunca a colaboradores ni conductores.
2. Dedupe diario: cada fila de alerta tiene su propia columna de flag
   (`email_alerta_enviado`/`email_vencido_enviado` en `documentaciones`). La condición
   `noAvisadoHoy()` solo trae registros con el flag en NULL o con fecha anterior a hoy, así
   cada alerta pendiente se repite **como máximo una vez por día** hasta que se resuelve.
3. Se agrupan todas las alertas de todas las categorías **por email de administrador**
   (`porAdmin[]`) y se arma **un solo mail digest** por persona (no un mail por documento).
4. El digest se manda con `EmailService::send()` (wrapper de PHPMailer, SMTP configurado por
   `.env` — ver `email.SMTP*`). Si el envío fue exitoso, recién ahí se actualizan los flags
   de la fila en la tabla que corresponda (`$f['tabla']`/`$f['campo']`, genérico por diseño:
   el método `agregar()` guarda `['tabla' => 'documentaciones', 'pk' => ..., 'campo' => ...]`
   junto con cada item, así que el mismo comando ya sabe aplicar el flag a cualquier tabla).
5. Además del mail, intenta mandar un **push notification** (`WebPushService`) al mismo
   usuario si tiene algún dispositivo suscripto (`PushSubscriptionModel`), con un resumen
   corto de la cantidad de alertas por categoría.
6. `Superadmin::probarAlertas()` permite ejecutar el comando manualmente filtrado a una sola
   cuenta (`--cuenta=ID`) desde el panel de Superadmin, útil para QA — guarda el log en un
   estático `EnviarAlertas::$ultimoLog` porque capturar stdout de un `command()` interno no
   es confiable en todos los hostings.
7. En producción corre por **cron del hosting** (panel de cPanel/Ferozo → Cron Jobs
   ejecutando `php spark alertas:vencimientos`), no depende de SSH ni de que alguien abra la
   app — importante porque el hosting es FTP-only.

Para extender esto a Persona/Empresa/Cliente: el patrón `recolectarX()` + `agregar()` +
flag genérico por tabla/campo ya está pensado para agregar categorías nuevas sin tocar
`enviarDigests()`/`templateDigest()`. Un `recolectarDocumentosPersona()` análogo a
`recolectarDocumentaciones()` encajaría sin fricción, siempre que la nueva tabla tenga sus
propias columnas `email_alerta_enviado`/`email_vencido_enviado` (el mecanismo de dedupe
vive en columnas de la tabla del dato, no en una tabla de notificaciones aparte).

---

## 10. Panel / exportación

- **Dashboard** (`Home::index()` → `app/Views/home/dashboard.php`): corre
  `recalcularEstados()` y trae por separado la lista de documentaciones en `vencido` y en
  `critico` (JOIN directo a `equipos`/`tipo_documentaciones`) para mostrarlas en la tabla de
  "próximos a vencer" de la portada, junto con accesorios/certificados/servicios.
- **Listado** (`documentaciones/index.php`): DataTable client-side (todo el dataset viaja
  en el HTML inicial, sin paginación server-side) con:
  - búsqueda global + offcanvas de filtros (Equipo/dominio, Tipo, Estado, rango de Fecha,
    rango de Vencimiento) implementados con `$.fn.dataTable.ext.search.push(...)`, 100% client-side.
  - exportación a **Excel** (`excelHtml5`) y **PDF** (`pdfHtml5`, vía pdfmake) de las filas
    visibles (respeta filtros aplicados), excluyendo columnas marcadas `.no-export`
    (Archivos, Acciones).
- No hay vista "legajo por vehículo" que agrupe todas sus documentaciones en una sola
  pantalla — se ve todo mezclado en el listado general, filtrable por equipo.

---

## 11. Permisos

- Scoping multi-tenant: toda consulta/escritura pasa por `session('id_cuenta')`. Las
  acciones de detalle (`editar`, `actualizar`, `cambiarEstado`, `eliminar`, `archivos`,
  `subirArchivo`, `eliminarArchivo`, `verArchivo`) validan pertenencia con los helpers
  privados `_getDocumentacion()`/`_getArchivo()`, que devuelven `null` si el registro es de
  otra cuenta (patrón IDOR-safe replicado en casi todos los controllers del proyecto).
- Rol **conductor**: bloqueado por completo. `ConductorFilter` tiene una lista blanca de
  prefijos de URI permitidos y `documentaciones` no está en ella → cualquier intento
  redirige a `/circuitos` con flash de error.
- Roles **administrador** y **colaborador**: sin distinción entre sí — el controller no
  chequea `rol_activo` en ningún método propio (a diferencia de, por ejemplo,
  `Checklists::nuevo()` que sí bloquea conductor explícitamente aunque ya lo bloquea el
  filtro). Cualquier colaborador de la cuenta puede crear, editar, deshabilitar o eliminar
  documentación de cualquier vehículo de su cuenta.
- El mail de alertas (§9) siempre va a los `administrador` de la cuenta, nunca a
  colaboradores, independientemente de quién cargó el documento.
- Módulo togglable por Superadmin vía `Config/Modulos.php` + `cuentas.modulos_deshabilitados`
  (si está deshabilitado para la cuenta, desaparece del sidebar — pero ⚠️ no hay chequeo de
  "módulo habilitado" dentro del controller mismo, solo visual/sidebar; si alguien conoce la
  URL puede seguir entrando aunque el módulo esté "apagado" para su cuenta — mismo
  comportamiento preexistente en el resto del sistema, no es un gap nuevo de este módulo).

---

## 12. Qué está acoplado a "vehículo" y qué ya es genérico

### Acoplado a `equipos` (hay que tocar esto si se generaliza)
| Punto | Archivo | Detalle |
|---|---|---|
| FK dura | `documentaciones.id_equipo` | `NOT NULL`, `ON DELETE CASCADE`. No es polimórfica — no hay `titular_tipo`/`titular_id`. |
| Validación de pertenencia | `Documentaciones::guardar()`/`actualizar()` | Busca el `EquipoModel` y compara `id_cuenta` a mano, en vez de delegar en un servicio genérico de "titulares". |
| Joins hardcodeados | `DocumentacionModel::getConDetalle()`/`getUnaConDetalle()` | `JOIN equipos e ON e.id_equipo = d.id_equipo`, trae `e.codigo`, `e.dominio`, etc. |
| Combo del formulario | `documentaciones/form.php` | `<select name="id_equipo">` poblado con `EquipoModel::getEquiposActivos()`. |
| Columna "Equipo" | `documentaciones/index.php` | Muestra código + dominio del vehículo. |
| Acceso directo desde "Nuevo" con contexto | `Documentaciones::nuevo($id_equipo = null)` | Pensado para abrirse desde la ficha de un vehículo con el equipo precargado. |
| Lectura inversa (badges) | `Equipos::index()` (líneas ~87-95) | Consulta `documentaciones` directo por `id_equipo` para pintar el semáforo vencido/alerta en el listado de vehículos. |
| Lectura inversa (dashboard) | `Home::index()` | Mismo patrón, join directo a `equipos`/`tipo_documentaciones` para la portada. |
| Lectura inversa (mail) | `EnviarAlertas::recolectarDocumentaciones()` | Join a `equipos` solo para armar el texto `"{código} · {dominio}"` del item del mail (método `vehiculo()`). |

### Ya genérico / reutilizable tal cual
| Pieza | Por qué |
|---|---|
| `documentacion_archivos` + `DocumentacionArchivoModel` | Solo conoce `iddocumentacion`. Cero referencias a vehículo. |
| `tipo_documentaciones` + `TipoDocumentacionModel` | Catálogo plano, sin FK a nada de vehículos (aunque tampoco es multi-tenant — ver §3/§4). |
| Cálculo de estado (`_calcularEstado`, `recalcularEstados`) | Pura matemática de fechas, no mira el titular. |
| Upload/validación de archivos (mimes, tamaño, límite de 5, naming) | Todo en base a `iddocumentacion`, no a `id_equipo`. |
| `EmailService` | Wrapper SMTP genérico, no sabe nada del dominio. |
| Mecanismo de digest de `EnviarAlertas` (`agregar()`, `porAdmin`, flag por tabla/campo, `enviarDigests()`, `templateDigest()`) | Ya está diseñado para sumar categorías nuevas sin tocar el envío. |
| Patrón de ownership (`_getX()` devolviendo null si es de otra cuenta) | Convención del proyecto, aplica igual a cualquier entidad nueva. |

### Resumen para la extensión
El **80% del trabajo real** de generalizar el módulo es reemplazar el único `id_equipo`
`NOT NULL` por algo polimórfico (dos columnas `titular_tipo` ENUM/VARCHAR +
`titular_id` INT, por ejemplo) y actualizar los ~6 puntos de la tabla de arriba que hacen
`JOIN equipos`/`EquipoModel` a mano. `documentacion_archivos`, el cálculo de estados, el
upload de archivos y el mecanismo de alertas **no necesitan cambios** para soportar
Persona/Empresa/Cliente — ya son agnósticos del titular. El catálogo `tipo_documentaciones`
sí necesita decidirse: compartido entre todos los titulares (como está hoy) o con
aplicabilidad por tipo de titular (requiere columna nueva, ver §4).

---

## 13. Pendientes/gaps a resolver antes o durante la extensión

Encontrados al relevar el código, no son opiniones — cada uno está citado con su archivo:

1. **Ventanas de "crítico" inconsistentes**: 10 días en UI (§5.1-2) vs. 15 días en el mail
   de alertas (§5.3). Unificar a una sola constante si se centraliza la lógica.
2. **"Deshabilitar" no frena los mails de alerta** (§6): `EnviarAlertas.php` no filtra
   `estado != 'deshabilitado'`.
3. **Sin versionado/historial** (§7): renovar un documento pisa el registro anterior.
4. **Sin descarga de legajo/zip** (§8): hay que construirlo si se necesita.
5. **`tipo_documentaciones` no es multi-tenant** (§3/§4): compartido entre todas las
   cuentas del sistema, sin aislar por cuenta ni por tipo de titular.
6. **`uploads/documentaciones/` vive fuera de `writable/`**: inconsistente con la
   convención de otros módulos de este proyecto; conviene unificar si se tocan los paths de
   almacenamiento igual por el tema de la generalización.
