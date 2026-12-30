# Mejoras — acuarelceca

Ideas por definir o por decidir. Cuando una se concreta, pasa al final de [pendientes.md](pendientes.md) con el siguiente número y aquí queda la nota «→ pasó a #N».

Origen: revisión del código de la v2.0.3 (2026-12-29).

## Cobros y pedidos

- **M1: Qué hacer si se agota el stock durante el pago** → pasó a #6 (2026-12-29)
  - Se probó a crear el pedido antes de ir a CECA y se descartó (#19, 2026-12-30): vaciaba el carrito al cancelar.

- [ ] **M2: Enviar los datos de 3DS2 y `fechaTope`**
  - El plan los da por hechos, pero el formulario no los envía. Queda `getFirmaAcs20()` sin uso.
  - **Por decidir:** recuperarlos o descartarlos y borrar esa función. Conviene averiguar por qué se quitaron y si CECA los exige.
  - **Cobros tardíos:** desde la #19 el stock no se reserva mientras el cliente paga; cuanto más tarde, más fácil es que se haya vendido. Confirmar en el manual de CECA si `fechaTope` permite poner una hora límite al pago.

- **M3: Dónde guardar el método de pago elegido** → pasó a #6 (2026-12-29)
  - Se guarda en el propio pedido, que ya existe antes de pagar.

- [ ] **M4: Quitar la opción de repetir pedidos**
  - `REPEAT_ORDERS_ALLOWED` decide si el número de operación lleva 6 caracteres extra. Si se cambia con pagos en curso, la IPN puede interpretar mal el número de carrito (`ipn.php:57`).
  - **Propuesta:** añadir siempre el sufijo y quitar la opción.

- [ ] **M5: Devoluciones desde el pedido**
  - Hoy se hacen en la consola de CECA. Habría que ver qué servicio ofrece CECA y si compensa.

## Seguridad y configuración

- [ ] **M6: Aceptar en la IPN solo el cifrado configurado**
  - `checkFirmaIPN()` prueba HMAC y dos variantes de SHA-256, con varias combinaciones de importe e identificadores. Con una clave HMAC no debería aceptarse SHA-256 simple.
  - **Antes hay que ver** en los logs de cobros reales (#13) qué variante usa CECA, para no rechazar pagos válidos.

- [ ] **M7: Proteger el modo de pruebas**
  - En pruebas, el método lo ven todos los clientes, y un pago simulado crea un pedido pagado como cualquier otro.
  - **Opciones:** mostrarlo solo a ciertas IP, o usar un estado de pedido propio para las pruebas.

- [ ] **M15: Correo de invitados expuesto por PrestaShop (ajeno al módulo)**
  - Con el número de carrito de un invitado, `OrderConfirmationController.php:59` redirige a una dirección con su correo y la referencia del pedido. Visto en el código, sin probar.
  - **Por decidir:** corregirlo con un override de la tienda, fuera de este módulo.

- **M8: Pedir solo la clave del entorno activo** → pasó a #9 (2026-12-29)
  - Ahora son obligatorias las dos, aunque solo haya terminal de producción. Obliga a inventarse una.

- [ ] **M9: Revisar el registro en el log**
  - El modo desarrollo viene activado al instalar. Podría venir apagado.
  - Cada IPN con firma incorrecta es un error de severidad 3. Si la tienda envía por correo los avisos de ese nivel, cualquiera podría provocar muchos correos.

## Experiencia de compra

- [ ] **M10: Botón manual para ir al TPV**
  - `redirect.tpl` depende de jQuery para enviar el formulario. Si falla, el cliente se queda en «Conectando…». Bastaría un botón «Continuar al pago».

- [ ] **M11: Actualizar sola la página de pago pendiente**
  - Si el cliente vuelve antes de que llegue la IPN, se le pide que contacte con la tienda. Podría volver a comprobarlo unos segundos antes de mostrar ese mensaje. Hacer después de #1 y #6.

- [ ] **M12: Apple Pay**
  - Aplazado en `PLAN-metodos-independientes-ps16.md` hasta que tarjeta, Bizum y Google Pay sean estables. Campo previsto: `inicioApple=1`.

## Limpieza

- [ ] **M13: Unificar imágenes**
  - `img/` y `views/img/` repiten varios ficheros, incluidos los `.psd` originales. Habría que dejar una sola carpeta y sacar los `.psd` del módulo.

- [ ] **M14: Completar los `index.php` de protección**
  - Faltan en `classes/`, `translations/`, `docs/`, `views/js/` y `views/css/`. Solo evitan listar carpetas si el servidor lo permite.
