1<?php
// -----------------------------------------------------------------------------------------------------
// --
// --	Fichier :   ldap2ldap.php
// --
// --	Auteur :    JHB
// --
// --	Date :      06/04/2018
// --
// --	Version :   3.1.4
// --
// --   Description : Synchronisation de 2 annuaires LDAP
// --
// --   Le serveur d'authentification sert de référence au serveur de données
// --   
// --   A uid égaux (ie. même agent), les attributs des comptes sont :
// --   - crées (sur le serveur de données) si inexistants sur le serveur de données
// --   - modifiés si différents
// --   - supprimés (du serveur de données) si inexistants sur le serveur d'authentification
//
// --   De même pour les comptes :
// --
// --      - le compte est crée sur le serveur de données si il n'existe pas
// --      - supprimé si il existe sur le serveur de données mais plus (ou pas) sur le serveur d'auth.
// --
// --	Appel	:	{serveur}/admin/ldap2ldap.php
// --    
// -----------------------------------------------------------------------------------------------------

define ("APP_VERSION","3.1.4");

set_include_path("../");

// Liste des attributs à synchroniser
//
$attributes  = array("userPassword", "mail","mailAlternateAddress", "accountStatus");

// Ces attributs (en plus des attributs de synchronisation) seront ajoutés lors de la création automatisée des comptes
// ils ne sont pas obligatoires et non synchronisés...
//
$creationAttributes = array("telephoneNumber", "facsimileTelephoneNumber", "mobile", "homePhone");


// Liste des ou dans lesquelles les comptes ne peuvent être supprimés
//
$noDeletionsOUs = array(
    "ou=Exterieur"
);

// Attributs obligatoires
//
$mandatoryAttributes = array("uid", "cn", "sn", "givenName");

// Liste minimale des classes dont doit dépendre un compte
//
$minClasses = array(
    "top", 
    "person", 
    "organizationalPerson", 
    "inetOrgPerson", 
    "smhUser",      // Pour les attributs spécifiques à SMH
    "qmailUser"     // Pour l'attribut accountStatus
);

// Attributs obligatoires en fonction de la classe d'objet
// contraintes liées au schéma
//
$minAttributes = array(
    "qmailUser" => array("mail")
);

require('sharedConsts.php');
require('ldapConnection.php');	
require('logManager.php');

//
// Fonctions à usage interne
//

// Nombre d'éléments dans un tableau (à 1 dimension)
//
function jhb_array_size($tab){
    if (!is_array($tab)){
        return false;
    }
    if (isset($tab["count"])){
        return $tab["count"];
    }
    return count($tab);
}

// Comparaison de deux tableaux (à une seule dimension)
//
function equal_arrays($left, $right){
    // Deux tableaux ?
    if (!is_array($left) || !is_array($right)){
        return false;
    }

    // Nombre d'éléments dans les tableaux
    $countLeft = jhb_array_size($left);
    $countRight = jhb_array_size($right);
    
    // Mêmes dimensions ?
    if ($countLeft != $countRight){
        return false;
    }

    // Comparaisons des valeurs et des types
    for ($index=0;$index<$countLeft;$index++){
        if ((getType($left[$index]) != getType($right[$index])) ||
            strcmp($left[$index],$right[$index]) !== 0){
            return false; // une seule différence suffit
        }
    }

    // Les tableaux sont égaux
    return true;
}

// Lecture d'attributs complémentaires
//
function getOtherAttributes($authServer, $uid, $creationAttributes, $lowHigh){
    $attrCount = jhb_array_size($creationAttributes);
    if (strlen($uid) == 0 || 0 == $attrCount){
        // Rien à faire
        return array();
    }

    $values = array();

    $filter="(&(objectClass=person)(uid=$uid))";
    $searchRes = $authServer->search(LDAP_AUTH_BASE_DN, $filter, $creationAttributes);
    $datas = $authServer->getEntries($searchRes);
    if ($datas["count"] > 0){

        foreach($datas[0] as $attr => $valArray){
            // Est-ce bien un tableau ?
            if (is_array($valArray)){
                $values[$lowHigh[$attr]] = $valArray;   // On remet les majuscules dans le nom de l'attribut
            }
        }
        
        // On renvoit le tableau complet de valeurs
        return $values;
    }

    // Rien ...
    return array();
}

