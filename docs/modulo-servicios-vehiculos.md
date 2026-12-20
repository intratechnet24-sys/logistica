# Módulo de Servicios (mantenimiento preventivo de vehículos) — contexto técnico

Documento de referencia sobre el módulo de **Servicios**: el mantenimiento preventivo de
vehículos/equipos (cambio de aceite, cubiertas, etc.), controlado por km, horas o fecha.

**⚠️ No confundir con "Orden de Servicio" (OS) de Contratos.** Son dos sistemas
completamente separados, sin ningún archivo, tabla ni ruta compartida. El propio código deja
constancia explícita de por qué, en `app/Database/migracion_contratos_servicios.sql:5-8`:

> Nota de nombres: el documento original proponía `servicios`/`tipo_servicios`, pero esos
> nombres ya existen en el sistema para el módulo de mantenimiento vehicular (cambio de
> aceite, cubiertas, etc., atado a equipos). Para no chocar, este módulo usa
> `ordenes_servicio` / `tipo_orden_servicio`.

| | **Servicios** (este documento) | Orden de Servicio — OS (Contratos) |
|---|---|---|
| Controller | `app/Controllers/Servicios.php` | `app/Controllers/OrdenesServicio.php` |
| Modelo / tabla | `ServicioModel` → `servicios` | `OrdenServicioModel` → `ordenes_servicio` |
| Catálogo auxiliar | `tipo_servicios` (`TipoServicios.php`) | `tipo_orden_servicio` (`TiposOrdenServicio.php`) |
| Prefijo de rutas | `servicios` | `ordenes-servicio` |
| Ámbito | Un vehículo/equipo individual | Un contrato de un cliente |

No hay solapamiento real en el código; el riesgo de confusión es solo de nombre al leer o
escribir sobre el tema.

---

## 1. Resumen funcional

**No existen "planes" ni "plantillas" de servicio reutilizables.** Cada fila de la tabla
`servicios` **es**, directamente, la regla de mantenimiento, ya atada a un equipo concreto
desde el alta — no hay una entidad intermedia "plan" que después se "asigne" a uno o varios
vehículos. Si dos vehículos necesitan el mismo tipo de cambio de aceite, son dos filas
independientes de `servicios`, cargadas una por una desde la ficha de cada equipo
(`Servicios::nuevo($id_equipo)`).

En un único alta (`app/Views/servicios/form.php`) se carga: vehículo, descripción libre,
tipo de control (`kilometros` / `horas` / `fecha`), lectura base, intervalo y proveedor
opcional. Existe un catálogo `tipo_servicios` (Cambio de aceite, Service general, Cambio de
cubiertas, Alineación y balanceo, Frenos, Suspensión, Otros) pensado para categorizar cada
servicio, pero **el formulario actual no lo expone** — ver gap en §10.

El sistema calcula automáticamente el estado de cada servicio (`vigente` / `alerta` /
`vencido`) según cuánto falta para la próxima lectura, y dispara un mail de alerta diario a
los administradores de la cuenta vía el mismo comando que usa Documentaciones/Certificados.

---

## 2. Carpetas del módulo

```
app/Controllers/Servicios.php         # CRUD + carga de lecturas
app/Controllers/TipoServicios.php     # catálogo tipo_servicios (CRUD simple, huérfano del sidebar)
app/Models/ServicioModel.php          # tabla servicios + cálculo de próximo/estado/restante
app/Models/TipoServicioModel.php      # tabla tipo_servicios
app/Views/servicios/
    index.php      # listado + modal "Cargar Lectura"
    form.php        # alta/edición
app/Views/tipo_servicios/index.php    # CRUD del catálogo (sin link en el sidebar)
app/Commands/EnviarAlertas.php        # digest diario por mail — Servicios es una de 5 categorías
```

No hay ningún Command ni cron propio de Servicios: la única integración con un proceso
periódico es a través de `EnviarAlertas.php` (ver §5).

