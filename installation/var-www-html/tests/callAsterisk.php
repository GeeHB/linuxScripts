<?php
// -----------------------------------------------------------------------------------------------------
// --
// --	callAsterisk.php
// --
// --	Auteur : JHB
// --
// --	Date : 05/09/2017
// --
// --	Version : 1.0.1
// --
// --   Description : Mise en ralation de 2 tel. par Asterisk
//--
//--	Appel	:	POST - from={tel. appelant}&to={tel. destinataire}&toName={Nom du destinataire pour présentation sur le combiné}
//--
//--	Retour	:	ignoré
//--
// -----------------------------------------------------------------------------------------------------

    require('sharedConsts.php');
    require('ldapConnection.php');	

    // Récupération des paramètres
    //
    $from = "";
    $to = "";
    $toName = "";
    if (isset($_POST[CMD_CALL_FROM]))
    {
        $from = $_POST[CMD_CALL_FROM];
    }
    else
    {
        // juste pour les tests ...
        if (isset($_GET[CMD_CALL_FROM]))
        {
            $from = $_GET[CMD_CALL_FROM];
        }   
    }

    if (isset($_POST[CMD_CALL_TO]))
    {
        $to = $_POST[CMD_CALL_TO];
    }
    else
    {
        if (isset($_GET[CMD_CALL_TO]))
        {
            $to = $_GET[CMD_CALL_TO];
        }   
    }

    if (isset($_POST[CMD_CALL_TO_NAME]))
    {
        $toName = $_POST[CMD_CALL_TO_NAME];
    }
    else
    {
        if (isset($_GET[CMD_CALL_TO_NAME]))
        {
            $toName = $_GET[CMD_CALL_TO_NAME];
        }   
    }

    if (strlen($from) > 0 && strlen($to)>0 && strlen($toName)>0)
    {
        // Appel d'asterisk
        //
        $url = URL_ASTERISK_CALLNA.$from."/".$to."/Appel vers ".$toName;
        //echo $url;
        
        $call = curl_init();
        curl_setopt($call, CURLOPT_URL, $url);
        curl_setopt($call, CURLOPT_HEADER, 0);
        curl_exec($call);
        curl_close($call);
    }
?>
