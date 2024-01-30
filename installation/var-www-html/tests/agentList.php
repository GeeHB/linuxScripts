<?php
// -----------------------------------------------------------------------------------------------------
// --
// --	agentList.php
// --
// --	Auteur : JHB
// --
// --	Date : 31/08/2017
// --
// --	Version : 1.0.1
// --
// --   Description : TEST - Recherche d'agents ...
// --
// -----------------------------------------------------------------------------------------------------
set_include_path("/var/www/html/organigramme");
require('sharedConsts.php');
require('ldapConnection.php');

if (isset($_POST[CMD_AGENT]) || isset($_GET[CMD_AGENT]))
{
    $nom = $_POST[CMD_AGENT];
    if (strlen($nom) == 0)
    {
        $nom = $_GET[CMD_AGENT];
    }
    $lgToken = strlen($nom);
    if ($lgToken>=3) // Ne pas encombrer le serveur ave trop de requêtes
    {
        // Connexion à LDAP
        $dataServer = new ldapConnection(LDAP_DATA_HOST, LDAP_DATA_USER_DN, LDAP_DATA_USER_PWD);    
        if ($dataServer->connect()){
            $filter="(&(objectClass=person)(|(cn=*$nom*)(sn=*$nom*)(givenName=*$nom*)))";
            $attributes = array("cn");
            $searchRes = $dataServer->search(LDAP_DATA_BASE_DN, $filter, $attributes);
            $datas = $dataServer->getEntries($searchRes);

            // Parse du résultat
            if ($datas["count"]>0){
                echo "<ul id=\"agent-list\">";
                
                $max = $datas["count"];
                if ($max > MAX_AJAX_RESULT){
                    $max = MAX_AJAX_RESULT;
                }
                
                for($index=0; $index<$max; $index++){
                    $agent = $datas[$index]["cn"][0];
                    $pos = stripos($agent, $nom);    
                    echo "<li onClick=\"selectAgent('".$agent."')\">";
                    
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