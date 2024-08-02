<?php
// -----------------------------------------------------------------------------------------------------
// --
// --	Fichier :   telephones.php
// --
// --	Auteur :    JHB
// --
// --	Date :      04/04/2018
// --
// --	Version :   3.1.2
// --
// --   Description : Gestion des numéros de téléphones
// --                 Ce module vérifie qu'il n'y a pas de doublons dans les nums. de chaque agent
// --                 et qu'en cas de num. partagé, un agent et un seul en soit le "propriétaire"  
// --
// --                   {ldap::telephoneNumber} correspond au "vrai" numéro de l'agent, le principal
// --                   {ldap::homePhone} est le numéro secondaire de l'agent. Ce numéro est paratagé 
//--                                par plusieurs agents dont 1 pour lequel il s'agit du numéro principal
// --
// --
// --	Appel	:	{serveur}/admin/telephones.php
// --    
// -----------------------------------------------------------------------------------------------------

define ("APP_VERSION","3.1.2");

set_include_path("../");

require_once("sharedConsts.php");
require_once("ldapConnection.php");	
require_once("logManager.php");

//
// Fonctions à usage interne
//

// Pas de doublons dans les tel. d'un agent
// => sinon suppression du ou des tel. en trop
function checkAgentNumbers($logs, $connection, $dn, $uid, $tels){
    // Analyse des valeurs
    $uniqueTels=array_unique($tels);
    
    // Des modifications ?
    if (Count($tels)>Count($uniqueTels)){
        // Mise à jour de l'annuaire
        $value=array();
        $value["telephoneNumber"] = $uniqueTels[$index];
        
        if ($connection->modify($dn,$value)){
            $logs->add("Correction effectuée pour les numéros de $uid");
        }
        else{
            $logs->add("Impossible de mettre à jour les numéros de $uid");
        }
    }

    // On retourne le tableau modifié (ou pas)
    return $uniqueTels;
}

// Affichage des uid associés à un num
//
function displayTels($tel, $users){
    echo " C'est le numéro secondaire de ".count($users)." agent(s) :</br>";
    foreach($users as $user){
        echo "&nbsp;&nbsp;&nbsp;-$user[0]";
        echo "</br>";
    }    
    echo "</br>";
}

// Nom présenté par un numéro
//
function getPhoneDisplayName($dataServer, $tel){
    if ($dataServer !== null){

        // Recherche d'un agent ayant ce num. tel.
        $filter="(&(objectClass=person)(telephoneNumber=$tel)(displayName=*))";
        $attributes = array("displayName");
        $searchRes = $dataServer->search(LDAP_DATA_BASE_DN, $filter, $attributes);
        $datas = $dataServer->getEntries($searchRes);
        if ($datas["count"] == 1){
            // Trouvé
            return $datas[0]["displayname"][0];
        }
    }

    // Rien trouvé
    return false;
}

//
// Point d'entrée
//

// Variables globales
$errors = 0;

$logs = new logManager("telephones.php", LOG_FOLDER, LOG_INF, APP_VERSION);

/*
// Connection au serveur de prod. pour la récupération des displayName
//
$dataServer = new ldapConnection(LDAP_DATA_HOST, LDAP_DATA_ADMIN_DN, LDAP_DATA_ADMIN_PWD);
if (!$dataServer->connect()){
    $logs->error("Impossible de se connecter au serveur de production ".LDAP_DATA_HOST);
    $dataServer = null;
}

*/
// Récupération des DN de tous les numéros des agents "actifs"
//
$ldapServer = new ldapConnection(LDAP_DATA_HOST, LDAP_DATA_ADMIN_DN, LDAP_DATA_ADMIN_PWD);
$baseDN=LDAP_DATA_BASE_DN;
        
