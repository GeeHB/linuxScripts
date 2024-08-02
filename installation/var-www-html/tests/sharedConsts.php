<?php
// -----------------------------------------------------------------------------------------------------
// --
// --	Fichier :   sharedConsts.php
// --
// --	Auteur :    JHB
// --
// --	Date :      13/11/2017
// --
// --	Version :   2.2.1
// --
// --   Description :   Constantes de l'application 'organigramme'
// --
// -----------------------------------------------------------------------------------------------------

//
// Mode DEBUG (valeur à "DEBUG")
//
//define("DEBUG_MODE", "1");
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

// Titre de la fenêtre
define("APP_MAIN_TITLE", "Organigramme Hiérarchique de la Mairie de Saint Martin d'Hères");
define ("GEN_ODS_TITLE", "Export de la liste des agents");

define ("APP_ORGANIGRAMME", "organigramme");

//
// Quelques pages & URL ...
//
define("PAGE_ORGCHART", "/index.php");   // La page de garde
define("PAGE_LOGIN","/login.php");
define("PAGE_CALL_ASTERISK", "/callAsterisk.php");
define("PAGE_CONNECT_USER", "/connectUser.php");
define("PAGE_SERVICES_LIST", "/servicesList.php");

define("PAGE_AGENT_SUGGESTION","agentSuggestionList.php");

// Formulaires
define("PAGE_FICHE_INDIVIDUELLE", "/forms/ficheIndividuelle.php");
define("PAGE_FMP", "/forms/ficheMouvementPersonnel.php");
define("PAGE_DEMANDE_PORTABLE", "/forms/demandePortable.php");
define("PAGE_EXPORT_2_ODS", "/forms/org2File.php");

define("URL_MAIN_PAGE", "organigramme.annuaire.saintmartindheres.fr");       /* FQDN de l'application */
define("URL_ASTERISK_CALLNA", "http://10.33.0.10:1984/3pcc/CallNA/");   /* Accès à l'IPBx */

define("URL_LDAP2XML_GENERATOR", "http://10.33.6.2/ldap2XML/odsChart.php");

// Couleurs
define("ORG_DG_DEF_COLOR", "#00919e");

// OU réservées
define("LDAP_OU_NAME_DGS", "Direction Générale des Services");
define("LDAP_OU_NAME_DGA", "DGA");
define("LDAP_OU_NAME_ADMIN", "Administration");


define("SERVICE_ADMINISTRATION", "Administration");

//
// Cookies
//
define("COOKIE_YES", "1");

define("COOKIE_ANONYME", "0");                          // Savoir si l'organigramme est en mode anonyme ou pas
define("COOKIE_DRH_MEMBER", "smhDRHMember");            // Droit de type DRH
define("COOKIE_USER_DN", "smhUSerDN");
define("COOKIE_USER_UID", "smhUserUID");               // Login de l'utilisateur
define("COOKIE_USER_NAME", "smhUserName");             // Nom complet de l'utilisateur
define("COOKIE_USER_FIRST_NAME", "smhUserFirstName");  // Prénom de l'utilisateur
define("COOKIE_USER_SURNAME", "smhUserSurname");       // Nom de famille de l'utilisateur
define("COOKIE_USER_PHONE", "smhUserNumber");          // Numero de poste de l'utilisateur
define("COOKIE_VIEW_ALL", "smhViewAll");               // Droit de voir tous les numéros
define("COOKIE_USER_SITE", "smhUserSite");             // Adresse du site
define("COOKIE_USER_MAIL", "smhUserMail");             // Adresse e-mail de l'utilisateur
define("COOKIE_USER_GRADE", "smhUserGrade");           // Titre de l'utilisateur
define("COOKIE_USER_SERVICE", "smhUserService");       // Service de l'utilisateur
define("COOKIE_USER_DIRECTION", "smhUserDirection");   // Direction de l'utilisateur
define("COOKIE_USER_FAX", "userFax");                  // Fax de l'utilisateur
define("COOKIE_USER_PHOTO", "nophoto.png");            // Photo de l'utilisateur
define("COOKIE_USER_POSTE", "smhUserPoste");           // Poste de l'utilisateur
define("COOKIE_USER_DESCRIPTION", "smhUserDescription");   // Description de poste de l'utilisateur
define("COOKIE_MANAGER_NAME", "smhManagerName");       // Nom du responsable
define("COOKIE_MANAGER_MAIL", "smhManagerMail");       // Adresse e-mail du responsable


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

// Pour la génération de fichier ODT
define("CMD_DIRECTION_NAME", "dirname");
define("CMD_OUTPUT_FILE_NAME", "filename");
define ("DEF_FILE_NAME", "organigramme");
define("CMD_SHOW_ALL_MANAGERS", "showAllManagers");
define("CMD_SHOW_DETAILS", "showDetails");
define("CMD_MULTIPLE_TABS", "multipleTabs");
define("CMD_DEST_EMAIL", "email");

//
// Scripts JS de données
//

