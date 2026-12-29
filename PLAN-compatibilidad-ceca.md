# TODO

Plan de trabajo para alinear `acuarelceca` (v1.6.2) con el TPV Virtual CECA/Cecabank actual (manual redirección v8.31, sept. 2025), manteniendo compatibilidad con PrestaShop 1.6.1.24 y PHP ≤ 7.1.

**Estado (2026-12-29, v2.3.0):** documento histórico. Las previas P1–P3 están hechas. De la compatibilidad CECA está hecho todo salvo **C5** (3DS2) y **C6** (`fechaTope`), que el formulario actual no envía, y **C9** (validación en producción). Lo pendiente se lleva ahora en [TODO/pendientes.md](TODO/pendientes.md) y [TODO/mejoras.md](TODO/mejoras.md).

**Cambio importante desde la 2.2.0:** el pedido se crea antes de enviar al cliente a CECA, en «Pendiente de pago CECA», y la IPN lo pasa a pagado. Desde la 2.3.0, los pedidos sin pagar se anulan a los 15 minutos (tarea #6).

**Restricción de pruebas:** no hay entorno sandbox/box disponible; el TPV CECA del comercio está **solo en producción**. Las verificaciones de cobro serán con importes mínimos / controlados en prod tras desplegar, no con `tpv.ceca.es` de pruebas.

Alcance en dos bloques:

1. **Tareas previas** — limpieza interna del módulo antes de tocar la integración CECA. ✅ hechas
2. **Compatibilidad CECA** — firma HMAC + fixes de cobro/IPN + 3DS2 opcional. ✅ C1–C4, C7 y C8 en código; ⬜ C5 y C6 (no se envían); ⬜ C9 prod

Sin modernizar el módulo ni añadir reembolsos desde BO (salvo que se pida después).

El **número de cada ítem indica la prioridad dentro de su bloque** (1 = más prioritario). Las previas se hacen **antes** de las de compatibilidad CECA.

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

## Contexto (diagnóstico)

| Área | Estado actual |
| --- | --- |
| Stubs PrestaShop 1.6 en el módulo | ✅ Hecho (`.ide-stubs/` autocontenidos + `STUBS_RECREATE.txt` en git) |
| Log propio a disco + reloj | ✅ Sustituido por `PrestaShopLogger` vía `AcuarelCeca::debug()` |
| Switch «respuesta requerida» en BO | ✅ Eliminado (+ `upgrade-1.6.2.php`) |
| URLs pruebas/prod | OK (`tpv.ceca.es` / `pgw.ceca.es` … `/compra.action`) |
| Flujo redirección + IPN `$*$OKY$*$` | OK; pedido creado antes de ir a CECA (2.2.0); IPN con `GET_LOCK` + OKY idempotente |
| Firma `SHA2` (clave 8 chars) | ✅ `getCifrado()` / `makeCecaHash()` |
| Firma `HMAC` (claves nuevas Base64) | ✅ Implementada (fallback por longitud de clave) |
| Importe céntimos | ✅ Entero vía `sprintf('%d', round(…*100))` |
| `LOCK TABLES` en IPN | ✅ Eliminado; `GET_LOCK` / `RELEASE_LOCK` |
| Modo iframe | ✅ Eliminado |
| Legado `redirect.php` / `result.php` | ✅ Eliminados; `resultRedirect.php` → `Tools::redirect` |
| `datos_acs_20` / 3DS2 | ⬜ No se envía. Queda `getFirmaAcs20()` sin uso (mejora M2) |
| `fechaTope` | ⬜ No se envía (mejora M2) |
| Idioma CECA | ✅ Incluido en el formulario |
| PHP 7.1 / PS 1.6 | Sintaxis compatible |

Referencias: [manual CECA redirección](https://comercios.ceca.es/docs_constpv/img/manual_comercios.pdf), [módulo oficial Cecabank PS](https://github.com/cecabank/cecabank-prestashop) (`lib/Cecabank/Client.php`). Logger PS: `PrestaShopLogger::addLog()` (mismo patrón que en `acuarelasm`).

---

## Criterios de éxito

**Previas** — ✅ cumplidos en código local (v1.6.2)

1. [x] Stubs de PrestaShop 1.6 en la carpeta del módulo; Intelephense configurado (includePaths + Namespace Resolver desactivado para clases globales PS).
2. [x] Sin escritura de debug a `modules/acuarelceca/logs/*.log`; trazas vía `PrestaShopLogger` (Avanzado → Logs en BO).
3. [x] El switch de «modo desarrollo / debug» del módulo sigue controlando si se registran mensajes informativos.
4. [x] Eliminada del BO/módulo la opción «respuesta requerida» (`REQUIRED_RESPONSE`).

**Compatibilidad CECA** — criterios 5–8 ✅ en código; 9 ⬜ tras despliegue

5. [x] Con clave de **8 caracteres**: sigue funcionando `Cifrado=SHA2` (sin romper comercios actuales).
6. [x] Con clave **HMAC** (longitud ≠ 8): envío e IPN usan firma HMAC (3DES + `hash_hmac` + Base64), como el cliente oficial.
7. [x] El pedido se marca como pagado solo vía IPN (desde la 2.2.0 se crea antes de ir a CECA); la IPN sigue respondiendo `$*$OKY$*$` / `KO` (comunicación online), sin switch de «respuesta requerida» en el módulo.
8. [x] Importe siempre entero en céntimos; sin errores de firma por floats.
9. [ ] Tras despliegue: checklist en consola CECA + **al menos un cobro real de control** (importe mínimo) en producción; no hay sandbox.

---

## Tareas previas

Bloque **completado**. Hecho antes de las tareas de compatibilidad CECA.

1. [x] **Incluir stubs de PrestaShop 1.6 en la carpeta del módulo** — `.ide-stubs/` autocontenidos (`prestashop-aliases.php`, `prestashop-constants.php`, `STUBS_RECREATE.txt`). Config Intelephense en workspace; PHP Namespace Resolver sin highlight de «not imported». Versionado en git del módulo. ![Alta](https://img.shields.io/badge/prioridad-alta-f57c00?style=flat-square) ![Mejora](https://img.shields.io/badge/tipo-mejora-0288d1?style=flat-square) ![Completado](https://img.shields.io/badge/estado-completado-2e7d32?style=flat-square)

2. [x] **Sustituir log a disco + reloj por `PrestaShopLogger`** — `AcuarelCeca::debug()` → `PrestaShopLogger::addLog('[acuarelceca] …')`; eliminados `$LOGFILE` / `file_put_contents`; texto BO «Development Mode» actualizado; errores IPN con severity 3. ![Alta](https://img.shields.io/badge/prioridad-alta-f57c00?style=flat-square) ![Mejora](https://img.shields.io/badge/tipo-mejora-0288d1?style=flat-square) ![Completado](https://img.shields.io/badge/estado-completado-2e7d32?style=flat-square)

3. [x] **Quitar opción «respuesta requerida» del módulo** — Eliminado switch/config/traducciones/instrucciones; `upgrade/upgrade-1.6.2.php` borra `ACUARELCECA_REQUIRED_RESPONSE`; versión módulo `1.6.2`. ![Alta](https://img.shields.io/badge/prioridad-alta-f57c00?style=flat-square) ![Mejora](https://img.shields.io/badge/tipo-mejora-0288d1?style=flat-square) ![Completado](https://img.shields.io/badge/estado-completado-2e7d32?style=flat-square)

---

## Tareas de compatibilidad CECA

1. [x] **HMAC con fallback SHA2 según longitud de clave** — `getCifrado()` + `makeCecaHash()`; `getFirma` / `getFirmaIPN` unificados; `Cifrado` dinámico en `redirect.tpl`; IPN con `hash_equals`. ![Urgente](https://img.shields.io/badge/prioridad-urgente-e65100?style=flat-square) ![Bug](https://img.shields.io/badge/tipo-bug-d32f2f?style=flat-square) ![Completado](https://img.shields.io/badge/estado-completado-2e7d32?style=flat-square)

2. [x] **Importe en céntimos como entero** — `sprintf('%d', (int) round($total * 100))` en `payment.php`. ![Importante](https://img.shields.io/badge/prioridad-importante-c62828?style=flat-square) ![Bug](https://img.shields.io/badge/tipo-bug-d32f2f?style=flat-square) ![Completado](https://img.shields.io/badge/estado-completado-2e7d32?style=flat-square)

3. [x] **IPN: quitar `LOCK TABLES` → `GET_LOCK` + OKY idempotente** — Sin opción BO; `GET_LOCK('acuarelceca_'.$id_cart)`; si `OrderExists` → log + `$*$OKY$*$`; `REPEAT_ORDERS_ALLOWED` se mantiene. ![Importante](https://img.shields.io/badge/prioridad-importante-c62828?style=flat-square) ![Bug](https://img.shields.io/badge/tipo-bug-d32f2f?style=flat-square) ![Completado](https://img.shields.io/badge/estado-completado-2e7d32?style=flat-square)

4. [x] **Admin: no guardar config si falla validación** — `getContent()` solo hace `updateValue` si no hay errores. ![Alta](https://img.shields.io/badge/prioridad-alta-f57c00?style=flat-square) ![Bug](https://img.shields.io/badge/tipo-bug-d32f2f?style=flat-square) ![Completado](https://img.shields.io/badge/estado-completado-2e7d32?style=flat-square)

5. [ ] **3DS2: `datos_acs_20` + `firma_acs_20`** — El formulario actual no los envía. Por decidir en la mejora M2 de `TODO/mejoras.md`. ![Media](https://img.shields.io/badge/prioridad-media-1976d2?style=flat-square) ![Mejora](https://img.shields.io/badge/tipo-mejora-0288d1?style=flat-square)

6. [ ] **Campo `fechaTope`** — El formulario actual no lo envía. Por decidir en la mejora M2 de `TODO/mejoras.md`. ![Media](https://img.shields.io/badge/prioridad-media-1976d2?style=flat-square) ![Mejora](https://img.shields.io/badge/tipo-mejora-0288d1?style=flat-square)

7. [x] **Idioma del formulario según locale** — Mapa ISO → códigos CECA (es/gl/en/…). ![Normal](https://img.shields.io/badge/prioridad-normal-9e9e9e?style=flat-square) ![Mejora](https://img.shields.io/badge/tipo-mejora-0288d1?style=flat-square) ![Completado](https://img.shields.io/badge/estado-completado-2e7d32?style=flat-square)

8. [x] **Limpieza: enctype, eliminar iframe y legado PS1.4** — Sin iframe/BO; `enctype` corregido; eliminados `redirect.php`/`result.php`; `resultRedirect.php` con `Tools::redirect`; upgrade borra claves iframe/lock. ![Normal](https://img.shields.io/badge/prioridad-normal-9e9e9e?style=flat-square) ![Mejora](https://img.shields.io/badge/tipo-mejora-0288d1?style=flat-square) ![Completado](https://img.shields.io/badge/estado-completado-2e7d32?style=flat-square)

9. [ ] **Validación en producción (sin sandbox) + checklist consola CECA** — Antes de desplegar: tipo de clave (8 chars SHA2 vs HMAC), URL IPN, comunicación online = SÍ. Tras desplegar: cobro de control con **importe mínimo**. Verificar pedido en PS, IPN `$*$OKY$*$` y **Avanzado → Logs**. ![Alta](https://img.shields.io/badge/prioridad-alta-f57c00?style=flat-square) Se sigue en la tarea #13 de `TODO/pendientes.md`.

---

## Archivos previstos a tocar

| Archivo | Motivo | Estado |
| --- | --- | --- |
| `.ide-stubs/` | Stubs PS 1.6 solo para IDE/linter | ✅ Hecho (+ git) |
| `acuarelceca.php` | Logger, HMAC, BO sin iframe/lock, save-on-valid | ✅ Hecho |
| `translations/es.php` | Quitar respuesta requerida | ✅ (claves iframe huérfanas OK) |
| `classes/AcuarelValidate.php` | Debug → logger PS | ✅ Hecho |
| `views/templates/admin/instructions.tpl` | Sin respuesta requerida | ✅ Hecho |
| `upgrade/upgrade-1.6.2.php` | Borrar REQUIRED_RESPONSE + iframe + lock | ✅ Hecho |
| `ipn.php` | Firma HMAC/SHA2; `GET_LOCK`; OrderExists → OKY | ✅ Hecho |
| `controllers/front/payment.php` | Importe, cifrado, idioma | ✅ Hecho (sin ACS ni `fechaTope`) |
| `views/templates/front/redirect.tpl` | Sin iframe; enctype; Cifrado | ✅ Hecho (sin ACS ni `fechaTope`) |
| `views/css/public.css` | Sin `#tpv-iframe` | ✅ Hecho |
| `redirect.php` / `result.php` | Eliminados | ✅ Hecho |
| `resultRedirect.php` | `Tools::redirect` al controlador result | ✅ Hecho |

**No tocar** (salvo petición explícita): core PS, `sftp.json`, dumps, módulo oficial Cecabank como dependencia Composer.

**Despliegue:** el agente **nunca** sube por FTP/SFTP. El despliegue al remoto lo hace siempre el desarrollador a mano.

---

## Restricciones de implementación

- PHP ≤ 7.1; estilo K&R; comentarios en español; 4 espacios.
- Cambios mínimos y reversibles; no refactor masivo.
- Si hace falta **más de 1 método/función nuevo**, parar y pedir confirmación antes de seguir.
- No commit automático (salvo petición explícita).
- **Nunca** subir por FTP/SFTP ni activar upload automático: el despliegue lo hace el desarrollador manualmente.
- No modificar `sftp.json`.
- Subir versión de módulo solo si se acuerda (actual: `2.3.0`).
- **Sin sandbox CECA:** no asumir pruebas en `tpv.ceca.es`; validación de cobro solo en producción (importe mínimo / controlado).

---

## Fuera de alcance (por ahora)

- Reembolsos / anulaciones desde backoffice PrestaShop.
- Integración REST, InSite o SDK móvil.
- Apple Pay. Bizum y Google Pay se añadieron en la 2.0 (ver `PLAN-metodos-independientes-ps16.md`).
- Migración a PrestaShop 1.7+ / PHP 8.

---

## Orden de ejecución recomendado

**Previas:** ~~P1 → P2 → P3~~ ✅ completadas

**CECA:** ~~C1 → C2 → C3 → C4 → C7 → C8~~ ✅ en código → **C9** (prod controlado). C5 y C6, por decidir (M2)

Tras despliegue: checklist consola + cobro mínimo en prod.
