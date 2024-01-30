<?php

set_include_path("/var/www/html");

require('sharedConsts.php');
require('ldapConnection.php');	

$login = "j.henrybarnaudiere";
$pwd = "Capucine_5800";

// Génération du DN	
$userDN= "uid=".$login.",".LDAP_AUTH_BASE_DN;
$lServer = new ldapConnection(LDAP_AUTH_HOST, $userDN, $pwd);
if ($lServer->connect())
{
    // Le mot de passe est correct, il  faut matenant se connecter au 
    $dataServer = new ldapConnection(LDAP_DATA_HOST, LDAP_DATA_USER_DN, LDAP_DATA_USER_PWD);
    if ($dataServer->connect())
    {
        if ($dataServer->isMemberOf($login, LDAP_ADMIN_GROUP))
        {
            echo("oui");
        }
        else
        {
            echo($dataServer->getLastError());
        }

        // Recherche de l'agent ...
        $filter="(&(objectClass=person)(uid=$login))";
        $attributes = array("cn", "telephoneNumber"/*, "smhCTISecret"*/);

        $baseDN = "ou=".LDAP_USERS_OU.",".LDAP_DATA_BASE_DN;
        $searchRes=$dataServer->search($baseDN, $filter, $attributes);
        $datas = $dataServer->getEntries($searchRes);

        //echo $datas[0]["dn"];
        echo $dataServer->getDN($datas);
    }
}

?>
