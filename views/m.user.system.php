<?php
  /*
    Document     : Master User
    Created on   : Feb 12, 2016
    Author       : Eddy Susanto
    Description  : Entry User
    File related : - m.user.system.php (CRUD)
                   - m.user.system.php (Printing)
	include "../php-func/user.valid.php";
  include "../includes/many-template-icn.php";*/
	include __DIR__ . "/../php-func/user.valid.php";
	include __DIR__ . "/../includes/many-template-icn.php";
	?>
	<!DOCTYPE html>
	<html>
	  <head>
		
		<title id="page-title">User List</title>
      <link rel="stylesheet" type="text/css" href="/rab-project/dev/ext-3.4.1/resources/css/ext-all.css" />
        <link rel="stylesheet" type="text/css" href="/rab-project/dev/css/app-theme.css?v=<?php echo @filemtime(__DIR__ . '/../css/app-theme.css') ?: time(); ?>" />
</head>
	<body>
  <script type="text/javascript" src="/rab-project/dev/js-ext/ux/CheckColumn.js"></script>
  <script type="text/javascript" src="/rab-project/dev/js/m.user.system.js?v=<?php echo @filemtime(__DIR__ . '/../js/m.user.system.js') ?: time(); ?>"></script>
  <script type="text/javascript">
    document.getElementById('menu').innerHTML='<?php echo $_SESSION["linkMenu"] ?>';
    var formAccess = '<?php echo $_SESSION["FormAccess"] ?>';
    var UserCurrId = '<?php echo $_SESSION["user_id"] ?>';
  </script>
	</body>
</html>
