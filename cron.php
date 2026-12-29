<?php
/**
 * Tarea programada: anula pedidos CECA sin pagar caducados.
 *
 * @author    Daniel "Cancrexo" Prol <cancrexo@gmail.com>
 * @copyright 2015-2026 Acuarel Lab
 * @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 */

include dirname(__FILE__) . '/../../config/config.inc.php';
include dirname(__FILE__) . '/acuarelceca.php';

header('Content-Type: text/plain; charset=utf-8');

$tokenGuardado = (string) Configuration::get(AcuarelCeca::_PREFIX_ . 'CRON_TOKEN');
$tokenRecibido = isset($_GET['token']) ? $_GET['token'] : null;

if ($tokenGuardado === '' || !is_string($tokenRecibido) || !hash_equals($tokenGuardado, $tokenRecibido)) {
    header('HTTP/1.1 403 Forbidden');
    die('Forbidden');
}

$modulo = Module::getInstanceByName('acuarelceca');
if (!$modulo || !$modulo->active) {
    exit;
}

// changeIdOrderState() usa el contexto (idioma, enlace)
$contexto = Context::getContext();
if ($contexto->link == null) {
    $contexto->link = new Link();
}
if (!Validate::isLoadedObject($contexto->language)) {
    $contexto->language = new Language((int) Configuration::get('PS_LANG_DEFAULT'));
}
if (!Validate::isLoadedObject($contexto->currency)) {
    $contexto->currency = new Currency((int) Configuration::get('PS_CURRENCY_DEFAULT'));
}

$anulados = 0;
$idError = (int) Configuration::get('PS_OS_ERROR');
$idsCarrito = $modulo->getExpiredCartIds();

foreach ($idsCarrito as $idCart) {
    try {
        if ($modulo->cancelUnpaidOrders((int) $idCart)) {
            $n = (int) Db::getInstance()->getValue(
                'SELECT COUNT(*)
                FROM `' . _DB_PREFIX_ . 'orders`
                WHERE `id_cart` = ' . (int) $idCart . '
                AND `module` = \'acuarelceca\'
                AND `current_state` = ' . (int) $idError
            );
            $anulados += $n;
        }
    } catch (Exception $e) {
        AcuarelCeca::debug(
            'Cron excepcion cart=' . (int) $idCart . ' ' . $e->getMessage(),
            false,
            3
        );
    }
}

echo (string) $anulados;
