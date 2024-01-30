<?php
// -----------------------------------------------------------------------------------------------------
// --
// --	Fichier :   index.php
// --
// --	Auteur :    JHB
// --
// --	Date :      30/03/2018
// --
// --	Version :   3.3.3
// --
// --   Description : Affichage de l'organigramme hiérarchique d'une direction/dga ou de la collectivité entière
// --                   
//--                    Point d'entrée de l'application
// --
// --   Appel : {serveur}/index.php{?source=[fichier de données]}
// --
// -----------------------------------------------------------------------------------------------------

require_once('sharedConsts.php');

session_start();

/* Si l'utilisateur a rempli le formulaire, on est en dans l'espace membres
On sauvegarde les données utilisateur pour la durée de vie de la session */
if (isset($_POST['login'])){
    if (strcmp(htmlspecialchars($_POST['login']), "") != 0 &&
        !isset($_SESSION['login'])){
        $_SESSION['login'] = htmlspecialchars($_POST['login']);
        $_SESSION['id'] = session_id();
        $_SESSION['connected'] = 1;
        unset($_SESSION['mail_sent']);
        unset($_SESSION['mail_error']);
        
        /* Fermeture auto. de la session */
        $_SESSION['endSessionTime'] = time() + SESSION_DURATION + 2;
    }
}
        
require_once('ldapConnection.php');

// Nom complet d'un fichier de données
//
function _fullName($shortName){
    // Une extension ?
    $myShortName = $shortName;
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
    $fileName = SCRIPT_PATH."/".$myShortName;
    
    // Le fichier doit exister
    if (!file_exists($fileName)){
        return false;
    }
    
    // Le fichier existe => je retourne son chemin relatif
    //return SCRIPT_FOLDER.$myShortName;
    return $shortName;
}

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

//
//	Point d'entrée
//

// Arbre des directions
$directionTree = Array();

// On commence par se connecter à LDAP
$lServer = new ldapConnection(LDAP_DATA_HOST, LDAP_DATA_USER_DN, LDAP_DATA_USER_PWD);
if ($lServer->connect()){

    // Remplissage de la liste d'accès rapide à partir de l'annuaire
    //
    $leaf = new leaf();
    $leaf->id = 1;          // Je suis la racine
    $leaf->title = SCRIPT_DEF_CONTAINER;
    $leaf->dn = LDAP_DATA_BASE_ORG_DN;
    $leaf->file = _fullName(SCRIPT_DEF_FILE);;
        
    array_push($directionTree, $leaf);
    
    // Génération de l'arbre complet
    $directionTree = _browseFolder($lServer, $directionTree, $leaf, 1);
}

// Récupération de la "direction" à afficher
//	
if (isset($_POST[CMD_SOURCE])){
    $scriptShortName=$_POST[CMD_SOURCE];
}
else
{
    if (isset($_GET[CMD_SOURCE])){
        $scriptShortName=$_GET[CMD_SOURCE];
    }
    else{
        // Fichier par défaut
        $scriptShortName=SCRIPT_DEF_FILE;
    }
}

// Direction en cours
$currentDir = $scriptShortName;

// Une extension ?
if (strstr($scriptShortName,".") == false){
    $scriptShortName=$scriptShortName.".".EXT_JS;
}

//  URL complète
$scriptFile = SCRIPT_PATH."/".$scriptShortName;

//     
// Fin des traitements
//
?>