// Suppression du compte ?
//
function canDeleteAccount($logs, $dn, $noDeletionsOUs){
    if (strlen($dn) == 0){
        // Rien à faire
        return false;
    }

    foreach($noDeletionsOUs as $singleOU){
        if (false !== strpos($dn, $singleOU)){
            // Non, l'agent est dans une des ou réservées
            //$logs->add("$dn ne sera pas supprimé - Appartient à : $singleOU");
            return false;
        }
    }

    // Oui on peut le supprimer
    return true;
}

//
// Début du script
//

// Mes logs ...
$logs = new logManager("ldap2ldap.php", LOG_FOLDER, LOG_INF, APP_VERSION);

$attrCount = jhb_array_size($attributes);
$logs->add("$attrCount attributs à synchroniser :");
for ($index=0; $index<$attrCount;$index++){
    $logs->add("    - ".$attributes[$index]);
}

// On ajoute à la fin du tableau les attributs obligatoires
$addedAtributes = jhb_array_size($mandatoryAttributes);
if ($addedAtributes>0){
    foreach($mandatoryAttributes as $singleAttribute){
        // L'attribut ne doit pas déja exister
        if (!in_array($singleAttribute, $attributes)){
            $attrCount = array_push($attributes, $singleAttribute);
        }
    }
}

// Convertion en minuscules pour les recherches dans les tableaux associatifs ...
$attributesLower = array();
for ($index=0; $index<$attrCount; $index++){
    $attributesLower[] = strtolower($attributes[$index]);
}

$attrCount = $attrCount - $addedAtributes; // -= ? en php

// Vérification des attributs de création
//
$newList = array();
$creationLowHigh = array();
foreach($creationAttributes as $singleAttribute){
    // L'attribut ne doit pas déja exister dans le tableau de synchronisation
    if (!in_array($singleAttribute, $attributes)){
        array_push($newList, $singleAttribute); // Ajout de la valeur de l'attribut
        $creationLowHigh[strtolower($singleAttribute)] = $singleAttribute;
    }
}
$creationAttributes = $newList;

$creationCount = jhb_array_size($creationAttributes);
$logs->add("$creationCount attribut(s) supplémentaire(s) lors de la création des comptes :");
foreach($creationAttributes as $singleAttribute){
    $logs->add("    - ".$singleAttribute);
}

// Récupération de tous les {comptes, pwd} du serveur d'authentification
//
$authServer = new ldapConnection(LDAP_AUTH_HOST, LDAP_AUTH_ADMIN_DN, LDAP_AUTH_ADMIN_PWD);
if (!$authServer->connect()){
    $logs->error("Impossible de se connecter au serveur d'authentification");
    exit;
}

// Liste de tous les comptes "humains" (actifs) sur le serveur d'authentification
//
$adminAccountList = array();
$adminCacheList = array();
//$filter="(&(objectClass=person)(sn=*)(givenName=*)(accountStatus=active))";
$filter="(&(objectClass=person)(sn=*)(givenName=*))";
$searchRes = $authServer->search(LDAP_AUTH_BASE_DN, $filter, $attributes);
$datas = $authServer->getEntries($searchRes);
for($index=0; $index<$datas["count"]; $index++){
    // Si le compte est un compte humain ...
    if (0!==strcmp($datas[$index]["cn"][0],$datas[$index]["sn"][0])){    
        // echo $datas[$index]["dn"]."</br>";
        // Conservation des valeurs 
        $line=array();
        for ($col=0; $col<$attrCount; $col++){
            if (array_key_exists($attributesLower[$col], $datas[$index])){
                // La ou les  valeur(s) existe(nt)
                array_push($line, $datas[$index][$attributesLower[$col]]);
            }else{
                // vide
                array_push($line, array());
            }
        }
        
        // On conserve les valeurs indéxées sur l'uid
        $uid = $datas[$index]["uid"][0];
        $adminAccountList[$uid]=$line;
        
        // Les attributs à mettre en cache s'il faut créer le compte sur le serveur de DATAS
        $values = array();
        $values["cn"]=$datas[$index]["cn"][0];
        $values["sn"]=$datas[$index]["sn"][0];
        $values["givenName"]=$datas[$index]["givenname"][0];
        $adminCacheList[$uid]=$values;    
    }
}

