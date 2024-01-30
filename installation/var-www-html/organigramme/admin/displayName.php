<?php
// -----------------------------------------------------------------------------------------------------
// --
// --	Fichier :   displayName.php
// --
// --	Auteur :    JHB
// --
// --	Date :      21/12/2017
// --
// --	Version :   1.1.3
// --
// --   Description : Nettoyage des attributs displayName
// --
// --	Appel	:	{serveur}/admin/displayName.php
// --    
// -----------------------------------------------------------------------------------------------------

set_include_path("../");
// set_include_path("/var/www/html/organigramme");
// set_include_path("/var/virtualhost/organigramme.smh.fr/www");

require('sharedConsts.php');
require('ldapConnection.php');	
require('logManager.php');

// Constantes
//
//

//
// Point d'entrée
//

$logs = new logManager("displayName.php", LOG_FOLDER, LOG_INF);

$dataServer = new ldapConnection(LDAP_DATA_HOST, LDAP_DATA_ADMIN_DN, LDAP_DATA_ADMIN_PWD);

// Tous les comptes pour lesquels displayName est renseigné
if ($dataServer->connect()){           
       
    $logs->add("Connexion au serveur de ".LDAP_DATA_HOST);
    
    $filter="(&(objectClass=person)(displayName=*))";
    $attributes = array("cn", "uid", "displayName");
    $searchRes = $dataServer->search(LDAP_DATA_BASE_DN, $filter, $attributes);
    $datas = $dataServer->getEntries($searchRes);
    for($index=0; $index<$datas["count"]; $index++){
        
        // Si le CN et le displayName sont identiques alors on peut supprimer le displayName
        //
        //echo "cn : ".$datas[$index]["cn"][0]."   displayName : ".$datas[$index]["displayname"][0]."</br>";
        if (0 == strcmp(strtoupper($datas[$index]["cn"][0]),strtoupper($datas[$index]["displayname"][0]))){
            
            $value["displayName"] = array();
            
            // Mise à jour LDAP
            $dn = $datas[$index]["dn"];
            //echo "dn : ".$dn."</br>";
            if ($dataServer->modify($dn,$value) == false){
                $logs->error("Impossible de supprimer l'attribut displayName pour ".$dn);
            }else{
                $logs->add("Retrait de l'attribut displayName pour ".$dn);
            }
        }        
    }
}
else{
    if ($debug==true){
        $logs->error("Impossible de se connecter au serveur ").LDAP_DATA_HOST;
    }else{
        $logs->error("Impossible de se connecter au serveur ".LDAP_AUTH_HOST);
    }
}
?>  