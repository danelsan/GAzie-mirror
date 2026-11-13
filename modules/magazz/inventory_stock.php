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
require("../../library/include/datlib.inc.php");
require("../vendit/lib.function.php");
$admin_aziend = checkAdmin();
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xls;
$lotmag = new lotmag;
$gForm = new magazzForm;
$msg = '';
if (!isset($_POST['ritorno'])) { //al primo accesso allo script
  $_POST['ritorno'] = $_SERVER['HTTP_REFERER'];
	$form['datref']=date("d-m-Y");
  $rs_first = gaz_dbi_dyn_query("codice", $gTables['catmer'], 1, "codice ASC", 0, 1);
  $cm_first = gaz_dbi_fetch_array($rs_first);
  $form['catmer'] = $cm_first['codice'];
} else { //nelle  successive entrate
    if (isset($_POST['Return'])) {
      header("Location: " . $_POST['ritorno']);
      exit;
    }
    $form['datref'] = substr($_POST['datref'],0,10);
    $form['catmer'] = intval($_POST['catmer']);
}

$where = empty($form['catmer']) ? "" : "catmer = " . $form["catmer"]. " AND " ;
$where .= "(" . $gTables['artico'] . ".good_or_service = 0 OR ". $gTables['artico'] . ".good_or_service = 2 ) AND " . $gTables['artico'] . ".id_assets = 0";
$result = gaz_dbi_dyn_query($gTables['artico'] . '.*, ' . $gTables['catmer'] . '.descri AS descat,' . $gTables['catmer'] . '.annota AS anncat', $gTables['artico'] . ' LEFT JOIN ' . $gTables['catmer'] . ' ON catmer = ' . $gTables['catmer'] . '.codice', $where, 'catmer ASC, ' . $gTables['artico'] . '.codice ASC');

if ($result) {
  // Imposto totale valore giacenza by DF
  while ($r = gaz_dbi_fetch_array($result)) {
    $mv = $gForm->getStockValue(false, addslashes($r['codice']), gaz_format_date($form['datref'],true), null, $admin_aziend['decimal_price']);
    $magval = array_pop($mv);
    $magval=(is_numeric($magval))?['q_g'=>0,'v_g'=>0,'v'=>0]:$magval;
    if (isset($magval['q_g']) && round($magval['q_g'],6) == "-0"){ // Antonio Germani - se si crea erroneamente un numero esponenziale negativo forzo la quantità a zero
      $magval['q_g']=0;
    }
    $data[$r['codice']]['i_d'] = $r['descri'];
    $data[$r['codice']]['i_l'] = $r['lot_or_serial'];
    $data[$r['codice']]['i_u'] = $r['unimis'];
    $data[$r['codice']]['v_a'] = $magval['v'];
    $data[$r['codice']]['v_r'] = $magval['v'];
    $data[$r['codice']]['i_a'] = $r['annota'];
    $data[$r['codice']]['i_g'] = $r['catmer'];
    $data[$r['codice']]['g_d'] = $r['descat'];
    $data[$r['codice']]['g_a'] = $magval['q_g'];
    $data[$r['codice']]['g_r'] = $magval['q_g'];
    $data[$r['codice']]['v_g'] = $magval['v_g'];
    $data[$r['codice']]['lotRestPost']=[];
    $data[$r['codice']]['class'] = 'info';
    if ($magval['q_g'] < 0) { // giacenza inferiore a 0
      $form['chk_on' . $r['codice']] = ' checked ';
      $data[$r['codice']]['class'] = 'danger';
    } elseif ($magval['q_g'] > 0) { //
      $form['chk_on' . $r['codice']] = ' checked ';
      $data[$r['codice']]['class'] = 'success';
      if ($magval['q_g']<=$r['scorta']){
        $data[$r['codice']]['class'] = 'warning';
      }
    } elseif ( !isset($magval['q']) && ( $r['movimentabile'] == '' || $r['movimentabile'] == 'S' ) ) { // è un articolo mai movimentato e non posto fuori magazzino, potrei essere al primo inventario
      $form['chk_on' . $r['codice']] = ' checked ';
      $data[$r['codice']]['class'] = 'default';
      $data[$r['codice']]['v_r'] = $r['preacq']; // propongo il prezzo d'acquisto in anagrafica articolo
    } else { // giacenza = 0
      $form['chk_on' . $r['codice']] = '';
      $data[$r['codice']]['class'] = 'danger';
    }
  }
}

require("../../library/include/header.php");
$script_transl = HeadMain(0);
?>
<script>
$(function () {
	$('#datref').each(function(){
		$(this).datepicker({ dateFormat: 'dd-mm-yy' });
	});
	$("#datref").change(function () {
		this.form.submit();
	});
});
function printPdf(urlPrintDoc){
	$(function(){
		$('#framePdf').attr('src',urlPrintDoc);
		$('#framePdf').css({'height': '100%'});
		$('.framePdf').css({'display': 'block','width': '90%', 'height': '80%', 'z-index':'2000'});
    $("html, body").delay(100).animate({scrollTop: $('#framePdf').offset().top},200, function() {
        $("#framePdf").focus();
    });
		$('#closePdf').on( "click", function() {
			$('.framePdf').css({'display': 'none'});
		});
	});
};
</script>
<form method="POST" name="maschera">
	<input type="hidden" name="hidden_req" value="" />
	<input type="hidden" name="ritorno" value="<?php echo $_POST['ritorno']; ?>" />
  <div align="center" class="FacetFormHeaderFont">
