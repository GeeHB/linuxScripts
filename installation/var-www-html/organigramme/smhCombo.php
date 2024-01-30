<?php
// -----------------------------------------------------------------------------------------------------
// --
// --	smhCombo.php
// --
// --	Auteur : JHB
// --
// --	Date : 17/01/2018
// --
// --	Version : 1.1.4
// --
// --   Description : Liste des services et directions
// --
// --   Appel : Fichier inclus
// --
// -----------------------------------------------------------------------------------------------------

// Un élément de l'arborescence
//
class smhComboLeaf
{
    // Construction
    function __construct($id, $title, $dn, $file = "", $parent = null){
        $this->id = $id;
        $this->title = $title;
        $this->dn = $dn;
        $this->parent = $parent;
        $this->file = $file;    
        $this->level = 0;       // Par défaut ...
        $this->status = 0;
    }

    // Ma profondeur ...
    function setLevel($level){
        $this->level = $level;
    }

    // Accès
    function id(){
        return $this->id;
    }
    function title(){
        return $this->title;
    }
    function dn(){
        return $this->dn;
    }
    function parent(){
        return $this->parent;
    }
    function file(){
        return $this->file;
    }
    function setStatus($status){
        $this->status = $status;
    }
    function status(){
        return $this->status;
    }
    
    function checkedFilename(){
        // Une extension ?
        $myShortName = $this->file;
        if (!strstr($myShortName,".")){
            // Ajout de l'extension
            $myShortName = $myShortName.".".EXT_JS;
        }
        
        // Déja un chemin ?
        $pos = strrchr($myShortName, '/');
        if ($pos){
            $myShortName = substr($myShortName, pos + 1);   // Je conserve juste le nom du fichier
        }
        
        // Génération du nom complet du fichier
        $fileName = '/var/www/html/organigramme/'.SCRIPT_PATH."/".$myShortName;
        
        // Le fichier doit exister
        if (!file_exists($fileName)){
            return false;
        }
        
        // Le fichier existe => je retourne son chemin relatif
        return $this->file;
    }

    //
    // Génération du code HTML
    //
    
    // Début de la "ligne"
    function beginLine($prefix=""){
        if ($prefix===null){
            $prefix="";
        }
        $padding = 4*$this->level - 4; /* pourcentage du décalage à gauche */
        echo "$prefix<div class=\"smhDirLine\" style=\"width:100%; float:left;\">\n";
        echo "$prefix\t<div class=\"smhPadding\" style=\"float:left;width:$padding%\">&nbsp;</div>\n";
        $padding = 100 - $padding;
        echo "$prefix\t<div class=\"smhDirValue\" style=\"float:left;width:$padding%\">\n";
    }

    // Fin de la "ligne"
    function endLine($prefix="")
    {
        if ($prefix===null){
            $prefix="";
        }
        echo "$prefix\t\t<div class=\"smhDirName\" id=\"dir-$this->id\" onclick=\"smhComboSelect('".$this->id."')\">".$this->title."</div>\n";
        echo "$prefix\t</div>\n"; 
        echo "$prefix</div>\n";
    }

    
    // Données membres
    //
    private $id;
    private $parent;
    private $title;
    private $dn;
    private $file;
    private $level;
    private $status;
}

// Lecture d'un dossier (des sous dossiers contenus)
//
function _smhComboBrowseLDAP($lServer, $tree, $parentLeaf)
{
    $internalList = array();
        
    // Tous les sous-dossiers
    //
    $filter="(&(objectClass=smhOrganizationalUnit)(smhOrgChartFile=*))";
    
    // 3 attributs recherchés
    $attributes = array("description", "ou", "smhOrgChartFile");
    $searchRes=$lServer->search($parentLeaf->dn(), $filter, $attributes, false);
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
        if ($name == $parentLeaf->title())
        {
            $name = $datas[$index]["ou"][0]; /* = "Administration" */            
        }
        
        // [id] => [[Nom], [Fichier]]
        $internalList[$index] = array($name, $datas[$index]["dn"], $datas[$index]["smhorgchartfile"][0]);
    }
    
    // Tri des résultats selon le nom
    asort($internalList);
    
    // Ajout à l'arbre
    foreach ($internalList as $clef => $valeur) 
    {
        // Ajout à l'arbre
        $leaf = new smhComboLeaf(sizeof($tree) + 1, $valeur[0], $valeur[1], $valeur[2], $parentLeaf->id());
        array_push($tree, $leaf);
        
        // Parcours récursif
        $tree = _smhComboBrowseLDAP($lServer, $tree, $leaf);
    }
    
    // Terminé 
    return $tree;
}

