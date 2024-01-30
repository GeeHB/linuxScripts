/* -----------------------------------------------------------------------------------------------------
// --
// --	Fichier :   cookies.js
// --
// --	Auteur :    JHB
// --
// --	Date :      15/03/2012
// --
// --	Version :   3.3.1
// --
// --   Description :  Cookies de l'application
// --
// -----------------------------------------------------------------------------------------------------*/


// Définition des cookies
//
const COOKIE_ANONYME = "smhAnonyme";                // Savoir si l'organigramme est en mode anonyme ou pas
const COOKIE_USER_ACL = "smhUserACL";               // Droits du compet
const COOKIE_USER_DN = "smhUserDN";
const COOKIE_USER_UID = "smhUserUID";               // Login de l'utilisateur
const COOKIE_USER_NAME = "smhUserName";             // Nom complet de l'utilisateur
const COOKIE_USER_FIRST_NAME = "smhUserFirstName";  // Prénom de l'utilisateur
const COOKIE_USER_SURNAME = "smhUserSurname";       // Nom de famille de l'utilisateur
const COOKIE_USER_TITLE = "smhTitle";               // Titre de l'agent
const COOKIE_USER_PHONE = "smhUserNumber";          // Numero de poste de l'utilisateur
const COOKIE_USER_MAIL = "smhUserMail";             // Adresse e-mail de l'utilisateur
const COOKIE_USER_SERVICE = "smhUserService";       // Service de l'utilisateur
const COOKIE_USER_DIRECTION = "smhUserDirection";   // Direction de l'utilisateur
const COOKIE_USER_FAX = "smhUserFax";                  // Fax de l'utilisateur
const COOKIE_USER_PHOTO = "smhUserPhoto";           // Photo de l'utilisateur
const COOKIE_USER_POSTE = "smhUserPoste";           // Poste de l'utilisateur
const COOKIE_USER_DESCRIPTION = "smhUserDescription";   // Description de poste de l'utilisateur
const COOKIE_MANAGER_NAME = "smhManagerName";       // Nom du responsable
const COOKIE_MANAGER_MAIL = "smhManagerMail";       // Adresse e-mail du responsable
const COOKIE_DISPLAY_MODE = "smhDisplayMode";        // Règles d'affichage

//const COOKIE_USER_SITE = smhUserSite";             // Adresse du site
//const COOKIE_USER_GRADE = smhUserGrade";           // Titre de l'utilisateur

//
// Droits et type d'accès (cookie COOKIE_USER_ACL)
//

const SMH_NO_ACCESS = 0;                // Par défaut, aucun accès
const SMH_ACCESS_ALL = 0x0FFFFFFF;      // Tous les accès

// Accès
const SMH_ACCESS_ADMIN_FORMS = 1;       // Formulaires d'administration
const SMH_ACCESS_DATA_FORMS = 2;        // Formulaires pour la modification/correction des données
const SMH_ACCESS_USER_FORMS = 4;        // Gestion des agents

const SMH_MODIFIY_VISIBILITY = 512;     // Afficher/cacher des attributs (nom, prénom, ...)

// Visibilités
const SMH_VIEW_MOBILES = 1024;           // Autorisé à visualiser et appeler les mobiles
const SMH_VIEW_AGENT_DATAS = 2048;       // Accès aux données RH
const SMH_VIEW_STRUCT = 4096;            // Accès à la structure de l'arboresence (services/directions/ ...)
const SMH_VIEW_HIDDEN_PHONES = 8192;     // Visualisation des n° de tel. masqués

//
// Modes d'affichage (cookie COOKIE_DISPLAY_MODE)
//

const SMH_MODE_HIDE_NAMES = 1;              // Mode "anonyme"
const SMH_MODE_SHOW_EMPLOYEE_NUMBER = 2;    // Numéro de matricule
const SMH_MODE_SHOW_HIDDEN_PHONES = 4;      // Affichage des numéros de tel. masqués
const SMH_MODE_FULL_SIZE=  8;               // Affichage maximisé
const SMH_MODE_VERTICAL = 16;               // Affichage vertical


//
// Fonctions
//

// Recherche d'un cookie
//
function _getCookieByName(cName) {
    var name = cName + "=";
    var decodedCookie = decodeURIComponent(document.cookie);
    var ca = decodedCookie.split(';');
    for(var i = 0; i <ca.length; i++) {
        var c = ca[i];
        while (c.charAt(0) == ' ') {
            c = c.substring(1);
        }
        if (c.indexOf(name) == 0) {
            // Trouvé => je retourne sa valeur
            return c.substring(name.length, c.length);
        }
    }
    
    // Non trouvé
    return "";
}

// Valeur entière ...
//
function _getCookieByNameNum(cName){
    var sValue = _getCookieByName(cName);
    if (sValue.length == 0){
        // Non trouvé ou erreur ...
        return 0;
    }

    // Conversion en num.
    return parseInt(sValue);
}

// Vérification qu'un droit (bit) est positionné dans le cookie
//
function checkSingleBit(cookie, right){
    // Le cookie doit exister
    var bits = _getCookieByNameNum(cookie);
    
    if (bits == 0 || 
        bits == "NaN"){   // Mauvais format
        // Forcément non !
        return false;
    }
    
    return (0 != (bits & right));
}

// Quelques alias ...
//
function checkACL(right){
    return checkSingleBit(COOKIE_USER_ACL, right);
}

function hasTheRight(right){
    return checkSingleBit(COOKIE_USER_ACL, right);
}

// Effacement de tous les cookies
function clearApplicationCookies(){
    var expirationString = "=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;";
    
    document.cookie = COOKIE_USER_UID + expirationString;
    document.cookie = COOKIE_USER_ACL + expirationString;
    document.cookie = COOKIE_USER_DN + expirationString;
    document.cookie = COOKIE_USER_NAME + expirationString;
    document.cookie = COOKIE_USER_FIRST_NAME + expirationString;
    document.cookie = COOKIE_USER_SURNAME + expirationString;
    document.cookie = COOKIE_USER_PHONE + expirationString;
    document.cookie = COOKIE_USER_MAIL + expirationString;
    document.cookie = COOKIE_USER_SERVICE + expirationString;
    document.cookie = COOKIE_USER_DIRECTION + expirationString;
    document.cookie = COOKIE_USER_FAX + expirationString;
    document.cookie = COOKIE_USER_PHOTO + expirationString;
    document.cookie = COOKIE_USER_POSTE + expirationString;
    document.cookie = COOKIE_USER_DESCRIPTION + expirationString;
    document.cookie = COOKIE_MANAGER_NAME + expirationString;
    document.cookie = COOKIE_MANAGER_MAIL + expirationString;
    document.cookie = COOKIE_DISPLAY_MODE + expirationString;
    
    //document.cookie = "COOKIE_USER_SITE=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;";
    //document.cookie = "COOKIE_USER_GRADE=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;";
}