<!DOCTYPE html> 
<html>
<head>
    <title><?php echo APP_MAIN_TITLE;?></title>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <link rel="icon" type="image/png" href="images/favicon.png" />
    <link href="js/jquery/ui-lightness/jquery-ui-1.10.2.custom.css" media="screen" rel="stylesheet" type="text/css" />
    <link rel="stylesheet" type="text/css" href="jquerylayout/layout-default-latest.css" />
    <link rel="stylesheet" type="text/css" href="css/organigramme.css" />
    <link rel="stylesheet" type="text/css" href="css/modal.css" />
    <script src="js/cookies.js"></script>
    <script src="js/modal.js"></script>
    <script src="js/accentFold.js"></script>
    <script type="text/javascript" src="js/jquery/jquery-1.9.1.js"></script>
    <script type="text/javascript" src="js/jquery/jquery-ui-1.10.2.custom.min.js"></script>
    <link rel="stylesheet" href="css/font-awesome.min.css">
    <script type="text/javascript" src="jquerylayout/jquery.layout-latest.min.js"></script>
    <script type="text/javascript">

        jQuery(document).ready(function () {
            jQuery('body').layout({
                center__paneSelector: "#contentpanel"
            });
        });
    </script>
    
    <link href="css/primitives.latest_test.css?3705" media="screen" rel="stylesheet" type="text/css" />
    <script  type="text/javascript" src="js/primitives.min.js?3705"></script>
    <script type="text/javascript" src="<?php echo $scriptFile;?>"></script>
    
    <script type="text/javascript">
        
        // Test du navigateur local
        function isIEBrowser(){
            if(window.ActiveXObject || "ActiveXObject" in window){
                return true;
            }
            return false;
        }
        
        // Mise à jour des "liens" (agents sur plusieurs postes et remplacements)
        //
        function UpdateAnnotations(cursorItem, highlightItem){
            var jobAnnotations = G_ANNOTATIONS.slice(0, G_REPLACEMENTSCOUNT); // A minima les liens de "remplacement"

            //var processed = {};
            
            // Click sur un item
            if (G_ANNOTATIONSHASH.hasOwnProperty(cursorItem)){
                cursorAnnotations = G_ANNOTATIONSHASH[cursorItem];

                for (var index = 0, len = cursorAnnotations.length; index < len; index += 1) {
                    var annotation = cursorAnnotations[index];
                    annotation.selectItems = true;
                    jobAnnotations.push(annotation);
                }
                done = true;
            }
            else{
                //
                // La souris est "sur" un élement
                //
                if (G_ANNOTATIONSHASH.hasOwnProperty(highlightItem)) {
                    highlightAnnotations = G_ANNOTATIONSHASH[highlightItem];

                    for (var index = 0, len = highlightAnnotations.length; index < len; index += 1) {
                        var annotation = highlightAnnotations[index];
                        /*if (!processed.hasOwnProperty(annotation.id))*/ {
                            annotation.selectItems = false;
                            jobAnnotations.push(annotation);
                        }
                    }				
                }
            }

            // Mise à jour
            //   => ajout des liens "dynamiques"
            //   doivent rester les liens de remplacement
            orgDiagram.orgDiagram("option", { annotations: jobAnnotations });
        }            
    </script>

    
    <script type="text/javascript">
    
        //
        //  Variables globales
        //
        var orgDiagram = null;      // L'arbre !
        var treeItems = {};         // ???
        
        var G_EXPR_NOTALPHANUM = new RegExp(/([^A-Za-z0-9\-])/);
        var G_EXPR_NOTNUM = new RegExp(/([^0-9\-])/);
        
        var G_ANNOTATIONS = [];     // Liens
        var G_REPLACEMENTSCOUNT;    // Nombre de remplacements
        var G_ANNOTATIONSHASH = {}; // Liste des liens 
  
        var G_DESTNUMBER;           // Téléphone du destinataire de l'appel
        var G_DESTMOBILE;
        var G_DESTNAME;             // Nom du destinataire de l'appel
        var G_DESTPHOTO;            // Photo du destinataire de l'appel
        
        // Moteur de recherche de la barre d'outils
        window.onload = function(){
            var empty = true;
            // Au focus sur la barre de recherche, si celle-ci n'est pas vide, on affiche le champ de suggestions
            $("#recherche").focusin(function(){
                if (!empty){
                    $("#searchPanel").css("height", "50%");
                    $("#searchPanel").css("background-color", "rgba(240, 240, 240, 0.7)");
                }
            });
            // Lorsque l'on perd le focus de la barre de recherche, on masque le champ de suggestion
            $("#recherche").focusout(function(){
                $("#searchPanel").css("height", "33px");
                $("#searchPanel").css("background-color", "transparent");
                $("#searchPanel").css("border-radius", "5px");
            });
            
            if (checkSingleBit(COOKIE_DISPLAY_MODE, SMH_MODE_SHOW_HIDDEN_PHONES)){
                // Ajout des numéros cachés
                var attribut = [
                    'noAccentFullName',
                    'title',
                    'description',
                    'titre',
                    'service',				
                    'direction',
                    'phone',
                    //'mobile',
                    'hiddenPhone',
                    'site'
                ];
            }else{
                var attribut = [
                    'noAccentFullName',
                    'title',
                    'description',
                    'titre',
                    'service',				
                    'direction',
                    'phone',
                    'mobile',
                    'site'
                ];
            }

            var liIcons = [
                '<i class="fa fa-user" aria-hidden="true"></i>',
                '<i class="fa fa-user" aria-hidden="true"></i>',
                '<i class="fa fa-graduation-cap" aria-hidden="true"></i>',
                '<i class="fa fa-graduation-cap" aria-hidden="true"></i>',
                '<i class="fa fa-sitemap" aria-hidden="true"></i>',
                '<i class="fa fa-sitemap" aria-hidden="true"></i>',
                '<i class="fa fa-phone" aria-hidden="true"></i>',
                '<i class="fa fa-mobile" aria-hidden="true"></i>',
                '<i class="fa fa-home" aria-hidden="true"></i>'
            ];
            var indicesAgents = [];
            // html à afficher dans la fiche de profil
            var message = "";
            var form = document.getElementById("auto-suggest");
            var input = form.search;
            // les suggestions seront affichées sous forme de liste html
            var list = document.createElement("ul");
            list.className = "suggestions";
            list.style.display = "none";
            form.appendChild(list);
            input.onkeydown = function(event){
                if (event.keyCode == 13){
                    alert("");
                }
            }
            // dès que l'utilisateur écrit un caractère
            input.onkeyup = function(){
                message = "";
                indicesAgents = [];
                var c=agents.length;
                var txt = this.value;
                if (!txt){
                    empty = true;
                    $("#searchPanel").css("height", "33px");
                    $("#searchPanel").css("background-color", "transparent");
                    list.style.display = "none";
                    return;
                }
                // premier caractère non-alphanumérique
                if (G_EXPR_NOTALPHANUM.test(txt[0])){
                    empty = true;
                    $("#searchPanel").css("height", "33px");
                    $("#searchPanel").css("background-color", "transparent");
                    list.style.display = "none";
                    return;
                }
                // longueur de la chaine inférieure à 3
                if (txt.length < 3 && G_EXPR_NOTNUM.test(txt[0])){
                    empty = true;
                    $("#searchPanel").css("height", "33px");
                    $("#searchPanel").css("background-color", "transparent");
                    list.style.display = "none";
                    return;
                }
                // Affichage des suggestions
                var suggestions = 0;
                var frag = document.createDocumentFragment();
                var hiliteString;
                for (var i=0; i<c; i++){
                    var agent = agents[i];
                    for (var j=0, d=attribut.length; j<d; j++){
                        if (new RegExp(txt, "i").test(agent[attribut[j]])){
                            empty = false;
                            $("#searchPanel").css("height", "50%");
                            $("#searchPanel").css("background-color", "rgba(240, 240, 240, 0.9)");
                            $("#searchPanel").css("border-radius", "5px");
                            indicesAgents.push(i);
                            var word = document.createElement("li");
                            frag.appendChild(word);
                            if (attribut[j] == 'title'){
                                /*On affiche le champ de suggestions*/
                                empty = false;
                                $("#searchPanel").css("height", "50%");
                                $("#searchPanel").css("background-color", "rgba(240, 240, 240, 0.9)");
                                $("#searchPanel").css("border-radius", "5px");

                                word.innerHTML = '<div>' + liIcons[j] + ' ' + agent.title.replace(new RegExp("("+txt+")", "i"), "<strong style=\"font-size: 15px; color: #eb8f00\">$1</strong>");
                                word.innerHTML += (agent.poste!=null && agent.poste!="" ? ' | ' + agent.poste : "");
                                word.innerHTML += (agent.phone!=null && agent.phone!="" ? ' | ' + agent.phone : "");
                                
                                if (hasTheRight(SMH_VIEW_MOBILES)){
                                    word.innerHTML += (agent.mobile!=null && agent.mobile!="" ? ' | ' + agent.mobile : "");
                                }

                                if (checkSingleBit(COOKIE_DISPLAY_MODE, SMH_MODE_SHOW_HIDDEN_PHONES)){
                                    word.innerHTML += (agent.hiddenPhone!=null && agent.hiddenPhone!="" ? ' | ' + agent.hiddenPhone : "");
                                }

                                word.innerHTML += (agent.site!=null && agent.site!="" ? ' | ' + agent.site : "");
                                word.innerHTML += '</div>';
                            }
                            else{
                                if (attribut[j] == 'noAccentFullName'){
                                    /*On affiche le champ de suggestions*/
                                    empty = false;
                                    $("#searchPanel").css("height", "50%");
                                    $("#searchPanel").css("background-color", "rgba(240, 240, 240, 0.9)");
                                    $("#searchPanel").css("border-radius", "5px");

                                    hiliteString = accent_folded_hilite(agent.title, txt);

                                    //word.innerHTML = '<div>' + liIcons[j] + ' ' + agent.title.replace(new RegExp("("+txt+")", "i"), "<strong style=\"font-size: 15px; color: #eb8f00\">$1</strong>");
                                    word.innerHTML = '<div>' + liIcons[j] + ' ' + hiliteString;
                                    word.innerHTML += (agent.poste!=null && agent.poste!="" ? ' | ' + agent.poste : "");
                                    word.innerHTML += (agent.phone!=null && agent.phone!="" ? ' | ' + agent.phone : "");
                                    
                                    if (hasTheRight(SMH_VIEW_MOBILES)){
                                        word.innerHTML += (agent.mobile!=null && agent.mobile!="" ? ' | ' + agent.mobile : "");
                                    }

                                    if (checkSingleBit(COOKIE_DISPLAY_MODE, SMH_MODE_SHOW_HIDDEN_PHONES)){
                                        word.innerHTML += (agent.hiddenPhone!=null && agent.hiddenPhone!="" ? ' | ' + agent.hiddenPhone : "");
                                    }
                                    
                                    word.innerHTML += (agent.site!=null && agent.site!="" ? ' | ' + agent.site : "");
                                    word.innerHTML += '</div>';
                                }
                                else{
                                    word.innerHTML = '<div>';
                                    word.innerHTML += liIcons[j] + ' ' + agent[attribut[j]].replace(new RegExp("("+txt+")","i"), "<strong style=\"font-size: 15px; color: #eb8f00\">$1</strong>") + ' | ' + agent.title;
                                    word.innerHTML += '</div>';
                                }
                            }
                            word.mot = agent.title;
                            // clic sur une suggestion ==> on affiche la fiche de profil correspondante
                            word.onmousedown = function(){
                                message = "";
                                input.focus();
                                input.value = this.mot;
                                $("#ok").click();
                                message = "";
                                return false;
                            };
                            suggestions++;
                            break;
                        }
                    }
                }
                if(suggestions){
                    list.innerHTML = "";
                    list.appendChild(frag);
                    list.style.display = "block";
                }
                else {
                    list.style.display = "none";			
                }
            };

            input.onblur = function(){
                if(this.value==""){
                    this.placeholder = "Rechercher...";
                    list.style.display = "none";
                }
            };
            input = form.search;
            message = "";
            
            // Affichage d'une fiche de profil
            $("#ok").click(function(){
                if (input.value == null){
                    return;
                }
                var name = input.value;
                var len = indicesAgents.length;
                if (len === 0){
                    return;
                }
                var k = 0;
                while (k<len && agents[indicesAgents[k]].title!=name){
                    k++;
                }
                var index = indicesAgents[k];
                if (message != ""){
                    alert (message);
                    return;
                }
                var mail = agents[index].email;
                var nom = agents[index].title;
                var image = agents[index].image;
                var phone = agents[index].phone;
                var hPhone = agents[index].hiddenPhone;
                var mobile = agents[index].mobile;
                var fax = agents[index].fax;
                var titre = agents[index].titre;
                var parent = agents[index].responsable;
                var service = agents[index].department;
                var direction = agents[index].ou;
                var fonction = agents[index].fonction;
                var poste = agents[index].poste;
                var matricule = agents[index].matricule;
                var site = agents[index].site;
                var displayName = nom;
                if (displayName == '<?php echo STR_POSTE_VACANT; ?>'){
                    displayName = 'le ' + phone;
                }
                
                // On récupère les information sur l'agent dans des variables globales
                G_DESTNUMBER = phone;
                G_DESTMOBILE = mobile;
                G_DESTNAME = agents[index].title;
                G_DESTPHOTO = image;

                message = '<div style=\"text-align: left; font-size: 16px; padding-left: 10%; padding-right: 10%; padding-bottom: 0.5%; color: ' + agents[index].itemTitleColor + ';\"><h4 style=\"text-align: center; font-size: 25px; margin-bottom: 3px;\"><b>' + nom + ' </b></h4>';
                message += (image != null ? '</br><div><img class="image" src=\"' + image : "");
                message += (image != null ? '\" alt=\"Image de ' + nom : "");
                message += (image != null ? '\" title=\"' + nom : "");
                message += '\" \"/>';
                message += '<p style=\"text-align: left; float: right;\">';
                
                <?php 
                if (isset($_SESSION['connected'])){ ?>
                    /* D'abord le numéro caché si il existe et à défaut le numéro officiel */
                    if (checkSingleBit(COOKIE_DISPLAY_MODE, SMH_MODE_SHOW_HIDDEN_PHONES) && hPhone!=null && hPhone!=''){
                        G_DESTNUMBER = hPhone;
                        message += '<i class="fa fa-phone" aria-hidden="true"></i>&nbsp;<a style=\"color: #4169e1;cursor:pointer;\" onClick="appelFixe();" title=\"Appeler '+displayName+'\">' + hPhone + '</a></br>';
                    }else{
                        if (phone!=null && phone!=''){
                            message += '<i class="fa fa-phone" aria-hidden="true"></i>&nbsp;<a style=\"color: #4169e1;cursor:pointer;\" onClick="appelFixe();" title=\"Appeler '+displayName+'\">' + phone + '</a></br>';
                        }
                    }
                <?php
                }else{ ?>
                    /* D'abord le numéro caché si il existe et à défaut le numéro officiel */
                    if (checkSingleBit(COOKIE_DISPLAY_MODE, SMH_MODE_SHOW_HIDDEN_PHONES) && hPhone!=null && hPhone!=''){
                        G_DESTNUMBER = hPhone;
                        message += '<i class="fa fa-phone" aria-hidden="true"></i>&nbsp;<a style=\"color: #4169e1;cursor:pointer;\" title=\"Connectez vous pour pouvoir appeler '+displayName+'\">' + hPhone + '</a></br>';
                    }else{
                        if (phone!=null && phone!=''){
                            message += '<i class="fa fa-phone" aria-hidden="true"></i>&nbsp;<a style=\"color: #4169e1;cursor:pointer;\" title=\"Connectez vous pour pouvoir appeler '+displayName+'\">' + phone + '</a></br>';
                        }
                    }
                <?php } ?>

                <?php 
                if (isset($_SESSION['connected'])){ ?>
                    if (hasTheRight(SMH_VIEW_MOBILES)){
                        message += (mobile!=null && mobile!='' ? '<i class="fa fa-mobile" aria-hidden="true"></i>&nbsp;<a  href=\"#\" style=\"color: #4169e1\" cursor:pointer;\" onClick="appelPortable();" title=\"Appeler '+displayName+' sur son portable\">' + mobile + '<a/></br>' : "");
                    }
                <?php } ?>

                message += (fax!=null && fax!='' ? '<i class="fa fa-fax" aria-hidden="true"></i> &nbsp <b>Fax : </b>' + fax : "");                    
                message += (mail!=null && mail!='' ? '<i class="fa fa-envelope" aria-hidden="true"></i> &nbsp;<a style=\"color: #4169e1;\" href=\"mailto: ' + mail + '\" title=\"' + mail + '\">Envoyer un e-mail</a></br>' : "");
                
                if (site!=null && site.length>0){
                    message += '<b>Site : </b>' + site + "</br></br>";
                }
                message += '</p></div></br>';
                message += '<div style=\"float: left;\">';
                message += (titre!=null && titre!='' ? '<b>Titre : </b>' + titre + '</br>' : "");
                
                if (checkSingleBit(COOKIE_DISPLAY_MODE, SMH_MODE_SHOW_EMPLOYEE_NUMBER)){
                    if (matricule!=null && matricule!=""){
                        message += '<b style="float : left">Matricule :&nbsp</b>' + matricule + '</br>';
                    }
                    
                    if (poste!=null && poste.length>0){
                        message += '<b>Poste : </b>' + poste + "</br></br>";
                    }
                }else{
                    message+="<br>"
                }

                // Agent sur plusieurs postes
                if (agents[index].AutrePoste!=null && agents[index].AutrePoste.length > 0 ){
                    message += 'L\'agent occupe plusieurs postes</br></br>';
                }
                    
                if (agents[index].replace!=null){
                    message += '<b>Remplace : </b>' + agents[index].replace + '</br>';
                }
                else{
                    message += (parent!=null && parent!='' ? '<b>Responsable : </b><a style=\"color: #b00;\" href=\"#\" title=\"Responsable\">' + parent + ' <i class="fa fa-external-link" aria-hidden="true"></i></a></br>' : "");
                }
                
                message += (service!=null && service!='' ? '<b>Service : </b>' + service + '</br>' : "");
                message += (direction!=null && direction!='' ? '<b>Direction : </b>' + direction + '</br>' : "");
                message += (fonction!="" ? '<b>Description du poste : </b>' + fonction : "");
                message += '</br></div></div>';
                
                setActiveAgent(jQuery("#centerpanel"), agents[index].id);
                alert(message);
            });
        };
        
        
        jQuery(document).ready(function () {
            
            if (isIEBrowser()){
                smhNotificationMessage("alert", "Organigramme", "Cette application n'est pas compatible avec Internet Explorer.\nUtilisez plutôt <strong>FireFox</strong>", "smhCloseTab();");
            }
            
    <?php
            /* Vérification que la session est encore active */
            if (isset($_SESSION['endSessionTime'])){
                $timeDiff = $_SESSION['endSessionTime'] - time();
                if ($timeDiff > 0){
                    // Mise en place d'un timer pour la fermeture auto ...
                    echo "setTimeout(function(){window.location.assign(\"".PAGE_ORGCHART."\");},". 1000*$timeDiff .");";        
                }
            }
            else{
                ?>
                clearApplicationCookies();
                <?php
                // Suppression des cookies
                
            }

            if(isset($_SESSION['connected'])){
                // Si l'utilisateur vient de se connecter on le salue
                if (isset($_POST['login']) && $_POST['login'] != ""){
                    if (isset($_COOKIE[COOKIE_USER_NAME]) && $_COOKIE[COOKIE_USER_NAME] != ""){
                        echo "\nsmhPopupMessage('info', 'Bienvenue','".$_COOKIE[COOKIE_USER_NAME]."');";
                        //echo "\nsmhPopupMessage('info', 'Bienvenue','".$_COOKIE[COOKIE_USER_PHOTO]."');";
                    } else {
                        echo "\nsmhPopupMessage('info', null, 'Bienvenue');";
                    }
                } else{
                    //echo "\nsmhPopupMessage('danger', null ,'Erreur de connexion');";
                }
            } else {
                if (defined("VERBOSE_MODE")){
                    echo "\nsmhPopupMessage('info', null ,'Bienvenue');";
                }
            }

    ?>
            jQuery.ajaxSetup({
                cache: false
            });
            
            jQuery('#contentpanel').layout(
            {
                center__paneSelector: "#centerpanel"
                , center__onresize: function () {
                    if (orgDiagram != null) {
                        jQuery("#centerpanel").orgDiagram("update", primitives.common.UpdateMode.Refresh);
                    }
                }
            });
            
            function ContainsKeyValue(obj, key, value) {
                if (obj[key] == value)
                    return { exist: true, json: obj };
                for (all in obj) {
                    if (obj[all] != null && obj[all][key] == value)
                        return { exist: true, json: obj[all] };
                    if (typeof obj[all] == "object" && obj[all] != null) {
                        var found = ContainsKeyValue(obj[all], key, value);
                        if (found.exist == true)
                            return { exist: true, json: found.json };
                    }
                }
                return { exist: false, json: null };
            }
            Setup(jQuery("#centerpanel"));
            LoadData(jQuery("#centerpanel"));
        });
            
        // JHB - Agent actif
        function setActiveAgent(selector, id){
            selector.orgDiagram("option", {
                        items: agents,
                        cursorItem: id,
                        highlightItem: id,
                        selectedItems: id
                    });
            selector.orgDiagram("update");
        }
        function Setup(selector) {
            orgDiagram = selector.orgDiagram(GetOrgDiagramConfig());
            //orgDiagram = createWidget(jQuery("#centerpanel"));
            ShowGraphicsType(selector.orgDiagram("option", "actualGraphicsType"));
        }
        
        function LoadData(selector) {
            // Mise à jour des liens entre les agents sur plusieurs postes
            //
            for (var index = 0; index < multipostes.length; index += 1) {
                var link = multipostes[index];

                var jobAnnotation = new primitives.orgdiagram.ConnectorAnnotationConfig(link.fromItem, link.toItem);
                jobAnnotation.id = index;
                jobAnnotation.selectItems = true;
                jobAnnotation.lineWidth = 1;
                jobAnnotation.connectorPlacementType = <?php echo SCRIPT_JOBS_PLACEMENT;?>;    
                jobAnnotation.connectorShapeType = <?php echo SCRIPT_JOBS_ARROW;?>;
                jobAnnotation.lineType = <?php echo SCRIPT_JOBS_LINE;?>;
                jobAnnotation.color = <?php echo SCRIPT_JOBS_COLOR;?>;
                
                //jobAnnotation.label = "Agent sur plusieurs postes";
                /// Ajout de la fleche
                //  => Un seul sens suffit
                if (G_ANNOTATIONSHASH.hasOwnProperty(link.fromItem)) {
                    G_ANNOTATIONSHASH[link.fromItem].push(jobAnnotation);
                } else {
                    G_ANNOTATIONSHASH[link.fromItem] = [jobAnnotation];
                }                        
            }
            
            // La "racine" est selectionnée
            var index, len, firstItem, fullName, posPrefix, prefix, matLen;
            firstItem = agents[0].id;
            prefix = "<?php echo MATRICULE_PREFIXE; ?>";
            for (index = 0, len = agents.length; index < len; index++) {
                // Cacher le nom des agents ?
                if (!checkSingleBit(COOKIE_DISPLAY_MODE, SMH_MODE_HIDE_NAMES)){
                    agents[index].title = agents[index].prenom + " " + agents[index].nom;
                    agents[index].label = agents[index].title;
                }
                agents[index].ou = agents[index].direction;
                agents[index].department = agents[index].service;

                // On conserve une version sans accent du nom
                fullName = agents[index].prenom + " " + agents[index].nom;
                agents[index].noAccentFullName = accent_fold(fullName);

                // Nettoyage du numéro de matricule
                matLen = agents[index].matricule.length;
                if (matLen>1){
                    // Retrait du préfixe
                    if (prefix.length>0){
                        posPrefix = agents[index].matricule.indexOf(prefix);
                        if (posPrefix != -1){
                            agents[index].matricule = agents[index].matricule.slice(prefix.length);
                        }
                    }

                    // Mise en place des "0"
                    if (matLen < <?php echo MATRICULE_LONGUEUR; ?>){
                        var complement = "";
                        for (count=0; count<(<?php echo MATRICULE_LONGUEUR; ?> - matLen); count++){
                            complement+="0";
                        }
                        agents[index].matricule = complement + agents[index].matricule;
                    }
                }
                
                // Sur plusieurs job => modification du template par défaut pour afficher différement
                if (G_ANNOTATIONSHASH.hasOwnProperty(agents[index].id)) {
                    agents[index].templateName = "defaultConnectedItemTemplate";
                }

                // Si pas de tel. alors on utilise le tel. principal (si il existe ...)
                if (agents[index].phone == null || agents[index].phone==""){
                    if (agents[index].secondaryPhone != null){
                        agents[index].phone = agents[index].secondaryPhone;
                    }else{
                        agents[index].phone = "";
                    }
                }

                // Le poste n'est pas NULL
                if (agents[index].poste == null){
                    agents[index].poste = "";
                }
                // Le titre n'est pas NULL
                if (agents[index].titre == null){
                    agents[index].titre = "";
                }
                
                // Si je n'ai pas de description, alors j'utilise le poste
                if (agents[index].description == ""){
                    agents[index].description = agents[index].poste;
                }
                // Si le poste n'existe pas, le titre est utilisé
                if (agents[index].poste == ""){
                    agents[index].poste = agents[index].titre;
                }
                
                // Si la version anonyme est activée, on remplace la photo de l'agent par une photo générique
                if (checkSingleBit(COOKIE_DISPLAY_MODE, SMH_MODE_HIDE_NAMES)){
                    agents[index].image = "images/photos/nophoto.png";
                    agents[index].title = agents[index].poste;
                }else{
                    if (G_ANNOTATIONSHASH.hasOwnProperty(agents[index].id)){
                        agents[index].templateName = "defaultConnectedItemTemplate";
                    }
                }
                                
                agents[index].fonction = agents[index].description;
                
                // Affichage vertical
                if (checkSingleBit(COOKIE_DISPLAY_MODE, SMH_MODE_VERTICAL)){
                    agents[index].childrenPlacementType = primitives.common.ChildrenPlacementType.Vertical;
                }else{                
                    // Sinon on tient compte de la donnée issue de l'annuaire
                    switch (agents[index].orientation){
                        case "Vertical" :
                        case "vertical" :
                            agents[index].childrenPlacementType = primitives.common.ChildrenPlacementType.Vertical;
                            break;
                        case "Matrice" :
                        case "matrice" :
                            agents[index].childrenPlacementType = primitives.common.ChildrenPlacementType.Matrix;
                            break;
                        default :
                            agents[index].childrenPlacementType = primitives.common.ChildrenPlacementType.Horizontal;
                            break;
                    }
                }

                treeItems[agents[index].id] = agents[index];
            }
            agents[0].templateName = "contactTemplate"; // Par défaut ...
            
            // Gestion des remplacements
            //
            // En version anonyme on n'affiche pas les remplacements

                if (remplacements!=null){
                    for (index = 0, len = remplacements.length; index < len; index++) {
                        dependance = new primitives.orgdiagram.HighlightPathAnnotationConfig();
                        dependance.items = [remplacements[index].from,remplacements[index].to];
                        dependance.annotationType = primitives.common.AnnotationType.HighlightPath;
                        dependance.color = <?php echo SCRIPT_REPLACEMENT_COLOR;?>;
                        dependance.lineType = <?php echo SCRIPT_REPLACEMENT_LINE;?>;
                        dependance.showArrows = false;
                        dependance.lineWidth = 2;       // 2 au minimum pour disposer de pointillés
                        G_ANNOTATIONS.push(dependance);
                    }
                    
                    G_REPLACEMENTSCOUNT = G_ANNOTATIONS.length;
                }
                else{
                    G_REPLACEMENTSCOUNT = 0;
                }

            selector.orgDiagram("option", {
                items: agents,
                annotations: G_ANNOTATIONS,
                highlightLinesColor: primitives.common.Colors.Blue,
                highlightLinesWidth: 1.5,
                highlightLinesType: primitives.common.LineType.Dotted,
                cursorItem: firstItem,
                highlightItem: firstItem
            });

            selector.orgDiagram("update");
        }
        
        function Update(selector, updateMode){
            selector.orgDiagram("option", GetOrgDiagramConfig());
            selector.orgDiagram("update", updateMode);
            ShowGraphicsType(selector.orgDiagram("option", "actualGraphicsType"));
        }
        
        function GetOrgDiagramConfig() {
            var graphicsType = primitives.common.GraphicsType.SVG;
            
            // Développement des "fiches"
            var pageFitMode = (checkSingleBit(COOKIE_DISPLAY_MODE, SMH_MODE_FULL_SIZE)?0:3);

            // Affiche vertical
            var verticalAlignment;
            var horizontalAlignment;
            if (checkSingleBit(COOKIE_DISPLAY_MODE, SMH_MODE_VERTICAL)){
                verticalAlignment = 0;
                horizontalAlignment = 1;
            }else{
                verticalAlignment = 1;
                horizontalAlignment = 0;
            }
            
            var orientationType = 0;
            var minimalVisibility = 2;
            var leavesPlacementType = 2;
            var hasButtons = primitives.common.Enabled.Auto;
            
            // JHB -- Forrme du lien hiérarchique (Rectangulaire = 0, triangulaire = 1, Incurvé = 2)
            var connectorType = 0;
            var elbowType = 0;
            var showLabels = primitives.common.Enabled.Auto;
            var labelOrientation = primitives.text.TextOrientationType.Horizontal;
            var labelPlacement = primitives.common.PlacementType.Top;
            var color = "#b7b7b7";
            var lineWidth = 1;
            var lineType = 0;
            var arrowsDirection = 0;
            var normalLevelShift = 20;
            var dotLevelShift = 20;
            var lineLevelShift = 10;
            var normalItemsInterval = 10;
            var dotItemsInterval = 4;    // JHB -- Ecart entre les "points"
            var lineItemsInterval = 2;
            var cousinsIntervalMultiplier = 5;
            
            //  Ajout des  boutons à droite de chaque fiche minimisée
            //
            var buttons = [];
            if (!checkSingleBit(COOKIE_DISPLAY_MODE, SMH_MODE_HIDE_NAMES)){
                buttons.push(new primitives.orgdiagram.ButtonConfig("properties", "ui-icon-contact", "Afficher la fiche complète"));
                
                if (!_getCookieByName(COOKIE_USER_PHONE).length>0){
                    buttons.push(new primitives.orgdiagram.ButtonConfig("call", "ui-icon-comment", "Connectez vous pour pouvoir appeler"));
                } else{
                    buttons.push(new primitives.orgdiagram.ButtonConfig("call", "ui-icon-comment", "Appeler sur le fixe"));
                }

                // Appel des mobiles
                if (hasTheRight(SMH_VIEW_MOBILES)){
                    buttons.push(new primitives.orgdiagram.ButtonConfig("callMobile", "ui-icon-signal-diag", "Appeler sur le portable"));
                }
            }else{
                buttons.push(new primitives.orgdiagram.ButtonConfig("nothing", "ui-icon-comment", "Connectez-vous pour pouvoir appeler"));
            }                
            
            // Mes différents modèles ...
            var templates = [
                getContactTemplate(),                   // "Normal" par défaut      
                getCallOutTemplate(),                   // "Sélectionné" par défaut   
                getDefaultTemplate(),                   // Minimisé par défaut
                getDefaultConnectedItemTemplate()];     // Minimisé + plusieurs postes

            
            return {
                graphicsType: graphicsType,
                pageFitMode: pageFitMode,
                orientationType: orientationType,
                verticalAlignment: verticalAlignment,
                horizontalAlignment: horizontalAlignment,
                arrowsDirection: arrowsDirection,
                connectorType: connectorType,
                elbowType: elbowType,
                minimalVisibility: minimalVisibility,
                leavesPlacementType: leavesPlacementType,
                hasButtons: hasButtons,
                buttons: buttons,
                templates: templates,
                onButtonClick: onButtonClick,
                onCursorChanging: onCursorChanging,
                onHighlightChanging: onHighlightChanging,
                onMouseClick: onMouseClick,
                onMouseDblClick: onMouseDblClick,
                onItemRender: onTemplateRender,
                itemTitleFirstFontColor: primitives.common.Colors.White,
                itemTitleSecondFontColor: primitives.common.Colors.White,
                showLabels: showLabels,
                labelOrientation: labelOrientation,
                labelPlacement: labelPlacement,
                labelOffset: 2,
                linesType: lineType,
                linesColor: color,
                linesWidth: lineWidth,
                defaultTemplateName: "defaultTemplate",
                defaultCalloutTemplateName: "callOutTemplate",
                normalLevelShift: normalLevelShift,
                dotLevelShift: dotLevelShift,
                lineLevelShift: lineLevelShift,
                normalItemsInterval: normalItemsInterval,
                dotItemsInterval: dotItemsInterval,
                lineItemsInterval: lineItemsInterval, 
                cousinsIntervalMultiplier: cousinsIntervalMultiplier,
                hasSelectorCheckbox: primitives.common.Enabled.False,
            };
        }
        
        // Modèle par défaut pour les fiches minimisées (taille d'un petit rectangle)
        function getDefaultTemplate() {
            var result = new primitives.orgdiagram.TemplateConfig();
            result.name = "defaultTemplate";
            var minimizedItemSize = 4;
            result.minimizedItemSize = new primitives.common.Size(minimizedItemSize, minimizedItemSize);
            result.minimizedItemShapeType = 0;
            result.minimizedItemBorderColor = null;
            result.minimizedItemFillColor = null;
            result.minimizedItemOpacity = 1.0;  
            return result;
        }
        
        // Modèle pour les agents sur plusieurs postes
        function getDefaultConnectedItemTemplate() {
            var result = new primitives.orgdiagram.TemplateConfig();
            result.name = "defaultConnectedItemTemplate";

            // Plus large
            var minimizedItemSize = 4;
            result.minimizedItemSize = new primitives.common.Size(minimizedItemSize, minimizedItemSize);
            result.minimizedItemShapeType = 1; // 0 => rectangle - 1 => cercle
            result.minimizedItemLineWidth = 1.0;
            result.minimizedItemLineType = 0;
            result.minimizedItemBorderColor = null;
            result.minimizedItemFillColor = null;
            result.minimizedItemOpacity = 1.0;
            return result;
        }
        
        // Affichage du modèle sélectionné
        // Modèle par défaut   
        function getContactTemplate() {
            var result = new primitives.orgdiagram.TemplateConfig();
            result.name = "contactTemplate";
            result.itemSize = new primitives.common.Size(250, 105);
            var itemTemplate = jQuery(
                '<div class="bp-item bp-corner-all bt-item-frame">'
                + '<div name="titleBackground" class="bp-item bp-corner-all bp-title-frame" style="top: 2px; left: 2px; width: 246px; height: 20px;">'
                
                // Si la version anonyme est desactivée, on affiche le nom, la photo, la description
                <?php
                    if (!checkSingleBit(COOKIE_DISPLAY_MODE, SMH_MODE_HIDE_NAMES)){
                        echo '+ \'<div name="title" class="bp-item bp-title" style="top: 3px; left: 6px; width: 208px; height: 18px;">\'';
                        echo "+ '</div>'";
                        echo "+ '</div>'";
                        echo '+ \'<div class="bp-item bp-photo-frame" style="top: 28px; left: 2px; width: 50px; height: 60px;">\'';
                        echo '+ \'<img name="photo" style="height: 60px; width: 50px;" />\'';
                        echo "+ '</div>'";
                        echo '+ \'<div name="description" class="bp-item" style="top: 26px; left: 58px; width: 192px; height: 45px; font-size: 12px;"></div>\'';
                        /*
                        echo '+ \'<div name="hiddenPhone" class="bp-item " style="top: 62px; left: 58px; width: 162px; height: 18px; font-size: 12px;"></div>\'';
                        echo '+ \'<div name="phone" class="bp-item " style="top: 62px; left: 58px; width: 162px; height: 18px; font-size: 12px;"></div>\'';
                        echo '+ \'<div class="bp-item" style="top: 74px; left: 58px; width: 162px; height: 18px; font-size: 12px;"><a name="email" title="Ecrire un mail" href="#" target="_top"></a></div>\'';
                        */
                        echo '+ \'<div name="hiddenPhone" class="bp-item " style="top: 74px; left: 63px; width: 162px; height: 18px; font-size: 12px;font-weight: bold;"></div>\'';
                        echo '+ \'<div name="phone" class="bp-item " style="top: 74px; left: 63px; width: 162px; height: 18px; font-size: 12px; font-weight: 900;"></div>\'';
                        echo '+ \'<div class="bp-item" style="top: 74px; left: 105px; width: 162px; height: 18px; font-size: 12px;"><a name="email" title="Ecrire un mail" href="#" target="_top"></a></div>\'';
                    }
                    // Sinon on  n'affiche que le poste/titre et la description
                    else{
                        echo '+ \'<div name="title" class="bp-item bp-title" style="top: 3px; left: 6px; width: 208px; height: 18px;">\'';
                        echo "+ '</div>'";
                        echo "+ '</div>'";
                        echo '+ \'<div class="bp-item bp-photo-frame" style="top: 28px; left: 2px; width: 50px; height: 60px;">\'';
                        echo '+ \'<img name="photo" style="height: 60px; width: 50px;" />\'';
                        echo "+ '</div>'";
                        echo '+ \'<div name="description" class="bp-item" style="top: 26px; left: 58px; width: 192px; height: 45px; font-size: 12px;"></div>\'';
                    }
                    echo "+ '</div>'";
                ?>

            ).css({
                width: result.itemSize.width + "px",
                height: result.itemSize.height + "px"
            }).addClass("bp-item bp-corner-all bt-item-frame");
            result.itemTemplate = itemTemplate.wrap('<div>').parent().html();
            return result;
        }

        
        // Affichage de l'item survolé avec le curseur de la souris : DONE
        // Modèle par défaut en mode "callOut" => les bulles
        function getCallOutTemplate() {
            var result = new primitives.orgdiagram.TemplateConfig();
            result.name = "callOutTemplate";
            result.itemSize = new primitives.common.Size(185, 100);            
            var itemTemplate = jQuery(
            '<div class="bp-item bp-corner-all bt-item-frame">'
                + '<div name="titleBackground" class="bp-item bp-corner-all bp-title-frame" style="top: 2px; left: 2px; width: 181px; height: 20px;">'
                // Si la version anonyme est désactivée on affiche le nom, la photo et la description
                <?php
                    if (!checkSingleBit(COOKIE_DISPLAY_MODE, SMH_MODE_HIDE_NAMES)){
                        echo '+ \'<div name="title" class="bp-item bp-title" style="top: 3px; left: 6px; width: 208px; height: 18px;">\'';
                        echo "+ '</div>'";
                        echo "+ '</div>'";
                        echo '+ \'<div class="bp-item bp-photo-frame" style="top: 26px; left: 2px; width: 50px; height: 60px;">\'';
                        echo '+ \'<img name="photo" style="height: 60px; width:50px;" />\'';
                        echo '+ \'</div>\'';
                        echo '+ \'<div name="description" class="bp-item" style="top: 26px; left: 56px; width: 127px; height: 40px; font-size: 10px;"></div>\'';
                        echo '+ \'<div name="phone" class="bp-item " style="top: 70px; left: 56px; width: 162px; height: 18px; font-size: 10px;"></div>\'';
                    }
                    // Sinon on n'affiche que le poste/titre et la description
                    else{
                        echo '+ \'<div name="title" class="bp-item bp-title" style="top: 3px; left: 6px; width: 208px; height: 18px;">\'';
                        echo "+ '</div>'";
                        echo "+ '</div>'";
                        echo '+ \'<div name="description" class="bp-item" style="top: 26px; left: 6px; width: 127px; height: 40px; font-size: 10px;"></div>\'';
                    }
                    echo "+ '</div>'";
                ?>

            ).css({
                width: result.itemSize.width + "px",
                height: result.itemSize.height + "px"
            }).addClass("bp-item bp-corner-all bt-item-frame");
            result.itemTemplate = itemTemplate.wrap('<div>').parent().html();
            return result;
        }
        
        // Affichage de l'item sélectionné et survolé
        function onTemplateRender(event, data) {
            switch (data.renderingMode) {
                case primitives.common.RenderingMode.Create:
                    data.element.find("[name=email]").click(function(e){
                        primitives.common.stopPropagation(e);
                    });
                    break;
                case primitives.common.RenderingMode.Update:
                    break;
            }
            var itemConfig = data.context,
                itemTitleColor = itemConfig.itemTitleColor != null ? itemConfig.itemTitleColor : primitives.common.Colors.RoyalBlue;
            if (data.templateName == "contactTemplate" || 
                data.templateName == "callOutTemplate") {
                data.element.find("[name=photo]").attr({ "src": itemConfig.image });
                data.element.find("[name=titleBackground]").css({ "background": itemTitleColor });
                <?php 
                    if (checkSingleBit(COOKIE_DISPLAY_MODE, SMH_MODE_HIDE_NAMES)){
                        echo 'data.element.find("[name=title]").css({"font-size": "12px"});';
                    }
                ?>
                var mailElement = data.element.find("[name=email]");
                mailElement.attr({ "href": ("mailto:" + itemConfig.email + "?Subject=Information") });
                var texte = itemConfig["email"];
                
                var pos = texte.indexOf("@");
                if (pos == -1){
                    mailElement.text(texte);
                }
                else{
                    mailElement.text(texte.slice(0, pos));
                }

                // Vue selectionnée
                if (checkSingleBit(COOKIE_DISPLAY_MODE, SMH_MODE_SHOW_HIDDEN_PHONES)){
                    // Tel. cachés ?
                    var fields = ["title", "description", "hiddenPhone", "phone"];
                }else{
                    var fields = ["title", "description", "phone"];
                }
                
                for (var index = 0; index < fields.length; index += 1) {
                    field = fields[index];
                    var element = data.element.find("[name=" + field + "]");
                    if (element.text() != itemConfig[field]){
                        if (field == "phone" || field == "hiddenPhone"){
                            // Les tel. en gras
                            element.text.fontWeight="bold";
                            element.text(itemConfig[field]);
                        }else {
                            element.text(itemConfig[field]);
                        }
                    }
                }
            }
        }
        
        function onHighlightChanging(e, data) {
            var cursorItem = jQuery("#centerpanel").orgDiagram("option", "cursorItem");
            if (data.context != null){
                UpdateAnnotations(cursorItem, data.context.id);
            }
        }

        function onCursorChanging(e, data){
            data.oldContext.templateName = null;
            data.context.templateName = "contactTemplate";
            var highlightItem = jQuery("#centerpanel").orgDiagram("option", "highlightItem");
            UpdateAnnotations(data.context.id, highlightItem);
        }
        
        // Demande de confirmation d'un appel
        function confirmCall(dest){
            // Demande à l'utilisateur de confirmer l'appel
            var msg = "Voulez-vous appeler " + dest + " ?<br/>";
            document.getElementById("confirmPhoneText").innerHTML = msg;
            document.getElementById("phoneConfirm").style.display="block";                                
        }

        function confirmMobile(dest){
            // Demande à l'utilisateur de confirmer l'appel
            var msg = "Voulez-vous appeler " + dest + " sur son portable ?<br/>";
            document.getElementById("confirmMobileText").innerHTML = msg;
            document.getElementById("mobileConfirm").style.display="block";                                
        }
        
        // Annulation d'un appel
        function cancelCall(){
            document.getElementById("phoneConfirm").style.display="none";
            return false;
        }

        function cancelMobileCall(){
            document.getElementById("mobileConfirm").style.display="none";
            return false;
        }
        
        // Appel téléphonique
        //
        function makeCall(sourceNumber, destinationNumber, destinationName, destinationPhoto, prefix = ""){
            // Vérification des paramètres
            if (sourceNumber.length>0 && destinationNumber.length>0 && sourceNumber != destinationNumber)
            {
                // Ouverture d'un nouvel onglet pour faire patienter l'utilisateur
                var msg = '<div style="text-align : center"><div style="font-size : 24px; margin : 50px">';
                msg += destinationName + '<br/>' + destinationNumber + '</div>';
                msg += '<img src="' + destinationPhoto + '" style="border : 5px solid rgb(255, 157, 5); height : 150px; border-radius : 5px; margin-bottom : 30px"/>';
                msg += '<div style="text-align : center; font-size : 20px">';
                msg += 'Appel en cours &nbsp;<img src="css/images/loader4.gif" style="height : 25px"/></div>';
                msg += "</div>";
                
                var win = window.open("");
                win.document.write(msg);

                <?php
                    if (isset($_COOKIE[COOKIE_USER_PHONE]))
                    {
                ?>
                // Appel (après une seconde) d'une URL côté serveur qui se chargera de la mise en relation Asterisk
                setTimeout(function(){
                        var xhttp = new XMLHttpRequest();
                        xhttp.open("POST", "<?php echo PAGE_CALL_ASTERISK;?>", false);
                        xhttp.setRequestHeader("Content-type", "application/x-www-form-urlencoded");
                        xhttp.send("<?php echo CMD_CALL_FROM;?>="+sourceNumber+"&<?php echo CMD_CALL_TO?>="+prefix+destinationNumber+"&<?php echo CMD_CALL_TO_NAME?>="+destinationName);
                    }, 
                    <?php echo DELAY_PAGE_CALL_ASTERISK?>);
                <?php }?>
                
                // Fermeture automatique de la fenêtre
                setTimeout(function(){win.close();}, <?php echo DELAY_PAGE_AUTOCLOSE?>);
            }
        }

        // Appels téléphoniques sans paramètres ....
        //
        
        // ... fixe
        function appelFixe(){
            makeCall("<?php echo (isset($_COOKIE[COOKIE_USER_PHONE])&&strlen($_COOKIE[COOKIE_USER_PHONE])>0)?$_COOKIE[COOKIE_USER_PHONE]:'';?>", G_DESTNUMBER, G_DESTNAME, G_DESTPHOTO);
        }

        // ... mobile/portable
        function appelPortable(){
            // Nettoyage du num.
            var mobileNumber = G_DESTMOBILE.replace(/\s/g,'');
            makeCall("<?php echo (isset($_COOKIE[COOKIE_USER_PHONE])&&strlen($_COOKIE[COOKIE_USER_PHONE])>0)?$_COOKIE[COOKIE_USER_PHONE]:'';?>", mobileNumber, G_DESTNAME, G_DESTPHOTO, "0");
        }

        function onButtonClick(e, data) {
            // On récupère les information sur l'agent dans des variables globales
            G_DESTNUMBER = data.context.phone;
            G_DESTMOBILE = data.context.mobile;
            G_DESTNAME = data.context.title;
            G_DESTPHOTO = data.context.image;

            var displayName = G_DESTNAME;

            if (displayName == '<?php echo STR_POSTE_VACANT; ?>'){
                displayName = phone;
            }
            
            //var msg = "Voulez-vous appeler " + G_DESTNAME + " ?<br/>";
            
            // Si l'utilisateur a cliqué sur le bouton d'appel fixe
            if (data.name == "call")
            {
<?php
                if (isset($_SESSION['connected'])){
?>
                    // Vérifier que le destinataire et l'utilisateur ont un numéro de téléphone
                    if (G_DESTNUMBER!=null && G_DESTNUMBER!=""){
                            // On ne peut s'appeler soi-même ...
                            <?php 
                            if (isset($_COOKIE[COOKIE_USER_PHONE]))
                            {
                            ?>
                            if (G_DESTNUMBER != <?php echo "'".$_COOKIE[COOKIE_USER_PHONE]."'";?>){
                                confirmCall(displayName);
                            }
                            else{
                                smhNotificationMessage("info", "Appel", "Vous ne pouvez pas vous appeler vous même ...");
                            }
                            <?php } ?>
                    }
                    // si le destinataire n'a pas de numéro de téléphone on affiche un message d'erreur
                    else{
                        smhNotificationMessage("alert", "Erreur", "<strong>"+ G_DESTNAME + "</strong> n'a pas de numéro de téléphone");
                    }
<?php
                }
?>
            }
            else {
                // Appel du portable ?
                if (data.name == 'callMobile'){
                    if (data.context.mobile.length>0){
                        confirmMobile(displayName);
                    }
                }
                // Si l'utilisateur a cliqué sur le bouton info (ou ailleurs ...)
                else
                {
                    var mail = data.context.email;
                    var nom = data.context.title;
                    var image = data.context.image;
                    var phone = data.context.phone;
                    var hPhone = data.context.hiddenPhone;
                    var mobile = data.context.mobile;
                    var fax = data.context.fax;
                    var titre = data.context.titre;
                    var parent = data.parentItem;
                    var service = data.context.department;
                    var direction = data.context.ou;
                    var fonction = data.context.fonction;
                    var poste = data.context.poste;  
                    var matricule = data.context.matricule;
                    var site = data.context.site;
                    var replace = data.context.replace;
                    var autrePoste = data.context.AutrePoste;
                    var displayName = nom;
                    if (displayName == '<?php echo STR_POSTE_VACANT; ?>'){
                        displayName = 'le ' + phone;
                    }

                    // Ecriture du code HTML qui sera visible dans la fenêtre d'alerte
                    //

                    // Nom de l'agent
                    var message = '<div style=\"text-align: left; font-size: 16px; padding-left: 10%; padding-right: 10%; padding-bottom: 0.5%; color: ' + data.context.itemTitleColor + ';\"><h4 style=\"text-align: center; font-size: 25px; margin-bottom: 3px;\"><b>' + nom + ' </b></h4>';
                    
                    // Photo de l'agent
                    message += (image != null ? '</br><div><img class="image" src=\"' + image : "");
                    message += (image != null ? '\" alt=\"Image de ' + nom : "");
                   
                    // titre
                    message += (image != null ? '\" title=\"' + nom : "");
                    message += '\" \"/>';

                    // Coordonnées de l'agent : téléphone, fax, mail, adresse du site
                    message += '<p style=\"text-align: left; float: right;\">';
                    
                    <?php 
                    if (isset($_SESSION['connected'])){ ?>
                        /* D'abord le numéro caché si il existe et à défaut le numéro officiel */
                        if (checkSingleBit(COOKIE_DISPLAY_MODE, SMH_MODE_SHOW_HIDDEN_PHONES) && hPhone!=null && hPhone!=''){
                            message += '<i class="fa fa-phone" aria-hidden="true"></i>&nbsp;<a style=\"color: #4169e1;cursor:pointer;\" onClick="appelFixe();" title=\"Appeler '+displayName+'\">' + hPhone + '</a></br>';
                        }else{
                            if (phone!=null && phone!=''){
                                message += '<i class="fa fa-phone" aria-hidden="true"></i>&nbsp;<a style=\"color: #4169e1;cursor:pointer;\" onClick="appelFixe();" title=\"Appeler '+displayName+'\">' + phone + '</a></br>';
                            }
                        }
                    <?php
                    }else{ ?>
                        /* D'abord le numéro caché si il existe et à défaut le numéro officiel */
                        if (checkSingleBit(COOKIE_DISPLAY_MODE, SMH_MODE_SHOW_HIDDEN_PHONES) && hPhone!=null && hPhone!=''){
                            message += '<i class="fa fa-phone" aria-hidden="true"></i>&nbsp;<a style=\"color: #4169e1;cursor:pointer;\" title=\"Connectez vous pour pouvoir appeler '+displayName+'\">' + hPhone + '</a></br>';
                        }else{
                            if (phone!=null && phone!=''){
                                message += '<i class="fa fa-phone" aria-hidden="true"></i>&nbsp;<a style=\"color: #4169e1;cursor:pointer;\" title=\"Connectez vous pour pouvoir appeler '+displayName+'\">' + phone + '</a></br>';
                            }
                        }
                    <?php } ?>

                    // mobile (si l'agent a le droit)
                    <?php 
                    if (isset($_SESSION['connected'])){ ?>
                        if (hasTheRight(SMH_VIEW_MOBILES)){
                            message += (mobile!=null && mobile!='' ? '<i class="fa fa-mobile" aria-hidden="true"></i>&nbsp;<a  href=\"#\" style=\"color: #4169e1\" cursor:pointer;\" onClick="appelPortable();" >' + mobile + '<a/></br>' : "");
                        }
                    <?php } ?>
                    
                    message += (fax!=null && fax!='' ? '<i class="fa fa-fax" aria-hidden="true"></i> &nbsp <b>Fax : </b>' + fax : "");
                    message += (mail!=null && mail!='' ? '<i class="fa fa-envelope" aria-hidden="true"></i>&nbsp;<a style=\"color: #4169e1;\" href=\"mailto: ' + mail + '\" title=\"' + mail + '\">Envoyer un e-mail</a></br>' : "");
                    
        
                    // Localisation
                    if (site!=null && site.length>0)
                    {
                        message += '<b>Site : </b>' + site + "</br></br>";
                    }
                    message += '</p></div></br>';
                    message += '<div style=\"float: left;\">';
                    
                    // Informations sur l'agent
                    message += (titre!=null && titre!='' ? '<b>Titre : </b>' + titre + '</br>' : "");
                    
                    if (checkSingleBit(COOKIE_DISPLAY_MODE, SMH_MODE_SHOW_EMPLOYEE_NUMBER)){
                        if (matricule!=null && matricule!=""){
                            message += '<b>Matricule : </b>' + matricule + '</br>';
                        }
                        if (poste!=null && poste.length>0){
                            message += '<b>Poste : </b>' + poste + "</br></br>";
                        }
                    }else{
                        message+="<br>"
                    }

                    // Agent sur plusieurs postes
                    if (autrePoste!=null && autrePoste.length > 0){
                        message += 'L\'agent occupe plusieurs postes</br></br>';
                    }

                    // Nom du manager ou de l'agent remplacé
                    if (!checkSingleBit(COOKIE_DISPLAY_MODE, SMH_MODE_HIDE_NAMES)){
                        if (replace!=null){
                            message += '<b>Remplace : </b>' + data.parentItem.title + '</br>';
                        }else{
                            message += (parent!=null && parent!='' ? '<b>Responsable : </b><a style=\"color: #b00;\" href=\"#\" title=\"Responsable\">' + data.parentItem.title + ' <i class="fa fa-external-link" aria-hidden="true"></i></a></br>' : "");
                        }
                    }

                    message += (service!=null && service!='' ? '<b>Service : </b>' + service + '</br>' : "");
                    message += (direction!=null && direction!='' ? '<b>Direction : </b>' + direction + '</br>' : "");
                    message += (fonction!="" ? '<b>Description du poste : </b>' + fonction : "");
                    message += '</br></div></div>';
                    alert(message);
                }
            }
        }

        
        function onMouseClick(e, data) {}
        function onMouseDblClick(e, data) {}
        function ShowGraphicsType(graphicsType) {}
        
        // Changement de la fonction d'alerte native
        window.alert = function(native) {
            return function(message) {
                try {
                    jQuery("<div style=\"font-family: Trebuchet MS, Tahoma, Verdana, Arial, sans-serif; line-height:180%;\">" + message + "</div>").dialog({
                        modal:true, resizable:false, draggable:true
                    });
                } catch(e) {
                    native(message);
                }
            }
        }(window.alert);

        // Rechargement de la page ...
        //
        function reloadCurrentPage(){
            var value = document.getElementById("directions").value;
            var path = "<?php echo PAGE_ORGCHART;?>";
            
            // Envoi du formulaire pour rechargement de la page
            var form = $('<form></form>');

            form.attr("method", "post");
            form.attr("action", path);

            var field = $('<input></input>');
            field.attr("type", "hidden");
            field.attr("name", "<?php echo CMD_SOURCE;?>");
            field.attr("value", value);

            form.append(field);
            $(document.body).append(form);
            form.submit();
        }

        // Direction (ou DGA) dont on souhaite afficher les agents
        //
        function choixDirection() {
            reloadCurrentPage();
        }

        // Affichage de la boite des paramètres d'affichage
        function showParametersModal(){
            var modal = document.getElementById('displayMode');
            if (modal == null){
                return;
            }

            // Etat des cases à cocher
            //

            // Anonyme ?
            var checkbox = document.getElementById('hideNames');
            if (checkbox != null){
                if (checkSingleBit(COOKIE_DISPLAY_MODE, SMH_MODE_HIDE_NAMES)){
                    checkbox.checked = true;
                }else{
                    checkbox.checked = false;
                }
            }

            // Afficher les matricules ?
            checkbox = document.getElementById('showEmployeeNumbers');
            if (checkbox != null){
                if (checkSingleBit(COOKIE_DISPLAY_MODE, SMH_MODE_SHOW_EMPLOYEE_NUMBER)){
                    checkbox.checked = true;
                }else{
                    checkbox.checked = false;
                }
            }

            // Afficher les numéros masqués ?
            checkbox = document.getElementById('showHiddenPhones');
            if (checkbox != null){
                if (checkSingleBit(COOKIE_DISPLAY_MODE, SMH_MODE_SHOW_HIDDEN_PHONES)){
                    checkbox.checked = true;
                }else{
                    checkbox.checked = false;
                }
            }

            // Organigramme vertical ?
            checkbox = document.getElementById('showVertical');
            if (checkbox != null){
                if (checkSingleBit(COOKIE_DISPLAY_MODE, SMH_MODE_VERTICAL)){
                    checkbox.checked = true;
                }else{
                    checkbox.checked = false;
                }
            }

            // Développer l'org. ?
            checkbox = document.getElementById('fullSize');
            if (checkbox != null){
                if (checkSingleBit(COOKIE_DISPLAY_MODE, SMH_MODE_FULL_SIZE)){
                    checkbox.checked = true;
                }else{
                    checkbox.checked = false;
                }
            }
            
            // Affichage
            modal.style.display='block';
        }

        function hideParametersModal(apply){
            var modal = document.getElementById('displayMode');
            if (modal == null){
                return;
            }

            // Je le cache ...
            modal.style.display='none';

            if (apply == false){
                // Juste fermer ?
                return;
            }

            // Etat actuel
            var currentMode = _getCookieByNameNum(COOKIE_DISPLAY_MODE);

            // Calcul de l'état demandé
            // 
            var newMode = 0;

            // Anonyme ?
            var checkbox = document.getElementById('hideNames');
            if (checkbox != null){
                if (checkbox.checked == true){
                    newMode+=SMH_MODE_HIDE_NAMES;
                }
            }

            // Afficher les matricules ?
            checkbox = document.getElementById('showEmployeeNumbers');
            if (checkbox != null){
                if (checkbox.checked == true){
                    newMode+=SMH_MODE_SHOW_EMPLOYEE_NUMBER;
                }
            }

            // Afficher les numéros masqués ?
            checkbox = document.getElementById('showHiddenPhones');
            if (checkbox != null){
                if (checkbox.checked == true){
                    newMode+=SMH_MODE_SHOW_HIDDEN_PHONES;
                }
            }

            // Organigramme vertical ?
            checkbox = document.getElementById('showVertical');
            if (checkbox != null){
                if (checkbox.checked == true){
                    newMode+=SMH_MODE_VERTICAL;
                }
            }

            // Développer l'org. ?
            checkbox = document.getElementById('fullSize');
            if (checkbox != null){
                if (checkbox.checked == true){
                    newMode+=SMH_MODE_FULL_SIZE;
                }
            }

            if (newMode != currentMode){
                // Mise à jour du cookie
                document.cookie =COOKIE_DISPLAY_MODE + "=" + newMode;

                // Reaffichage de la fenêtre
                reloadCurrentPage();
            }

        }
    </script>
