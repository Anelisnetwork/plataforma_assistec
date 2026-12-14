<?php
require_once('../core/core.php');
require_once _PATH_ . 'vendor/autoload.php';
require_once _ZEND_ . 'excel/fn_spreadsheet.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

open_bd();

if (!isset($_SESSION['datos_'._ID_PAG_]['idusuario'])) {
	fuera_de_aqui();
	exit();
}

if(isset($_POST['tipo_archivo'])&&file_exists(_ZEND_.'includes/'.$_POST['tipo_archivo'].'.php')){
	$archivo=clean_post('tipo_archivo');
}
else if(isset($_GET['tipo_archivo'])&&file_exists(_ZEND_.'includes/'.$_GET['tipo_archivo'].'.php')){
	$archivo=clean_get('tipo_archivo');
}
else{
	fuera_de_aqui();
	exit();
}

$assistec_spreadsheet = new Spreadsheet();
$assistec_spreadsheet->getProperties()->setCreator("Assitec")->setLastModifiedBy("Assistec");

$titulo='Archivo_Assistec';

set_hoja(0);

$cell=1;

$col='A';

include(_ZEND_.'includes/'.$archivo.'.php');

close_bd();

$nombre = str_replace(array("\r", "\n", '"'), '', $titulo);
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="'.$nombre.'.xlsx"');
header('Cache-Control: max-age=0');

$objWriter = new Xlsx($assistec_spreadsheet);
$objWriter->setPreCalculateFormulas(false);
$objWriter->save('php://output');
$assistec_spreadsheet->disconnectWorksheets();
