# Pendientes — acuarelceca

Tareas concretas y listas para hacerse, ordenadas por prioridad. Lo que aún hay que decidir está en [mejoras.md](mejoras.md).

Origen: revisión del código de la v2.0.3 (2026-12-29). Los fallos se han encontrado leyendo el código; no se han reproducido en una tienda. Los números de línea son los de esa versión.

Estados: `[ ]` pendiente · `[~]` parcial o sin probar · `[x]` hecho (con fecha y commit).

## Seguridad y cobros (antes de usarlo en producción)

- [x] **#1: La página de resultado entrega la clave de otros clientes** — Crítica. Hecho, revisado y commiteado (2026-12-29, 17ccf57); prueba correcta en incógnito (2026-12-30)
  - **Dónde:** `controllers/front/result.php:38-54`.
  - **Problema:** con `result=0` y cualquier `cartId`, redirige a la confirmación del pedido con el `secure_key` del cliente en la URL, sin comprobar de quién es el carrito. Los `cartId` son consecutivos. Con esa clave y el `id_order`, que va en la misma URL, `PdfInvoiceController` permite descargar la factura sin iniciar sesión (nombre, dirección y compra).
  - **Solución:** redirigir solo si el pedido es del cliente de la sesión (`$order->id_customer == $this->context->customer->id`). Si no, mostrar `resultPending.tpl` sin datos del pedido.
  - **Probar** (no hace falta pagar nada; vale cualquier pedido que ya exista):
    1. Copiar el nuevo `controllers/front/result.php` a la tienda donde se prueba, con el módulo instalado y activo.
    2. En el backoffice, en Clientes → Carritos de compra, buscar un carrito que ya tenga pedido y apuntar su ID.
    3. [ ] En una ventana de incógnito, sin iniciar sesión, abrir `https://TIENDA/modules/acuarelceca/resultRedirect.php?result=0&cartId=ID`. **Bien:** sale la página «Resultado del pago», que dice que el pedido aún no está registrado, y la dirección no contiene `key=`. **Mal:** la dirección contiene `key=`, o se acaba en la página de iniciar sesión.
    4. [ ] Iniciar sesión como el cliente de ese pedido y abrir la misma dirección. **Bien:** sale la confirmación del pedido, o el historial de pedidos si se pagó con otro método.

- [x] **#2: La IPN acepta firmas sin clave configurada** — Crítica (2026-12-29, c64edea)
  - **Dónde:** `acuarelceca.php:1021` (`checkFirmaIPN`).
  - **Problema:** si la clave del entorno activo está vacía, se compara con un SHA-256 calculado sin secreto, que cualquiera puede generar. Afecta al módulo instalado y activo pero sin configurar: permitiría crear pedidos pagados falsos.
  - **Solución:** devolver `false` al principio si `getCryptKey()` está vacía, y registrarlo en el log.
  - **Probar:** con la clave vacía, una IPN firmada con SHA-256 sin clave devuelve KO y no crea pedido.

- [x] **#3: La IPN no compara lo cobrado con el pedido** — Crítica. Arreglado y commiteado (2026-12-29, 2407b06) y adaptado en #6; cobro real correcto (2026-12-30)
  - **Dónde:** `ipn.php:155-165`.
  - **Problema:** no se compara el importe cobrado con el del pedido, ni se comprueba la moneda. Un pedido puede quedar pagado por un importe que no se ha cobrado.
  - **Solución ahora:** pasar a `validateOrder()` el importe cobrado por CECA. Si no coincide con el total, PrestaShop deja el pedido en «Error en el pago» (`classes/PaymentModule.php:352`). Registrar los dos importes en el log y rechazar otra moneda o exponente.
  - **Adaptación en #6:** con el pedido ya creado, comparar el importe de CECA con el total del pedido. Si no coincide, no se marca como pagado: pasa a «Error en el pago» y se registra un error (severidad 3) con los dos importes. Rechazar la IPN si la moneda o el exponente no son los enviados (978 y 2).
  - **Probar:** un pago normal queda aceptado, también con descuentos, portes e impuestos. Una IPN con otro importe no marca el pedido como pagado.

