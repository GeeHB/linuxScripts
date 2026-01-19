<?php
// -----------------------------------------------------------------------------------------------------
// --
// --	Fichier :   servicesList.php
// --
// --	Auteur :    JHB
// --
// --	Date :      22/01/2018
// --
// --   Description :   Liste des services d'une direction donnée
// --
// --   Appel : {serveur}/servicesList.php?ou=[DN de la direction]{&service=[nom du service courant]}
// --
// -----------------------------------------------------------------------------------------------------

/*
set_include_path("/var/www/html/organigramme");
set_include_path("/var/www/html/shared");
*/

require('sharedConsts.php');
require('ldapConnection.php');	

// Récupération des paramètres
//
$dn = "";
$service = "";
if (isset($_POST[CMD_OU])){
    $dn = $_POST[CMD_OU];
}
else{
    // juste pour les tests ...
    if (isset($_GET[CMD_OU])){
        $dn = $_GET[CMD_OU];
    }   
}

if (isset($_POST[CMD_SERVICE])){
    $service = $_POST[CMD_SERVICE];
}
else{
    // juste pour les tests ...
    if (isset($_GET[CMD_SERVICE])){
        $service = $_GET[CMD_SERVICE];
    }   
}

if (strlen($dn)>0){
    $svcList = array();
        
    // Récupération des services dépendants de cette direction
    $dataServer = new ldapConnection(LDAP_DATA_HOST, LDAP_DATA_USER_DN, LDAP_DATA_USER_PWD);    
            
    if ($dataServer->connect()){           
        
        //  Les "sous" services et "sous directions
        //$filter="(&(objectClass=organizationalUnit)(|(description=Cellule*)(description=Service*)(description=Direction*)))";
        
        // Toutes les "sous" ou
        $filter="(&(objectClass=organizationalUnit))";
        
        $attributes = array("description");
        $searchRes = $dataServer->search($dn, $filter, $attributes, false);
        $datas = $dataServer->getEntries($searchRes);
        
        for($index=0; $index<$datas["count"]; $index++){
            if (strpos($datas[$index]["description"][0], "Direction") === 0){
                array_push($svcList, SERVICE_ADMINISTRATION);
            }
            else{
                array_push($svcList, $datas[$index]["description"][0]);  
            }
        }

        // Tri ...
        $svcList=array_unique($svcList);
        sort($svcList);
            
        // Remplissage de la liste
        //
        echo "<option>".DEFAULT_SERVICE."</option>\n";
        for($index=0; $index<count($svcList);$index++){
            echo "<option";
            if ($svcList[$index] == $service){
                echo " selected ";
            }
            echo ">".$svcList[$index]."</option>\n";
        }
    ?>         
    <?php
    }
}
?>