// Dossier contenant les fichiers de scripts (chemin relatif à la racine du service www
//
define("SCRIPT_PATH", "js/datas");
define("SCRIPT_FOLDER", "/var/www/html/js/datas");   // ... complet

// Fichier de script par défaut
define("SCRIPT_DEF_CONTAINER", "[Saint Martin d'Hères]");
define("SCRIPT_DEF_FILE", "annuaire");

define("SCRIPT_DEF_FILE_EXT", "js");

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
define("RET_JSON_MSG_KEY", "message");

define("RET_AUTH_OK", 0);	

define("RET_KO_INVALID_PARAMETERS", 1);
define("RET_KO_INVALID_PARAMETERS_MSG", "Paramètres invalides");

define("RET_KO_INVALID_CREDENTIALS", 2);
define("RET_KO_INVALID_CREDENTIALS_MSG", "Identifiant ou mot de passe invalide");

define("RET_KO_UNKNOWN_USER", 3);
define("RET_KO_UNKNOWN_USER_MSG", "Utilisateur inconnu");

define("RET_KO_UNKNOWN_ERROR", 999);

//
// Serveurs LDAP
//

// Serveur d'authentification
//
//define("LDAP_AUTH_HOST", "ldap.saintmartindheres.fr");
define("LDAP_AUTH_HOST", "10.33.0.17");
define("LDAP_AUTH_BASE_DN", "ou=Users,dc=ville-st-martin-dheres,dc=fr");

// Compte "admin" avec des droits d'ajout/modification
define("LDAP_AUTH_ADMIN_DN", "cn=admin,dc=ville-st-martin-dheres,dc=fr");
define("LDAP_AUTH_ADMIN_PWD", "g@l@xie38400");

// Serveur de données
//
define("LDAP_DATA_HOST", "10.33.13.14");
//define("LDAP_DATA_HOST", "localhost");
define("LDAP_DATA_BASE_DN", "ou=Users,dc=smh,dc=fr");
define("LDAP_DATA_BASE_GROUPS_DN", "ou=Groups,dc=smh,dc=fr");
define("LDAP_DATA_BASE_ADMIN_DN", "ou=DGS,ou=Maison Communale,ou=Users,dc=smh,dc=fr");

define("LDAP_OU","ou=");
define("LDAP_DOSI_OU","ou=DOSI");
define("LDAP_DGA_OU", "ou=DGA");
define("LDAP_CCAS_OU", "ou=CCAS");

// Compte "admin" avec des droits d'ajout/modification
define("LDAP_DATA_ADMIN_DN", "cn=admin,dc=smh,dc=fr");	// Utlisateur qui va effectuer les requetes
define("LDAP_DATA_ADMIN_PWD", "Zita");

// Compte "lecteur"
define("LDAP_DATA_USER_DN", "uid=lecteurLDAP,ou=Comptes Fonctionnels,ou=Users,dc=smh,dc=fr");	// Utlisateur qui va effectuer les requetes
define("LDAP_DATA_USER_PWD", "pwd38400");

// OU ...
define("LDAP_USERS_OU","Maison Communale");
define("LDAP_EXT_OU", "Exterieur");


// Groupe LDAP des utilisateurs ayant des droits DRH
define("LDAP_RH_ADMIN_GROUP", "organigrammeAccesDRH");
define("LDAP_RH_ADMIN_GROUP_DN", "cn=organigrammeAccesDRH,ou=Securite,ou=Groups,dc=smh,dc=fr");

// Status d'un agent (attribut smhStatus)
//
define("AGENT_STATUS_MANAGER",1);           // L'agent est un manager ...
define("AGENT_STATUS_NA",2);                // Agent non affecté
define("AGENT_STATUS_SPLIT_ACCOUNT",4);     // L'agent est sur plusieurs postes et celui-ci n'est pas le principal
define("AGENT_STATUS_ORG_ADMIN_ACCOUNT",8); // Compte à usage interne
define("AGENT_HIDE_PHONES",0x10000000);     // Ne pas afficher les num. de l'agent

//
// Serveur SMTP
//

define("SMTP_HOST", "smtp.saintmartindheres.fr");
define("SMTP_PORT", 25);

define("SMTP_MAIL_FROM_ADDR", "correction-organigramme@saintmartindheres.fr");
define("SMTP_MAIL_FROM_NAME", "Administrateur de l'organigramme");

// Destinataires des mails générés par les formulaires
define("SMTP_FI_DEST", "jhb@saintmartindheres.fr");
define("SMTP_FMP_DEST", "jhb@saintmartindheres.fr");

//
// LOGS
//

define("LOG_FOLDER", "/var/log/organigramme");  // A créer lors de l'installation

define("LOG_ERROR", "/var/log/organigramme/error.log");
define("LOG_INF", "/var/log/organigramme/info.log");

//
// Photos & Logos
//

// Images
//
define("IMAGES_PATH", "/images");
define("IMAGES_CITY_LOGO", "logo-egw.png");     // Logo à utiliser sur les formulaires

// Photos des agents
//
define("PHOTOS_FOLDER", "/var/www/html/images/photos");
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
?>
