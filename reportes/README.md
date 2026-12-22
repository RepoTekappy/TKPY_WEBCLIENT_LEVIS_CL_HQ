# Reportes (reemplazo de Reportes VyV)

Opción de menú **Reportes** del webclient de Prism Levi's Chile. Reemplaza al sistema *Reportes VyV*
(front + REPORTESAPI + VyVCrystalReportEngine + package `VYV_REPORT_GENERIC`).

- Todo vive en esta carpeta: front, API PHP, consultas SQL y configuración.
- Las consultas corren en la **BBDD Oracle local de la tienda** y son **de solo lectura**.
  No se crean ni modifican paquetes, tablas, vistas ni datos: **no hay scripts de BBDD que ejecutar**.
- Salida: en pantalla, **PDF** o **Excel (.xlsx)**, generados por PHP sin librerías externas
  (reemplazan a Crystal Reports).

## Instalación de TIENDA o de HQ

El código es el mismo en ambos casos. Solo cambia `instalacion` en `config/config.php`:

| `instalacion` | Reportes visibles | Subsidiaria / Tiendas |
|---|---|---|
| `'TIENDA'` (por defecto) | Solo los marcados `'tienda' => true` en `config/reportes.php` | Fijas en la tienda de la sesión de Prism; no se pueden cambiar |
| `'HQ'` | Todos | Se eligen varias tiendas; ninguna viene marcada. **Sin elegir ninguna = todas las tiendas activas** |

**Solo tiendas activas (`RPS.STORE.ACTIVE = 1`).** La lista de tiendas muestra solo las activas, y antes de ejecutar
el servidor deja en `:TIENDAS` únicamente tiendas activas de la subsidiaria (si no se eligió ninguna, todas las activas;
si se eligieron, las inactivas se descartan). Por eso las consultas `.sql` no necesitan repetir la condición.
Excepción: `TIENDAS_CC` (tiendas que emiten Click & Collect, constante en `config.php`) no se filtra por activa.

- En TIENDA la tienda la fija el **servidor** a partir de la sesión de Prism (`storesid`), no el navegador: aunque
  alguien mande otra tienda en la petición, se ignora. Un reporte que no es de tienda responde "Reporte no válido".
- Si en alguna tienda no se pudiera leer la tienda de la sesión, se puede fijar con `'tienda_no' => 86` (por ejemplo).
- Cualquier valor distinto de `'HQ'` se trata como TIENDA (la opción más restrictiva).

Reportes de tienda: Cierre Caja, Libro Ventas, Ventas X Producto, Ventas X Medio De Pago, Ventas Vendedor X Dia,
Ventas X Vendedor, Arqueo Caja, Ventas Vendedor X Dia Acumulado Resumen, Notas De Crédito, Clientes E-Receipt y
Self Checkout. Solo HQ: Cierre Contabilidad, Cierre Contabilidad Con Tipo Doc., Ventas Vendedor X Dia Acumulado,
Click & Collect, Sabana, Ventas Giftcard y Descuento Funcionario.

## Estructura

| Carpeta / archivo | Contenido |
|---|---|
| `front/ReportesCtrl.js` | Módulos Angular: ruta `/reportes`, pantalla y botón del menú lateral |
| `front/reportes.htm`, `front/reportes.css` | Vista y estilos (acotados a `.tkr`) |
| `api/reportes.php` | API: `catalogo`, `opciones` (combos) y `ejecutar` |
| `config/config.php` | Conexión, límites, tablas opcionales, constantes |
| `config/filtros.php` | Filtros (equivale a `REP_FILTRO` / `REP_TIPO_FILTRO`) |
| `config/reportes.php` | Catálogo de reportes, columnas, quiebres y totales (equivale a `REP_REPORTE` + el diseño del .rpt) |
| `sql/*.sql` | Una consulta por reporte (reemplaza a los procedimientos del package) |
| `lib/` | Conexión, plantillas SQL, validación de filtros, sesión, PDF, Excel y log |
| `logs/` | Log diario `reportes_YYYYMMDD.log` (reemplaza a `RP_LOG_REPORTES`), se borra a los 30 días |

`lib/`, `config/`, `sql/` y `logs/` tienen `.htaccess` que niega el acceso por web. Solo se publican `api/` y `front/`.

## Archivos del webclient fuera de esta carpeta (versión 1.1)

