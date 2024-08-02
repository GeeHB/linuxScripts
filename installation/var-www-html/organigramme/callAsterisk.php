<?php
// -----------------------------------------------------------------------------------------------------
// --
// --	Fichier :   callAsterisk.php
// --
// --	Auteur :    JHB
// --
// --	Date :      28/02/2018
// --
// --	Version :   3.0.2
// --
// --   Description : Mise en ralation de 2 tel. par l'IPBx Asterisk
//--
//--	Appel	:	POST - from={tel. appelant}&to={tel. destinataire}&toName={Nom du destinataire pour présentation sur le combiné}
//--
//--	Retour	:	ignoré
//--
// -----------------------------------------------------------------------------------------------------

require_once('sharedConsts.php');
require_once('logManager.php');	

require_once('ldapConnection.php');	

// Ouverture du fichier de logs
if (isset($_SERVER['REMOTE_ADDR'])){
    $remoteIP = $_SERVER['REMOTE_ADDR'];
} else {
    $remoteIP = "";
}
$logs = new logManager("Call IPBX - src:$remoteIP", LOG_FOLDER, LOG_INF, null, null, false);

// Récupération des paramètres
//
$from = "";
$to = "";
$toName = "";
if (isset($_POST[CMD_CALL_FROM])){
    $from = $_POST[CMD_CALL_FROM];
} else {
    // juste pour les tests ...
    if (isset($_GET[CMD_CALL_FROM])){
        $from = $_GET[CMD_CALL_FROM];
    }   
}

if (isset($_POST[CMD_CALL_TO])){
    $to = $_POST[CMD_CALL_TO];
} else{
    if (isset($_GET[CMD_CALL_TO]))
    {
        $to = $_GET[CMD_CALL_TO];
    }   
}

if (isset($_POST[CMD_CALL_TO_NAME])){
    $toName = $_POST[CMD_CALL_TO_NAME];
}else{
    if (isset($_GET[CMD_CALL_TO_NAME])){
        $toName = $_GET[CMD_CALL_TO_NAME];
    }   
}

if (strlen($from) > 0 && strlen($to)>0 && strlen($toName)>0){
    
    // URL
    $url = URL_ASTERISK_CALLNA.$from."/".$to."/Appel vers ".$toName;
    
    if (isset($_COOKIE[COOKIE_USER_UID])){
        $logs->add("Appel de $url par ".$_COOKIE[COOKIE_USER_UID]);
    } else{
        $logs->add("Appel de $url");
    }

    // Appel d'asterisk
    $call = curl_init();
    curl_setopt($call, CURLOPT_URL, $url);
    curl_setopt($call, CURLOPT_HEADER, 0);
    curl_exec($call);
    curl_close($call);
} else{
    $logs->error("$remoteIP - Mauvais paramètres pour l'appel d'Asterisk");
}

// Encodage des url (inutile si 100% UTF8 ?)
//
function myUrlEncode($string) {
    $entities = array('%21', '%2A', '%27', '%28', '%29', '%3B', '%3A', '%40', '%26', '%3D', '%2B', '%24', '%2C', '%2F', '%3F', '%25', '%23', '%5B', '%5D');
    $replacements = array('!', '*', "'", "(", ")", ";", ":", "@", "&", "=", "+", "$", ",", "/", "?", "%", "#", "[", "]");
    return str_replace($entities, $replacements, urlencode($string));
}
?>
