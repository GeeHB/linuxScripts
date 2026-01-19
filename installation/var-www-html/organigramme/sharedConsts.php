<?php
// -----------------------------------------------------------------------------------------------------
// --
// --	Fichier :   sharedConsts.php
// --
// --	Auteur :    JHB
// --
// --	Date :      22/03/2018
// --
// --	Version :   3.1.5
// --
// --   Description :   Constantes pour l'application 'organigramme'
// --
// -----------------------------------------------------------------------------------------------------

require_once('cookies.php');
require_once('ldapConsts.php');
require_once('smtpConsts.php');

//
// Mode DEBUG (valeur à "DEBUG")
//
#define("DEBUG_MODE", "1");
if (defined("DEBUG_MODE")){
    define("VERBOSE_MODE", "1");
}
else{
    // Mode verbeux
    //define("VERBOSE_MODE", "1");
}

//
// Constantes générales
//

// !!!
define("APP_ORGANIZATION_NAME", "Saint Martin d'Hères");

// Titre de la fenêtre
define("APP_MAIN_TITLE", "Organigramme Hiérarchique de la Mairie de Saint Martin d'Hères");
define ("FORM_EXPORT_LIST", "Liste des agents");

define ("APP_ORGANIGRAMME", "organigramme");

//  Décalage hiérachique dans la liste des directions
define("DIRECTION_OFFSET_COUNT", 4);

//
// Quelques pages & URL ...
//
define("PAGE_ORGCHART", "/index.php");                          // La page de garde
define("PAGE_LOGIN","/login.php");
define("PAGE_CALL_ASTERISK", "/callAsterisk.php");
define("PAGE_CONNECT_USER", "/connectUser.php");
define("PAGE_SERVICES_LIST", "/servicesList.php");

define("PAGE_AGENT_SUGGESTION","agentSuggestionList.php");

// Formulaires
define("FORM_FICHE_INDIVIDUELLE", "/forms/ficheIndividuelle.php");
define("FORM_FMP", "/forms/ficheMouvementPersonnel.php");
define("FORM_DEMANDE_PORTABLE", "/forms/demandePortable.php");
define("FORM_ARRIVEE_STAGIAIRE", "/forms/arriveeStagiaire.php");
define("FORM_EXPORT_ORG", "/forms/org2File.php");

// Boites modales


// Autres "sites" internes
//define("URL_ASTERISK_CALLNA", "http://10.33.0.10:1984/3pcc/CallNA/");
define("URL_ASTERISK_CALLNA", "http://ipbx.smh.fr:1984/3pcc/CallNA/");              // Accès à l'IPBx

//define("URL_LDAP2XML_GENERATOR", "http://10.33.6.2/ldap2XML/odsChart.php");
define("URL_LDAP2XML_GENERATOR", "http://ldap2file.smh.fr/ldap2XML/odsChart.php"); // Serveur de synchronisation 

// Couleurs
define("ORG_DG_DEF_COLOR", "#00919e");

// OU réservées
define("LDAP_OU_NAME_DGS", "Direction Générale des Services");
define("LDAP_OU_NAME_DGA", "DGA");
define("LDAP_OU_NAME_ADMIN", "Administration");


define("SERVICE_ADMINISTRATION", "Administration");

// Prefixe pour les matricules
define("MATRICULE_PREFIXE", "s");     // A ne pas commenter
define("MATRICULE_LONGUEUR", 5);

//
// Ligne(s) de commande(s)
//
define("CMD_RELOAD", "reload");

define("CMD_AGENT", "agent");          // Nom de(s) agent(s) à rechercher
define("CMD_SOURCE", "source");        // Source des données (organigramme)
define("CMD_SHOWUSERS", "users");      // Affichage des agents (arborescence des services)

define("CMD_LOGIN", "login");          // Login et mode de passe de l'agent
define("CMD_PWD", "pwd");

define("CMD_OU", "ou");

define("CMD_DIRECTION", "direction");
define("CMD_SERVICE", "service");

define("CMD_CALL_FROM", "from");       // Appel tel.
define("CMD_CALL_TO", "to");
define("CMD_CALL_TO_NAME", "toName");

define("CMD_CALLTYPE", "callType");     // Type d'appel d'une page
define("CMD_ID", "id");
define("CMD_FUNCTION","function");
define("CMD_ADD_ADDRESS","address"); 

// Pour la génération de fichier ODS/CSV
//
define("CMD_ALL_AGENTS", "allagents");
define("CMD_DIRECTION_NAME", "dirname");
define("CMD_OUTPUT_FILE_NAME", "filename");
define("CMD_SHOW_ALL_MANAGERS", "showAllManagers");
define("CMD_SHOW_DETAILS", "showDetails");
define("CMD_MULTIPLE_TABS", "multipleTabs");
define("CMD_DEST_EMAIL", "email");
define("CMD_FILE_FORMAT", "format");

define("DEF_OUTPUT_FILE_NAME", "organigramme");

// Quelques extensions
define("EXT_CSV", "csv");
define("EXT_ODS", "ods");
define("EXT_JS", "js");

