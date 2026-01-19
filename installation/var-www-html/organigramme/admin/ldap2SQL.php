<?php
// -----------------------------------------------------------------------------------------------------
// --
// --	Fichier :   ldap2SQL.php
// --
// --	Auteur :    JHB
// --
// --	Date :      12/03/2018
// --
// --	Version :   1.0.1
// --
// --   Description : Génération d'un fichier SQL contenant les utilisateurs d'un annuaire LDAP
// --
// --	Appel	:	{serveur}/ldap2SQL.php
// --    
// -----------------------------------------------------------------------------------------------------

require_once("ldapConnection.php");	


//
// Constantes
//

// Serveur LDAP
define("LDAP_DATA_HOST", "organigramme.smh.fr");

// Compte
define("LDAP_DATA_ADMIN_DN", "cn=admin,dc=smh,dc=fr");
define("LDAP_DATA_ADMIN_PWD", "g@l@xie38400");

// les agents sont situés dans les branches de l'arbre à partir de :
define("LDAP_DATA_BASE_DN", "ou=Maison Communale,ou=Users,dc=smh,dc=fr");


//
// Point d'entrée
//

// Variables globales

// Connexion au serveur LDAP
//
$ldapServer = new ldapConnection(LDAP_DATA_HOST, LDAP_DATA_ADMIN_DN, LDAP_DATA_ADMIN_PWD);
$baseDN=LDAP_DATA_BASE_DN;
        
if ($ldapServer->connect()){
       
    // Liste de tous les agents actifs ayant un mot de passe
    //
    $filter="(&(objectClass=person)(userPassword=*)(!(accountStatus=inactive)))";
    $attributes = array("uid","userPassword");
    $searchRes = $ldapServer->search($baseDN, $filter, $attributes);
    if ($searchRes == false){
        echo "<bold>Erreur</bold> Impossible d'effectuer la recherche";
        exit;
    }

    // Parcours de la liste des agents
    $datas = $ldapServer->getEntries($searchRes);
    for($index=0; $index<$datas["count"]; $index++){
        
        $uid = $datas[$index]["uid"][0];
        $pwd = $datas[$index]["userpassword"][0];
        $typePwd = "";

        // Type de cryptage pour la mot de passe
        $pos = strpos($pwd,"}");
        if ($pos !== false) {
            $typePwd = strtolower(substr($pwd, 1, $pos - 1));
            $pwd = substr($pwd, $pos+1);

            if (0 === strpos($typePwd, "md5")){
                $typePwd = "MD5-Password";
            } else {
                if (0 === strpos($typePwd, "ssha")){
                    $typePwd = "SSHA-Password";
                } else {
                    $typePwd = null;
                }
            }
            
            // Doit-on ajouter la ligne ?
            if ($typePwd != null){
                echo "insert into radcheck (username, attribute, op, value) values ('".$uid."', '".$typePwd."', ':=', '".$pwd."' );</br>";
            }
        }
        
    }   // for
}
else{
    echo "<bold>Erreur</bold> Impossible de se connecter au serveur ".LDAP_DATA_HOST;
}
?>  