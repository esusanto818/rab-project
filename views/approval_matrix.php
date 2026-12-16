<?php
    /*
    Document        : Matriks Approval
    Description     : Approval Matrix untuk workflow berjenjang (WA & Desktop)
    File related    : - js/approval_matrix.js
                      - php-crud/approval_matrixCRD.php
    Pattern         : Based on views/fiscalconfig.php
    */
    include "../php-func/user.valid.php";
    include('../includes/many-template-icn.php');
?>
<html>
    <head>
        <title id="page-title">MATRIKS APPROVAL</title>
        <script type="text/javascript">
            window.formAccess = <?php echo json_encode(intval($_SESSION["FormAccess"] ?? 0)); ?>;
        </script>
        <link rel="stylesheet" type="text/css" href="../css/app-theme.css?v=<?php echo @filemtime(__DIR__ . '/../css/app-theme.css') ?: time(); ?>" />
    </head>
    <body>
        <div id="divMainGrid"></div>
        <div id="approvalDtlContainer" class="detail-panel-container" style="display:none"></div>
        <div id="editorWdw" class="clsModalWdw" style="z-index:100; max-height: 100%">
          <div id="black_overlay"></div>
          <div id="editorForm">
            <div id="editorFormHeader">
              <a id="cancelEdit" class="form-close-x" href="#" onclick="editWdwClose()"><i class="material-icons md-18 greyred">close</i></a>
              <div id="editorFormHeaderMenu">
                <div id="menuForm">
                  <a id="discardEdit" class="form-button red-form-button" href="#" onclick="editWdwClose()">Discard</a>
                  <a id="saveEdit" class="form-button green-form-button" href="#">Save</a>
                </div>
              </div>
              <div id="editorFormHeaderText"></div>
            </div>
            <div id="editorFormMain"></div>
          </div>
        </div>
        <div id="popWdw" class="clsModalWdw" style="z-index:400; display:none; position: absolute">
          <div id="popWdwOverlay"></div>
          <div id="popWdwMain" class="popColor">
            <div id="popWdwTxt" class="popFontColor"></div>
            <div id="popMenuForm" class="popBorderColor">
              <a id="popOK" class="pop-form-button white-form-button" href="#">OK</a>
              <a id="popCancel" class="pop-form-button red-form-button" style="margin-right: 10px; display: none" href="#" onclick="popWdwClose()">Cancel</a>
            </div>
          </div>
        </div>
    </body>
    <script type="text/javascript" src="/rab-project/dev/js/approval_matrix.js"></script>
    <script type="text/javascript">
        document.getElementById('menu').innerHTML = <?php echo json_encode($_SESSION["linkMenu"] ?? ''); ?>;
        document.getElementById("mainHeaderText").innerHTML = "Matriks Approval <em>Berjenjang</em>";
    </script>
</html>