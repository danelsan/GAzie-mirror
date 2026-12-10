<?php

/*
  --------------------------------------------------------------------------
  GAzie - Gestione Azienda
  Copyright (C) 2004-present - Antonio De Vincentiis Montesilvano (PE)
  (https://www.devincentiis.it)
  <https://gazie.sourceforge.net>
  --------------------------------------------------------------------------
  Questo programma e` free software;   e` lecito redistribuirlo  e/o
  modificarlo secondo i  termini della Licenza Pubblica Generica GNU
  come e` pubblicata dalla Free Software Foundation; o la versione 2
  della licenza o (a propria scelta) una versione successiva.

  Questo programma  e` distribuito nella speranza  che sia utile, ma
  SENZA   ALCUNA GARANZIA; senza  neppure  la  garanzia implicita di
  NEGOZIABILITA` o di  APPLICABILITA` PER UN  PARTICOLARE SCOPO.  Si
  veda la Licenza Pubblica Generica GNU per avere maggiori dettagli.

  Ognuno dovrebbe avere   ricevuto una copia  della Licenza Pubblica
  Generica GNU insieme a   questo programma; in caso  contrario,  si
  scriva   alla   Free  Software Foundation, 51 Franklin Street,
  Fifth Floor Boston, MA 02110-1335 USA Stati Uniti.
  --------------------------------------------------------------------------
 */
if (!empty($_SESSION['theme']) && file_exists("../.." . $_SESSION['theme'] . "/header.php")) {
	include "../.." . $_SESSION['theme'] . "/header.php";
} else { // se non trovo il mio tema utilizzo il primo che incontro nella dir
	$theme=false;
	if ($handle = opendir("../../library/theme")) {
    while (false !== ($entry = readdir($handle))) {
			if ($entry === "." || $entry === "..") continue;
			if (is_dir("../../library/theme/".$entry)){
				//print $entry.'<br>';
				$theme=true;
				$_SESSION['theme']='/library/theme/'.$entry;
				include "../../library/theme/".$entry."/header.php";
				break;
			}
		}

    closedir($handle);
	}
	if(!$theme){
		echo "<p><br /><br />ERRORE: Non ho trovato un tema in 'library/theme' ! </p>";
	}
}

function pulisci_rref_name($value) {
    $value = str_replace("Gestione dei", "", $value);
    $value = str_replace("Gestione degli", "", $value);
    $value = str_replace("Gestione", "", $value);
    $value = str_replace("Emissione di", "", $value);
    $value = str_replace("Emissione", "", $value);
    $value = str_replace("Visualizzazione e", "", $value);
    $value = str_replace("Visualizzazione", "", $value);
    $value = str_replace("Lista dei", "", $value);
    $value = str_replace("Selezione e", "", $value);
    $value = str_replace("Genera i", "", $value);
    //$value = ucfirst($value);
    return substr( $value, 0, 28);
}
?>