// Génération du code associé à une feuille (ou une branche)
//  retourne l'index suivant
//
function _smhComboPrintLeaf($tree, $index, $maxIndex, $level, $visible, $parentPrefix= "\t\t")
{
    $prefix = $parentPrefix."\t";

    // Branche ou feuille ?
    $currentLeaf = $tree[$index];
    $currentLeaf->setLevel($level);
    if ($index < ($maxIndex-1) && ($tree[$index+1]->parent() == $currentLeaf->id()))
    {
        // Moi ...
        echo "$prefix<div class=\"smhLineContentList\">\n";
        $prefix = $prefix."\t";
        $currentLeaf->beginLine($prefix);
        $subPrefix=$prefix."\t\t";
        echo "$subPrefix<div class=\"smhShowButton\">\n";
        echo "$subPrefix\t<input type=\"checkbox\" checked";
        /*
        if (1 == $currentLeaf->status()){
            echo " checked";
        }*/
        echo "/>\n";
        echo "$subPrefix\t<i class=\"fa fa-caret-down\" onclick=\"smhComboOnCheck(this)\"></i>\n";
        echo "$subPrefix\t<i class=\"fa fa-caret-right\" onclick=\"smhComboOnCheck(this)\"></i>\n";
        echo "$subPrefix</div>\n";
        $currentLeaf->endLine($prefix);
    
        $index++;
        $cont = true;

        // Toutes mes feuilles (décalées vers la droite) ...
        echo "$prefix<div class=\"smhDirContent\" style=\"display:block;\">\n";
        while ($cont == true)
        {
            $index = _smhComboPrintLeaf($tree, $index, $maxIndex, $level + 1, false, $prefix);
            $cont = (($index < $maxIndex) && ($tree[$index]->parent() == $currentLeaf->id()));
        }  
        
        echo "$prefix</div>\n";           // smhDirContent
        echo "$parentPrefix\t</div>\n";    // smhLineContentList
        return $index;
    }
    else
    {
        // Une simple feuille
        $currentLeaf->beginLine($prefix);
        $currentLeaf->endLine($prefix);
    }
    
    return ++$index;    // Feuille suivante        
}

// Sélection d'une direction
//
function _smhComboSelectDirection($tree, $directionName){
    if (0 === strcmp($directionName, SCRIPT_DEF_CONTAINER)){
        // Rien à faire
        return;
    }

    // Recherche dans l'arbre
    $dirLeaf = null;  
    $maxIndex = sizeof($tree);
    $index=0;
    while (($dirLeaf == null) && ($index < $maxIndex)){
        if (0 === strcmp($tree[$index]->file(), $directionName)){
            // Trouvée
            $dirLeaf=$tree[$index];
        }
        $index++;   // Feuille suivante
    }
    
    if (null != $dirLeaf){
        $dirLeaf->setStatus(2);
        $parent = $dirLeaf->parent();
        if ($parent>0){
            $dirLeaf = $tree[$parent-1];
        }else{
            $dirLeaf = null;
        }        
        // Ouverture de tous les ancètres
        while (null!=$dirLeaf){
            $dirLeaf->setStatus(1);
            $parent = $dirLeaf->parent();
            if ($parent>0){
                $dirLeaf = $tree[$parent-1];
            }else{
                $dirLeaf = null;
            }        
        }
    }

    // Dans tous les cas la racine est "ouverte"
    $tree[0]->setStatus(1);
}
?>