# Changelog

Cambios de `acuarelceca`, de la versión más nueva a la más antigua. Los números con # son tareas de `TODO/pendientes.md`.

## 2.5.0 (2026-12-30)

### Cambios
- El pedido se crea cuando CECA confirma el pago. Al cancelar no se crea ninguno y el cliente conserva su carrito (#15, #19).
- Los identificadores y las claves se validan al guardar, y solo es obligatoria la clave del modo activo (#9).
- El modo se elige entre «Real» y «Pruebas», en lugar de Sí o No (#14).
- El módulo solo se ofrece en euros (#7).
- El carrito y el stock se comprueban antes de ir a CECA (#5).

### Seguridad
- La página de resultado ya no entrega la clave del pedido de otro cliente (#1).
- Se rechazan los avisos de CECA si no hay clave configurada (#2).

### Correcciones
- El pedido se registra con el importe cobrado. Si no coincide con el carrito, queda en «Error en el pago» (#3).
- Se avisa en los registros de un segundo cobro del mismo carrito (#4) y de los cobros sin stock suficiente.
- La referencia de CECA se guarda como identificador de la transacción.
- Imagen rota en la plantilla de pago correcto (#10).
- Ruta de navegación repetida en las páginas de resultado (#17).

### Eliminado
- Funciones y plantilla sin uso (#11), y la carpeta `docs/`.

### Al actualizar
- Desde la 2.0.3: borrar del servidor `views/templates/front/resultRedirect.tpl` y `docs/`.
- Desde la 2.1.0 a la 2.4.0: además, borrar `cron.php` y `upgrade/upgrade-2.1.0.php`, `upgrade-2.2.0.php` y `upgrade-2.3.0.php`, quitar la tarea programada y anular a mano los pedidos en «Pendiente de pago CECA».

## 2.1.0 a 2.4.0 (2026-12-29 y 2026-12-30)

Versiones de prueba. Creaban el pedido antes de enviar al cliente a CECA, con un estado propio, anulación a los 15 minutos y reintento del pago. Se descartó porque vaciaba el carrito al cancelar.

## 2.0.0 a 2.0.3 (2026-08-27)

- Tarjeta, Bizum y Google Pay como métodos independientes, que se activan por separado.
- El método de pago aparece en el pedido.
- Aviso en el backoffice si no hay ningún método activo.
- Traducciones en español y gallego.

## 1.7.0 (2026-08-27)

- Firma HMAC para las claves actuales de CECA, compatible con las antiguas SHA2.
- Importe calculado en céntimos, para evitar errores de firma por redondeo.
- Bloqueo por carrito en los avisos de CECA, en lugar de bloquear tablas.
- Los registros pasan a los de PrestaShop y se elimina el modo iframe.

## Anteriores

- **1.6.1 (2021-11-29):** bloqueo de tablas en `ipn.php`.
- **1.6.0 (2021-11-29):** estado del pedido tras el pago configurable.
- **1.5 (2019-08-30):** cambio de las direcciones de CECA.
- **1.3 (2019-03-07):** cambios menores.
- **1.2 (2019-01-28):** registros en una carpeta propia.
- **1.1 (2017-06-13):** primera versión en git.