// Récupération de la liste de tous les agents du serveur de données
//
$dataServer = new ldapConnection(LDAP_DATA_HOST, LDAP_DATA_ADMIN_DN, LDAP_DATA_ADMIN_PWD);
if (!$dataServer->connect()){
    $logs->error("Impossible de se connecter au serveur de données");
    exit;
}
 
// Quelques compteurs
$modified = 0;
$created = 0;
$deleted = 0;

// On ajoute la colonne smhStatus (qui nous permettra de savoir si le compte doit être supprimé)
$datasAttributes = $attributes;
array_push($datasAttributes, "smhStatus", "objectClass");

//$filter="(&(objectClass=person)(sn=*)(givenName=*)(accountStatus=active))";
$filter="(&(objectClass=person)(sn=*)(givenName=*))";
$searchRes = $dataServer->search(LDAP_DATA_BASE_DN, $filter, $datasAttributes);
$datas = $dataServer->getEntries($searchRes);
for($index=0; $index<$datas["count"]; $index++){
    // données à mettre à jour ?
    $shouldUpdate = false;
    $updates = array();
    
    //  L'utilisateur existe sur le serveur d'auth => on peut comparer la valeur 
    //  de chaque attribut
    $uid=$datas[$index]["uid"][0];
    if (array_key_exists($uid, $adminAccountList)){  
        for ($col=0; $col<$attrCount;$col++){
            $colName=$attributesLower[$col];
            
            // Le tableau de valeurs de l'attribut sur le serveur d'authentification
            $valAuth=$adminAccountList[$uid][$col];
            
            // Le tableau de valeurs sur le serveur de données
            if (array_key_exists($colName, $datas[$index])){
                $valDatas=$datas[$index][$colName];
            }else{
                $valDatas=array();   // vide
            }

            // Les tableaux sont-ils identiques ?
            if (!equal_arrays($valAuth, $valDatas)){
                $attrNames=$attributes[$col];
                //if (strlen($valAuth) == 0){
                $count = jhb_array_size($valAuth);
                if ($count == 0){
                    // suppression
                    $updates[$attrNames]=array();
                    $logs->add("Suppression de l'attribut ".$attrNames." pour ".$datas[$index]["cn"][0]);
                }else{      
                    // Mise à jour ou création
                    for ($val=0;$val<$count;$val++){
                        if (strlen($valAuth[$val])>0){
                            $updates[$attrNames][$val]=$valAuth[$val];
                        }
                    }
                    
                    $logs->add("Mise à jour de ".$attrNames." pour ".$datas[$index]["cn"][0]);
                }

                $modified++;
                $shouldUpdate = true;   // Il faudra mettre à jour !!!
            }
        }

        // On en profite pour regarder les classes dont hérite le compte
        //
        $newClasses=$datas[$index]["objectclass"];      // Toutes les classes actuelles
        $currentObjects = $newClasses["count"];
        unset($newClasses["count"]);

        for($classID=0;$classID<count($minClasses);$classID++){
            $found=false;  
            for ($valueID=0;!$found&&$valueID<$datas[$index]["objectclass"]["count"];$valueID++){
                if (0 == strcmp($datas[$index]["objectclass"][$valueID], $minClasses[$classID])){
                    $found = true;
                }
            }

            if (!$found){
                // La classe n'est pas présente => on l'ajoute si tous les attributs sont présents !
                $add=true;
                if (array_key_exists($minClasses[$classID], $minAttributes)){
                    
                    // recherche dans les attributs sur le serveur de données
                    for ($attrIndex=0; $add && $attrIndex<Count($minAttributes[$minClasses[$classID]]); $attrIndex++){
                        // Si un seul des attributs est absent alors on n'ajoute pas la classe
                        $curAttr=$minAttributes[$minClasses[$classID]][$attrIndex];
                        if (!array_key_exists($curAttr, $datas[$index])     // Pas dans les valeurs retournées
                            && !array_key_exists($curAttr, $updates)){                        // ni dans les valeurs à mettre à jour
                            $add = false;
                        }
                    }
                }

                if ($add){
                    array_push($newClasses, $minClasses[$classID]);
                    $logs->add("Ajout de ".$minClasses[$classID]." pour ".$datas[$index]["cn"][0]);
                }else{
                    $logs->add($minClasses[$classID]." ne sera pas ajouté  pour ".$datas[$index]["cn"][0]);
                }
            }
        }

        // Il manque au moins une classe => mise à jour de l'objet
        if (count($newClasses)>$currentObjects){
            $updates["objectClass"] = $newClasses;
            $shouldUpdate = true;
        }
        
        // Application des mises à jour
        if ($shouldUpdate == true){
            if ($dataServer->modify($datas[$index]["dn"],$updates) == false){
                logError("[ldap2ldap] - Impossible de mettre à jour les attributs de ".$datas[$index]["cn"][0]);
            }
        }

        // Je peux retirer l'utilisateur de la liste (car déja existant)
        unset($adminAccountList[$uid]);
    }else{
        // L'utilisateur n'existe que sur le serveur de données
        // s'il s'agit d'un agent sur +sieurs comptes, tous les comptes sont conservés sinon le compte est supprimé
        $remove = true;

        if (!canDeleteAccount($logs, $datas[$index]["dn"], $noDeletionsOUs)){     // dans une ou réservée
            $remove = false;
        } else{
            if (array_key_exists("smhstatus", $datas[$index])){
                $status = $datas[$index]["smhstatus"][0];
                if ($status&AGENT_STATUS_SPLIT_ACCOUNT ||       // c'est un compte secondaire
                    $status&AGENT_STATUS_MANAGER ||             // C'est un manager ...
                    $status&AGENT_STATUS_ORG_ADMIN_ACCOUNT){   // c'est un compte à conserver
                    $remove = false;
                }
            }
        }

        // A supprimer ?
        if ($remove){
            //$logs->add("Suppression de $uid");
            if ($dataServer->delete($datas[$index]["dn"])){
                $deleted++;
                $logs->add("Suppression du compte $uid");
            }else{
                $logs->error("Impossible de supprimer $uid");
            }
        }
    }
}

