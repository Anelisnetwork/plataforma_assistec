<?php
/**
 * Funciones de celda que usaban los informes con PHPExcel.
 * Escriben sobre el Spreadsheet global $assistec_spreadsheet.
 */

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

function assistec_hoja_excel() {
	global $assistec_spreadsheet;
	if ( ! $assistec_spreadsheet instanceof Spreadsheet ) {
		throw new RuntimeException( 'No hay libro Excel iniciado.' );
	}
	return $assistec_spreadsheet->getActiveSheet();
}

function set_hoja( $indice ) {
	global $assistec_spreadsheet;
	$assistec_spreadsheet->setActiveSheetIndex( (int) $indice );
}

function titulo_hoja( $titulo ) {
	$titulo = preg_replace( '/[\\\\\\/\\?\\*\\[\\]:]+/', ' ', (string) $titulo );
	$titulo = trim( $titulo );
	if ( $titulo === '' ) {
		$titulo = 'Hoja';
	}
	$titulo = mb_substr( $titulo, 0, 31 );
	assistec_hoja_excel()->setTitle( $titulo );
}

/**
 * Número con punto decimal para que las fórmulas SUM sigan sumando.
 * El símbolo de euro lo aplica f_euro().
 *
 * @param mixed $importe
 * @param int   $decimales
 * @return float|string
 */
function moneda( $importe, $decimales = 2 ) {
	if ( $importe === '' || $importe === null ) {
		return '';
	}
	return round( (float) $importe, (int) $decimales );
}

function valor_celda( $coord, $valor ) {
	assistec_hoja_excel()->setCellValue( $coord, $valor );
}

function valor_celda_txt( $coord, $valor ) {
	assistec_hoja_excel()->setCellValueExplicit( $coord, (string) $valor, DataType::TYPE_STRING );
}

function negrita( $coord ) {
	assistec_hoja_excel()->getStyle( $coord )->getFont()->setBold( true );
}

function centrado( $coord ) {
	assistec_hoja_excel()->getStyle( $coord )->getAlignment()->setHorizontal( Alignment::HORIZONTAL_CENTER );
}

function f_euro( $coord ) {
	assistec_hoja_excel()->getStyle( $coord )->getNumberFormat()->setFormatCode( '#,##0.00 €' );
}

function f_percent( $coord ) {
	assistec_hoja_excel()->getStyle( $coord )->getNumberFormat()->setFormatCode( NumberFormat::FORMAT_PERCENTAGE_00 );
}

function no_dec( $coord ) {
	assistec_hoja_excel()->getStyle( $coord )->getNumberFormat()->setFormatCode( NumberFormat::FORMAT_NUMBER );
}

function ancho_auto( $desde, $hasta ) {
	$hoja  = assistec_hoja_excel();
	$inicio = Coordinate::columnIndexFromString( $desde );
	$fin    = Coordinate::columnIndexFromString( $hasta );
	for ( $i = $inicio; $i <= $fin; $i++ ) {
		$hoja->getColumnDimensionByColumn( $i )->setAutoSize( true );
	}
}

function ancho_col_auto( $col ) {
	assistec_hoja_excel()->getColumnDimension( $col )->setAutoSize( true );
}

function combinar( $rango ) {
	assistec_hoja_excel()->mergeCells( $rango );
}

function borde_fino( $rango, $lado = 'all' ) {
	$bordes = assistec_hoja_excel()->getStyle( $rango )->getBorders();
	$fino   = Border::BORDER_THIN;
	if ( $lado === 'all' ) {
		$bordes->getAllBorders()->setBorderStyle( $fino );
	}
}

function color_bg( $coord, $color ) {
	$color = ltrim( (string) $color, '#' );
	assistec_hoja_excel()->getStyle( $coord )->getFill()
		->setFillType( Fill::FILL_SOLID )
		->getStartColor()->setRGB( $color );
}

function color_text( $coord, $color ) {
	$color = ltrim( (string) $color, '#' );
	assistec_hoja_excel()->getStyle( $coord )->getFont()->getColor()->setRGB( $color );
}

function set_celda( $coord ) {
	assistec_hoja_excel()->setSelectedCells( $coord );
}