</head>
<body id="body" class="container-fluid">

    <!--   BARRE D'OUTILS   -->
<?php
    if (0 == strcmp($_SERVER['SERVER_ADDR'],LDAP_DEV_HOST)){
        ?><div id="toolBar" class="tbTest"><?php
    }else{
        ?><div id="toolBar" class="tb"><?php
    }
?>
        <div class="tb2" <?php if(checkSingleBit(COOKIE_DISPLAY_MODE, SMH_MODE_HIDE_NAMES)){echo 'style="left : 10px !important"';}?> >
            <select id="directions" onchange="choixDirection()" autocomplete="off" style="max-width:350px;" title="Services et Directions">
<?php
                // Remplissage de la liste des directions 
                for ($leafID=0; $leafID < count($directionTree); $leafID++){
                    
                    // Nom du fichier
                    echo "<option value=\"".$directionTree[$leafID]->file."\"";
                    if ($directionTree[$leafID]->file == $currentDir){
                        // Le premier par défaut
                        echo " selected";
                        $first = false;
                    }
        
                    // Décalage
                    $left = str_repeat("&nbsp;", DIRECTION_OFFSET_COUNT*$directionTree[$leafID]->level);
                    echo ">".$left.$directionTree[$leafID]->title."</option>";
                }
                echo "\n";
