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
$admin_aziend = checkAdmin(9);
$gForm = new GAzieForm();

function getMenuData($lang_id) {
  global $gTables;
  $lang = gaz_dbi_get_row($gTables['languages'],'lang_id',$lang_id);
  $data = [];
  $rsm1 = gaz_dbi_dyn_query("*", $gTables['module'],'1','weight ASC');
  while ($m1 = gaz_dbi_fetch_assoc($rsm1)) {
    // prendo i files degli script php ad eccezione di quelli delle funzioni, dei menu e delle lingue
    $data[$m1['name']]['scripts'] = [];
    $files = glob('../'.$m1['name'].'/*.php');
    $patterns ='/\/docume|\/search|\/lang|\/lib|\/delete|\/ajax|\/rec_|\/get_|\/menu|\/sync/';
    foreach ($files as $rf) {
      $bnrf = basename($rf);
      if ( $bnrf == 'menu.'.strtolower($lang['title_native']).'.php') {
        require($rf);
        $data[$m1['name']]['file_menu'] = $transl[$m1['name']];
        //var_dump($data[$m1['name']]);
      }
      if (preg_match($patterns,$rf)) continue;
      $data[$m1['name']]['scripts'][] = $bnrf;
    }
    $data[$m1['name']]['m1'] = $m1;
    $rsm2 = gaz_dbi_dyn_query("*", $gTables['menu_module'],'id_module = '.$m1['id'],'weight ASC');
    while ($m2 = gaz_dbi_fetch_assoc($rsm2)) {
      $data[$m1['name']]['m2'][$m2['id']] = $m2;
      $rsm3 = gaz_dbi_dyn_query("*", $gTables['menu_script'],'id_menu = '.$m2['id'],'weight ASC');
      while ($m3 = gaz_dbi_fetch_assoc($rsm3)) {
        $data[$m1['name']]['m2'][$m2['id']]['m3'][$m3['id']] = $m3;
      }
    }
  }
  return $data;
}

if (isset($_POST['hidden_req'])) {
  $form['lang_id'] = intval($_POST['lang_id']);
  $form['hidden_req'] = substr($_POST['hidden_req'],0,20);
} else {
  $usr_lang = gaz_dbi_get_row($gTables['languages'],'title_native',ucfirst($admin_aziend['lang']));
  $form['lang_id'] = $usr_lang['lang_id'];
  $form['hidden_req'] = '';
}

// ripristino con il valore presente in menu.italian.php
if (isset($_POST['default']) && preg_match('#^/[a-z0-9_]+/[a-z0-9_]+\.php(\?[a-z0-9_&=.%-]*)?$#i', $_POST['default'])) {
  header('Location: menu_manage.php');
  exit;
}


// modifica di nome e link di un preferito dell'utente: la riga diventa un form (?modifica=posizione nell'elenco)
$pattern_link = '#^/[a-z0-9_]+/[a-z0-9_]+\.php(\?[a-z0-9_&=.%-]*)?$#i';
$errore = '';
if (isset($_GET['modifica']) && isset($mine[(int) $_GET['modifica']])) {
  $editing = ['old' => $mine[(int) $_GET['modifica']]['link'], 'link' => $mine[(int) $_GET['modifica']]['link'], 'name' => (string) $mine[(int) $_GET['modifica']]['name'], 'code' => (string) ($mine[(int) $_GET['modifica']]['code'] ?? '')];
}

require("../../library/include/header.php");
$script_transl = HeadMain(0,['html-svg-connect/jquery.html-svg-connect']);
$svg_conn=[];
$svg_conn['db_content']=[];
$svg_conn['dir_content']=[];
?>
<form method="POST" name="form">
<input type="hidden" name="hidden_req" value="<?= $form['hidden_req'] ?>" />
<div class="panel panel-primary">
  <div class="panel-body">
    <div class="text-center"><b>
    <?php
    $lang = gaz_dbi_get_row($gTables['languages'],'lang_id',$form['lang_id']);
    echo $lang['description'].': </b>';
    $gForm->selectLanguage('lang_id', $form['lang_id'],false,'lang-select','refresh_language');
    ?>
    </div>
    <div class="table-responsive">
      <table class="table table-striped">
      <?php
      $menu_data = getMenuData($form['lang_id']);
      foreach ($menu_data as $k1 => $v1) {
        //var_dump($v1['scripts']);
      ?>
        <tr>
          <td class="text-center text-info"><h4><?= $v1['file_menu']['name'] ?></h4></td>
          <td></td>
        </tr>
      <?php
      }
      ?>
      </table>
    </div>
    <br>
    <br>
    <h4>Come funziona il menù</h4>
    <ul>
      <li><b>Aggiunta voce:</b> cliccando sul bottone per aggiunta voce appare una nuova riga con i campi da valorizzare.</li>
      <li><b>Ripristina default:</b> viene preso dalla voce del menu. Il nome è limitato a 60 caratteri.</li>
      <li><b>Modifica voce:</b>  passando il mouse si vede il nome completo.</li>
    </ul>
  </div>
</div>
</form>
<script>
$(function () {
  var modeval = $('#mode').val();
  // ordine dei preferiti: al rilascio di una riga salvo il nuovo ordine, che poi vale anche per la barra laterale
  $('#gz-fav-sort').sortable({
    cancel: 'input, button, a, select',
    helper: function (e, tr) {
      var $original = tr.children();
      var $helper = tr.clone();
      $helper.children().each(function (index) {
        $(this).width($original.eq(index).width());
      });
      return $helper;
    },
    update: function () {
      var order = $('#gz-fav-sort > tr').map(function () { return $(this).data('link'); }).get();
      $.post('theme_favorites.php', {action: 'riordina', order: JSON.stringify(order), mode: modeval});
      location.reload();
    }
  });
<?php
echo
' $("#svgContainer").HTMLSVGconnect({
      strokeWidth: 2,
      paths: [';
    $offset=32;
    foreach($svg_conn['db_content'] as $vdb){
        echo ' { start: "#pm'.$vdb['id_tes'].'", end: "#mc'.$vdb['id_tes'].'", stroke: "'.$vdb['stroke'].'", orientation: "vertical", offset: '.$offset.' },';
        $offset += 2;
    }
    foreach($svg_conn['dir_content'] as $vdir){
        echo ' { start: "#'.$vdir['row_cl'].'", end: "#mc'.$vdir['id_tes'].'", stroke: "'.$vdir['stroke'].'", orientation: "vertical", offset: '.$offset.' },';
        $offset += 2;
    }
echo ']
  });';
?>
});
</script>
<?php
require("../../library/include/footer.php");
