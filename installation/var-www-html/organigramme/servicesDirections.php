<?php
// -----------------------------------------------------------------------------------------------------
// --
// --	Fichier :   servicesDirections.php
// --
// --	Auteur :    JHB
// --
// --	Date :      22/01/2018
// --
// --	Version :   2.1.1
// --
// --   Description : Méthodes et fonctions pour la gestion des listes de directions et de services
// --
// --
// --	Appel	:	pas d'appel direct ...
// --    
// --
// -----------------------------------------------------------------------------------------------------

require_once("ldapConnection.php");

// Liste des directions
//
//      retourne un tableau associatif :
//          $getDN = true => {[nom de la direction] = dn de la direction}
//          $getDN = false => {nom de la direction}
//
function _getDirections($getDN=true, $addDGA = false){
    $dirList = array();    
    $dataServer = new ldapConnection(LDAP_DATA_HOST, LDAP_DATA_USER_DN, LDAP_DATA_USER_PWD);    
    if ($dataServer->connect()){                   
        // Recherche des ou ayants "Direction" dans leur description
        $baseFilter="(&(objectClass=organizationalUnit)(!(ou=Administration))";
        if ($addDGA === true){
            $baseFilter=$baseFilter."(|(description=Direction Générale*)(description=CCAS*)))";
        }else{
            $baseFilter=$baseFilter."(|(description=Direction*)(description=CCAS*)))";
        }

        $attributes = array("description");
        $searchRes = $dataServer->search(LDAP_DATA_BASE_DN, $baseFilter, $attributes, true);
        $datas = $dataServer->getEntries($searchRes);
        for($index=0; $index<$datas["count"]; $index++){
            // Extraction de l'uid
            $dn = $datas[$index]["dn"];
            if ($getDN){
                $dirList[$datas[$index]["description"][0]] = $dn;
            }
            else{
                array_push($dirList, $datas[$index]["description"][0]);
            }
        }

        // Tri ...
        if ($getDN){
            ksort($dirList);
        }
        else{
            sort($dirList);
        }
    }

    // Retour de la liste ordonnée
    return $dirList;
}

?>