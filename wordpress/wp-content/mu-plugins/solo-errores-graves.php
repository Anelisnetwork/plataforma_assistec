<?php
/*
Plugin Name: Filtro de Errores Graves
Description: Sobrescribe la configuración de WP_DEBUG para registrar exclusivamente errores fatales en el log.
*/

// Restringe el registro a errores críticos, de compilación y de sintaxis (ignora Warnings y Notices)
error_reporting( E_ERROR | E_CORE_ERROR | E_COMPILE_ERROR | E_USER_ERROR | E_RECOVERABLE_ERROR | E_PARSE );