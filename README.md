# Acuarel Pago CECA (`acuarelceca`)

Módulo de pago para PrestaShop 1.6 con el TPV virtual de CECA (Cecabank): tarjeta, Bizum y Google Pay. Comprueba el stock justo antes de enviar al cliente a pagar.

Los cambios de cada versión están en [CHANGELOG.md](CHANGELOG.md).

> **No sirve para Redsys.** Usa otro sistema de firma y otros datos, aunque sus claves también sean SHA-256.

## Requisitos

- PrestaShop 1.6 con PHP 5.6 a 7.1.
- Extensión OpenSSL de PHP con el cifrado `des-ede3-cbc`, necesario para las claves HMAC.
- Tienda con HTTPS y accesible desde internet: CECA tiene que poder llamar a la tienda.
- Moneda euro. El módulo no se ofrece en otras monedas.
- Un TPV virtual contratado con acceso a <https://comercios.ceca.es/>.

## Instalación

1. Copia la carpeta `acuarelceca` en `modules/`, **sin** estos ficheros, que son internos y se podrían leer desde el navegador:
   - `.git/`, `.gitignore` y `.ide-stubs/`
   - `TODO/`
   - `PLAN-*.md`, `README.md` y `CHANGELOG.md`
2. Instala el módulo desde el backoffice, en Módulos.
3. Rellena la configuración del módulo.
4. Configura el terminal en CECA.
5. Haz un pago de prueba.

## Configuración del módulo

**Ajustes del TPV CECA**

- **Acquirer Bin, Merchant ID y Terminal ID:** los facilita el banco. Solo dígitos, con un máximo de 10, 9 y 8.
- **Modo:** «Pruebas» usa el entorno de pruebas de CECA y no cobra. «Real» cobra de verdad.
- **Clave de encriptación:** hay una para cada modo y solo es obligatoria la del modo activo. La actual es HMAC, de 32 caracteres. También admite las antiguas SHA2, de 8.

**Métodos de pago**

- Activa tarjeta, Bizum y Google Pay por separado. Antes tienen que estar activados en CECA.

**Ajustes adicionales**

- **Estado de los pedidos tras pago correcto:** el estado con el que se crea el pedido. Debe ser uno que cuente como pagado.
- **Permitir pedidos repetidos:** déjalo activado. Añade 6 caracteres al número de operación para que el cliente pueda reintentar el pago con el mismo carrito.
- **Modo desarrollo:** guarda más mensajes en los registros. Los errores graves se guardan siempre.
- **Limpiar al desinstalar:** borra la configuración al desinstalar el módulo.

## Configuración en CECA

En <https://comercios.ceca.es/>, tanto en el entorno de pruebas como en el real:

- **Comunicación on-line:** SI.
- **URL online OK:** `https://TU-TIENDA/modules/acuarelceca/ipn.php`

La dirección exacta aparece en la configuración del módulo, con un botón para copiarla.

> **Es el dato más importante.** Si esta dirección está mal, CECA cobra al cliente y la tienda no crea el pedido. Revísala al cambiar de dominio y al pasar de pruebas a producción. No debe redirigir a otra dirección: cuidado con `http` o `https` y con `www`.

Para comprobar que se puede acceder a ella, ábrela en el navegador desde fuera de tu red. Debe responder «acuarelceca IPN: esperando POST de Cecabank».

## Cómo funciona un pago

1. El cliente elige el método de pago. El módulo comprueba el carrito y el stock y lo envía a CECA. **Todavía no hay pedido.**
2. El cliente paga en la página de CECA.
3. CECA avisa a la tienda llamando a `ipn.php`. El módulo comprueba la firma y **crea el pedido ya pagado**.
4. El cliente vuelve a la tienda y ve la confirmación. Si vuelve antes de que llegue el aviso, ve un mensaje de espera.

Si el cliente cancela o el pago falla, no se crea ningún pedido y conserva su carrito.

El modo mantenimiento de PrestaShop no bloquea los avisos de CECA. Una contraseña o un cortafuegos en el servidor, sí.

### El stock no se reserva durante el pago

Si otro cliente compra la última unidad mientras se está pagando, el pedido se crea igualmente, porque ya está cobrado, y queda un error en los registros. Hay que decidir si se sirve o se devuelve el dinero.

## Si algo falla

Los mensajes están en Parámetros avanzados > Registros. Busca `[acuarelceca]`.

**Se ha cobrado y no hay pedido.** Revisa la URL online OK en CECA. Si es correcta, busca `ipn.php` en el registro de accesos del servidor, a la hora del pago:

- no aparece: CECA no ha llamado a esta tienda;
- 301 o 302: la dirección redirige y se pierden los datos;
- 401 o 403: el servidor bloquea la llamada;
- 500: error de PHP;
- 200: ha llegado; mira los registros de PrestaShop.

**Mensajes que hay que revisar a mano**, porque puede haber dinero cobrado:

| Mensaje | Qué significa | Qué hacer |
|---|---|---|
| `IPN firma KO` | La firma no coincide con la clave guardada | Revisar la clave y el modo |
| `IPN importe distinto` | Lo cobrado no coincide con el carrito; el pedido queda en «Error en el pago» | Comparar con CECA y corregir el pedido |
| `IPN cobrado sin stock suficiente` | El producto se agotó durante el pago | Servirlo o devolver el dinero |
| `IPN segundo cobro` | Se ha pagado dos veces el mismo carrito | Devolver uno de los cobros en CECA |
| `cobro sin pedido` | Hay cobro, pero falló la creación del pedido | Crear el pedido a mano o devolver el dinero |
| `IPN pedido de otro modulo` | El carrito ya tenía un pedido con otra forma de pago | Devolver el cobro en CECA |

Las devoluciones se hacen en CECA. El módulo no se entera: hay que cambiar también el estado del pedido.

PrestaShop no guarda dos veces un mensaje idéntico, así que un aviso repetido puede no aparecer de nuevo.

## Actualización

1. Sube los ficheros nuevos, sin los internos.
2. Borra del servidor los que la versión nueva haya eliminado: al subir no se borran solos. El CHANGELOG los indica.
3. Abre la página de Módulos. Si la versión trae script de actualización, PrestaShop lo ejecuta y muestra un aviso.
4. Si la plantilla no cambia, borra la caché en Parámetros avanzados > Rendimiento.

## Ficheros principales

- `acuarelceca.php`: instalación, configuración, métodos de pago y firmas.
- `controllers/front/payment.php`: comprueba el carrito y envía al cliente a CECA.
- `ipn.php`: recibe el aviso de CECA y crea el pedido.
- `resultRedirect.php` y `controllers/front/result.php`: vuelta del cliente desde CECA.
- `classes/AcuarelValidate.php`: comprobación de stock.
- `TODO/`: tareas pendientes y mejoras.

## Autor

Daniel "Cancrexo" Prol <cancrexo@gmail.com>
