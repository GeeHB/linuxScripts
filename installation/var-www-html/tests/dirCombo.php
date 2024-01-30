<?php
// -----------------------------------------------------------------------------------------------------
// --
// --	dirCombo.php
// --
// --	Auteur : JHB
// --
// --	Date : 15/12/2017
// --
// --	Version : 1.0.1
// --
// --   Description : Liste des services et directions
// --
// --   Appel : Fichier inclus
// --
// -----------------------------------------------------------------------------------------------------

set_include_path("/var/www/html/organigramme");

require_once('sharedConsts.php');
require_once('ldapConnection.php');

require('smhCombo.php')

?>
<html>
<?php
    //
    //	Point d'entrée de la page
    //

    // On commence par se connecter à LDAP
    $lServer = new ldapConnection(LDAP_DATA_HOST, LDAP_DATA_USER_DN, LDAP_DATA_USER_PWD);
    if ($lServer->connect() === false)
    {
        return;
    }

    // Mon arbre avec sa racine
    $directionsTree = Array();
    $leaf = new smhComboLeaf(1, SCRIPT_DEF_CONTAINER, LDAP_DATA_BASE_ADMIN_DN);
    array_push($directionsTree, $leaf);
    
    // Génération de l'arbre complet
    $directionsTree = _smhComboBrowseLDAP($lServer, $directionsTree, $leaf);
?>
<head>
    <title>Administration de l'annuaire</title>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <script src="https://use.fontawesome.com/da0ab7e768.js"></script>
    <link rel="stylesheet" type="text/css" href="../organigramme/css/smhCombo.css" />
    <script src="../organigramme/js/smhCombo.js"></script>
    <script type="text/javascript">
<?php  
        // Génération du tableau avec les ou des services et directions
        echo "\tvar directions = [";
        $max = count($directionsTree)-1;
        for($index=0; $index<=$max; $index++)
        {
            $leaf = $directionsTree[$index];
            //echo "{file: \"".$leaf->checkedFilename()."\"}";
            echo "\"".$leaf->checkedFilename()."\"";
            if ($index < $max)
            {
                echo ",";
            }
        }
        
        echo "]\n\n";

?>
        /* Initialisation de la liste */
        function smhComboInit(){
            smhComboHideElements();
            smhComboSetTitle(null);

            smhComboSetFileName("dosi");
        }
    </script>
</head>
<body onload="smhComboInit();">
    <div>Salut</div>
    <!-- La "comboBox" -->
    <div class="smhDirCombo" style="width:525px;">
        <!-- Zone de titre -->
        <div class="smhDirTitle" title="Services et Directions" onclick="smhComboShowList(true);">Liste</div>
        <!-- Liste déroulante (par défaut cachée) -->
        <div class="smhDirPopUp">
<?php   
    // Génération du code HTML pour l'arboresence
    $maxIndex = Count($directionsTree);
    for ($index=0; $index<$maxIndex; $index++){
        $index = _smhComboPrintLeaf($directionsTree, $index, $maxIndex, 1, true);
    }
?>
        </div>

        <!-- Fond transparent pour "réceptionner" les clicks en dehors de la popup-->
        <div class="smhComboBackGround" onClick="smhComboShowList(false);"/>    
    </div>
</body>
</html>