if ($ldapServer->connect()){
       
   $logs->add("Connexion au serveur ".LDAP_DATA_HOST);
      
    // $retList est le tableau des num. de tel. avec, associé à chaque num. le tableau des uids des agents
    $telList = array();

    // Réciproquement $agentList est la liste des agents
    $agentList = array();
    
    // Liste de tous les numéros principaux
    //
    //$filter="(&(objectClass=person)(telephoneNumber=*)(sn=*)(givenName=*)(!(accountStatus=inactive)))";
    $filter="(&(objectClass=person)(telephoneNumber=*)(sn=*)(givenName=*))";
    $attributes = array("telephoneNumber", "uid");
    $searchRes = $ldapServer->search($baseDN, $filter, $attributes);
    $datas = $ldapServer->getEntries($searchRes);
    for($index=0; $index<$datas["count"]; $index++){
        // Pas de doublons dans les nums. de tel. de l'agent
        $uid = $datas[$index]["uid"][0];
        $tels=checkAgentNumbers($logs, $ldapServer, $datas[$index]["dn"], $uid, $datas[$index]["telephonenumber"]);

        $agentList[$uid]=$tels;
                
        // Remplissage du tableau associatif
        for ($j=0;$j<$tels["count"];$j++){
            
            // Numéro déjà utilisé ?
            if (array_key_exists($tels[$j], $telList)){
                // oui => Ajout de l'uid pour le num. en question
                //array_push($telList[$tels[$j]],$user);
                array_push($telList[$tels[$j]],$uid);
            }else{
                // Non => Ajout de l'uid au tableau des numéros 
                $value=array();
                //array_push($value,$user);
                array_push($value,$uid);
                $telList[$tels[$j]]=$value;
            }
        }
    }

    // A priori, le numéro principal n'est assigné qu'à une seule personne !
    //
    foreach($telList as $tel=>$users){
        $uids = count($users);
        if ($uids > 1){
            $logs->error("$tel est utilisé par $uids agents");
            $errors++;
            echo "<b>Erreur</b> $tel est utilisé par $uids agents : </br>";
            foreach($users as $user){
                echo "&nbsp;&nbsp;&nbsp;-$user</br>";
            }
            
            echo "</br>";                
        }
    }
    
    //
    // Recherche des tels. secondaires
    //

    // $secondList est la liste des tel. secondaires
    //  $secondList[tel] = array(uid, dn)
    $secondList=array();
    
    $filter="(&(objectClass=person)(homePhone=*)(sn=*)(givenName=*)(!(accountStatus=inactive)))";
    $attributes = array("homePhone", "uid");
    $searchRes = $ldapServer->search($baseDN, $filter, $attributes);
    $datas = $ldapServer->getEntries($searchRes);
    for($index=0; $index<$datas["count"]; $index++)
    {
        $uid = $datas[$index]["uid"][0];
        $tel=$datas[$index]["homephone"][0];

        // Un utilisateur ne peut avoir qu'un seul numéro secondaire
        if ($datas[$index]["homephone"]["count"]>1){
            $errors++;
            $logs->error("$uid a plusieurs numéros secondaire - homePhone");
            echo '<b>Erreur</b> $uid a plusieurs numéro secondaire - <p style="font-style:italic;">homePhone</p></br></br>';
        }

        // Numéro déjà utilisé ?
        $value = array($uid,$datas[$index]["dn"]);
        if (array_key_exists($tel, $secondList)){
            // oui => Ajout de {uid,dn} pour le num. en question
            array_push($secondList[$tel],$value);
        }else{
            // Non => Creation de l'entrée dans le tableau
            $values=array();
            array_push($values,$value);
            $secondList[$tel] = $values;
        }
    }

    // 
    // Croisement des 2 tableaux
    //

    // Tous les numéros "secondaires" doivent correspondre à un numéro principal
    //
    foreach ($secondList as $tel=>$uids){
        if (!array_key_exists($tel, $telList)){
            $errors++;
            // le num. secondaire ne correspond à aucun numéro principal
            echo "<b>Erreur</b> - $tel est le numéro principal de personne.</b>";
            $logs->error("$tel ne correspond à aucun numéro principal");
        }else{
            echo "<b>$tel</b> est le numéro principal de <b>".$telList[$tel][0]."</b>.</br>";
            
            $displayName = getPhoneDisplayName($ldapServer, $tel);
            if ($displayName !== false){
                echo " Il présente le nom <b>$displayName</b><br>";
            }
        }   
        
        // Affichage des agents associés
        displayTels($tel, $uids);
    }

    // On recherche maintenant les uid des agents ayant plusieurs num. de tel et un num. de tel. secondaire
    //
    $filter="(&(objectClass=person)(homePhone=*)(telephoneNumber=*)(sn=*)(givenName=*)(accountStatus=active))";
    $attributes = array("homePhone", "telephoneNumber","uid");
    $searchRes = $ldapServer->search($baseDN, $filter, $attributes);
    $datas = $ldapServer->getEntries($searchRes);
    
    for($index=0; $index<$datas["count"]; $index++)
    {
        // On recherche les agents pour lesquels le num. secondaire est aussi dans la liste des num.
        $secondTel=$datas[$index]["homephone"][0];
        $removeIndex=false;
        $size=$datas[$index]["telephonenumber"]["count"];
        for($j=0; $j<$size; $j++){
            if (strcmp($datas[$index]["telephonenumber"][$j], $secondTel)===0){
                $removeIndex=$j;
            }
        }
        
        if ($removeIndex!==false){
            // Pour éviter les confusions, le numéro ne sera plus qu'un numéro principal
            echo "<b>$secondTel est le numéro secondaire de ".$datas[$index]["uid"][0]."</b> mais aussi un de ses numéros principaux</b></br>";
            echo "=> <b>Retrait du numéro secondaire</b></br>";
            
            $value=array();
            $value["homePhone"]=array();
            if (!$ldapServer->modify($datas[$index]["dn"],$value)){
                $logs->error("Impossible de supprimer le numéro secondaire de ".$uids[0]);        
            }
        }
    }

    // Ajouts au logs ...
    $logs->add("$errors erreur(s) identifiée(s)");
}
else{
    $logs->error("Impossible de se connecter au serveur ".LDAP_DATA_HOST);
}
?>  