?>
            </select>
        </div>
        
        <?php        

            if(isset($_SESSION['connected']) || defined("DEBUG_MODE")){
?>
                <div class="formsIcon" id="formsIcon">
                    <i class="fa fa-bars" aria-hidden="true"></i>
                    <div class="formsMenu">
                        <a href="<?php echo FORM_FICHE_INDIVIDUELLE.'?'.CMD_CALLTYPE.'=1';?>" target="_blank">Fiche Individuelle</a>
                        <a href="<?php echo FORM_FMP.'?'.CMD_CALLTYPE.'=1';?>" target="_blank">Fiche de Mouvement de Personnel</a>
                        <a href="<?php echo FORM_ARRIVEE_STAGIAIRE.'?'.CMD_CALLTYPE.'=1';?>" target="_blank">Arrivée d'un(e) stagaire</a>
                        <div class="menuSeparator" >
                            <a href="<?php echo FORM_DEMANDE_PORTABLE.'?'.CMD_CALLTYPE.'=1';?>" target="_blank">Demande de portable</a>
                        </div>
                        <div class="menuSeparator">
                            <a href="<?php echo FORM_EXPORT_ORG.'?'.CMD_CALLTYPE.'=1';?>" target="_blank">Liste des agents</a>
                        </div>
                  </div>
                </div> 
<?php
                // Paramètres d'affichage
                //
                echo '<div class="settingsIcon menuIcon" style="color:black;">';
                echo '<i class="fa fa-address-card" onClick="showParametersModal();" aria-hidden="true" title="Paramètres d\'affichage"></i>';
                echo '</div>';
            }
        ?>

        <?php
            // Deconnexion
            if(isset($_SESSION['connected'])){
                echo '<div class="loginLogoutIcon menuIcon" style="color:black;">';
                if (isset($_COOKIE[COOKIE_USER_NAME]) && $_COOKIE[COOKIE_USER_NAME] != ""){
                    echo '<a href="'.PAGE_LOGIN.'"><i class="fa fa-power-off" aria-hidden="true"" title="Déconnexion de '.$_COOKIE[COOKIE_USER_NAME].'"></i></a>';
                } else{
                    echo '<a href="'.PAGE_LOGIN.'"><i class="fa fa-power-off" aria-hidden="true"" title="Déconnexion"></i></a>';
                }
                echo '</div>';
            }
            // Connexion
            else{
                echo '<div class="loginLogoutIcon menuIcon" style="color:black;">';
                echo '<a href="'.PAGE_LOGIN.'"><i class="fa icon fa-user-o" aria-hidden="true" title="Connexion"></i></a>';
                echo '</div>';
            }
            
            // Si la version anonyme est activée on n'affiche pas la barre de recherche
            if (!checkSingleBit(COOKIE_DISPLAY_MODE, SMH_MODE_HIDE_NAMES)){
                echo '<div id="searchPanel" class="tb1" title="Rechercher un agent">
                    <form id="auto-suggest" action="#" method="post">
                        <input id="recherche" style="width : 240px;" type="text" name="search" placeholder="Rechercher..." onfocus="if(this.placeholder==\'Rechercher...\')this.value=\'\'" autocomplete="off"/>
                        <i class="fa fa-search" aria-hidden="true" id="ok" style="margin: 1px; font-size: 16px;"></i>
                    </form>
                </div>';
            }
        ?>
    </div>
    
    <!-- - - - - - - - - - - - -->
    <!--   FIN DE LA TOOLBAR   -->
    <!-- - - - - - - - - - - - -->
    