- [~] **#4: Un segundo cobro del mismo pedido pasa desapercibido** — Alta. Hecho y revisado (2026-12-29, 12dfd25); falta probar en la tienda.
  - **Dónde:** `ipn.php:110-115`.
  - **Problema:** si el cliente paga dos veces, el segundo cobro solo deja un mensaje informativo, y ni eso con el modo desarrollo apagado.
  - **Solución:** guardar la referencia de CECA en el pago del pedido (`transaction_id`). Si llega una IPN de un pedido ya pagado:
    - con la misma referencia, es una notificación repetida: responder `OKY` y nada más;
    - con otra referencia, es un segundo cobro: responder `OKY` y registrar un error (severidad 3) con las dos, para devolverlo.
  - **Probar:** repetir la misma IPN no genera aviso; una con otra referencia sí. La referencia se ve en los pagos del pedido.

- [~] **#5: Se puede ir al TPV con un carrito no válido** — Alta. Hecho, revisado y commiteado (2026-12-29, 1035520); falta probar en la tienda
  - **Dónde:** `controllers/front/payment.php:22-31`.
  - **Problema:** solo se comprueban la moneda y el método.
  - **Solución:** antes de crear el pedido, comprobar que el módulo está activo y que el carrito existe, tiene productos, cliente y direcciones, y no tiene ya un pedido. Si algo falla, redirigir a `order`.
  - **Probar:** abrir la URL de pago sin carrito, con el carrito vacío y con uno ya convertido en pedido. Ninguno crea un pedido nuevo.