// Les comptes actifs sur le serveur d'authentification mais absents du serveur de données
// sont de nouveaux comptes qu'il faudrait créer à l'identique
//
foreach ($adminAccountList as $uid => $values){
    $ldapRecord=array();
    
    // Recopie des valeurs déja lues
    for ($col=0; $col<$attrCount;$col++){        
        if (array_key_exists("count", $values[$col]) && ($count = $values[$col]["count"]) > 0){
            
            // Copie des attributs en mémoire
            //
            if ($count == 1){
                // L'attribut est monovalué
                $ldapRecord[$attributes[$col]] = $values[$col][0];
            }else{
                // L'attribut a plusieurs valeurs
                $ldapRecord[$attributes[$col]] = $values[$col];
                unset($ldapRecord[$attributes[$col]]["count"]);     // Retrait du compteur
            }
        }
    }

    // Attributs supplémentaires
    if ($creationCount > 0){
        $otherValues = getOtherAttributes($authServer, $uid, $creationAttributes, $creationLowHigh);
        /*
        print_r ($otherValues);
        exit;
        */
        foreach ($otherValues as $attr => $valArray){
            if ($valArray["count"] == 1){
                // L'attribut est monovalué
                $ldapRecord[$attr] = $valArray[0];
            }else{
                // L'attribut a plusieurs valeurs
                unset($valArray["count"]);
                $ldapRecord[$attr] = $valArray;
            }
        }
    }

    // Des valeurs ?
    if (jhb_array_size($ldapRecord)>0){
        
        $ldapRecord['uid'] = $uid;        
        
        // Ajout des attributs en cache
        $ldapRecord["cn"] = $adminCacheList[$uid]["cn"];
        $ldapRecord["sn"] = $adminCacheList[$uid]["sn"];
        $ldapRecord["givenName"] = $adminCacheList[$uid]["givenName"];
                
        // Ajout des attributs propres aux comptes
        for ($index=0; $index<count($minClasses);$index++){
            $ldapRecord["objectClass"][$index] = $minClasses[$index]; 
        }
    
        $newDN=LDAP_PREFIX_UID.$uid.",".LDAP_DATA_BASE_DN;
        if (true == $dataServer->add($newDN, $ldapRecord)){
            $logs->add("Création du compte $uid sur le serveur de données");           
            $created++;
        }else{
            $logs->error("Impossible de créer le compte $uid sur le serveur de données");           
        }
    }
}

$logs->add("$modified attribut(s) mis à jour");
$logs->add("$created compte(s) crée(s)");
$logs->add("$deleted compte(s) supprimé(s)");
?>  