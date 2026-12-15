<?php
$busqueda=addslashes(strip_tags($_POST['term']));
$contiene='"%'.$busqueda.'%"';
$empieza='"'.$busqueda.'%"';

$talleres=list_object('SELECT DISTINCT t.ta_idtaller, t.ta_nombre, t.ta_idtipo
	FROM talleres t
	LEFT JOIN usuarios_facturacion uf ON t.ta_idtaller=uf.uf_idtaller
	WHERE t.ta_nombre LIKE '.$contiene.'
		OR t.ta_contacto LIKE '.$contiene.'
		OR t.ta_socio LIKE '.$contiene.'
		OR t.ta_email LIKE '.$contiene.'
		OR uf.uf_denomsoc LIKE '.$contiene.'
		OR uf.uf_cifnif LIKE '.$contiene.'
		OR uf.uf_nomcom LIKE '.$contiene.'
		OR uf.uf_contacto LIKE '.$contiene.'
		OR uf.uf_email LIKE '.$contiene.'
	ORDER BY CASE
		WHEN t.ta_nombre LIKE '.$empieza.' THEN 0
		WHEN t.ta_nombre LIKE '.$contiene.' THEN 1
		ELSE 2
	END, t.ta_nombre ASC
	LIMIT 20');

echo u8d_(json_encode($talleres));
?>