//
// Scripts JS de données
//

// Dossier contenant les fichiers de scripts (chemin relatif à la racine du service www)
//
define("SCRIPT_PATH", "js/datas");
define("SCRIPT_FOLDER", "/var/virtualhost/organigramme.smh.fr/www/js/datas");   // ... complet
define("SCRIPT_FOLDER_DEV", "/var/www/html/organigramme/js/datas");

// Fichier de script par défaut
define("SCRIPT_DEF_CONTAINER", "[Saint Martin d'Hères]");
define("SCRIPT_DEF_FILE", "annuaire");

// Les remplacements
//
define("SCRIPT_REPLACEMENT_COLOR", "primitives.common.Colors.Blue");
define("SCRIPT_REPLACEMENT_LINE", "primitives.common.LineType.Dotted");

// Lien(s) entre les agents sur plusieurs postes
//
define("SCRIPT_JOBS_COLOR", "primitives.common.Colors.Blue");
define("SCRIPT_JOBS_ARROW", "primitives.common.ConnectorShapeType.BothWay");
define("SCRIPT_JOBS_LINE", "primitives.common.LineType.Solid");
define("SCRIPT_JOBS_PLACEMENT", "primitives.common.ConnectorPlacementType.Offbeat");       // Straight

// Quelques retours
//

define("RET_JSON_CODE_KEY", "codeRetour");
define("RET_JSON_ERROR_MESSAGE_KEY", "messageErreur");

define("RET_AUTH_OK", 0);	

define("RET_KO_SERVER_ERROR", 1);
define("RET_KO_SERVER_ERROR_MSG", "Impossible de se connecter au serveur");

define("RET_KO_INVALID_PARAMETERS", 2);
define("RET_KO_INVALID_PARAMETERS_MSG", "Paramètres invalides");

define("RET_KO_INVALID_CREDENTIALS", 3);
define("RET_KO_INVALID_CREDENTIALS_MSG", "Identifiant ou mot de passe invalide");

define("RET_KO_NO_DATA_FOR_USER", 4);
define("RET_KO_NO_DATA_FOR_USER_MSG", "Pas de données pour l'agent, ou fiche agent incomplète");

define("RET_KO_ALLOCATION", 5);
define("RET_KO_ALLOCATION_MSG", "Erreur d'allocation mémoire");

define("RET_KO_UNKNOWN_ERROR", 999);


// Status d'un agent (attribut smhStatus)
//
define("AGENT_STATUS_MANAGER",1);            // L'agent est un manager ...
define("AGENT_STATUS_NA",2);                 // Agent non affecté
define("AGENT_STATUS_SPLIT_ACCOUNT",4);      // L'agent est sur plusieurs postes et celui-ci n'est pas le principal
define("AGENT_STATUS_ORG_ADMIN_ACCOUNT",8);  // Compte à usage interne
define("AGENT_STATUS_NOT_A_REAL_MANAGER",16);// L'agent n'est pas le véritable N+1
define("AGENT_STATUS_NOT_AN_AGENT",32);      // Compte non humain (ne doit pas apparaitre dans l'organigramme)
define("AGENT_STATUS_STAGIAIRE",64);         // Stagiaire
define("AGENT_STATUS_VACANT",128);           // Le poste est vacant

//
// LOGS
//

// Dossier de log (doit être crée à l'installation)
define("LOG_FOLDER", "/var/virtualhost/organigramme.smh.fr/log");

// Nom des 2 fichiers
define("LOG_ERROR", "erreur.log");
define("LOG_INF", "info.log");

//
// Photos & Logos
//

// Images
//
define("IMAGES_PATH", "/images");
define("IMAGES_CITY_LOGO", "logo-egw.png");     // Logo à utiliser sur les formulaires

// Photos des agents
//
// define("PHOTOS_FOLDER", "/var/www/html/images/photos");
//define("PHOTOS_FOLDER", "/var/virtualhost/organigramme.smh.fr/www/images/photos");

define("PHOTOS_PATH", "/images/photos");
define("PHOTOS_DEFAULT", "nophoto.png");
define("PHOTOS_ICON_LIST_SIZE", 24);

//
// Constantes générales
//

// Durée d'une session en sec. (doit être identique à la valeur session.gc_maxlifetime de php.ini)
define("SESSION_DURATION", 28800);
//define("SESSION_DURATION", 5);

// Nombre maximal de résultat d'une recherche via AJAX
define("MAX_AJAX_RESULT", 10);

// Delai (en ms) avant fermeture d'un onglet
define("DELAY_PAGE_AUTOCLOSE", 10000);

// Appel d'Asterisk pour la mise en relation de 2 num.
define("DELAY_PAGE_CALL_ASTERISK", 1000);

// Valeurs par défaut
define("DEFAULT_DIRECTION","-- Nom de la direction --");
define("DEFAULT_SERVICE","-- Nom du service --");
define("DEFAULT_MANAGER","-- Nom du responsable --");

// Poste vacant
define("STR_POSTE_VACANT", "Poste vacant");

define("STR_AGENTS", "Agents");

?>