<?php
// -----------------------------------------------------------------------------------------------------
// --
// --	Fichier :   managers.php
// --
// --	Auteur :    JHB
// --
// --	Date :      16/02/2018
// --
// --	Version :   3.0.1
// --
// --   Description : Mise à jour des managers
// --                   un manager à l'attribut (smhStatus & 0x00000001) = 1 (bitwise)
// --
// --	Appel	:	{serveur}/admin/managers.php
// --    
// -----------------------------------------------------------------------------------------------------

define ("APP_VERSION","3.0.1");

set_include_path("../");

require('sharedConsts.php');
require('ldapConnection.php');	
require('logManager.php');

// Il ne s'est (encore ?) rien passé
$changed = false;

// Mes logs ...
$logs = new logManager("managers.php", LOG_FOLDER, LOG_INF, APP_VERSION);

$retList = array();

// Récupération des DN de tous les managers "actifs"
$dataServer = new ldapConnection(LDAP_DATA_HOST, LDAP_DATA_ADMIN_DN, LDAP_DATA_ADMIN_PWD);
        
if ($dataServer->connect()){           
       
    // Liste de tous les managers
    //
    $fullManagers = array();
    $filter="(&(objectClass=person)(smhStatus=*)(sn=*)(givenName=*))";
    $attributes = array("smhStatus");
    $searchRes = $dataServer->search(LDAP_DATA_BASE_DN, $filter, $attributes);
    $datas = $dataServer->getEntries($searchRes);
    for($index=0; $index<$datas["count"]; $index++){
        // Un manager ?
        if ($datas[$index]["smhstatus"][0]&AGENT_STATUS_MANAGER){
            //$fullManagers[$datas[$index]["dn"]]=0;
            //echo $dataServer->getDN($datas,$index)."\n";
            $fullManagers[$dataServer->getDN($datas,$index)]=$datas[$index]["smhstatus"][0];
        }
    }
    
    // Recherche des agents ayant un manager
    $baseFilter="(&(objectClass=person)(manager=*)(uid=";
    $attributes = array("manager");
    
    $a = ord('a'); // La lettre 'a'

    $count = 0;
    while ($count<26)
    {
        $filter = $baseFilter.chr($a + $count)."*))";
        $searchRes = $dataServer->search(LDAP_DATA_BASE_DN, $filter, $attributes);
        $datas = $dataServer->getEntries($searchRes);

        for($index=0; $index<$datas["count"]; $index++)
        {
            // Extraction de l'uid
            $dn = $datas[$index]["manager"][0];
            $pos = strpos($dn,",");
            $retList[substr($dn, 4, $pos - 4)] = $dn;
        }

        // Lettre suivante
        $count++;
    }

    // Retrait des doublons sur la base de l'uid
    $uids = array_unique($retList);

    $managers = array();
        
    // On s'assure que tous les managers sont managers ...
    $baseFilter="(&(objectClass=person)(uid=";
    $attributes = array("smhStatus");

    foreach($uids as $uid=>$dn){
        $filter = $baseFilter.$uid."))";
        $searchRes = $dataServer->search(LDAP_DATA_BASE_DN, $filter, $attributes);
        $datas = $dataServer->getEntries($searchRes);
        if (array_key_exists("smhstatus", $datas[0])){
            // Le bit est il positionné ?
            if (!($datas[0]["smhstatus"][0] & AGENT_STATUS_MANAGER)){
                // Non => on l'ajoute
                $managers[$dn] = $datas[0]["smhstatus"][0] + AGENT_STATUS_MANAGER;
            }
            else{
                // C'est déja un manager => retrait du tableau des "non managers"
                //echo $dn;
                $fullManagers[$dn]=0;
            }
        }
        else{
            // Pas de status => on ajoute
            $managers[$dn] = AGENT_STATUS_MANAGER;
        }
    }

    // Managers contient la liste des managers à mettre à jour
    //
    foreach($managers as $dn=>$status){
        // Mise à jour LDAP
        $value["smhStatus"][0]=$status;
        if ($dataServer->modify($dn,$value) == false){
            $logs->error("Impossible de mettre à jour smhStatus pour ".$dn);
        }else{
            $changed = true;
            $logs->add("Nouveau manager : ".$dn);
        }
    }

    // fullManagers la liste des "anciens managers" si > 0
    //
    foreach($fullManagers as $dn=>$status){
        if ($status!=0){
            // L'agent n'est plus manager mais doit conserver ses autres informations de status
            $newValue = $status - AGENT_STATUS_MANAGER;
            if ($newValue){
                // On met à jour
                $value["smhStatus"][0]=$newValue;
            }
            else{
                // On efface
                $value["smhStatus"]=array();
            }
            
            // Mise à jour LDAP
            if ($dataServer->modify($dn,$value) == false){
                $logs->error("Impossible de mettre à jour smhStatus pour ".$dn);
            }else{
                $changed = true;
                $logs->add("Retrait de l'attribut manager pour ".$dn);
            }
        }
    }

    // Si rien de nouveau, on le dit ...
    if ($changed == false){
        $logs->add("Pas de changement");
    }
}
else{
    $logs->error("Impossible de se connecter au serveur de données");
}
?>  