<?php
$B = rtrim(dirname($_SERVER["SCRIPT_NAME"] ?? "/"), "/");
if ($B === "") {
    $B = "/";
}
$favVer = date('YmdHis');
$themeFile = __DIR__ . "/../css/app-standard.css";
$themeVersion = is_file($themeFile) ? (string) filemtime($themeFile) : date('Ymd');
$themeHref = $B . "/css/app-standard.css?v=" . rawurlencode($themeVersion);
?>
<script type="text/javascript">
  (function() {
    var theme = 'dark';
    try {
      var saved = window.localStorage.getItem('app_theme');
      if (saved === 'dark' || saved === 'light') theme = saved;
    } catch (e) {
      // Storage can be unavailable in private or restricted browsing contexts.
    }
    document.documentElement.setAttribute('data-theme', theme);

    window.addEventListener('storage', function(e) {
      if (e.key === 'app_theme' && (e.newValue === 'dark' || e.newValue === 'light')) {
        document.documentElement.setAttribute('data-theme', e.newValue);
      }
    });
  })();
</script>
<link rel="shortcut icon" href="<?=htmlspecialchars($B . '/favicon.ico?v=' . $favVer, ENT_QUOTES, 'UTF-8')?>" type="image/x-icon">
<link rel="icon" href="<?=htmlspecialchars($B . '/favicon.ico?v=' . $favVer, ENT_QUOTES, 'UTF-8')?>" type="image/x-icon">
<link rel="apple-touch-icon" href="<?=htmlspecialchars($B . '/favicon.ico?v=' . $favVer, ENT_QUOTES, 'UTF-8')?>">
<link rel="stylesheet" type="text/css" href="<?=htmlspecialchars($B . '/ext-3.4.1/resources/css/ext-all.css', ENT_QUOTES, 'UTF-8')?>">
<link rel="stylesheet" type="text/css" href="<?=htmlspecialchars($B . '/css/ext-all.css', ENT_QUOTES, 'UTF-8')?>">
<link rel="stylesheet" type="text/css" href="<?=htmlspecialchars($B . '/css/ButtonColumn.css', ENT_QUOTES, 'UTF-8')?>">
<link rel="stylesheet" type="text/css" href="<?=htmlspecialchars($B . '/css/myFonts.css', ENT_QUOTES, 'UTF-8')?>">
<link rel="stylesheet" type="text/css" href="<?=htmlspecialchars($B . '/css/popUp.css', ENT_QUOTES, 'UTF-8')?>">
<link rel="stylesheet" type="text/css" href="<?=htmlspecialchars($B . '/css/logWdw.css', ENT_QUOTES, 'UTF-8')?>">
<link id="rabOfficialTheme" rel="stylesheet" type="text/css" href="<?=htmlspecialchars($themeHref, ENT_QUOTES, 'UTF-8')?>">
<script type="text/javascript">
  (function() {
    var finalizeThemeOrder = function() {
      var links = document.querySelectorAll('link[rel="stylesheet"]');
      var official = document.getElementById('rabOfficialTheme');
      var keptOfficial = false;

      for (var i = 0; i < links.length; i++) {
        var link = links[i];
        var href = link.href || '';
        if (/\/css\/app-theme\.css(?:[?#]|$)/i.test(href)) {
          link.parentNode.removeChild(link);
        } else if (/\/css\/app-standard\.css(?:[?#]|$)/i.test(href)) {
          if (link === official && !keptOfficial) {
            keptOfficial = true;
          } else if (link.parentNode) {
            link.parentNode.removeChild(link);
          }
        }
      }

      if (official && official.parentNode) {
        official.href = <?=json_encode($themeHref, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)?>;
        // Move the single official theme link after any page-specific legacy styles.
        document.head.appendChild(official);
      }
    };

    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', finalizeThemeOrder, { once: true });
    } else {
      finalizeThemeOrder();
    }
  })();
</script>
<div id="container">
  <div class="layerBackGround"></div>
  <div id="content">
    <?php include BASE_PATH . "/includes/div-header-icn.php"; ?>
    <div id="divMainGrid"></div>
    <div id="divDetailGrid"></div>
    <?php include BASE_PATH . "/includes/div-burger-menu.php"; ?>
    <?php include BASE_PATH . "/includes/div-prn-wdw.php"; ?>
    <?php include BASE_PATH . "/includes/div-editor-wdw.php"; ?>
    <?php include BASE_PATH . "/includes/div-add-wdw.php"; ?>
    <?php include BASE_PATH . "/includes/div-upload-wdw.php"; ?>
    <?php include BASE_PATH . "/includes/div-popUp.php"; ?>
    <?php include BASE_PATH . "/includes/div-log.php"; ?>
    <?php include BASE_PATH . "/includes/div-chart.php"; ?>
    <?php include BASE_PATH . "/includes/div-loading-wdw.php"; ?>
    <div id="linksOverlay" style="display:none"></div>
  </div>
  <?php include BASE_PATH . "/includes/div-links-menu.php"; ?>
</div>
<!-- <script type="text/javascript" src="<?=$B?>/js-ext/ext-base.js"></script>
<script type="text/javascript" src="<?=$B?>/js-ext/ext-all.js"></script> -->
<script type="text/javascript" src="<?=$B?>/ext-3.4.1/adapter/ext/ext-base.js"></script>
<script type="text/javascript" src="<?=$B?>/ext-3.4.1/ext-all.js"></script>
<script type="text/javascript" src="<?=$B?>/js-func/jquery-3.2.1.min.js"></script>
<script type="text/javascript" src="<?=$B?>/js-func/Chart.min.js"></script>
<script type="text/javascript" src="<?=$B?>/js-func/mainFunction.js"></script>
<script type="text/javascript" src="<?=$B?>/js-func/ExtExtend.js"></script>

<script type="text/javascript">
  let mainDs = '', gridAddEditorDs = '';
  function capitalizeEachWord(str) {return str.replace(/\w\S*/g, function(txt) {return txt.charAt(0).toUpperCase() + txt.substr(1).toLowerCase();});}
  function periodName(val, x, store){
    if (val==0) {pName='Daily';} else if (val==1) {pName='Weekly';} else if (val==2) {pName='Monthly';} else {pName='Yearly';}
    return '<div style="white-space:normal !important">'+pName+'</div>';
  }
  Ext.EventManager.addListener(Ext.getBody(), 'keydown', function(e){
    if(e.getTarget().type != 'text' && e.getTarget().type != 'textarea' && e.getTarget().type != 'password' && e.getKey() == '8' ){e.preventDefault();}
    if (e.getTarget().id == 'q' && (e.getKey() == '13' || e.getKey() == '9')) {
      SearchData=document.getElementById('q').value;
      mainDs.load({params: {query: SearchData}});
      //mainDs.baseParams = {task: 'read', start: 0, limit: 50};
    } else if (e.getTarget().id == 'qAdd' && (e.getKey() == '13' || e.getKey() == '9')) {
      SearchData=document.getElementById('qAdd').value;
      gridAddEditorDs.load({params: {query: SearchData, iteminfo: Array2Json(ArrayItem)}});
    }
  });
</script>
