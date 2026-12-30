<?php
/**
    Document        : Master User Role
    Created on      : Nov 22, 2026
    Author          : System Agent
    Description     : Dynamic User Role & Access Matrix Management
    File related    : - roleCRD.php (CRUD Backend)
                      - m.user.role.js (ExtJS UI)
*/
include __DIR__ . "/../php-func/user.valid.php";
include __DIR__ . "/../includes/many-template-icn.php";
?>
<!DOCTYPE html>
<html>
    <head>
      
      <title id="page-title">User Role & Access Matrix</title>
      <link rel="stylesheet" type="text/css" href="../ext-3.4.1/resources/css/ext-all.css" />
        <link rel="stylesheet" type="text/css" href="../css/app-theme.css?v=<?php echo @filemtime(__DIR__ . '/../css/app-theme.css') ?: time(); ?>" />
</head>
    <body>
      <script type="text/javascript" src="/rab-project/dev/js-ext/ux/CheckColumn.js"></script>
      <script type="text/javascript" src="/rab-project/dev/js/m.user.role.js?v=20261222b"></script>
      <script type="text/javascript">
        document.getElementById('menu').innerHTML='<?php echo $_SESSION["linkMenu"] ?>';
        var formAccess = '<?php echo $_SESSION["FormAccess"] ?>';
        var UserCurrId = '<?php echo $_SESSION["user_id"] ?>';
      </script>
  </body>
</html>