- `customizations.html`: `<link>` a `reportes.css` y `<script>` de `ReportesCtrl.js`.
- `customizations.js`: `tekappyReportes.module.route` y `tekappyReportes.controller`.
- `customizations/views/default/side-buttons-partial.htm`: botón **Reportes** (visible con `displayOpsButton` o `displayACButton`).
  Si hay una venta con pagos en curso, avisa y no sale de la pantalla de venta (mismo control que Configuraciones VyV).
- `ReleaseNote.txt`: Version 1.1.

## Requisitos en la tienda

- PHP con extensiones **oci8**, **curl**, **zlib** y **mbstring** (las mismas que ya usa `/api-tekappy`).
- Apache con `AllowOverride` que permita los `.htaccess` (si no, bloquear `lib`, `config`, `sql` y `logs` en la configuración del sitio).
- Usuario de BBDD con permiso de **lectura** sobre `RPS.DOCUMENT`, `RPS.DOCUMENT_ITEM`, `RPS.TENDER`,
  `RPS.TENDER_CREDIT_CARD`, `RPS.TENDER_DEBIT_CARD`, `RPS.STORE`, `RPS.SUBSIDIARY`, `RPS.EMPLOYEE`, `RPS.CUSTOMER`
  e `RPS.INVN_SBS_ITEM` (y, si existen, las tablas opcionales de `REPORTUSER` indicadas en `config.php`). Por defecto se usa el mismo de VyV
  (`reportuser` @ `localhost/rproods`), configurable en `config/config.php`. Se recomienda un usuario sin permisos de escritura.
- La carpeta `logs/` debe tener permiso de escritura para el usuario de Apache (si no, simplemente no se registra el log).

## Instalación

1. Copiar la carpeta `reportes/` a la raíz del webclient (junto a `customizations/`).
2. Copiar los 4 archivos modificados indicados arriba.
3. Revisar `config/config.php` (usuario/clave de BBDD de la tienda).
4. Limpiar caché del navegador o recargar Prism (los archivos llevan `?version=1.1`).
5. Probar: menú lateral → **Reportes** → *Cierre Caja* → fecha de hoy → *Ver en pantalla*.

**Vuelta atrás:** restaurar los 4 archivos de la versión 2.3. La carpeta `reportes/` puede quedar, no se usa si no está el botón.

## Formato de fecha

`'formato_fecha'` en `config/config.php` (por defecto `'dd/mm/yyyy'`) se usa en los filtros (calendario), en
pantalla, en el PDF y en el Excel. Admite `dd`, `mm`, `yyyy` o `yy` con separadores `/ - .`, por ejemplo
`'yyyy-mm-dd'`. Un valor no válido usa `dd/mm/yyyy`.

## Log y errores

`logs/reportes_YYYYMMDD.log` registra cada ejecución (reporte, formato, filas, segundos, usuario y filtros).
Si Oracle da un error se registra además el archivo `.sql`, la posición y línea donde falló, el fragmento del SQL
marcado con `<<AQUI>>` y los valores de los binds. Al usuario solo se le muestra el mensaje corto.

## Seguridad

- Cada llamada exige la cabecera `Auth-Session` y se valida contra `GET /v1/rest/session` del propio Prism.
- Los valores de filtros siempre van como **bind variables**; nunca se concatenan al SQL. Los combos se validan
  (numéricos, listas fijas, fechas `YYYY-MM-DD`, máximo de días por rango).
- La conexión abre `SET TRANSACTION READ ONLY`, solo se aceptan sentencias `SELECT`/`WITH` y se hace rollback al cerrar.
- Límites: `max_dias_rango` (366), `max_filas` (200.000), `max_filas_pantalla` (1.000), timeout de consulta.

## Reportes migrados

