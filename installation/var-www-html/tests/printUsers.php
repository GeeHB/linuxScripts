<?php
// -----------------------------------------------------------------------------------------------------
// --
// --	Fichier :   printUsers.php
// --
// --	Auteur :    JHB
// --
// --	Date :      09/10/2017
// --
// --	Version :   1.0.1
// --
// --   Description : Remplissage de la liste des utilisateurs papercut
// --
// --
// --	Appel	:	{serveur}/tests/printUsers.php
// --    
// --
// -----------------------------------------------------------------------------------------------------

require_once('ldapConnection.php');	

//
// Quelques constantes
//
define("LDAP_AUTH_HOST", "10.33.0.17");
define("LDAP_AUTH_BASE_DN", "ou=Users,dc=ville-st-martin-dheres,dc=fr");

// Compte "admin" avec des droits d'ajout/modification
define("LDAP_AUTH_ADMIN_DN", "cn=admin,dc=ville-st-martin-dheres,dc=fr");
define("LDAP_AUTH_ADMIN_PWD", "g@l@xie38400");

// Groupe LDAP à remplir
define("LDAP_PAPERCUT_GROUP", "cn=papercut,ou=Groups,dc=ville-st-martin-dheres,dc=fr");

define("LDAP_AGENT_UID_ATTR", "uid");
define("LDAP_PAPERCUT_MEMBER_ATTR", "memberUid");   

// Connexion au serveur
$ldapServer = new ldapConnection(LDAP_AUTH_HOST, LDAP_AUTH_ADMIN_DN, LDAP_AUTH_ADMIN_PWD);  
if ($ldapServer->connect()){           
       
    $agents = array();

    // Liste de tous les agents autorisés à imprimer
    //
    $filter="(&(objectClass=posixAccount)(sn=*)(accountStatus=active)(mail=*@saintmartindheres.fr)(telephoneNumber=*))";
    $attributes = array(LDAP_AGENT_UID_ATTR);
    $searchRes = $ldapServer->search(LDAP_AUTH_BASE_DN, $filter, $attributes);
    $datas = $ldapServer->getEntries($searchRes);
    for($index=0; $index<$datas["count"]; $index++){
        array_push($agents, $datas[$index][LDAP_AGENT_UID_ATTR][0]);
    }
    
    // Retrait des doublons sur la base de l'uid
    $value[LDAP_PAPERCUT_MEMBER_ATTR]=array_unique($agents);

    // Mise à jour du groupe
    $ldapServer->modify(LDAP_PAPERCUT_GROUP, $value);
}
?>  