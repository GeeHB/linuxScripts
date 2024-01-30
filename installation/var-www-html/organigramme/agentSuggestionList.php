<?php
// -----------------------------------------------------------------------------------------------------
// --
// --	Fichier :   agentSuggestionList.php
// --
// --	Auteur :    JHB
// --
// --	Date :      31/08/2017
// --
// --	Version :   1.0.1
// --
// --   Description : POST : {server}/organigramme/agentSuggestionList.php?agent=[premières lettres du nom]
// --                       &id={nom de la liste à générer}
// --                       &function={nom de la fonction jscript à appeler lors du click sur un item de la liste}
// --                       [&address=1 // ajout de l'@ dans l'ppel de la fonction]
// --
// -----------------------------------------------------------------------------------------------------
set_include_path("/var/www/html/organigramme");
set_include_path("/var/www/html/shared");
require_once('sharedConsts.php');
require_once('ldapConnection.php');

if (isset($_POST[CMD_AGENT]) && isset($_POST[CMD_FUNCTION]))
{
    // Premières lettres tapées par l'agent */
    $nom = $_POST[CMD_AGENT];

    // Fonction jscript
    $function = $_POST[CMD_FUNCTION];

    if (isset($_POST[CMD_ID])){
        $id = $_POST[CMD_ID];
    }
    else{
        $id = "agentUL";
    }

    if (isset($_POST[CMD_ADD_ADDRESS])){
        $addAddress = true;
    }
    else{
        $addAddress = false;
    }

    $lgToken = strlen($nom);
    if ($lgToken>=3) // Ne pas encombrer le serveur ave trop de requêtes
    {
        // Connexion à LDAP
        $dataServer = new ldapConnection(LDAP_DATA_HOST, LDAP_DATA_USER_DN, LDAP_DATA_USER_PWD);    
        if ($dataServer->connect()){
            $filter="(&(objectClass=person)(|(cn=*$nom*)(sn=*$nom*)(givenName=*$nom*)))";
            $attributes = array("cn","mail");
            $searchRes = $dataServer->search(LDAP_DATA_BASE_DN, $filter, $attributes);
            $datas = $dataServer->getEntries($searchRes);

            // Parse du résultat
            if ($datas["count"]>0){
                echo "<ul class=\"".$id."\">";
                
                $max = $datas["count"];
                if ($max > MAX_AJAX_RESULT){
                    $max = MAX_AJAX_RESULT;
                }
                
                for($index=0; $index<$max; $index++){
                    $agent = $datas[$index]["cn"][0];
                    $pos = stripos($agent, $nom);    
                    echo "<li onClick=\"".$function."('".$agent;
                    if ($addAddress && array_key_exists("mail", $datas[$index])){
                        echo "','".$datas[$index]["mail"][0];
                    }
                    echo "')\">";
                    
                    // Partie gauche (non grassée)
                    if ($pos > 0)
                    {
                        echo substr($agent, 0, $pos);
                    }

                    // en gras le texte entré
                    echo "<b>".substr($agent, $pos, $lgToken)."</b>";

                    // le reste du nom (non grassé)
                    echo substr($agent, $pos + $lgToken)."</li>";
                }
                echo "</ul>";
            }
        }
    }
    exit;
}
?>
