<?php
// -----------------------------------------------------------------------------------------------------
// --
// --	Fichier :   cookies.php
// --
// --	Auteur :    JHB
// --
// --	Date :      12/03/2018
// --
// --	Version :   3.1.2
// --
// --   Description :   Cookies de l'application
// --
// -----------------------------------------------------------------------------------------------------

//
// Définition des cookies
//

define("COOKIE_USER_ACL", "smhUserACL");               // Droits du compte
define("COOKIE_USER_DN", "smhUserDN");
define("COOKIE_USER_UID", "smhUserUID");               // Login de l'utilisateur
define("COOKIE_USER_NAME", "smhUserName");             // Nom complet de l'utilisateur
define("COOKIE_USER_FIRST_NAME", "smhUserFirstName");  // Prénom de l'utilisateur
define("COOKIE_USER_SURNAME", "smhUserSurname");       // Nom de famille de l'utilisateur
define ("COOKIE_USER_TITLE", "smhTitle");              // Titre de l'agent
define("COOKIE_USER_PHONE", "smhUserNumber");          // Numero de poste de l'utilisateur
define("COOKIE_USER_MAIL", "smhUserMail");             // Adresse e-mail de l'utilisateur
define("COOKIE_USER_SERVICE", "smhUserService");       // Service de l'utilisateur
define("COOKIE_USER_DIRECTION", "smhUserDirection");   // Direction de l'utilisateur
define("COOKIE_USER_FAX", "smhUserFax");                  // Fax de l'utilisateur
define("COOKIE_USER_PHOTO", "smhUserPhoto");            // Photo de l'utilisateur
define("COOKIE_USER_POSTE", "smhUserPoste");           // Poste de l'utilisateur
define("COOKIE_USER_DESCRIPTION", "smhUserDescription");   // Description de poste de l'utilisateur

define("COOKIE_MANAGER_NAME", "smhManagerName");       // Nom du responsable
define("COOKIE_MANAGER_MAIL", "smhManagerMail");       // Adresse e-mail du responsable

define("COOKIE_DISPLAY_MODE", "smhDisplayMode");        // Règles d'affichage

//define("COOKIE_USER_SITE", "smhUserSite");             // Adresse du site
//define("COOKIE_USER_GRADE", "smhUserGrade");           // Titre de l'utilisateur

//
// Droits et type d'accès (cookie COOKIE_USER_ACL)
//

define("SMH_NO_ACCESS", 0);                // Par défaut, aucun accès
define("SMH_ACCESS_ALL", 0x0FFFFFFF);      // Tous les accès

// Accès
define("SMH_ACCESS_ADMIN_FORMS", 1);       // Formulaires d'administration
define("SMH_ACCESS_DATA_FORMS", 2);        // Formulaires pour la modification/correction des données
define("SMH_ACCESS_USER_FORMS", 4);        // Gestion des agents

define("SMH_MODIFIY_VISIBILITY", 512);     // Afficher/cacher des attributs (nom, prénom, ...)

// Visibilités
define("SMH_VIEW_MOBILES", 1024);           // Autorisé à visualiser et appeler les mobiles
define("SMH_VIEW_AGENT_DATAS", 2048);       // Accès aux données RH
define("SMH_VIEW_STRUCT", 4096);            // Accès à la structure de l'arboresence (services/directions/ ...)
define("SMH_VIEW_HIDDEN_PHONES", 8192);     // Visualisation des n° de tel. masqués

//
// Modes d'affichage (cookie COOKIE_DISPLAY_MODE)
//

define("SMH_MODE_HIDE_NAMES", 1);               // Mode "anonyme"
define("SMH_MODE_SHOW_EMPLOYEE_NUMBER", 2);     // Numéro de matricule
define("SMH_MODE_SHOW_HIDDEN_PHONES", 4);       // Affichage des numéros de tel. masqués
define("SMH_MODE_FULL_SIZE", 8);                // Affichage maximisé
define("SMH_MODE_VERTICAL", 16);                // Affichage vertical


//
// Fonction partagées
//

// Vérification qu'un droit (bit) est positionné dans un cookie
function checkSingleBit($cookieName, $right){
    // Le cookie doit exister
    if (!isset($_COOKIE[$cookieName])){
        return false;
    }

    // Le bit est-il positionné ?
    return (0 != ($_COOKIE[$cookieName] & $right));
}

// Ajout d'un droit ou d'un ensemble de droits
function add2ACL($value, ...$newRights){
    $newValue = $value;
    foreach ($newRights as $right) {
        $newValue = ($newValue|$right);
    }
    return $newValue;
}

// Retrait d'un droit ou d'un ensemble de droits
function removeFromACL($value, $rights){
    $toRemove = ($value&$rights);
    return (($toRemove>0)?($value-$toRemove):$value);    
}

// Un droit est-il postitionné ?
function hasTheRight($right){
    return checkSingleBit(COOKIE_USER_ACL, $right);
}

?>
