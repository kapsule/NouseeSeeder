<?php

/*
 * This file is part of the Nousee Seeder package.
 *
 * (c) 2026 Nousee Solutions — Developed by Nousee Solutions
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */
/**
 * Runtime VTiger para CLI. Incluir SIEMPRE desde scope global:
 * config.inc.php define $dbconfig en el scope del require y PearDatabase
 * conecta leyendo esas globales al incluirse.
 */

declare(strict_types=1);

// Solo CLI: bloquea cualquier ejecución vía HTTP.
if (PHP_SAPI !== 'cli') {
    throw new RuntimeException('Runtime solo disponible por CLI.');
}

chdir(dirname(__DIR__, 3));

require_once 'config.php';
if (is_file('config_override.php')) {
    include_once 'config_override.php';
}
require_once 'vendor/autoload.php';

// Orden idéntico a webservice.php (mantiene las dependencias satisfechas).
include_once 'include/Webservices/Relation.php';
include_once 'vtlib/Vtiger/Module.php';
include_once 'includes/main/WebUI.php';
require_once 'include/Webservices/Utils.php';
require_once 'include/Webservices/State.php';
require_once 'include/Webservices/DescribeObject.php';
require_once 'include/Webservices/Create.php';
require_once 'include/Webservices/Revise.php';
require_once 'include/Webservices/AddRelated.php';
// Conversión de leads y recuperación de registros (funciones procedurales:
// sin require explícito dan "Call to undefined function" en CLI).
require_once 'include/Webservices/Retrieve.php';
require_once 'include/Webservices/ConvertLead.php';
require_once 'include/logging.php';

// Silencia deprecations del core legacy (no son fallos del seeder).
error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE & ~E_WARNING);

// Loggers globales que el core espera inicializados (como en webservice.php).
global $log, $seclog, $adb;
$log = Logger::getLogger('seeder');
$seclog = Logger::getLogger('SECURITY');

// Garantiza la instancia conectada de PearDatabase (auto-conecta al final del
// fichero usando las globales de config).
if (empty($adb)) {
    require_once 'include/database/PearDatabase.php';
}
