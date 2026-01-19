<?php
// -----------------------------------------------------------------------------------------------------
// --
// --	ldapServices.php
// --
// --	Auteur : JHB
// --
// --	Date : 10/07/2017
// --
// --	Version : 2.0.1
// --
// --   Description : Récupération des directions et services dans LDAP
// --
// --   Appel : {serveur}/ldapService.php?dir=[Nom de la direction],svc=[remplissage des services]
// --
// -----------------------------------------------------------------------------------------------------

set_include_path("/var/www/html");

require('sharedConsts.php');
require('ldapConnection.php');

// Liste des directions
//
function getDirectionList($ldapConnection, $dirName)
{
    // Quelques vérifications ...
    if ($ldapConnection == NULL)
    {
        return "";
    }
    
    // Filtre de recherche
    $filter="(&(objectClass=organizationalUnit)(|(description=Direction*)(description=DGA*))(!(ou=Administration)))";
    $attributes = array("description");

    $searchRes=$ldapConnection->search(LDAP_DATA_BASE_DN, $filter, $attributes);
    if ($searchRes == false)
    {
        // Erreur dans la requête
        return "";
    }
    
    $datas = $ldapConnection->getEntries($searchRes);
    if ($datas == false)
    {
        // Pas de données
        return "";
    }

    // Tableau dans lequel seront stockés les résultats
    $dirList = array();

    // Parcours de la liste des résultats
    $count = $datas["count"];
    for ($index=0; $index < $count; $index++)
    {
        $dirList[$datas[$index]["description"][0]] = strrev($datas[$index]["dn"]);
    }

    // Classement alpha du tableau sur la base du DN (ce qui permet de positionner DG / DGA / Directions)
    asort($dirList);

    // Génération du code html
    $dirDN = "";
    foreach ($dirList as $dir => $value)
    {
        echo "\t\t\t<option";
        echo ' value="'.strrev($value).'"';

        // La DG
        if (strpos($dir, "Générale")>0)
        {
            if ($dirDN == "")
            {
                $dirDN = strrev($value);
            }
            
            echo ' class="DG"';
        }
        else
        {
            // Une DGA
            $pos = strpos($dir, "DGA");
            if ($pos===0)
            {
                echo ' class="DGA"';
            }
            else
            {
                // Une direction
                echo ' class="Direction"';
                
            }    
        }
        
        if ($dirName == $dir)
        {
            $dirDN = strrev($value);
            echo " selected";    // La direction courante
        }

        echo '>';
        echo $dir."</option>\n";
    }

    // On retourne le DN de la direction par défaut
    return $dirDN;

} // getDirectionList

// Liste des services pour une "direction" donnée
//  un "service" est une feuille à partir de la direction
//
function getServiceList($ldapConnection, $dirDN, $json)
{
    // Quelques vérifications ...
    if ($ldapConnection == NULL || 
        $dirDN == NULL)
    {
        return;
    }
    
    // Filtre de recherche
    //
    //      DG => Administration + Svc - {DGA}
    //
    //      DGA => Administration + Svc - {Directions}
    //
    //      Direction => Administration + Svc
    //
    //$filter="(&(objectClass=organizationalUnit)(!(description=DGA*)))";
    $baseFilter="(&(objectClass=organizationalUnit)";
    if (strpos($dirDN,"ou=DGS") === 0)
    {
        // DGS
        $filter=$baseFilter."(!(description=DGA*)))";
    }
    else
    {
        if (strpos($dirDN,"ou=DGA") === 0 ||
            strpos($dirDN,"ou=CCAS") === 0)
        {
            // Une DGA
            $filter=$baseFilter."(!(description=Direction *)))";
        }
        else
        {
            // Une direction "normale"
            $filter=$baseFilter.")";
        }
    }

    $attributes = array("description");

    $searchRes=$ldapConnection->search($dirDN, $filter, $attributes, false);
    if ($searchRes == false)
    {
        // Erreur dans la requête
        return;
    }
    
    $datas = $ldapConnection->getEntries($searchRes);
    if ($datas == false)
    {
        // Pas de données
        return;
    }

    // Parcours de la liste des résultats
    $svcList = array();
    $count = $datas["count"];
    for ($index=0; $index < $count; $index++)
    {
        $dn = $datas[$index]["dn"];
        if (strpos($dn,"ou=Administration")===0)
        {
            $nom = "Administration";
        }
        else
        {
            $nom = $datas[$index]["description"][0];
        }

        $svcList[$nom] = $dn;
    }
    ksort($svcList);

    // Pour le retour json
    if ($json)
    {
        echo "[";
    }
    
    // Génération de la liste
    //
    $index = 0;
    foreach ($svcList as $svc => $dn)
    {
        if ($json)
        {
            echo '{"DN":"'.$dn.'","Nom":"'.$svc.'"}';
            if ($index < ($count - 1))
            {
                echo ",";
            }

            $index++;
        }
        else
        {
            echo"\t\t";
            echo '<option class="Service" value="'.$dn.'">';  
            echo $svc."</option>\n";
        }
    }

    if ($json)
    {
        echo "]";    
    }
}

// Récupération des paramètres
//
if (isset($_POST['dir']))
{
	$dirName = $_POST['dir'];
}
else
{
	if (isset($_GET['dir']))
    {
        $dirName = $_GET['dir'];
    }
    else
    {
        $dirName = "";
    }
}

if (isset($_POST['svc']))
{
	$svc = $_POST['svc'];

    // La direction doit être renseignée
    $len = strlen($dirName);
    if ($len == 0)
    {
        return;
    }
}
else
{
	$svc = "";
}

// Connexion à LDAP
// 
$dataServer = new ldapConnection(LDAP_DATA_HOST, LDAP_DATA_USER_DN, LDAP_DATA_USER_PWD);
$dataServer->connect();

// Appel AJAX pour le remplissage de la liste des services
$len = strlen($svc);
if ($len >0)
{
    getServiceList($dataServer, $dirName, true);
    return;
}

// ...
// appel de la page complète

?>
<!DOCTYPE html> 
<html>
<head>
    <title>Services et Directions</title>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <link rel="stylesheet" type="text/css" href="form.css" />

    <script type="text/javascript">
        function changeDirection() {
            var dn = document.getElementById("listeDirections").value;
            var services;
            var xhttp = new XMLHttpRequest();		
            xhttp.open("POST", "/tests/ldapServices.php", false);
            xhttp.setRequestHeader("Content-type", "application/x-www-form-urlencoded");
            xhttp.send("dir="+dn+"&svc=1");
            
            //alert(xhttp.responseText);
            
            // Récupération de la liste au format JSON
            services = JSON.parse(xhttp.responseText);

            // Remplissage de la liste
            var select = document.getElementById('listeServices');
            select.options.length = 0; // plus rien ...
            for (var i = 0; i < services.length; i++) {
                var service = services[i];
                select.options.add(new Option(service.Nom, service.DN))
            }
        }
    
    </script>
</head>
<body>
<form>
    <div>
        <label>Direction :</label>
        <select id="listeDirections" onchange="changeDirection()" class="Liste">
        <?php $dirDN = getDirectionList($dataServer, $dirName);?>
        </select>
    </div>
    <div>
        <label>Service :</label>
        <select id="listeServices" class="Liste">
        <?php 
            $len = strlen($dirDN);
            if ($len > 0)
            {
                getServiceList($dataServer, $dirDN, false);
            }
        ?>
        </select>
    </div>
</form>
</body>