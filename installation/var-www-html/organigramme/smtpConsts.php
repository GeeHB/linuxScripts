<?php
// -----------------------------------------------------------------------------------------------------
// --
// --	Fichier :   smtpConsts.php
// --
// --	Auteur :    JHB
// --
// --	Date :      11/05/2018
// --
// --	Version :   3.1.5
// --
// --   Description :   Constantes pour l'envoi de mails par SMTP
// --
// -----------------------------------------------------------------------------------------------------

//
// Serveur SMTP
//

define("SMTP_HOST", "smtp.saintmartindheres.fr");
define("SMTP_PORT", 25);

define("SMTP_MAIL_FROM_ADDR", "correction-organigramme@saintmartindheres.fr");
define("SMTP_MAIL_FROM_NAME", "Modification de l'Annuaire");

// Destinataires des mails générés par les formulaires
//

// Tous les mails sont aussi envoyés à : 
//  GLPI = sav.informatique@saintmartindheres.fr
define("SMTP_FORMS_DEST", array ("sav.informatique@saintmartindheres.fr"));

// Listes par nature 
//

// Fiche de Mouvement de Personnel
define("SMTP_FMP_DEST", array ("jhb@saintmartindheres.fr", "cecile.canfailla@saintmartindheres.fr","frederic.marsens@saintmartindheres.fr","alarme.intrusion@saintmartindheres.fr", "corinne.marx@saintmartindheres.fr"));

// Fiche Individuelle
define("SMTP_FI_DEST", array ("jhb@saintmartindheres.fr", "cecile.canfailla@saintmartindheres.fr","frederic.marsens@saintmartindheres.fr", "corinne.marx@saintmartindheres.fr"));

// Arrivée d'un(e) stagiaire
define("SMTP_STAGIAIRES_DEST", array ("jhb@saintmartindheres.fr", "cecile.canfailla@saintmartindheres.fr","frederic.marsens@saintmartindheres.fr", "corinne.marx@saintmartindheres.fr"));

?>