| Reporte | Origen VyV | Notas |
|---|---|---|
| Cierre Contabilidad | `SP_GENERAL_CIERRE_CAJA` | |
| Cierre Contabilidad con Tipo Doc. | `SP_GENERAL_CIERRE_CAJA` | |
| Cierre Caja | `SP_GENERAL_CIERRE_CAJA` | |
| Libro Ventas | `SP_VENTAS_RPRO9_GENERIC_REPORT` | |
| Ventas x Producto | `SP_VENTAS_PRODUCTO` | Reescrito sobre tablas RPS (usaba tablas CMS de RPro9) |
| Ventas x Medio de Pago | `SP_VENTAS_PAGOS_DOS_PERIODOS` | Reescrito: el original creaba vistas (`V_NRO_DIA_P1/P2`) y usaba CMS |
| Ventas Vendedor x Día | `SP_VENTAS_VENDEDOR_DIA` | NETO = total − IVA (el original repetía el total) |
| Ventas x Vendedor | `SP_SALES_GENERIC_REPORT` | Reescrito sobre tablas RPS |
| Arqueo Caja | `SP_VENTAS_PAGOS` | |
| Ventas Vendedor x Día Acumulado | `SP_VENTAS_VENDEDOR_DIA` | |
| Ventas Vendedor x Día Acumulado Resumen | `SP_VENTAS_VENDEDOR_DIA` | |
| Notas de Crédito | `SP_REPORTE_NOTA_CREDITO` | |
| Click & Collect | `SP_REPORTE_CC` | Tiendas C&C en `constantes.TIENDAS_CC` |
| Sábana | `SP_REPORTE_SABANA` | Solo Excel (tabla plana). Usa `REPORTUSER.EMPLOYEE_SABANA` si existe. No incluye `00 GIFTCARD` ni `01 GIFTCARD RETRACTO` (van en Ventas Giftcard) |
| Ventas Giftcard | (nuevo) | Como la Sábana, solo documentos `00 GIFTCARD` y `01 GIFTCARD RETRACTO` (estos en negativo), sin Folio, Unidades, IVA ni NETO. Excel (tabla plana) |
| Clientes E-Receipt | `SP_REPORTE_CLI_ERECEIPT` | Excel (tabla plana) |
| Self Checkout | `SP_REPORTE_SELFCHECKOUT` | Solo Excel (tabla plana) |
| Descuento Funcionario | `SP_REPORTE_DESCUENTO_FUNC` | Solo aparece si existe `REPORTUSER.TKPY_DCTO_FUNCIONARIO` |

Diferencias con VyV:
- La lista de tiendas sale de `RPS.STORE` (por defecto la tienda de la sesión) en vez de `FUNC_REP_STORE_BY_USER`
  (permisos por usuario del OMS).
- Productos excluidos (`FUNC_REP_PROD_EXCLUIDOS`: bolsas): la tabla `REPORTUSER.TKPY_RP_PROD_EXCLUSION` solo existe
  en HQ, así que la lista de ALU está en `config/config.php` → `constantes` → `PRODUCTOS_EXCLUIDOS`. No cuentan como
  unidades ni en las unidades por ticket (UPT) de los reportes de vendedores. Para cambiarla basta editar la lista.
