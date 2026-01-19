<?php
// -----------------------------------------------------------------------------------------------------
// --
// --	ldapRuler.php
// --
// --	Auteur : JHB
// --
// --	Date : 20/07/2017
// --
// --	Version : 1.0.1
// --
// --   Description : Génération de la vue arborescente des OU
// --
// --   Appel : {serveur}/ldapRuler.php
// --
// -----------------------------------------------------------------------------------------------------

set_include_path("/var/www/html");

require('sharedConsts.php');
require('ldapConnection.php');

// Un élément de l'arborescence
//
class leaf
{
    public $id = 0;
    public $parent = null;
    public $itemType = 0;
    public $title = '';
    public $dn = '';
}

// Lecture d'un dossier (des sous dossiers contenus)
//
function browseFolder($lServer, $tree, $parentLeaf)
{
    $internalList = array();
        
    // Tous les sous-dossiers
    //
    $filter="(objectClass=organizationalUnit)";
    
    // 2 attributs recherchés
    $attributes = array("description", "ou");
    $searchRes=$lServer->search($parentLeaf->dn, $filter, $attributes, false);
    if ($searchRes===false)
    {
        return $tree; // Une erreur => on retourne l'arborescence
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
        
        // [id] => [[Nom], [DN]]
        $internalList[$index] = array($name, $datas[$index]["dn"]);
    }
    
    // Tri des résultats selon le nom
    asort($internalList);
    
    // Ajout à l'arbre
    foreach ($internalList as $clef => $valeur) 
    {
        // Ajout à l'arbre
        $leaf = new leaf();
        $leaf->id = sizeof($tree) /*+ 1*/;
        $leaf->parent = $parentLeaf->id;
        $leaf->title = $valeur[0];
        $leaf->dn = $valeur[1];
        array_push($tree, $leaf);
        
        // Parcours récursif
        $tree = browseFolder($lServer, $tree, $leaf);
    }
    
    // Terminé 
    return $tree;
}

// Génération du code associé à une feuille (ou une branche)
//  retourne l'index suivant
//
function printLeaf($tree, $index, $maxIndex, $level, $visible)
{
    // Branche ou feuille ?
    $me = $tree[$index];
    if ($index < ($maxIndex-1) && ($tree[$index+1]->parent == $me->id))
    {
        // Moi ...
        echo "<div class=\"orgParent\">\n";
        _beginLine($me, $level);
        echo "<div class=\"orgButton\">\n";
        echo "<input type=\"checkbox\" checked/>\n";
        echo "<i class=\"fa fa-caret-down\" onclick=\"myCheck(this)\"></i>\n";
        echo "<i class=\"fa fa-caret-right\" onclick=\"myCheck(this)\"></i>\n";
        echo "</div>\n";
        _endLine($me, $level);
    
        $index++;
        $cont = true;

        // Toutes mes feuilles (décalées vers la droite) ...
        //echo "<div class=\"orgChilds\" style=\"display:block\">\n";
        echo "<div class=\"orgChilds\" style=\"display:block\">\n";
        while ($cont == true)
        {
            $index = printLeaf($tree, $index, $maxIndex, $level + 1, false);
            $cont = (($index < $maxIndex) && ($tree[$index]->parent == $me->id));
        }  
        echo "</div>\n";    // orgChilds
        echo "</div>\n";    // orgParent

        return $index;
    }
    else
    {
        // Une simple feuille
        _beginLine($me, $level);
        _endLine($me, $level);
    }
    
    return ++$index;    // Feuille suivante        
}

// Affichage du début du code pour une feuille
function _beginLine($leaf, $level)
{
    $padding = 2*$level - 1; /* pourcentage du décalage à gauche */
    echo "<div class=\"orgLine\" style=\"width:100%; float:left;\">\n";
    echo "<div class=\"orgPadding\" style=\"float:left;width:$padding%\">&nbsp;</div>\n";
    $padding = 100 - $padding;
    echo "<div class=\"orgElem\" style=\"float:left;width:$padding%\" onmousemove=\"showProperties(this, true)\" onmouseout=\"showProperties(this, false)\">\n";
}