**Rutas — `app/Config/Routes.php`:**
```
167: $routes->get('servicios',                        'Servicios::index');
168: $routes->get('servicios/nuevo',                  'Servicios::nuevo');
169: $routes->get('servicios/nuevo/(:num)',            'Servicios::nuevo/$1');
170: $routes->post('servicios/guardar',               'Servicios::guardar');
171: $routes->get('servicios/editar/(:num)',           'Servicios::editar/$1');
172: $routes->post('servicios/actualizar/(:num)',      'Servicios::actualizar/$1');
173: $routes->post('servicios/eliminar/(:num)',         'Servicios::eliminar/$1');
174: $routes->get('servicios/por-tipo',               'Servicios::porTipo');
175: $routes->post('servicios/guardar-lectura',        'Servicios::guardarLectura');
```
Catálogo auxiliar (sin entrada en el sidebar ni en `Config/Modulos.php`):
```
147: $routes->get('tipo-servicios',                         'TipoServicios::index');
148: $routes->post('tipo-servicios/guardar',                'TipoServicios::guardar');
149: $routes->post('tipo-servicios/actualizar/(:num)',       'TipoServicios::actualizar/$1');
150: $routes->post('tipo-servicios/eliminar/(:num)',          'TipoServicios::eliminar/$1');
```
Para contraste, las rutas de OS de Contratos están en otro bloque, con prefijo distinto y sin
superposición:
```
330-340: ordenes-servicio, ordenes-servicio/nuevo, .../guardar, .../editar, .../actualizar,
         .../cambiar-estado, .../subir-archivo, .../eliminar-archivo, .../ver-archivo,
         .../chequear-disponibilidad
```
Todo el bloque de Servicios cuelga del grupo autenticado estándar (filtros
`auth`+`conductor`+`modulo`+`nocache`+`csrf`), sin filtro propio adicional.

Entrada en `app/Config/Modulos.php`: clave **`servicios`**, grupo **"Vehículos"**,
`prefijos => ['servicios']` — controla visibilidad en el sidebar y el toggle por cuenta desde
Superadmin.

---

## 3. Modelo de datos

```
equipos (1) ──────< servicios (N) >────── (1) tipo_servicios
proveedores (1) ──< servicios (N)   [opcional]
cuentas (1) ──────< servicios (N)   [scoping multi-tenant]
```

No existen tablas separadas de "tareas/checklist del servicio", de "asignación
servicio↔equipo" (la asignación es la propia columna `id_equipo`, 1:1 por fila) ni de
"historial de servicios realizados". Tampoco hay una tabla de "lecturas de km/horas": el
valor vive como columna directamente en `servicios`, sin histórico (ver §4 y §5).