<?php
echo ucfirst($script_transl['title']) . ' ' . $script_transl['del'];
echo '<input name="datref" id="datref" value="'.$form['datref'].'" />';
echo $script_transl['catmer'];
$gForm->selectFromDB('catmer', 'catmer', 'codice', $form['catmer'], false, false, '-', 'descri', 'catmer', 'FacetSelect', array('value' => 100, 'descri' => '*** ' . $script_transl['all'] . ' ***'));
?>
</div>
<div class="table-responsive">
  <table class="Tlarge table table-striped table-bordered table-condensed">
    <?php
    if (!empty($msg)) {
    ?>
    <tr>
			<td colspan="9" class="FacetDataTDred"><?php echo $gForm->outputErrors($msg, $script_transl['errors']); ?></td>
		</tr>
    <?php
    }
    ?>
    <thead>
      <tr>
        <th class="FacetFieldCaptionTD"><?php echo $script_transl['code']; ?><span class="pull-right">Scheda</span></th>
        <th class="FacetFieldCaptionTD"><?php echo $script_transl['descri']; ?></th>
        <th class="FacetFieldCaptionTD"><?php echo $script_transl['mu']; ?></th>
        <th class="FacetFieldCaptionTD"><?php echo $script_transl['v_a']; ?></th>
        <th class="FacetFieldCaptionTD"><?php echo $script_transl['g_a']; ?></th>
        <th class="FacetFieldCaptionTD"><?php echo $script_transl['g_v']; ?></th>
      </tr>
    </thead>
    <tbody>
    <?php
    if (isset($data)) {
      $totq_g = 0;
      $totv_g = 0;
      $ctrl_cm = 0;
      foreach ($data as $k => $v) {
        //ini default value
        $tooltip = ' class="gazie-tooltip" data-type="product-thumb" data-id="' . $k . '" data-title="' . $v['i_a'] . '"';
        // end default value
        if ($ctrl_cm <> $v['i_g']) {
          $cm_tooltip = ' class="gazie-tooltip" data-type="catmer-thumb" data-id="' . $v['i_g'] . '" data-title="' . $v['g_d'] . '"';
        ?>
          <tr><td class="bg-info" colspan=7 ><h4 <?php echo $cm_tooltip; ?>><?php echo $v['i_g'] . ' - ' . $v['g_d'] ?></h4></td></tr>
        <?php
        }
        ?>
        <tr class="" <?= $v['class']=='default'? 'title="Non movimentato fino al '.$form['datref'].'"':'' ?> >
          <td class="text-left"><span <?php echo $tooltip; ?>><a class="btn btn-<?= $v['class'] ?> btn-xs" href="./admin_artico.php?codice=<?php echo $k; ?>" target="_blank"><?php echo $k; ?></a></span><span class="pull-right"><a class="btn btn-xs btn-info" href="select_schart.php?di=0101<?= (date('Y')-10).'&df='.date('dmY').'&id='.$k ?>" target="_blank"><i class="glyphicon glyphicon-list"></i></span></a></td>
          <?php
          echo
         '<td align="left"><span ' . $tooltip . '>' . $v['i_d'] . '</span></td>
            <td align="center">' . $v['i_u'] . '</td>
            <td align="right">' . gaz_format_quantity($v['v_a'], 0, $admin_aziend['decimal_price']) . '</td>
            <td class="text-right text-'.$v['class'].'">' . gaz_format_quantity($v['g_a'], 1, $admin_aziend['decimal_quantity']) . '</td>
            <td align="right">' . gaz_format_number($v['v_g']) . '</td>
        </tr>';
        $totq_g += $v['g_a'];
        $totv_g += $v['v_g'];
        $ctrl_cm = $v['i_g'];
      }
      echo '<tr><td colspan=4></td><td class="text-right">' . gaz_format_quantity($totq_g, 1, $admin_aziend['decimal_quantity']) . '</td> <td class="text-right">' . gaz_format_number($totv_g) . '</td></tr>';
      echo '</tbody></table>';
      ?>
<div class="panel panel-info">
 <div class="container-fluid">
	<div class="row col-xs-12">
		<?php
    echo '<div class="col-xs-12 col-md-6 text-center"><input class="btn btn-info" type="submit" name="export" value="Esporta in formato XLS"></div>';
		echo '<div class="col-xs-12 col-md-6 text-center"><a class="btn btn-warning" title="Stampa documento PDF" style="cursor:pointer;" onclick="printPdf(\'print_inventory.php?dr='. $form['datref'] ."')\">".$script_transl['print'].$script_transl['title']." <i class=\"glyphicon glyphicon-print\" ></i></a></div>";
		?>
	</div>
 </div>
</div>
<?php
} else {
  echo '<tr>
  				<td colspan="9" class="FacetDataTDred">' . $script_transl['noitem'] . '</td>
        </tr></tbody></table>';
}
?>
</div>
</form>
<?php
require("../../library/include/footer.php");
?>