// Affichage de la fin du code pour une feuille
function _endLine($leaf, $level)
{
    echo "<div class=\"orgElemName\" id=\"$leaf->id\" onclick=\"showOUContent('".$leaf->id."')\">".$leaf->title."</div>\n";
    echo "<div class=\"orgElemProp\" onclick=\"showOUProperties('".$leaf->id."')\"><p><i class=\"fa fa-edit\" aria-hidden=\"true\" style=\"margin: 2px; height: 12px\"></i>Propriétés</p></div>\n";
    echo "</div>\n"; /* on ferme orgElem */
    echo "</div>\n"; /* on ferme orgLine */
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
    $leaf->title = "Mairie de Saint Martin d'Hères";
    $leaf->dn = LDAP_DATA_BASE_DN;
    //$leaf->dn = "ou=DOSI,ou=DGA-R,ou=DGS,ou=Maison Communale,ou=Users,dc=saintmartindheres,dc=fr";
        
    array_push($tree, $leaf);
    
    // Génération de l'arbre complet
    $tree = browseFolder($lServer, $tree, $leaf);
?>
<head>
    <title>Administration de l'annuaire</title>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <link type="text/css" rel="stylesheet" href="/ldap2dir/jquerylayout/layout-default-latest.css" />
    <script src="https://use.fontawesome.com/da0ab7e768.js"></script>
    <script type="text/javascript" src="/ldap2dir/js/jquery/jquery-latest.js"></script>
	<script type="text/javascript" src="/ldap2dir/js/jquery/jquery-ui-latest.js"></script>
	<script type="text/javascript" src="/ldap2dir/js/jquery/jquery.layout-latest.js"></script>
    <link rel="stylesheet" type="text/css" href="/tests/ldapRuler.css" />
    <script type="text/javascript">
        var $selectedOU;
<?php  
        // Génération du tableau avec les ou des services et directions
        echo "var ous = [\n";
        $max = count($tree)-1;
        for($index=0; $index<=$max; $index++)
        {
            $leaf = $tree[$index];
            echo "{dn: \"".$leaf->dn."\"}";
            if ($index < $max)
            {
                echo ",";
            }
            echo "\n";
        }
        
        echo "]\n\n";
?>
        /* Affichage ou masquage du bouton des propriétés d'une ou */
        function showProperties(container, show) {
            var prop = container.getElementsByClassName("orgElemProp")[0];
            if (show==true){
                prop.style.visibility="visible";
            }
            else{
                prop.style.visibility="hidden";
            }
        }

        /* Affichage / masquage des sous éléments d'une div */
        function myCheck(arrow){
            var parent = arrow.parentElement;
            var childs;
            /* Ma case à cocher*/
            var checkBox = parent.getElementsByTagName("input")[0];
            checkBox.checked = !checkBox.checked;
            
            /* Mes noeuds enfants */
            childs=parent.parentElement.parentElement.parentElement.getElementsByClassName("orgChilds")[0];
            if (checkBox.checked){
                childs.style.display="block";
            }
            else{
                childs.style.display="none";
            }
        }

        /* Propriétés d'une ou */
        function showOUProperties(ouID){
            // event.stopPropagation
        }

        /* Agents d'une OU */
        function showOUContent(ouID){
            /* Vérifications de l'indice */
            if (ouID < 0 || ouID >= ous.length){
                /* rien à faire ... */
                return false;
            }
            
            var $dn = ous[ouID].dn;
            var xhttp = new XMLHttpRequest();		

            // Pas de texte dans la zone de recherches
            document.getElementById("agentSearchText").value = "";

            // Remplissage de la liste
            xhttp.open("POST", "/tests/ldapAgentsList.php", false);
            xhttp.setRequestHeader("Content-type", "application/x-www-form-urlencoded");
            xhttp.send("ou="+$dn);
            document.getElementsByClassName("ldapAgents")[0].innerHTML = xhttp.responseText;

            /* Effacement de l'ancienne sélection */
            if ($selectedOU != -1){
                //document.getElementById($selectedOU).className = "orgElemName";
                document.getElementById($selectedOU).style = "background-color: transparent;";
            }
            
            /* Affichage de la sélection */
            if ($selectedOU != ouID){
                /* Le nouveau ... */
                $selectedOU = ouID;
                //document.getElementById($selectedOU).className = "orgElemNameSelected";
                var element = document.getElementById($selectedOU);
                element.style = "background-color: #0066ff; color: #FFF;border-width:1px; border-style:dotted;font-weight:500";
            }

            /* ok */
            return true;
        }

        /* Appui sur une touche */
        function keyDown(e) {
            e = e || window.event;
            if (e.keyCode == '38') {
                // vers le haut ...
                if (showOUContent($selectedOU - 1) == true){
                    var element = document.getElementById($selectedOU);
                    checkIfInView(element);
                }
            }
            else if (e.keyCode == '40') {
                // vers le bas
                if (showOUContent($selectedOU + 1) == true){
                    var element = document.getElementById($selectedOU);
                    checkIfInView(element);
                }
            }
        }

        /* L'élément doit être visible */
        function scrollToView(element){
            var offset = element.offset().top;
            if(!element.is(":visible")) {
                element.css({"visibility":"hidden"}).show();
                var offset = element.offset().top;
                element.css({"visibility":"", "display":""});
            }

            var visible_area_start = $(window).scrollTop();
            var visible_area_end = visible_area_start + window.innerHeight;

            if(offset < visible_area_start || offset > visible_area_end){
                /* Il faut scroller */
                $('html,body').animate({scrollTop: offset - window.innerHeight/3}, 1000);
                return false;
            }
            return true;
        }

        function checkIfInView(element){
            var parent = document.getElementsByClassname("ldapOrgList")[0];
            var offset = element.offset().top - parentElement.scrollTop();

    if(offset > parent.innerHeight){
        // Not in view so scroll to it
        $('html,body').animate({scrollTop: offset}, 1000);
        return false;
    }
   return true;
}
    
        /* Affichage/masquage de tous les éléments de l'arbre */
        function showElements(){
            var $checkBoxes = document.getElementsByTagName("input");
            for($index=0; $index<$checkBoxes.length; $index++){
                $checkBoxes[$index].checked = false;
                myCheck($checkBoxes[$index]);
            }

            document.onkeydown = keyDown;
            
            /* Rien n'est selectionné */
            $selectedOU = -1;
        }
        function hideElements(){
            var $checkBoxes = document.getElementsByTagName("input");
            for($index=0; $index<$checkBoxes.length; $index++){
                $checkBoxes[$index].checked = true;
                myCheck($checkBoxes[$index]);
            }
        }

        function filterAgents() {
            var input, filter, table, tr, td, i;
            input = document.getElementById("agentSearchText");
            filter = input.value.toUpperCase();
            table = document.getElementById("agentTable");
            if (table != null){
                tr = table.getElementsByTagName("tr");
                for (i = 0; i < tr.length; i++) {
                    td = tr[i].getElementsByTagName("td")[1];
                    if (td) {
                        if (td.innerHTML.toUpperCase().indexOf(filter) > -1) {
                        tr[i].style.display = "";
                        } else {
                        tr[i].style.display = "none";
                        }
                    }       
                }
            }
        }
    </script>

    <script type="text/javascript">
        $(document).ready(function () {
            // Organisation de l'écran
            $('body').layout({
                center__paneSelector:	".ldapRulerBk"
            ,	spacing_open:			8  // ALL panes
            ,	spacing_closed:			12 // ALL panes

                // Intérieur
            ,	center__childOptions: {
                    center__paneSelector:	".ldapOUContent"
                ,	west__paneSelector:		".ldapOrgList"
                ,	west__size:				450
                ,	spacing_open:			8  // ALL panes
                ,	spacing_closed:			12 // ALL panes

                    // Partie droite
                ,	center__childOptions: {
                        center__paneSelector:	".ldapAgentAttr"
                    ,	north__paneSelector:	".ldapAgentList"
                    ,	north__size:			380
                    ,	spacing_open:			8  // ALL panes
                    ,	spacing_closed:			8  // ALL panes
                    }
                }
            });
        });

	</script>
</head>
<body onload="showElements()">
    <div class="ldapRulerBk">
	    <div class="ldapOrgList">
<?php   
    // Génération du code HTML pour l'arboresence
    $index = 0;
    $maxIndex = count($tree);
    while ($index < $maxIndex)
    {
        $index = printLeaf($tree, $index, $maxIndex, 1, true);
    }
?>
        </div>
        <div class="ldapOUContent">
            <div class="ldapAgentList">
                <div class="ldapAgentToolBar">
                    <input type="text" id="agentSearchText" onkeyup="filterAgents()" placeholder="Rechercher..." title="Prénom ou nom à rechercher"> 
                </div>
                <div class="ldapAgents"></div>
            </div>
            <div class="ldapAgentAttr">Attributs</div>
        </div>
    </div>
</body>
</html>

