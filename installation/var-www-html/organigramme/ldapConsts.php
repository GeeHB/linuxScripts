<?php
// -----------------------------------------------------------------------------------------------------
// --
// --	Fichier :   ldapConsts.php
// --
// --	Auteur :    JHB
// --
// --	Date :      29/03/2018
// --
// --	Version :   3.1.5
// --
// --   Description :   Constantes pour les connexions et accès LDAP
// --
// -----------------------------------------------------------------------------------------------------


//
// Serveurs LDAP
//

// Serveur d'authentification
//
//define("LDAP_AUTH_HOST", "10.33.0.17");
define("LDAP_AUTH_HOST", "ldap.smh.fr");
define("LDAP_AUTH_BASE_DN", "ou=Users,dc=ville-st-martin-dheres,dc=fr");

// Compte "admin" avec des droits d'ajout/modification
define("LDAP_AUTH_ADMIN_DN", "cn=admin,dc=ville-st-martin-dheres,dc=fr");
define("LDAP_AUTH_ADMIN_PWD", "g@l@xie38400");

// Serveur de données
//

// Serveur de dev.
define("LDAP_DEV_HOST", "10.33.13.14");

// Prod
//define("LDAP_DATA_HOST", "10.33.0.252");              // sans DNS ...
define("LDAP_DATA_HOST", "organigramme.smh.fr");        // en prod ...

// Compte "admin" avec des droits d'ajout/modification
define("LDAP_DATA_ADMIN_DN", "cn=admin,dc=smh,dc=fr");	    // Utlisateur qui va effectuer les requetes
define("LDAP_DATA_ADMIN_PWD", "g@l@xie38400");

define("LDAP_DATA_BASE_DN", "ou=Users,dc=smh,dc=fr");       // Tous les utilisateurs
define("LDAP_DATA_BASE_ORG_DN", "ou=DGS,ou=Maison Communale,ou=Users,dc=smh,dc=fr");  // Ceux ventilés dans l'organigramme


define("LDAP_DOSI_OU","ou=DOSI");
define("LDAP_DGA_OU", "ou=DGA");
define("LDAP_CCAS_OU", "ou=CCAS");

// Compte "lecteur"
define("LDAP_DATA_USER_DN", "uid=lecteurLDAP,ou=Comptes Fonctionnels,ou=Users,dc=smh,dc=fr");	// Utlisateur qui va effectuer les requetes
define("LDAP_DATA_USER_PWD", "pwd38400");

// OU ...
define("LDAP_USERS_OU","Maison Communale");
define("LDAP_EXT_OU", "Exterieur");

// Groupes
//

// Ou se trouvent les groupes ?
define("LDAP_DATA_BASE_GROUPS_DN", "ou=Groups,dc=smh,dc=fr");

// Nom des groupes reservés
//
define("LDAP_GROUP_ADMIN", "organigramme-Admin");       // Administrateurs
define("LDAP_GROUP_DG_CAB", "organigramme-DGCab");      // Direction Générale ou Cabinet
define("LDAP_GROUP_RH", "organigramme-DRH");            // RH
define("LDAP_GROUP_MOBILES", "organigramme-Mobiles");   // Agents pouvant accéder aux portables

?>