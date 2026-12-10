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


// INIZIO STATISTICHE di utilizzo scipt
function get_transl_referer($rlink,$gTables,$admin_aziend) {
  // per prima cosa controllo se ho la traduzione dello script in menu_custom_data
  $script_alone = basename($rlink);
  $lang_id = gaz_dbi_get_row($gTables['languages'],'title_native', ucfirst($admin_aziend['lang']))['lang_id'];
  $script_transl = gaz_dbi_query("SELECT mcd.*	FROM ".$gTables['menu_custom_data']." mcd LEFT JOIN ".$gTables['menu_module']." mm ON mcd.id_menu_module = mm.id LEFT JOIN ".$gTables['module']." m1 ON mm.id_module = m1.id
	WHERE mcd.lang_id = ".$lang_id." AND mcd.link='" .$script_alone."' LIMIT 1");
  if (gaz_dbi_num_rows($script_transl) > 0) {
    $r = gaz_dbi_fetch_array($script_transl);
//      var_dump($r);
    return $r['id'];
  } else {
    $script_clear = strtok($script_alone, '?');
    $script_transl = gaz_dbi_query("SELECT mcd.*	FROM ".$gTables['menu_custom_data']." mcd LEFT JOIN ".$gTables['menu_module']." mm ON mcd.id_menu_module = mm.id LEFT JOIN ".$gTables['module']." m1 ON mm.id_module = m1.id
    WHERE mcd.lang_id = ".$lang_id." AND mcd.link LIKE '" .$script_clear."%' LIMIT 1");
    if (gaz_dbi_num_rows($script_transl) > 0) {
      $r = gaz_dbi_fetch_array($script_transl);
  //    var_dump($r);
      return $r['id'];
    } else {
      $clink = explode('/', $rlink);
      $n1 = gaz_dbi_get_row($gTables['module'], 'link', end($clink));
      if ($n1) {
          include "../../modules/" . $clink[1] . "/menu.italian.php";
          return $clink[1] . '-m1-' . $n1['id'];
      }
      $n2 = gaz_dbi_get_row($gTables['menu_module'], 'link', end($clink));
      if ($n2) {
          include "../../modules/" . $clink[1] . "/menu.italian.php";
          return $clink[1] . '-m2-' . $n2['translate_key'];
      }
      $n3 = gaz_dbi_get_row($gTables['menu_script'], 'link', end($clink));
      if ($n3) {
          include "../../modules/" . $clink[1] . "/menu.italian.php";
          return $clink[1] . '-m3-' . $n3['translate_key'];
      }
      // non è nel menu: provo sui file di traduzione dello script
      include "../../modules/" . $clink[1] . "/lang.italian.php";
      $n_scr = explode('?', end($clink));
      if (isset($mymodtransl[$n_scr[0]])) {
          if (isset($mymodtransl[$n_scr[0]]['title'])) {
              return $clink[1] . '-sc-' . $n_scr[0] . '-title';
          } elseif (isset($mymodtransl[$n_scr[0]][0])) {
              return $clink[1] . '-sc-' . $n_scr[0] . '-0';
          }
          return $clink[1] . '-none-script';
      }
      return $clink[1] . '-none-script_menu';
    }
  }
}

if ( isset($scriptname) && $script_uri != $_SESSION['prev_uri'] && $scriptname != 'admin.php' ) { // aggiorno le statistiche solo in caso di cambio script
  $result = gaz_dbi_dyn_query("*", $gTables['menu_usage'], "adminid='".$admin_aziend["user_name"]."' AND company_id='".$admin_aziend['company_id']."' AND link='".$mod_uri."'","adminid",0,1);
  $val = [];
  if (gaz_dbi_num_rows($result) == 0) {
    $val['transl_ref'] = get_transl_referer($mod_uri,$gTables,$admin_aziend);
    $val['adminid'] = $admin_aziend["user_name"];
    $val['company_id'] = $admin_aziend['company_id'];
    $val['link'] = $mod_uri;
    $val['click'] = 1;
    $val['color'] = '';
    $val['last_use'] = date('Y-m-d H:i:s');
    gaz_dbi_table_insert('menu_usage', $val);
  } else {
    $usage = gaz_dbi_fetch_array($result);
    gaz_dbi_put_query($gTables['menu_usage'], "adminid='".$admin_aziend["user_name"]."' AND company_id='".$admin_aziend['company_id']."' AND link='".$mod_uri."'",'click',$usage['click']+1);
  }
}
$_SESSION['prev_uri'] = $script_uri;
// FINE STATISTICHE di utilizzo script

if (file_exists("../.." . $_SESSION['theme'] . "/footer.php")) {
    include "../.." . $_SESSION['theme'] . "/footer.php";
} else {
    include "../../library/theme/g7/footer.php";
}
?>
