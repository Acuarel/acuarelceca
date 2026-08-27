# TODO

Plan de trabajo: **métodos de pago CECA independientes** en `acuarelceca` para **PrestaShop 1.6** (este repositorio).

Alcance: que en el checkout aparezcan opciones separadas (tarjeta, Bizum, Google Pay, Apple Pay) sin elegir primero “CECA” y luego el método en el TPV. Misma pasarela, mismas credenciales, misma IPN.

**Fuera de alcance aquí:** variante PrestaShop 1.7 (otro entorno/repo cuando esta línea esté estable).

El **número de cada ítem indica la prioridad** (1 = más prioritario).

Badges (shields.io), al **final** de la tarea:

- ![Urgente](https://img.shields.io/badge/prioridad-urgente-e65100?style=flat-square) — urgente
- ![Importante](https://img.shields.io/badge/prioridad-importante-c62828?style=flat-square) — importante
- ![Alta](https://img.shields.io/badge/prioridad-alta-f57c00?style=flat-square) — alta
- ![Media](https://img.shields.io/badge/prioridad-media-1976d2?style=flat-square) — media
- ![Normal](https://img.shields.io/badge/prioridad-normal-9e9e9e?style=flat-square) — normal
- ![Bug](https://img.shields.io/badge/tipo-bug-d32f2f?style=flat-square) — bug
- ![Mejora](https://img.shields.io/badge/tipo-mejora-0288d1?style=flat-square) — mejora
- Completadas (`[x]`): ![Completado](https://img.shields.io/badge/estado-completado-2e7d32?style=flat-square)

---

## Contexto y decisión de diseño

| Tema | Decisión |
|---|---|
| Entorno | Solo PS 1.6 (hooks `payment` / `paymentReturn`) |
| Un módulo vs varios | **Un solo módulo** `acuarelceca` con varias filas en checkout |
| Credenciales | Compartidas (Merchant / BIN / Terminal / clave HMAC) |
| IPN | Una URL (`ipn.php`); la firma **no** cambia por método |
| Forzar método en CECA | Campos extra en el POST al TPV (no entran en la firma de compra) |
| Versión módulo | **2.0.0** (upgrade de claves de métodos al inicio del bloque) |
| PS 1.7 | Otro sistema/repo; portar después |

**Defaults BO (confirmados 2026-08-27):** tarjeta ON; Bizum / Google Pay / Apple Pay OFF.

**Google Pay:** campo `inicioGoogle=1` confirmado. **Apple Pay:** en plan, implementación en fase posterior (tras tarjeta+Bizum+GPay estables).

**Arquitectura recomendada (KISS):**

1. Switches BO por método (`ENABLE_CARD`, `ENABLE_BIZUM`, `ENABLE_GOOGLEPAY`, `ENABLE_APPLEPAY`).
2. `hookPayment`: una opción visible por cada método activo (mismo estilo `payment_module`).
3. Enlace: `getModuleLink('acuarelceca', 'payment', ['ceca_method' => 'card'|'bizum'|'googlepay'|'applepay'])`.
4. `payment.php` + `redirect.tpl`: según `ceca_method`, añadir solo los hidden extra necesarios.
5. Validar `ceca_method` contra whitelist; si inválido o desactivado → redirect a `order`.
6. Sin clases nuevas por método salvo que haga falta; preferir un mapa estático método → campos POST.

---

## Prerrequisito

1. [x] **Confirmar campos CECA por método** — Tarjeta sin flag; Bizum `inicioBizum=1`; Google Pay `inicioGoogle=1`; Apple Pay `inicioApple=1` (fase posterior). Fuente: manual CECA. ![Completado](https://img.shields.io/badge/estado-completado-2e7d32?style=flat-square)

| Método | Clave interna | En entrega 2.0 | Campos extra al TPV | Notas consola CECA |
|---|---|---|---|---|
| Tarjeta | `card` | Sí (ya existe) | Ninguno (flujo actual) | Flujo actual |
| Bizum | `bizum` | Sí | `inicioBizum=1` (**confirmado**) | Activar Bizum en comercio |
| Google Pay | `googlepay` | Sí | `inicioGoogle=1` (**confirmado**) | Activar Google Pay en comercio |
| Apple Pay | `applepay` | **Más adelante** | `inicioApple=1` (manual CECA; cuando toque) | Activar Apple Pay; límites dispositivo |

Fuente campos: [manual CECA redirección](https://comercios.ceca.es/docs_constpv/img/manual_comercios.pdf) — no entran en el cálculo de la firma.

**Acordado con el usuario (2026-08-27):** pruebas y cierre primero con tarjeta + Bizum + Google Pay; Apple Pay se implementa cuando eso esté estable.

---

## Implementación (PS 1.6)

2. [x] **BO: switches por método** — Tarjeta / Bizum / Google Pay en config; Apple Pay sin switch (fase 2). Warning global vía `displayAdminAfterHeader` (no `displayBackOfficeTop`: rompe la barra nav en PS 1.6). ![Completado](https://img.shields.io/badge/estado-completado-2e7d32?style=flat-square)

3. [x] **Checkout: varias opciones en `hookPayment`** — Una fila por método activo; enlace con `ceca_method`. ![Completado](https://img.shields.io/badge/estado-completado-2e7d32?style=flat-square)

4. [x] **Controller `payment` + `redirect.tpl`** — Whitelist método; hidden `inicioBizum` / `inicioGoogle`; cookie `acuarelceca_method`; log debug. ![Completado](https://img.shields.io/badge/estado-completado-2e7d32?style=flat-square)

5. [x] **Pedido / mensaje IPN** — Etiqueta `CECA tarjeta|Bizum|Google Pay` en `payment_method` + mensaje IPN. Cookie en front + `ACUARELCECA_CART_METHOD_{id_cart}` (IPN sin cookie del cliente); limpieza tras `validateOrder`. v2.0.2. ![Completado](https://img.shields.io/badge/estado-completado-2e7d32?style=flat-square)

6. [x] **Install / uninstall / upgrade 2.0.0** — Versión `2.0.0`; claves `ENABLE_CARD|BIZUM|GOOGLEPAY|APPLEPAY` en install, uninstall y `upgrade-2.0.0.php` (defaults: tarjeta ON, resto OFF). Pendiente: switches UI + hook warning BO + instrucciones consola CECA (tarea 2+). ![Completado](https://img.shields.io/badge/estado-completado-2e7d32?style=flat-square)

7. [x] **Traducciones ES + CSS/iconos** — Checkout/BO ES+GL; breadcrumbs genéricos «Pago CECA»; instrucción consola Bizum/Google Pay; CSS checkout alineado con theme (`#fbfbfb`). v2.0.3. ![Completado](https://img.shields.io/badge/estado-completado-2e7d32?style=flat-square)

8. [ ] **Prueba en producción controlada** — Por método activo: cobro mínimo, IPN `OKY`, pedido creado, método reconocible en pedido. Comprobar que desactivar un switch lo oculta en checkout. ![Alta](https://img.shields.io/badge/prioridad-alta-f57c00?style=flat-square)

---

## Restricciones

- PHP acorde a este entorno 1.6 (no subir requisito a 7.3 aquí).
- Estilo K&R, comentarios en español, 4 espacios.
- Cambios mínimos; no refactor masivo del módulo.
- Si hace falta **más de 1 método/función PHP nuevo**, parar y pedir confirmación.
- Sin FTP automático; despliegue manual.
- No tocar core PS; solo módulo.
- IPN firma/HMAC: no romper lo ya estabilizado en 1.7.0.

---

## Orden de ejecución

**BO AJAX (guardado por bloque) → 5 → 7 → 8** (Apple Pay cuando toque)

2b. [x] **BO: guardado AJAX por bloque** — TPV / métodos / extra: 3 formularios separados; cada «Guardar» POST JSON independiente. ![Completado](https://img.shields.io/badge/estado-completado-2e7d32?style=flat-square)

---

## Criterio de hecho

- En checkout PS 1.6 se ven solo los métodos activados en BO.
- Al pulsar uno, el TPV abre ya en ese flujo (Bizum directo, etc.).
- IPN crea el pedido como ahora.
- Módulo en versión `2.0.0` con upgrade aplicado en BD.

---

## Después (otro sistema)

Portar la misma idea a PrestaShop **1.7.8.11** (PHP 7.3) en el otro repositorio: `paymentOptions` en lugar de `hookPayment`.