<!--   div de confirmation du lancement de l'appel téléphonique   -->
    <div id="phoneConfirm" class="confirmBackground">
        <div id="confirmMsg" class="confirmMsg">
            <div id="confirmPhoneText">
                <!--Dans cette div on affichera le message de confirmation de l'appel-->
            </div>
<!--        Boutons Oui/Non      -->
            <div id="call-buttons" class="call-buttons">
                <input type="button" onClick="cancelCall(); appelFixe();" value="Oui" style="float : left"/>
<!--                Sinon on se contente d'effacer la div   -->
                <input type="button" onClick="cancelCall();" value="Non" style="float : right"/>
            </div>
        </div>
    </div>

    <div id="mobileConfirm" class="confirmBackground">
        <div id="confirmMsg" class="confirmMsg">
            <div id="confirmMobileText">
                <!--Dans cette div on affichera le message de confirmation de l'appel-->
            </div>
<!--        Boutons Oui/Non      -->
            <div id="call-buttons" class="call-buttons">
                <input type="button" onClick="cancelMobileCall(); appelPortable();" value="Oui" style="float : left"/>
<!--                Sinon on se contente d'effacer la div   -->
                <input type="button" onClick="cancelMobileCall();" value="Non" style="float : right"/>
            </div>
        </div>
    </div>

    <!-- - - - - - - - - - -->
    <!--    Dernière MaJ   -->
    <!-- - - - - - - - - - -->
    <div class="dateAndTime">
