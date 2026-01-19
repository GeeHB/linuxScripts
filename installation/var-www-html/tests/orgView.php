<?php
// -----------------------------------------------------------------------------------------------------
// --
// --	orgDirList.php
// --
// --	Auteur : JHB
// --
// --	Date : 20/07/2017
// --
// --	Version : 1.0.1
// --
// --   Description : Génération de la vue arborescente des OU (ayant un fichier js à générer)
// --
// --   Appel : {serveur}/orgView.php
// --
// -----------------------------------------------------------------------------------------------------

set_include_path("/var/www/html");

require('sharedConsts.php');
require('ldapConnection.php');

// Un élément de l'arborescence
//
class leaf
{
    public $title = "";     // Nom affiché
    public $dn = "";        // DN
    public $file = "";      // Nom du fichier à générer
    public $level = 0;      // Profondeur dans l'arbre
}

// Lecture d'un dossier (des sous dossiers contenus)
//
function _browseFolder($lServer, $tree, $parentLeaf, $level)
{
    $internalList = array();
        
    // Tous les sous-dossiers
    //
    $filter="(&(objectClass=smhOrganizationalUnit)(smhOrgChartFile=*))";
    
    // 3 attributs recherchés
    $attributes = array("description", "ou", "smhOrgChartFile");
    $searchRes=$lServer->search($parentLeaf->dn, $filter, $attributes, false);
    if ($searchRes===false)
    {
        return $tree; // Une erreur => on retounre l'arborescence
    }

    // Parse des résultats
    $datas = $lServer->getEntries($searchRes);
    for ($index = 0; $index<$datas["count"]; $index++)
    {
        if (array_key_exists("description", $datas[$index]))
        {
            $name = $datas[$index]["description"][0];
        }
        else
        {
            // Pas de description => on prend le nom de l'ou
            $name = $datas[$index]["ou"][0];
        }
        
        // Si le nom de l'OU est égal au nom de l'OU parente il s'agit de la cellule administrtive
        if ($name == $parentLeaf->title)
        {
            $name = $datas[$index]["ou"][0]; /* = "Administration" */            
        }
        
        // [id] => [[Nom], [DN], [Fichier]]
        $internalList[$index] = array($name, $datas[$index]["dn"], $datas[$index]["smhorgchartfile"][0]);
    }
    
    // Tri des résultats selon le nom
    asort($internalList);
    
    // Ajout à l'arbre
    foreach ($internalList as $clef => $valeur) 
    {
        // Ajout à l'arbre
        $leaf = new leaf();
        $leaf->title = $valeur[0];
        $leaf->dn = $valeur[1];
        $leaf->file = _fullName($valeur[2]);
        $leaf->level = $level;
        array_push($tree, $leaf);
        
        // Parcours récursif
        $tree = _browseFolder($lServer, $tree, $leaf, $level+1);
    }
    
    // Terminé 
    return $tree;
}

// Nom complet d'un fichier de données
//
function _fullName($shortName){
    // Une extension ?
    $myShortName = $shortName;
    if (!strstr($myShortName,".")){
        // Ajout de l'extension
        $myShortName = $myShortName.".".SCRIPT_DEF_FILE_EXT;
    }
    
    // Déja un chemin ?
    $pos = strrchr($myShortName, '/');
    if ($pos){
        $myShortName = substr($myShortName, pos + 1);   // Je conserve juste le nom du fichier
    }
    
    // Génération du nom complet du fichier
    $fileName = SCRIPT_PATH."/".$myShortName;
        
    // Le fichier doit exister
    if (!file_exists($fileName)){
        return false;
    }
    
    // Le fichier existe => je retourne son chemin relatif
    //return SCRIPT_FOLDER.$myShortName;
    return $shortName;
}

?>
<html>
<?php
    //
    //	Point d'entrée de la page
    //

    // On commence par se connecter à LDAP
    $lServer = new ldapConnection(LDAP_DATA_HOST, LDAP_DATA_USER_DN, LDAP_DATA_USER_PWD);
    if ($lServer->connect() === false)
    {
        return;
    }

    // Mon arbre avec sa racine
    $tree = Array();
    $leaf = new leaf();
    $leaf->id = 1;          // Je suis la racine
    $leaf->title = SCRIPT_DEF_CONTAINER;
    $leaf->dn = LDAP_DATA_BASE_ADMIN_DN;
    $leaf->file = _fullName(SCRIPT_DEF_FILE);;
    //$leaf->dn = "ou=DOSI,ou=DGA-R,ou=DGS,ou=Maison Communale,ou=Users,dc=saintmartindheres,dc=fr";
        
    array_push($tree, $leaf);
    
    // Génération de l'arbre complet
    $tree = _browseFolder($lServer, $tree, $leaf, 1);
?>
<head>
    <title>Administration de l'annuaire</title>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <script src="https://use.fontawesome.com/da0ab7e768.js"></script>
    <link rel="stylesheet" type="text/css" href="/tests/ldapOrg.css" />
</head>
<body>
    <select id="directions" onchange="choixDirection()" autocomplete="off" style="max-width:350px;" title="Accès direct">
<?php
        // Remplissage de la liste des directions 
        for ($leafID=0; $leafID < count($tree); $leafID++){
            
            // Nom du fichier
            echo "<option value=\"".$tree[$leafID]->file."\"";
            if ($tree[$leafID]->title == $currentDir){
                // Le premier par défaut
                echo " selected";
                $first = false;
            }

            // Décallage
            $left = str_repeat("&nbsp;", 4*$tree[$leafID]->level);
            echo ">".$left.$tree[$leafID]->title."</option>";
        }
        echo "\n";
?>
    </select>
</body>
</html>