- [~] **#6: Crear el pedido antes de ir a CECA** — Alta. **Sustituida por la #19 (2026-12-30)**: el pedido pasa a crearse al confirmarse el pago; no seguir con esta
  - **Dónde:** `controllers/front/payment.php`, `ipn.php`, `controllers/front/result.php` y `acuarelceca.php`.
  - **Problema:** el pedido y la comprobación de stock se hacen cuando CECA ya ha cobrado. Si falta stock, el cliente puede quedar cobrado y sin pedido.
  - **Decidido (2026-12-29):** el pedido se crea antes de enviar al cliente a CECA. No se usa la «respuesta requerida» de CECA.
  - **Solución:**
    - [~] **Estado nuevo:** «Pendiente de pago CECA», creado al instalar y al actualizar el módulo. No cuenta como pagado ni genera factura. Hecho (2026-12-29, 8958f16); falta probar en la tienda.
    - [~] **Correo:** no enviar el de «pedido confirmado» al crear el pedido. El cliente recibe el de «Pago aceptado» cuando CECA confirma el pago. Bloqueo hecho (2026-12-29, 8958f16); se usa en el paso 2.
    - [~] **Comprobar el stock al pulsar pagar (`payment.php`):** si no hay, volver al proceso de compra sin ir a CECA (2026-12-29, 1035520; falta probar en la tienda).
    - [x] **Crear el pedido al pulsar pagar (`payment.php`):** si hay stock, **crear el pedido** con `validateOrder()` en «Pendiente de pago CECA», lo que descuenta el stock, y enviar al cliente a CECA. Hecho y revisado (2026-12-29, 12dfd25); probado en la tienda (2026-12-30).
    - [x] **Pago correcto (`ipn.php`):** ya no crea el pedido. Busca el que existe y lo pasa a pagado, con las comprobaciones de #3 y #4. Se quita la comprobación de stock. Hecho y revisado (2026-12-29, 12dfd25); probado en la tienda (2026-12-30).
    - [~] **Pago fallido (`result.php`):** pasar el pedido a «Error en el pago», lo que devuelve el stock, y recuperar el carrito para que el cliente pueda reintentarlo. Solo si el pedido es del cliente de la sesión y sigue pendiente. Hecho (2026-12-29, a07563a); falta probar en la tienda.
    - [~] **Pago abandonado:** pasar a «Error en el pago» con una tarea programada los pedidos que sigan pendientes pasados 15 minutos (decidido, 2026-12-29). Hecho (2026-12-29, a07563a); falta probar en la tienda.
    - [~] **Pago que llega con el pedido ya cancelado:** pasarlo a pagado, que vuelve a descontar el stock, y registrar un aviso para revisarlo. Hecho y revisado (2026-12-29, 12dfd25); falta probar en la tienda.
    - [~] **Página de vuelta (`result.php`):** el pedido ya existe siempre, así que solo se muestra como pagado si lo está. Si no ha llegado la IPN, se muestra la página de pago pendiente. Hecho y revisado (2026-12-29, 12dfd25); falta probar en la tienda.
  - **A tener en cuenta:**
    - **Correo, decidido (2026-12-29):** no se envía nada antes de pagar. El de «Pago aceptado» no lleva el detalle de los productos.
    - Si un producto admite pedidos sin stock, PrestaShop cambia el pedido a «pendiente por falta de stock (no pagado)» al crearlo y puede enviar otro correo (`classes/PaymentModule.php:686`). Hay que tenerlo en cuenta al crear el pedido, al marcarlo como pagado y al cancelarlo.
    - **Tenido en cuenta en el paso 3:**
      - no cancelar nunca un pedido que ya tenga un pago registrado, aunque siga en «Pendiente de pago CECA»;
      - si llega una IPN repetida y el pedido sigue pendiente, terminar de pasarlo a pagado. Puede ocurrir si la primera se cortó a medias;
      - registrar un error si `addOrderPayment()` falla en `ipn.php`. Ahora no se comprueba.
      - estado final de los pedidos sin pagar: «Error en el pago» (`PS_OS_ERROR`), no «Cancelado». PrestaShop devuelve el stock en los dos, pero con «Cancelado» cuenta el vale como usado por el cliente (`classes/CartRule.php:530`);
      - vales de uso parcial: PrestaShop crea otro vale con el resto al hacer el pedido. No se devuelve el original, para no duplicar saldo; queda un aviso en el log;
      - la tienda usa gestión avanzada de stock: hay que sincronizarlo al anular el pedido, como hace el backoffice.
    - Se hace en tres pasos: estado y correo; creación del pedido y aviso de CECA; pagos fallidos y abandonados. No subir el segundo a producción sin el tercero.
    - La tienda de Mitos sustituye `validateOrder()` con un override del módulo `acuarelshipping`, que reparte los pedidos por almacenes. Hay que probar con productos de dos almacenes.
    - El módulo `mailalerts` avisa a la tienda de «nuevo pedido» al crearlo, así que ese aviso llegará antes del pago.
    - Al subir el paso 2, quien esté pagando en ese momento no tendrá pedido creado. Subirlo en una hora tranquila.
    - Un carrito puede generar varios pedidos (por ejemplo, con varios transportistas). La IPN debe actualizarlos todos y comparar el importe con la suma.
    - El método (tarjeta, Bizum, Google Pay) se guarda en el propio pedido, así que ya no hace falta `ACUARELCECA_CART_METHOD_{id}`. Quitarlo y borrar las entradas antiguas al actualizar.
  - **Probar:** sin stock no se crea pedido ni se va a CECA. Con stock, el pedido aparece pendiente antes de pagar. Pago correcto: pasa a pagado. Pago fallido o abandonado: se cancela y el stock vuelve a su valor.

  - **Pruebas en la tienda:**
    - [x] Pago correcto: pedido pendiente antes de pagar y pagado después, por el importe correcto. Probado por el usuario en la tienda con la 2.3.0 (2026-12-30).
    - [x] Pago fallido o cancelado en CECA: pedido en «Error en el pago», stock devuelto y carrito recuperado. Probado en la tienda (2026-12-30): el carrito se recupera (la cabecera sale vacía hasta refrescar: #15). El pedido queda en «Error en el pago». Dado por bueno por el usuario; la cantidad disponible no se llegó a mirar.
    - [ ] Pago abandonado: a los 15-20 minutos, pedido en «Error en el pago» y stock devuelto.
    - [ ] Vale de descuento en un pago fallido: se puede volver a usar.
    - Productos de dos almacenes: no aplica, la tienda solo tiene un almacén (2026-12-30). Probarlo si algún día se usa con varios.
  - **Al subirlo a producción:** programar `cron.php` cada 5 minutos con la dirección que aparece en la configuración del módulo.

- [~] **#7: La moneda se envía siempre como euros** — Media. Hecho, revisado y commiteado (2026-12-29, 1035520); falta probar en la tienda
  - **Dónde:** `controllers/front/payment.php:71`.
  - **Problema:** `TipoMoneda` es siempre 978. Si se activa el módulo para otra moneda, 100 USD se cobrarían como 100 EUR.
  - **Solución:** no ofrecer ni permitir el pago si la moneda del carrito no es EUR.
  - **Probar:** con un carrito en otra moneda no aparece CECA, y la URL directa redirige a `order`.

- [ ] **#8: Ficheros internos accesibles desde el navegador** — Alta si están en el servidor
  - **Dónde:** `.git/`, `.ide-stubs/`, `PLAN-*.md` y `TODO/`.
  - **Problema:** el `.htaccess` de `modules/` solo bloquea los `.tpl`. Si estas carpetas se suben, se pueden leer desde fuera, incluida esta lista de fallos.
  - **Solución:** no subirlas al desplegar y comprobar que no estén ya en el servidor. Como protección adicional, bloquearlas en la configuración del servidor web.
  - **Probar:** `/modules/acuarelceca/.git/config` y `/modules/acuarelceca/TODO/pendientes.md` devuelven 403 o 404 en producción.

## Correcciones menores

- [~] **#9: Validar los datos del TPV al guardar** — Media. Hecho y revisado (2026-12-29, 2739384); falta verlo en el backoffice
  - **Dónde:** `acuarelceca.php:245-273`.
  - **Problema:** solo se comprueba que no estén vacíos. Una clave mal copiada se guarda y falla después, en el pago; los espacios de los identificadores tampoco se quitan.
  - **Solución:** aplicar `trim()`. Exigir identificadores numéricos con la longitud máxima del manual (9, 10 y 8). Aceptar claves de 8 caracteres o Base64 válido que decodifique a 24 bytes.
  - Incluye la mejora M8: exigir solo la clave del entorno activo. Si no, quien no tenga clave de pruebas no podría guardar, porque una inventada ya no valdría.
  - **Probar:** una clave con un carácter de menos muestra error y no se guarda.

- [~] **#10: Imagen rota en la confirmación del pedido** — Baja. Hecho y revisado (2026-12-29, 2739384); falta verlo en la tienda
  - **Dónde:** `views/templates/front/resultOK.tpl:13`.
  - **Problema:** falta la barra en `{$module_dir}img/ok.png`, así que la ruta queda `acuarelcecaimg/ok.png`.
  - **Solución:** usar `{$module_dir}/img/ok.png`, como en las otras plantillas. De paso, corregir el `alt="OK"` de la imagen de error en `resultErr.tpl`.

- [x] **#11: Quitar código sin uso** — Baja. (2026-12-29, 2739384)
  - `getIdShop()`, `getFirmaIPN()` y `staticXeneraString()` en `acuarelceca.php`. La última, además, daría error en PHP 8.
  - ~~`$cartProducts` en `payment.php`~~: ya se quitó con la #6 (12dfd25).
  - `views/templates/front/resultRedirect.tpl`.
  - `getFirmaAcs20()` se queda hasta decidir M2.

- [x] **#12: Actualizar el plan de compatibilidad** — Baja (2026-12-29, 2bfdfa6)
  - **Dónde:** `PLAN-compatibilidad-ceca.md`.
  - **Problema:** da por hechos `datos_acs_20` (3DS2) y `fechaTope`, pero el formulario de la v2.0.3 no los envía.

- [~] **#14: Interruptor de modo «Real / Pruebas»** — Baja. Hecho (2026-12-29, 57ddaac); falta verlo en el backoffice
  - **Dónde:** `acuarelceca.php:485` y `views/js/admin.js`.
  - **Problema:** la etiqueta «Modo real / producción» con Sí o No se entiende peor que ver directamente el modo.
  - **Solución:** etiqueta «Modo» y los textos «Real» y «Pruebas» en el interruptor. La plantilla de PrestaShop tiene fijos «Sí» y «No», así que se cambian desde `admin.js`, que el módulo ya carga. Los textos se pasan con `Media::addJsDef()`, en `hookActionAdminControllerSetMedia()`, para poder traducirlos. Sin overrides ni funciones PHP nuevas.
  - No cambia el valor que se guarda. Actualizar la descripción, `es.php` y `gl.php`.
  - **Probar:** el interruptor muestra el modo activo, se guarda bien y sigue igual al recargar. Los demás interruptores siguen con «Sí» y «No».

- [~] **#15: La cabecera muestra el carrito vacío al cancelar el pago** — Baja. Resuelta con la #19 (2026-12-30), probada; falta el commit
  - **Dónde:** `controllers/front/result.php`, tras recuperar el carrito.
  - **Problema:** `parent::initContent()` dibuja la cabecera antes de que se recupere el carrito. El cliente lo ve vacío hasta que cambia de página o refresca.

- [~] **#16: Reintentar el pago sobre el mismo pedido** — Alta. Hecho (2026-12-30); commiteado (2026-12-30, d45f366); **sustituida por la #19**
  - **Dónde:** `controllers/front/payment.php`, `controllers/front/result.php`, `resultErr.tpl` y `getExpiredCartIds()` en `acuarelceca.php`.
  - **Problema:** al cancelar en CECA se anula el pedido y se copia el carrito, así que cada reintento crea un pedido nuevo.
  - **Decidido (2026-12-30):** al cancelar, el pedido sigue en «Pendiente de pago CECA». La página de resultado permite reintentar el pago con el mismo pedido, con cualquier método activo, o modificar el carrito, que anula el pedido y recupera el carrito.
  - Los 15 minutos cuentan desde el último intento.
  - **Probar:**
    - [ ] Cancelar y reintentar: se paga el mismo pedido, sin crear otro.
    - [ ] Cancelar y reintentar con otro método: el pedido queda con el método nuevo.
    - [ ] Cancelar y modificar el carrito: el pedido pasa a «Error en el pago» y el carrito sale con los productos, también en la cabecera.
    - [ ] Cancelar y no hacer nada: el pedido se anula a los 15-20 minutos.

- [~] **#17: Ruta de navegación repetida en las páginas de resultado** — Baja. Hecho con la #19 (2026-12-30); falta el commit y verlo en la tienda
  - **Dónde:** `resultErr.tpl:7`, `resultOK.tpl:7` y `resultPending.tpl:7`.
  - **Problema:** incluyen `breadcrumb.tpl`, que la cabecera del tema ya muestra, así que sale dos veces.
  - **Solución:** quitar esa línea en las tres y dejar el `{capture name=path}`.

- [ ] **#18: El reintento no funciona si la tienda tiene pedido mínimo** — Media. Desaparece con la #19
  - **Dónde:** `controllers/front/payment.php`, primera línea de `initContent()`.
  - **Problema:** `ModuleFrontController::initContent()` compara el carrito de la sesión con `PS_PURCHASE_MINIMUM`. En un reintento ese carrito está vacío, así que redirige al proceso de compra sin ir a CECA. Visto en el código, sin probar.
  - **Solución:** en un reintento, usar el carrito del pedido antes de llamar a `parent::initContent()`, comprobando que es del cliente.

- [~] **#19: Crear el pedido cuando CECA confirma el pago** — Alta. Hecho y revisado (2026-12-30); pruebas correctas y en producción según el usuario (2026-12-30); falta el commit
  - **Decidido (2026-12-30):** se cambia lo acordado en la #6. Crear el pedido antes de pagar vacía el carrito, y cada cancelación acaba en un carrito vacío o en un pedido nuevo.
  - **Solución:** `payment.php` envía el carrito a CECA sin crear pedido e `ipn.php` lo crea al confirmarse el pago. Al cancelar no se toca nada. Se quitan el estado «Pendiente de pago CECA», el reintento, la anulación de pedidos y `cron.php`.
  - **Se conserva:** stock antes de ir a CECA, comparación del importe (#3), aviso del segundo cobro (#4), comprobaciones del carrito (#5), moneda (#7), validación de la configuración (#9) y #14.
  - **Riesgo aceptado:** el stock no se reserva mientras el cliente paga. Si se agota, el pedido se crea igualmente y se registra un error para revisarlo.
  - **Al subirlo:** borrar `cron.php` del servidor, quitar la tarea programada y anular a mano los pedidos que sigan en «Pendiente de pago CECA».
  - **Probar:**
    - [x] Pago correcto: un solo pedido, pagado, con el importe, el método y la referencia de CECA. Probado por el usuario (2026-12-30).
    - [x] Cancelar: ningún pedido nuevo y el carrito intacto, también en la cabecera. Probado por el usuario (2026-12-30).
    - [x] Cancelar varias veces y pagar: un solo pedido. Probado por el usuario (2026-12-30).
    - [x] Pago con un vale de descuento. Probado por el usuario (2026-12-30).
    - Productos de dos almacenes: no aplica, la tienda solo tiene un almacén (2026-12-30). Probarlo si algún día se usa con varios.

## Validación

- [~] **#13: Cobro real de control en producción** — Alta, después de #1 a #8. Cobro real correcto con tarjeta, el único método activo (2026-12-30); falta repetirlo al subirlo a producción. Bizum y Google Pay, cuando se activen
  - Es la tarea C9 de `PLAN-compatibilidad-ceca.md` y la 8 de `PLAN-metodos-independientes-ps16.md`.
  - Comprobar en el servidor que OpenSSL admite `des-ede3-cbc`.
  - En la consola de CECA: tipo de clave, URL de la IPN y comunicación online activada.
  - Un cobro mínimo por cada método activo: pedido creado una sola vez, importe y método correctos, y sin errores en Avanzado → Logs.