<?php
    if (0 == strcmp($_SERVER['SERVER_ADDR'],LDAP_DEV_HOST)){
        $scriptFullame=SCRIPT_FOLDER_DEV."/".$scriptShortName;
        $comment = " - Serveur de test";
    } else {
        $scriptFullame=SCRIPT_FOLDER."/".$scriptShortName;
        $comment = "";
    }
    
    //echo $scriptFullame;
    if (file_exists($scriptFullame)) {
        $releaseComment = "Mis à jour le ".date("d/m/Y à H:i:s", filemtime($scriptFullame)).$comment;
        echo $releaseComment;
    }
?>
    </div>

    <!-- - - - - - - - - - - - - -->
    <!--    Modes d'affichage    -->
    <!-- - - - - - - - - - - - - -->
    <div id="displayMode" class="modalBackground">

        <div class="modalForm-content animateForm">
            <span class="modalClose" onclick="hideParametersModal(false);">&times;</span>
<?php
            echo '<div class="modalLineCheckBox"><label><input type="checkbox" id="hideNames"> Masquer le nom des agents</label></div>';
            
            // Si l'utilisateur est membre de la DRH, on affiche le bouton matricules
            if (hasTheRight(SMH_VIEW_AGENT_DATAS)){
                echo '<div class="modalLineCheckBox"><label><input type="checkbox" id="showEmployeeNumbers"> Afficher les numéros de matricule</label></div>';
            }

            // Téléphones masqués
            if (hasTheRight(SMH_VIEW_HIDDEN_PHONES)){
                echo '<div class="modalLineCheckBox"><label><input type="checkbox" id="showHiddenPhones"> Afficher les numéros cachés</label></div>';
            }

            echo '<div class="modalLineCheckBox"><label><input type="checkbox" id="showVertical"> Organigramme vertical </label></div>';
            echo '<div class="modalLineCheckBox"><label><input type="checkbox" id="fullSize" title="Les fiches agents sont automatiquement développées dans l\'organigramme"> Développer toutes les fiches </label></div>';
?>
            <div class="modalFooter">
                <input type="submit" name="submit-button" onclick="hideParametersModal(true);" value="Appliquer" class="submit-button smallHeight" title="Appliquer les changements"/>
                &nbsp;&nbsp;
                <button class="close-button smallHeight" onclick="hideParametersModal(false);">Fermer</button>
            </div>
        </div>
    </div>


    <!-- - - - - - - - - - -->
    <!--    ORGANIGRAMME   -->
    <!-- - - - - - - - - - -->
    <div id="contentpanel" style="padding-top: 40px; background-color: rgba(230, 230, 230, 1) !important"  >
        <div id="centerpanel" class="center-panel" style="z-index: -1 !important; background-color: rgba(230, 230, 230, 1)"></div>
    </div>    
</body>
</html>