### `servicios`
Fuente: `app/Database/produccion_acces1.sql:326-354` (script de producción, nombrado igual
que la base viva `c2681105_acces1` del `.env`):
```sql
CREATE TABLE IF NOT EXISTS `servicios` (
    `id_servicio`           INT NOT NULL AUTO_INCREMENT,
    `id_equipo`             INT NOT NULL,
    `id_cuenta`             INT NULL,
    `id_proveedor`          INT NULL,
    `id_tipo_servicio`      INT NULL,
    `descripcion`           VARCHAR(255) NOT NULL,
    `tipo`                  ENUM('fecha','horas','kilometros') NOT NULL,
    `lectura_base_num`      DECIMAL(12,2) NULL,
    `lectura_base_fecha`    DATE NULL,
    `intervalo`             DECIMAL(10,2) NOT NULL,
    `lectura_actual_num`    DECIMAL(12,2) NULL,
    `lectura_actual_fecha`  DATE NULL,
    `estado`                ENUM('vigente','alerta','vencido') NOT NULL DEFAULT 'vigente',
    `email_vencido_enviado` TINYINT(1) NOT NULL DEFAULT 0,
    `email_alerta_enviado`  DATE NULL,
    `fecha_creacion`        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`            DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_servicio`),
    KEY `idx_srv_equipo`       (`id_equipo`),
    KEY `idx_srv_cuenta`       (`id_cuenta`),
    KEY `idx_srv_proveedor`    (`id_proveedor`),
    KEY `idx_srv_tiposervicio` (`id_tipo_servicio`),
    KEY `idx_srv_estado`       (`estado`),
    CONSTRAINT `fk_srv_equipo`       FOREIGN KEY (`id_equipo`)        REFERENCES `equipos`       (`id_equipo`)        ON DELETE CASCADE,
    CONSTRAINT `fk_srv_cuenta`       FOREIGN KEY (`id_cuenta`)        REFERENCES `cuentas`       (`id_cuenta`)        ON DELETE SET NULL,
    CONSTRAINT `fk_srv_proveedor`    FOREIGN KEY (`id_proveedor`)     REFERENCES `proveedores`   (`id_proveedor`)     ON DELETE SET NULL,
    CONSTRAINT `fk_srv_tiposervicio` FOREIGN KEY (`id_tipo_servicio`) REFERENCES `tipo_servicios` (`id_tipo_servicio`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

⚠️ **Inconsistencia real entre los dumps del repo** para `email_vencido_enviado` — el código
(`Servicios.php`, `ServicioModel::actualizarLecturaPorEquipo()`, `EnviarAlertas.php`) la trata
siempre como **fecha** (le asigna `null` para "resetear" y la compara con `$hoy`), lo cual
coincide con `instalacion_completa.sql:282/312/349` y `migracion_contratos_servicios.sql`
(`DATE NULL DEFAULT NULL`), pero **no** con `produccion_acces1.sql:340` ni
`schema_acces1.sql:313`, donde es `TINYINT(1) NOT NULL DEFAULT 0`. No se puede confirmar desde
el código solo cuál tipo tiene realmente la columna en la base viva — si fuera el `TINYINT`,
`$update['email_vencido_enviado'] = null` fallaría contra el `NOT NULL`. Conviene chequearlo
con un `SELECT` puntual (no `DESCRIBE`/`SHOW COLUMNS`, que crashea la instancia local) antes de
tocar este flujo.

### `tipo_servicios`
Fuente: `app/Database/produccion_acces1.sql:125-134`:
```sql
CREATE TABLE IF NOT EXISTS `tipo_servicios` (
    `id_tipo_servicio` INT(11) NOT NULL AUTO_INCREMENT,
    `nombre`           VARCHAR(100) NOT NULL,
    PRIMARY KEY (`id_tipo_servicio`),
    UNIQUE KEY `uq_tipo_servicio` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO `tipo_servicios` (`nombre`) VALUES
('Cambio de aceite'), ('Service general'), ('Cambio de cubiertas'),
('Alineación y balanceo'), ('Frenos'), ('Suspensión'), ('Otros');
```
Catálogo global (sin `id_cuenta`), compartido por todas las cuentas del sistema.

---

## 4. Cálculo de vencimiento y origen del km/horas actual

**No existe una regla compuesta "lo que ocurra primero".** Cada fila de `servicios` tiene
**un único** `tipo` (`fecha` | `horas` | `kilometros`). Para aproximar la regla real de
mantenimiento ("cada 10.000 km o cada 6 meses, lo que pase antes") hay que cargar **dos filas
manuales** sin ningún vínculo entre sí: si se resuelve una (se actualiza su lectura base), la
otra sigue su curso de forma totalmente independiente — nada evita terminar con un servicio
"vencido por km" mientras el equivalente "por fecha" del mismo mantenimiento real sigue
vigente.

Lógica completa, `app/Models/ServicioModel.php:193-236`:
```php
public function calcularProximo(array $s): string
{
    if ($s['tipo'] === 'fecha') {
        if (empty($s['lectura_base_fecha'])) return '—';
        $dt = new \DateTime($s['lectura_base_fecha']);
        $dt->modify('+' . (int)$s['intervalo'] . ' days');
        return $dt->format('Y-m-d');
    }
    if ($s['lectura_base_num'] === null || $s['lectura_base_num'] === '') return '—';
    return (string)round((float)$s['lectura_base_num'] + (float)$s['intervalo'], 2);
}

public function calcularEstado(array $s): string
{
    $proximo = $this->calcularProximo($s);
    if ($proximo === '—') return 'vigente';

    if ($s['tipo'] === 'fecha') {
        $referencia = !empty($s['lectura_actual_fecha'])
            ? new \DateTime($s['lectura_actual_fecha'])
            : new \DateTime('today');
        $proxDt = new \DateTime($proximo);
        if ($referencia >= $proxDt) return 'vencido';
        $diff = (int)$referencia->diff($proxDt)->days;
        return $diff <= self::UMBRAL_DIAS ? 'alerta' : 'vigente';   // UMBRAL_DIAS = 15
    }

    // km / hs
    $lectura = (float)($s['lectura_actual_num'] ?? 0);
    if ($lectura <= 0) return 'vigente';
    $proxNum  = (float)$proximo;
    $restante = $proxNum - $lectura;
    if ($restante <= 0) return 'vencido';
    $umbral = $s['tipo'] === 'kilometros' ? self::UMBRAL_KM : self::UMBRAL_HS;  // 300 / 300
    return $restante <= $umbral ? 'alerta' : 'vigente';
}
```
Umbrales de "alerta" (`ServicioModel.php:22-24`): **15 días**, **300 km**, **300 hs**.

**Origen del km/horas "actual":** no hay un campo único de odómetro en `equipos` — el dato
vive exclusivamente en `servicios.lectura_actual_num` / `lectura_actual_fecha`, **por fila de
servicio**, actualizado por dos vías:

1. **Carga manual por lote** — modal "Cargar Lectura" en `servicios/index.php`, resuelto por
   `Servicios::guardarLectura()`: el usuario tipea un valor y elige a qué servicios aplicarlo.
2. **Automática desde un checklist** — `app/Controllers/Checklists.php:311-314`:
   ```php
   // Kilometraje reportado: actualiza los servicios por km de este vehículo.
   if ($p['tipo'] === 'kilometraje' && is_numeric($valor) && (float)$valor > 0) {
       $actualizados = $this->servicioModel->actualizarLecturaPorEquipo($id_equipo, $id_cuenta, (float)$valor);
   }
   ```
   que llama a `ServicioModel::actualizarLecturaPorEquipo()` (líneas 160-185), la cual
   actualiza **todos** los servicios `tipo=kilometros` de ese equipo a la vez. Requiere que el
   checklist tenga configurado un parámetro de tipo `kilometraje`
   (combo "Kilometraje (actualiza servicios)" en `checklists/form.php`).

No hay integración de GPS ni telemetría: el km/horas siempre entra por carga humana (manual o
vía checklist), nunca por un dispositivo.

---

## 5. Qué pasa cuando un servicio vence o se "realiza"

**No existe una acción "marcar como realizado" ni tabla de historial de ejecuciones.** Lo
único editable es la propia fila de `servicios` (`Servicios::editar`/`actualizar`). La única
forma de "renovar" un servicio vencido es que el usuario empuje manualmente
`lectura_base_num`/`lectura_base_fecha` al editar — no se guarda fecha de ejecución, costo,
quién lo hizo, ni repuestos usados: esos campos/tablas no existen.

`guardarLectura()` y `actualizarLecturaPorEquipo()` resetean el flag de email cuando el
servicio deja de estar vencido:
```php
if ($s['estado'] === 'vencido' && $nuevoEstado !== 'vencido') {
    $update['email_vencido_enviado'] = null;
}
```

**Alertas por mail — `app/Commands/EnviarAlertas.php`** (`php spark alertas:vencimientos`),
el mismo comando que cubre Documentaciones/Certificados/Accesorios/Contratos — Servicios es
una categoría más del mismo digest diario, no un proceso propio:
```php
private function recolectarServicios($db, string $hoy, int $idCuenta): void
{
    $servicioModel = new ServicioModel();
    $servicios = $servicioModel->getServiciosParaAlertar($idCuenta);
    foreach ($servicios as $s) {
        $estado = $servicioModel->calcularEstado($s);
        if ($estado === 'vigente' || empty($s['email'])) continue;

        if ($estado === 'vencido') {
            $ultimoEnvio = $s['email_vencido_enviado'];
            if ($ultimoEnvio && $ultimoEnvio >= $hoy) continue;
            // agrega a 'servicios_vencidos', marca email_vencido_enviado = hoy
        } elseif ($estado === 'alerta') {
            $ultimoEnvio = $s['email_alerta_enviado'];
            if ($ultimoEnvio && $ultimoEnvio >= $hoy) continue;
            // agrega a 'servicios_alerta', marca email_alerta_enviado = hoy
        }
    }
}
```
Destinatarios: todos los **administradores** de la cuenta dueña del vehículo
(`ServicioModel::getServiciosParaAlertar()`, join con `cuenta_usuarios` filtrado a
`rol = 'administrador'`), nunca colaboradores ni conductores. Dedupe: como máximo **un mail
por día** por servicio en alerta/vencido. Corre por cron del hosting (no depende de que
alguien abra la app — importante en un hosting FTP-only sin SSH).

---

## 6. Tareas o checklist por servicio

**No existe.** Cada servicio es un único registro con una sola `descripcion` de texto libre
(ej. "Cambio de aceite"), sin lista de subtareas propia. El catálogo `tipo_servicios` (Cambio
de aceite, Service general, Cambio de cubiertas, Alineación y balanceo, Frenos, Suspensión,
Otros) existe en la base y la columna `id_tipo_servicio` está en `$allowedFields` del modelo,
pero:

- El formulario de alta/edición (`servicios/form.php`) **no tiene ningún campo** para
  seleccionar el tipo.
- `Servicios::guardar()`/`actualizar()` **nunca leen `id_tipo_servicio` del POST** — queda
  siempre `NULL` para cualquier servicio cargado desde la UI actual, aunque el modelo sí lo
  hace `JOIN` en las consultas de lectura (`getServiciosDeCuenta`, `getServiciosDeEquipo`,
  `getServiciosDeProveedor`).
- La pantalla `tipo-servicios` (CRUD completo y funcional) no tiene link en el sidebar ni
  clave en `Config/Modulos.php` — solo se llega tipeando la URL a mano.

En conclusión: el modelo de datos ya prevé categorizar/checklistear por tipo de servicio,
pero la UI vigente no lo usa — es trabajo de enganche, no de esquema (ver §10).

---

## 7. Permisos y roles

- Módulo togglable: `Config/Modulos.php` → clave **`servicios`**, grupo **Vehículos**,
  `prefijos => ['servicios']`. Si la cuenta lo tiene deshabilitado, `ModuloFilter` bloquea el
  acceso completo a cualquier ruta `servicios/*` y lo oculta del sidebar.
- **Conductor**: bloqueado por completo. `ConductorFilter` tiene una lista blanca de prefijos
  permitidos y `servicios` no está en ella → redirect a `/circuitos` con flash de error.
- Dentro de `Servicios.php` **no hay ningún chequeo adicional de rol** (a diferencia de Stock,
  que usa el filtro `soloadmin` para sus catálogos): cualquier usuario autenticado no-conductor
  de la cuenta puede crear, editar o borrar servicios de cualquier equipo de su cuenta —sin
  distinción entre administrador y colaborador.
- Nota indirecta: un conductor **sí** puede disparar la actualización de km de un servicio sin
  tener acceso a la pantalla de Servicios, simplemente completando un checklist con un
  parámetro de tipo "Kilometraje" (`checklists/responder` está permitido para conductor).

---

## 8. Relación con Stock

**No existe ningún vínculo hoy.** Búsquedas cruzadas en ambos sentidos, sin resultados:
- `Servicios.php` / `ServicioModel.php` / vistas de `servicios/`: sin ninguna mención a
  `producto` o `stock`.
- Controllers y modelos de `app/Controllers/Stock/`: sin ninguna mención a `servicio`.

No hay columna cruzada (`id_producto` en `servicios`, ni `id_servicio` en ninguna tabla de
Stock), ni FK entre `servicios` y `stock_movimientos`/`stock_movimiento_detalles`. Si hoy se
cargan repuestos para un service, es por fuera del sistema — no queda registro.

---

## 9. Qué está acoplado y qué falta para una Orden de Trabajo

Lo que **ya existe** y sería reutilizable:

- `app/Controllers/Stock/Salidas.php::guardar()` ya soporta que una Salida tenga como
  **destinatario** uno de tres tipos excluyentes (validado en código, no con un `CHECK` de
  base): persona (`id_personal`), **vehículo/equipo** (`id_equipo`) o centro de costo
  (`id_centro_costo`). Columnas agregadas en `migracion_compras_fase4.sql:17-23`:
  ```sql
  ADD COLUMN `id_personal`     INT(11) NULL DEFAULT NULL,
  ADD COLUMN `id_equipo`       INT(11) NULL DEFAULT NULL,
  ADD COLUMN `id_centro_costo` INT(11) NULL DEFAULT NULL,
  ADD CONSTRAINT `fk_mov_personal` FOREIGN KEY (`id_personal`)     REFERENCES `personal`     (`id_personal`)    ON DELETE RESTRICT,
  ADD CONSTRAINT `fk_mov_equipo`   FOREIGN KEY (`id_equipo`)       REFERENCES `equipos`      (`id_equipo`)      ON DELETE RESTRICT,
  ADD CONSTRAINT `fk_mov_cc`       FOREIGN KEY (`id_centro_costo`) REFERENCES `centros_costo`(`id_centro_costo`) ON DELETE RESTRICT;
  ```
  "Destinatario = equipo" ya cubre la asociación de la Salida al vehículo.
- `stock_movimientos` también tiene dos campos de texto libre, **sin significado de negocio
  asignado hoy**: `cliente_referencia` (VARCHAR 150) y `referencia_externa` (VARCHAR 100).
- El flujo de Salidas ya está resuelto de punta a punta (borrador → confirmado, chequeo de
  stock disponible y descuento transaccional vía `InventarioModel::restar()`) — es reusable
  tal cual como "acción final" de una futura Orden de Trabajo.

Lo que **no existe en absoluto** (hechos del código, no una propuesta de diseño):

- Ninguna tabla `ordenes_trabajo` ni equivalente en ningún `.sql` del proyecto.
- Ninguna columna/FK que relacione `servicios` con `stock_movimientos` — no hay forma hoy de,
  partiendo de una Salida, saber qué servicio (o qué correctivo) la originó.
- Ningún estado "preventivo" vs. "correctivo": el enum de `servicios.estado` es fijo
  (`vigente`/`alerta`/`vencido`), no contempla nada por fuera del ciclo de mantenimiento
  programado — un correctivo sin servicio asociado no tiene dónde colgarse hoy.

---

## 10. Gaps / deuda técnica encontrados

Hechos verificados en el código, no opiniones:

1. **Inconsistencia de tipo de columna para `email_vencido_enviado`** entre los dumps del
   repo (`DATE` en `instalacion_completa.sql`/`migracion_contratos_servicios.sql` vs.
   `TINYINT(1) NOT NULL DEFAULT 0` en `produccion_acces1.sql`/`schema_acces1.sql`), mientras
   todo el código la trata como fecha. Ver detalle en §3 — confirmar contra la base viva antes
   de tocar este flujo.
2. **`id_tipo_servicio` es una FK muerta desde la UI** (§6): existe en la tabla y se usa en
   los `JOIN` de lectura, pero el form de alta/edición no la expone y el controller nunca la
   setea — siempre queda `NULL`.
3. **Pantalla `tipo-servicios` huérfana** (§2/§6): CRUD completo y funcional, pero inalcanzable
   salvo tipeando la URL a mano (sin link en sidebar, sin clave en `Config/Modulos.php`).
4. **Sin historial de ejecuciones** (§5): no hay auditoría de cuándo se hizo un service, con
   qué km, quién lo hizo o cuánto costó. La única "memoria" es la lectura actual, que se
   sobreescribe.
5. **"Lo que ocurra primero" no existe como regla compuesta** (§4): un servicio = un único
   `tipo`; aproximarlo requiere dos filas manuales sin vínculo entre sí.
6. **Lectura actual no es atómica a nivel equipo** (§4): `actualizarLecturaPorEquipo()`
   sincroniza todos los servicios `tipo=kilometros` de un equipo al mismo valor, sin que exista
   un concepto de odómetro único validado en `equipos` que sirva de referencia.
7. **Sin protección de concurrencia**: `guardarLectura()` y `actualizarLecturaPorEquipo()` no
   usan transacción ni lock — dos actualizaciones casi simultáneas (ej. un checklist y una
   carga manual al mismo tiempo) podrían pisarse sin error visible. No es un bug reportado,
   es ausencia de protección.
8. **Código defensivo por alias legado `'km'`/`'hs'`** en `getServiciosPorTipo()` y
   `actualizarLecturaPorEquipo()` (`ServicioModel.php`), pese a que el `ENUM` actual de
   `tipo` solo permite `'fecha'|'horas'|'kilometros'` en los tres dumps relevados — no se
   encontró ninguna migración en el repo que haya renombrado esos valores cortos. Es
   inofensivo (nunca debería activarse con el esquema actual), pero no se pudo confirmar su
   origen ni si hay filas antiguas en alguna instancia que aún usen los valores cortos.
9. **Sin vínculo con Stock** (§8) y **sin ninguna pieza de Orden de Trabajo** (§9): cualquier
   integración futura entre Servicios, un correctivo y el consumo de repuestos es
   funcionalidad nueva de punta a punta — no hay nada parcialmente construido para retomar
   más allá del flujo de Salidas en sí.