- Los diseños de PDF son nuevos (cabecera con empresa, título, filtros y usuario; quiebres con subtotales, total
  general y cuadros resumen), pero los datos siguen las fórmulas de los .rpt de VyV (versión 1.1):
  - Medio de pago (`@Nombre Pago`): tipo 0 Efectivo, 2 Tarjeta de Crédito (Arqueo: "Tarjeta Crédito"), 11 Tarjeta de
    Débito, 15 GiftCard, 17 Central Credit; en Cierre Contabilidad los pagos CSHOP, RAPPY, CANJE, DCOEMP, TRANSF, JSCO
    y PYAON con su nombre (CornerShop, Rappi, ...). El resto con el nombre del pago en Prism.
  - Cierre Caja: una línea por documento y medio de pago, Neto/IVA = monto / (1 + % impuesto), cantidad de documentos.
  - Arqueo Caja: detalle "Tarjeta Visa Nro: 1234" / "Tarjeta de Débito Nro: 1234" y cuadros Documentos y Pagos.
  - Libro Ventas: IVA = ROUND(total / 1,19 × 0,19), Neto = total − IVA, cliente "apellido nombre", tienda "código-nombre"
    (ej. J009-LEVIS PLAZA OESTE) ordenada por código como en VyV (igual en Ventas x Vendedor), orden por folio,
    sin tipos que empiezan con "0" y cuadro resumen con folio desde / hasta.
  - Tienda: Cierres (nombre de RPS.STORE, como el SP), Ventas x Producto y los reportes de Vendedor x Día muestran solo el nombre (@Tienda =
    STORE_NAME); Arqueo y Medio de Pago, número y nombre.
  - Ventas x Producto: descripción desde `DESCRIPTION2` (en Levi's `DESCRIPTION1` repite el código), color y talla, y al final los 20 productos más vendidos.
  - Ventas x Medio de Pago: una línea por tienda (Nro, Tienda) con Total, Efectivo, Crédito, Débito y Giftcard por periodo, % de participación y comparación
    `(% P2 / % P1 × 100) − 100`.
  - Acumulado Resumen: una línea por colaborador con lo acumulado del rango.
  - En notas de crédito los pagos siempre restan.
  - Columnas con los mismos títulos y en el mismo orden que cada .rpt (revisado contra los 17 .rpt):
    - Cierre Contabilidad (y con Tipo Doc.): una línea por documento y medio de pago con Fecha, (Tpo), N° Boleta,
      Cliente, M. Pago, Monto Pagado, Tienda, Monto Neto, IVA, Bruto y N° Pedido. Ambos usan
      `sql/cierre_contabilidad.sql`.
    - Ventas Vendedor x Día y x Día Acumulado: Colaborador, Factura, Boleta, Notas Cred., Ticket promedio (monto y
      unidad), Unidades, Neto, Iva, Total. El Acumulado es el detalle diario agrupado por colaborador.
    - Notas de Crédito: quiebre por tienda y tienda origen; Tipo Documento, Folio, Fecha, Tipo Doc. Ori., Folio Ori.,
      Id. Ecomm., RUT, Nombre o Razón Social, Neto, IVA, Total y cantidad de documentos.
    - Click & Collect: Fecha, Folio, Nombre Cliente, RUT Cliente, Pedido, Neto, IVA, Total y cantidad de pedidos.
    - Sábana y Self Checkout: Num. Tienda, Nombre Tienda, Tipo Documento, Folio, Fecha, RUT Cliente, Nombre Cliente,
      Apellido Cliente, UserName, Empleado, RUT Empleado, Unidades, IVA, NETO, TOTAL.
    - Clientes E-Receipt: TIENDA, NOMBRE TIENDA, FECHA, RUT, CLIENTE, EMAIL, FEC. NACIMIENTO.
    - Descuento Funcionario: RUT, EMPLEADO, CUPO_TOTAL, CUPO_UTILIZADO, CUPO_DISPONIBLE.
  - Excel "plano" (`excel_plano` en `config/reportes.php`): Sábana, Self Checkout, Clientes E-Receipt y Descuento
    Funcionario se descargan como el Excel de VyV, solo la tabla con el encabezado en la fila 1 (sin título,
    totales ni hoja resumen), para usarlos directo con BUSCARV.
  - Folios y números de documento van al Excel como texto en todos los reportes, igual que en los Excel de VyV:
    las planillas de los usuarios cruzan con BUSCARV contra folios en texto, y Excel no encuentra un número buscando
    un texto (ni al revés).
  - Ventas x Producto: el .rpt tiene además Marca, Línea y Segmento, que venían de campos de RPro9 (CMS) y salían
    vacíos en VyV; no se incluyen.
- Ventas x Vendedor: VyV usaba vistas de RPro9 y dejaba todo en el vendedor `SYSADMIN`; aquí se usa el vendedor del
  documento de Prism.
- Cuadros resumen (`resumen` en `config/reportes.php`): uno o varios; columnas con `calculo` suma (por defecto),
  `contar` (valores distintos, ej. documentos), `min` o `max` (ej. folio desde / hasta).

## Agregar o modificar un reporte

1. Crear `sql/mi_reporte.sql` (ver `sql/_LEEME.txt`). Sintaxis disponible:
   - `:SBS`, `:TIENDAS` (lista), `:FECHA_DESDE` / `:FECHA_HASTA` (texto `YYYY-MM-DD`), constantes de `config.php`.
   - `{{WKS: AND d.workstation_no IN (:WKS)}}` → solo se incluye si el filtro tiene valor; `{{!WKS: ...}}` si no lo tiene.
   - `#TABLA_EXCLUSION#` → nombre de una tabla opcional (usar dentro de `{{TABLA_EXCLUSION: ...}}`).
2. Agregarlo en `config/reportes.php` con sus `filtros`, `columnas` (`tipo`: texto, entero, moneda, decimal,
   porcentaje, fecha, fechahora, hora; `total` => true para sumar), `agrupar` (quiebres) y `resumen` opcional.
3. Si necesita un filtro nuevo, definirlo en `config/filtros.php`.

No hace falta tocar el front ni la BBDD.
