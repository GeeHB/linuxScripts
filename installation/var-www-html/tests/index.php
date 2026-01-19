<?php
// -----------------------------------------------------------------------------------------------------
// --
// --	index.php
// --
// --	Auteur : JHB
// --
// --	Date : 04/09/2017
// --
// --	Version : 2.0.3
// --
// --   Description : Affichage de l'organigramme hiérarchique d'une direction/dga ou de la collectivité entière
// --                   
//--                    Point d'entrée de l'application
// --
// --   Appel : {serveur}/index.php?source=[fichier de données]
// --
// -----------------------------------------------------------------------------------------------------

session_start();

/*Si l'utilisateur a rempli le formulaire, on est en dans l'espace membres
On sauvegarde les données utilisateur pour la durée de vie de la session*/
if (isset($_POST['login']))
{
    if (strcmp(htmlspecialchars($_POST['login']), "") != 0){
        $_SESSION['login'] = htmlspecialchars($_POST['login']);
        $_SESSION['id'] = session_id();
        $_SESSION['connected'] = 1;
        $_SESSION['mail_sent'] = false;
        $_SESSION['mail_error'] = "";
    }
}
        
require_once('sharedConsts.php');
require_once('ldapConnection.php');

// Nom complet d'un fichier de données
//
function _fullName($shortName)
{
    // Une extension ?
    $myShortName = $shortName;
    if (!strstr($myShortName,"."))
    {
        // Ajout de l'extension
        $myShortName = $myShortName.".".SCRIPT_DEF_FILE_EXT;
    }
    
    // Déja un chemin ?
    $pos = strrchr($myShortName, '/');
    if ($pos)
    {
        $myShortName = substr($myShortName, pos + 1);   // Je conserve juste le nom du fichier
    }
    
    // Génération du nom complet du fichier
    $fileName = SCRIPT_PATH . $myShortName;
    
    
    // Le fichier doit exister
    if (!file_exists($fileName))
    {
        return false;
    }
    
    // Le fichier existe => je retourne son chemin relatif
    //return SCRIPT_FOLDER.$myShortName;
    return $shortName;
}

// Remplissage de la liste
//
function _fillList($lServer)
{
    // Mon tableau est vide
    $dirList = array();
    
    // Toutes les ou "SMH" ayant un nom de fichier
    $filter="(&(objectClass=smhOrganizationalUnit)(description=*)(smhOrgChartFile=*))";
    $attributes = array("description", "smhOrgChartFile", "smhShortName");

    $searchRes = $lServer->search(LDAP_DATA_BASE_DN, $filter, $attributes);
    $datas = $lServer->getEntries($searchRes);
    $max = $datas["count"];
    
    for ($index = 0; $index<$max; $index++)
    {
        // Génération du nom complet du fichier
        $fileName = _fullName($datas[$index]["smhorgchartfile"][0]);
        if ($fileName)
        {
            // On essaye d'utiliser le nom court lorsqu'il existe
            if (array_key_exists("smhshortname", $datas[$index]))
            {
                $dirList[$datas[$index]["smhshortname"][0]] =  $fileName;
            }
            else
            {
                $dirList[$datas[$index]["description"][0]] =  $fileName;
            }
        }
    }
    
    // Tri du tableau selon la valeur des clés
    ksort($dirList);
    
    // La première ligne du tableau
    $fileName = _fullName(SCRIPT_DEF_FILE);
    if ($fileName)
    {
        $firstItem = array(SCRIPT_DEF_CONTAINER => $fileName);
        $dirList = $firstItem + $dirList;        
    }
    
    // Terminé
    return $dirList;
}


//
//	Code
//

// On commence par se connecter à LDAP
$lServer = new ldapConnection(LDAP_DATA_HOST, LDAP_DATA_USER_DN, LDAP_DATA_USER_PWD);
    if ($lServer->connect())
    {
        // Remplissage de la liste des ou
        $ouFiles = _fillList($lServer);
    }

    // Récupération de la "direction" à afficher
    //	
    if (isset($_POST[CMD_SOURCE]))
    {
        $scriptFile=$_POST[CMD_SOURCE];
    }
    else
    {
        if (isset($_GET[CMD_SOURCE]))
        {
            $scriptFile=$_GET[CMD_SOURCE];
        }
        else
        {
            // Fichier par défaut
            $scriptFile=SCRIPT_DEF_FILE;
        }
    }

    // Direction en cours
    $currentDir = $scriptFile;

    // Une extension ?
    if (strstr($scriptFile,".") == FALSE)
    {
        $scriptFile=$scriptFile . "." . SCRIPT_DEF_FILE_EXT;
    }
    $scriptFile = SCRIPT_FOLDER.$scriptFile

//     
// Fin des traitements
//
?>

<!DOCTYPE html> 
<html>
<head>
    <title>Organigramme Hiérarchique de la Mairie de Saint Martin d'Hères</title>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <script type="text/javascript" src="ldap2dir/js/jquery/jquery-1.9.1.js"></script>
    <script type="text/javascript" src="ldap2dir/js/jquery/jquery-ui-1.10.2.custom.min.js"></script>
    <script src="https://use.fontawesome.com/da0ab7e768.js"></script>
    <link href="ldap2dir/js/jquery/ui-lightness/jquery-ui-1.10.2.custom.css" media="screen" rel="stylesheet" type="text/css" />
    
    <script type="text/javascript" src="ldap2dir/jquerylayout/jquery.layout-latest.min.js"></script>
    <link rel="stylesheet" type="text/css" href="ldap2dir/jquerylayout/layout-default-latest.css" />
    <link rel="stylesheet" type="text/css" href="ldap2dir/css/smh.css" />
    <script type="text/javascript">

        jQuery(document).ready(function () {
            jQuery('body').layout(
            {
                center__paneSelector: "#contentpanel"
            });
        });
    </script>
    
    <link href="ldap2dir/css/primitives.latest_test.css?3705" media="screen" rel="stylesheet" type="text/css" />
    <script  type="text/javascript" src="ldap2dir/js/primitives.min.js?3705"></script>
    <script type="text/javascript" src="demo/js/helpers.js?3705"></script>
    <script type="text/javascript" src="<?php echo $scriptFile;?>"></script>
    
    <script type="text/javascript">

        function getCookie(cname) {
            var name = cname + "=";
            var ca = document.cookie.split(';');
            for(var i = 0; i < ca.length; i++) {
                var c = ca[i];
                while (c.charAt(0) == ' ') {
                    c = c.substring(1);
                }
                if (c.indexOf(name) == 0) {
                    return c.substring(name.length, c.length);
                }
            }
            return "";
        }

        // Mise à jour des "liens" (agents sur plusieurs postes et remplacements)
        //
        function UpdateAnnotations(cursorItem, highlightItem) {
            var jobAnnotations = annotations.slice(0, replacementsCount); // A minima les liens de "remplacement"

            //var processed = {};
            
            // Click sur un item
            if (annotationsHash.hasOwnProperty(cursorItem)) {
                cursorAnnotations = annotationsHash[cursorItem];

                for (var index = 0, len = cursorAnnotations.length; index < len; index += 1) {
                    var annotation = cursorAnnotations[index];
                    annotation.selectItems = true;
                    jobAnnotations.push(annotation);

                    //processed[annotation.id] = true;
                }
                done = true;
            }
            else {
                //
                // La souris est "sur" un élement
                //
                if (annotationsHash.hasOwnProperty(highlightItem)) {
                    highlightAnnotations = annotationsHash[highlightItem];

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
    
        var orgDiagram = null;
        var treeItems = {};
        var isNotAlphaNum = new RegExp(/([^A-Za-z0-9\-])/);
        var notNum = new RegExp(/([^0-9\-])/);
        var showAll = 0;

        
        var annotations = [];       // Liens
        var replacementsCount;      // Nombre de remplacements
        var annotationsHash = {};   // Liste des liens
        
        var destPhone;              // Téléphone du destinataire de l'appel
        var destName;               // Nom du destinataire de l'appel
        var destPhoto;              // Photo du destinataire de l'appel

        
        function afficher_matricules(checkbox){
            if(checkbox.checked){
                setTimeout(function(){document.getElementById("welcome").style.display = "block";}, 0);
                document.getElementById("welcome").innerHTML = "Matricules visibles";
                showAll = 1;
                setTimeout(function(){document.getElementById("welcome").style.display = "none";}, 3000);
            }
            else{
                setTimeout(function(){document.getElementById("welcome").style.display = "block";}, 0);
                document.getElementById("welcome").innerHTML = "Matricules masqués";
                showAll = 0;
                setTimeout(function(){document.getElementById("welcome").style.display = "none";}, 3000);
            }
        }


        function check_the_checkbox(checkbox){

            if (checkbox.checked){
                // Noms masqués
                document.cookie = "COOKIE_ANONYME=1";
            }
            else{
                // Noms visibles
                document.cookie = "COOKIE_ANONYME=0";
            }
            return;
        }

        // Afficher la bulle de dialogue des paramètres d'affichage
        function display_settings(){
            document.getElementById("bubble").style.visibility = "visible";
        }
        // Masquer la bulle de dialogue des paramètres d'affichage
        function hide_settings(){
            document.getElementById("bubble").style.visibility = "hidden";
        }
        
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
            var attribut = [
                'title',
                'description',
                'titre',
                'service',				
                'direction',
                'phone',
                'mobile',
                'site'
            ];
            var liIcons = [
                '<i class="fa fa-user" aria-hidden="true"></i>',
                '<i class="fa fa-user" aria-hidden="true"></i>',
                '<i class="fa fa-graduation-cap" aria-hidden="true"></i>',
                '<i class="fa fa-plus-square-o" aria-hidden="true"></i>',
                '<i class="fa fa-plus" aria-hidden="true"></i>',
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
                if (isNotAlphaNum.test(txt[0])){
                    empty = true;
                    $("#searchPanel").css("height", "33px");
                    $("#searchPanel").css("background-color", "transparent");
                    list.style.display = "none";
                    return;
                }
                // longueur de la chaine inférieure à 3
                if (txt.length < 3 && notNum.test(txt[0])){
                    empty = true;
                    $("#searchPanel").css("height", "33px");
                    $("#searchPanel").css("background-color", "transparent");
                    list.style.display = "none";
                    return;
                }
                // affichage des suggestions
                var suggestions = 0;
                var frag = document.createDocumentFragment();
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
                                word.innerHTML += (agent.mobile!=null && agent.mobile!="" ? ' | ' + agent.mobile : "");
                                word.innerHTML += (agent.site!=null && agent.site!="" ? ' | ' + agent.site : "");
                                word.innerHTML += '</div>';
                            }
                            else{
                                word.innerHTML = '<div>';
                                word.innerHTML += liIcons[j] + ' ' + agent[attribut[j]].replace(new RegExp("("+txt+")","i"), "<strong style=\"font-size: 15px; color: #eb8f00\">$1</strong>") + ' | ' + agent.title;
                                word.innerHTML += '</div>';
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
                message = '<div style=\"text-align: left; font-size: 16px; padding-left: 10%; padding-right: 10%; padding-bottom: 0.5%; color: ' + agents[index].itemTitleColor + ';\"><h4 style=\"text-align: center; font-size: 25px; margin-bottom: 3px;\"><b>' + nom + ' </b></h4>';
                message += (image != null ? '</br><div><img class="image" src=\"' + image : "");
                    message += (image != null ? '\" alt=\"Image de ' + nom : "");
                    message += (image != null ? '\" title=\"' + nom : "");
                message += '\" \"/>';
                message += '<p style=\"text-align: left; float: right;\">';
                message += (phone!=null && phone!='' ? '<i class="fa fa-phone" aria-hidden="true"></i> &nbsp ' + phone + '</br>' : "");
                message += (mail!=null && mail!='' ? '<i class="fa fa-envelope" aria-hidden="true"></i> &nbsp <a style=\"color: #4169e1;\" href=\"mailto: ' + mail + '\" title=\"' + mail + '\">Envoyer un e-mail</a></br>' : "");
                message += (fax!=null && fax!='' ? '<i class="fa fa-fax" aria-hidden="true"></i> &nbsp <b>Fax : </b>' + fax : "");
                message += (mobile!=null && mobile!='' ? '<i class="fa fa-mobile" aria-hidden="true"></i> &nbsp <b>Mobile : </b><a  href=\"#\" style=\"color: #4169e1\">' + mobile + '<a/></br>' : "");
                if (site!=null && site.length>0)
                {
                    message += '<b>Site : </b>' + site + "</br></br>";
                }
                message += '</p></div></br>';
                message += '<div style=\"float: left;\">';
                message += (titre!=null && titre!='' ? '<b>Titre : </b>' + titre + '</br>' : "");
                
                if (showAll == 1)
                {
                    if (matricule!=null && matricule!="")
                    {
                        message += '<b style="float : left">Matricule :&nbsp</b>' + matricule + '</br>';
                    }
                    if (poste!=null && poste.length>0)
                    {
                        message += '<b>Poste : </b>' + poste + "</br></br>";
                    }
                }
                else
                {
                    message+="<br>"
                }
                    
                if (agents[index].replace!=null)
                {
                    message += '<b>Remplace : </b>' + agents[index].replace + '</br>';
                }
                else
                {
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
            // Au chargement de la page, on affiche un message de bienvenue
            setTimeout(function(){document.getElementById("welcome").style.display = "block" ;}, 0);
            setTimeout(function(){document.getElementById("welcome").style.display = "none" ;}, 4000);
            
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
                
                //jobAnnotation.connectorShapeType = link.connectorShapeType;
                jobAnnotation.connectorShapeType = <?php echo SCRIPT_JOBS_ARROW;?>;
                
                //jobAnnotation.lineType = link.lineType;
                jobAnnotation.lineType = <?php echo SCRIPT_JOBS_LINE;?>;
                
                //jobAnnotation.color = link.color;
                jobAnnotation.color = <?php echo SCRIPT_JOBS_COLOR;?>;
                
                //jobAnnotation.label = "Agent sur plusieurs postes";
                /// Ajout de la fleche
                //  => Un seul sens suffit
                if (annotationsHash.hasOwnProperty(link.fromItem)) {
                    annotationsHash[link.fromItem].push(jobAnnotation);
                } else {
                    annotationsHash[link.fromItem] = [jobAnnotation];
                }                        
            }
            
            // La "racine" est selectionnee
            var index, len, firstItem;
            firstItem = agents[0].id;
            for (index = 0, len = agents.length; index < len; index++) {
                // si la version anonyme est désactivée, on affiche les noms des agents
                <?php
                    if (!isset($_COOKIE['COOKIE_ANONYME']) ||
                        (isset($_COOKIE['COOKIE_ANONYME']) && $_COOKIE['COOKIE_ANONYME'] == 0)){
                        echo 'agents[index].title = agents[index].prenom + " " + agents[index].nom;';
                        echo 'agents[index].label = agents[index].title;';
                    }
                ?>
                agents[index].ou = agents[index].direction;
                agents[index].department = agents[index].service;
                
                // Sur plusieurs job => modification du template par défaut pour afficher différement
                if (annotationsHash.hasOwnProperty(agents[index].id)) {
                    agents[index].templateName = "defaultConnectedItemTemplate";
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
                <?php
                    if (isset($_COOKIE['COOKIE_ANONYME']) && $_COOKIE['COOKIE_ANONYME'] == 1){
                        echo 'agents[index].image = "ldap2dir/images/photos/nophoto.png";';
                        echo 'agents[index].title = agents[index].poste;';
                    }
                    else{
                        echo 'if (annotationsHash.hasOwnProperty(agents[index].id)) {';
                        echo 'agents[index].templateName = "defaultConnectedItemTemplate";}';
                    }
                ?>
                
                agents[index].fonction = agents[index].description;
                
                switch (agents[index].orientation){
                    case "Vertical" :
                        agents[index].childrenPlacementType = primitives.common.ChildrenPlacementType.Vertical;
                        break;
                    case "Matrice" :
                        agents[index].childrenPlacementType = primitives.common.ChildrenPlacementType.Matrix;
                        break;
                    default :
                        agents[index].childrenPlacementType = primitives.common.ChildrenPlacementType.Horizontal;
                        break;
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
                        annotations.push(dependance);
                    }
                    
                    replacementsCount = annotations.length;
                }
                else{
                    replacementsCount = 0;
                }

            selector.orgDiagram("option", {
                items: agents,
                annotations: annotations,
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
            var pageFitMode = 3;
            var orientationType = 0;
            var minimalVisibility = 2;
            var leavesPlacementType = 2;
            var hasButtons = primitives.common.Enabled.Auto;
            var verticalAlignment = 1;
            var horizontalAlignment = 0;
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
            
            // JHB
            //  ajout de 2 boutons à droite de chaque fiche minimisée
            <?php
                echo 'var buttons = [];';
                if (!isset($_COOKIE['COOKIE_ANONYME']) ||
                    (isset($_COOKIE['COOKIE_ANONYME']) && $_COOKIE['COOKIE_ANONYME'] == 0)){
                    echo 'buttons.push(new primitives.orgdiagram.ButtonConfig("properties", "ui-icon-gear", "Afficher la fiche complète"));';
                    //if(isset($_SESSION['connected']) && isset($_COOKIE['COOKIE_USER_PHONE']) && strcmp($_COOKIE['COOKIE_USER_PHONE'], "") != 0){
                    if (isset($_SESSION['connected'])){
                        echo 'buttons.push(new primitives.orgdiagram.ButtonConfig("call", "ui-icon-comment", "Appeler"));';
                    }
                }
            ?>
            
            // Mes différents modèles ...
            var templates = [
                getContactTemplate(),                   // "Normal" par défaut      
                getCallOutTemplate(),                 // "Sélectionné" par défaut   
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
                    if (!isset($_COOKIE['COOKIE_ANONYME']) ||
                        (isset($_COOKIE['COOKIE_ANONYME']) && $_COOKIE['COOKIE_ANONYME'] == 0)){
                        echo '+ \'<div name="title" class="bp-item bp-title" style="top: 3px; left: 6px; width: 208px; height: 18px;">\'';
                        echo "+ '</div>'";
                        echo "+ '</div>'";
                        echo '+ \'<div class="bp-item bp-photo-frame" style="top: 28px; left: 2px; width: 50px; height: 60px;">\'';
                        echo '+ \'<img name="photo" style="height: 60px; width: 50px;" />\'';
                        echo "+ '</div>'";
                        echo '+ \'<div name="description" class="bp-item" style="top: 26px; left: 58px; width: 192px; height: 45px; font-size: 12px;"></div>\'';
                        echo '+ \'<div name="phone" class="bp-item " style="top: 62px; left: 58px; width: 162px; height: 18px; font-size: 12px;"></div>\'';
                        echo '+ \'<div class="bp-item" style="top: 74px; left: 58px; width: 162px; height: 18px; font-size: 12px;"><a name="email" title="Ecrire un mail" href="#" target="_top"></a></div>\'';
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

        
        // affichage de l'item survolé avec le curseur de la souris : DONE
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
                    if (!isset($_COOKIE['COOKIE_ANONYME']) ||
                        (isset($_COOKIE['COOKIE_ANONYME']) && $_COOKIE['COOKIE_ANONYME'] == 0)){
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
                    if (isset($_COOKIE['COOKIE_ANONYME']) && $_COOKIE['COOKIE_ANONYME'] == 1){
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
                var fields = ["title", "description"];
                
                for (var index = 0; index < fields.length; index += 1) {
                    field = fields[index];
                    var element = data.element.find("[name=" + field + "]");
                    if (element.text() != itemConfig[field]){
                        element.text(itemConfig[field]);
                    }
                }
            }
        }
        
        function onHighlightChanging(e, data) {
            var cursorItem = jQuery("#centerpanel").orgDiagram("option", "cursorItem");
            UpdateAnnotations(cursorItem, data.context.id)
        }

        function onCursorChanging(e, data){
            data.oldContext.templateName = null;
            data.context.templateName = "contactTemplate";
            //data.context.templateName = "highLightTemplate";
            
            var highlightItem = jQuery("#centerpanel").orgDiagram("option", "highlightItem");
            UpdateAnnotations(data.context.id, highlightItem);
        }
        
        function annuler(){
            $("#confirm").css("visibility", "hidden");
            return false;
        }
        
        // Mise en relation par Asterisk
        function appel(){
            /*
            
                echo "var uri = 'http://10.33.0.10:1984/3pcc/CallNA/".$_COOKIE['COOKIE_USER_PHONE']."/'+destPhone+'/Appel vers '+destName;";
                       
            var res = encodeURI(uri);
            */

            //echo var win = window.open(res);
            
            // Ouverture d'un nouvel onglet pour faire patienter l'utilisateur
            var msg = '<div style="text-align : center"><div style="font-size : 24px; margin : 50px">';
            msg += destName + '<br/>' + destPhone + '</div>';
            msg += '<img src="' + destPhoto + '" style="border : 5px solid rgb(255, 157, 5); height : 150px; border-radius : 5px; margin-bottom : 30px"/>';
            msg += '<div style="text-align : center; font-size : 20px">';
            msg += 'Appel en cours &nbsp;<img src="ldap2dir/css/images/loader4.gif" style="height : 25px"/></div>';
            msg += "</div>";
            
            var win = window.open("");
            win.document.write(msg);

            <?php
                if (isset($_COOKIE['COOKIE_USER_PHONE']))
                {
            ?>
            // Appel (après une seconde) d'une URL côté serveur qui se chargera de la mise en relation Asterisk
            setTimeout(function(){
                    var xhttp = new XMLHttpRequest();
                    xhttp.open("POST", "<?php echo PAGE_CALL_ASTERISK;?>", false);
                    xhttp.setRequestHeader("Content-type", "application/x-www-form-urlencoded");
                    xhttp.send("<?php echo CMD_CALL_FROM;?>="+<?php echo $_COOKIE['COOKIE_USER_PHONE'];?>+"&<?php echo CMD_CALL_TO?>="+destPhone+"&<?php echo CMD_CALL_TO_NAME?>="+destName);
                }, 
                <?php echo DELAY_PAGE_CALL_ASTERISK?>);
            <?php }?>
            
            // Fermeture automatique de la fenêtre
            setTimeout(function(){win.close();}, <?php echo DELAY_PAGE_AUTOCLOSE?>);
        }
        
        function onButtonClick(e, data) {
            // On récupère les information sur l'agent dans des variables globales
            destPhone = data.context.phone;
            destName = data.context.title;
            destPhoto = data.context.image;
            
            var msg = "Voulez-vous appeler " + destName + " ?<br/>";
            
            // Si l'utilisateur a cliqué sur le bouton d'appel
            if (data.name == "call")
            {
                var phone = data.context.phone;
                var dest = data.context.title;
                // vérifier que le destinataire et l'utilisateur ont un numéro de téléphone
                if (phone!=null && phone!=""){
                        // On ne peut s'appeler soi-même ...
                        <?php 
                        if (isset($_COOKIE['COOKIE_USER_PHONE']))
                        {
                        ?>
                        if (destPhone != <?php echo "'".$_COOKIE['COOKIE_USER_PHONE']."'";?>)
                        {
                            // demande à l'utilisateur de confirmer l'appel
                            document.getElementById("text").innerHTML = msg;
                            $("#confirm").css("visibility", "visible");
                        }
                        <?php } ?>
                }
                // si le destinataire n'a pas de numéro de téléphone on affiche un message d'erreur
                else{
                    alert("<div style=\"\"text-align : center\">" + dest + " n'a pas de numéro de téléphone<br/>Appel impossible</div>");
                }
            }
            
            // Si l'utilisateur a cliqué sur le bouton info
            else
            {
                var mail = data.context.email;
                var nom = data.context.title;
                var image = data.context.image;
                var phone = data.context.phone;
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
                // Ecriture du code HTML qui sera visible dans la fenêtre d'alerte
                // Nom de l'agent
                var message = '<div style=\"text-align: left; font-size: 16px; padding-left: 10%; padding-right: 10%; padding-bottom: 0.5%; color: ' + data.context.itemTitleColor + ';\"><h4 style=\"text-align: center; font-size: 25px; margin-bottom: 3px;\"><b>' + nom + ' </b></h4>';
                    // Photo de l'agent
                    message += (image != null ? '</br><div><img class="image" src=\"' + image : "");
                        message += (image != null ? '\" alt=\"Image de ' + nom : "");
                        message += (image != null ? '\" title=\"' + nom : "");
                        message += '\" \"/>';
                    // Coordonnées de l'agent : téléphone, fax, mail, adresse du site
                    message += '<p style=\"text-align: left; float: right;\">';
                    message += (phone!=null && phone!='' ? '<i class="fa fa-phone" aria-hidden="true"></i> &nbsp ' + phone + '</br>' : "");
                    message += (mail!=null && mail!='' ? '<i class="fa fa-envelope" aria-hidden="true"></i> &nbsp <a style=\"color: #4169e1;\" href=\"mailto: ' + mail + '\" title=\"' + mail + '\">Envoyer un e-mail</a></br>' : "");
                    message += (fax!=null && fax!='' ? '<i class="fa fa-fax" aria-hidden="true"></i> &nbsp <b>Fax : </b>' + fax : "");
                    message += (mobile!=null && mobile!='' ? '<i class="fa fa-mobile" aria-hidden="true"></i> &nbsp <b>Mobile : </b><a  href=\"#\" style=\"color: #4169e1\">' + mobile + '<a/></br>' : "");
                    if (site!=null && site.length>0)
                    {
                        message += '<b>Site : </b>' + site + "</br></br>";
                    }
                    message += '</p></div></br>';
                    message += '<div style=\"float: left;\">';
                    // Informations sur l'agent
                    message += (titre!=null && titre!='' ? '<b>Titre : </b>' + titre + '</br>' : "");
                    
                    if (showAll == 1)
                    {
                        if (matricule!=null && matricule!="")
                        {
                            message += '<b>Matricule : </b>' + matricule + '</br>';
                        }
                        if (poste!=null && poste.length>0)
                        {
                            message += '<b>Poste : </b>' + poste + "</br></br>";
                        }
                    }
                    else
                    {
                        message+="<br>"
                    }
                    // Nom du manager ou de l'agent remplacé
                    <?php
                        if (!isset($_COOKIE['COOKIE_ANONYME']) ||
                            (isset($_COOKIE['COOKIE_ANONYME']) && $_COOKIE['COOKIE_ANONYME'] == 0)){
                    ?>
                        if (replace!=null)
                        {
                            message += '<b>Remplace : </b>' + data.parentItem.title + '</br>';
                        }
                        else
                        {
                            message += (parent!=null && parent!='' ? '<b>Responsable : </b><a style=\"color: #b00;\" href=\"#\" title=\"Responsable\">' + data.parentItem.title + ' <i class="fa fa-external-link" aria-hidden="true"></i></a></br>' : "");
                        }
                    <?php
                        }
                    ?>
                    
                    
                message += (service!=null && service!='' ? '<b>Service : </b>' + service + '</br>' : "");
                message += (direction!=null && direction!='' ? '<b>Direction : </b>' + direction + '</br>' : "");
                message += (fonction!="" ? '<b>Description du poste : </b>' + fonction : "");
                message += '</br></div></div>';
                alert(message);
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
    
    </script>

    <script type="text/javascript">
    // JHB 
    // Direction (ou DGA) dont on souhaite afficher les agents
    function choixDirection() {
        var fileName = document.getElementById("directions").value;
        var url = "<?php echo PAGE_ORGCHART;?>";
        postSource(url,fileName);
    }
    
    // Envoi du formulaire pour rechargement de la page
    function postSource(path, value) {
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

    </script>
</head>
<body id="body" class="container-fluid">

    <!--   BARRE D'OUTILS   -->
    <div id="toolBar" class="tb">
        <div class="tb2" <?php if(isset($_COOKIE['COOKIE_ANONYME']) && $_COOKIE['COOKIE_ANONYME'] == 1){echo 'style="left : 10px !important"';}?> >
            <select id="directions" onchange="choixDirection()" autocomplete="off" style="max-width:350px;" title="Sélectionner...">
                <?php
                // Remplissage de la liste
                foreach($ouFiles as $keys => $direction)
                {                    
                    echo "<option value=\"".$direction."\"";
                    if ($direction == $currentDir)
                    {
                        // Le premier par défaut
                        echo " selected";
                        $first = false;
                    }
                    echo ">".$keys."</option>";
                }
                echo "\n";
                ?>
            </select>
        </div>
        
        <?php        

            if(isset($_SESSION['connected'])){
                // Si l'utilisateur vient de se connecter on le salue
                if (isset($_POST['login']) && $_POST['login'] != ""){
                    echo '<div class="tb3" id="welcome">Bonjour ' . $_COOKIE['COOKIE_USER_NAME'] . ' !</div>';
                }

                // Faux bouton avec un lien vers la correction de la fiche individuelle
                echo '<div class="error" title="Modifier ma fiche individuelle"><a href="'.PAGE_FICHE_INDIVIDUELLE.'" target="_blank"><i class="fa fa-exclamation-triangle" aria-hidden="true" style="color : black"></i></a></div>';
                // Faux bouton avec un lien vers fiche de mouvement de personnel
                echo '<div class="mvt-perso" title="Signaler un mouvement de personnel"><a href="'.PAGE_FMP.'" target="_blank"><i class="fa fa-file-text" aria-hidden="true" style="color : black"></i></a></div>';
                // Faux bouton pour afficher une bulle pour régler les paramètres d'affichage
                echo '<div class="settings" id="settings" title="Paramètres d\'affichage" onClick="display_settings()"><i class="fa fa-sliders" aria-hidden="true"></i></div>';
                // Affichage de la bulle de dialogue
                echo '<div id="bubble" class="dialog-bubble"><div class="triangle"></div>';
                
                // Si l'utilisateur est membre de la DRH, on affiche le bouton matricules
                if($_COOKIE['COOKIE_DRH_MEMBER'] == 1){
                    echo '<div class="box" style="height : 90px">';
                    echo '<div class="tb3" id="welcome"></div>';
                    echo '<div class="display-option"><input type="checkbox" name="matricules" onClick="afficher_matricules(this);"/>&nbsp Afficher/Masquer les matricules</div>';
                }
                else{
                    echo '<div class="box">';
                }
            

                // L'ogranigramme peut être affiché sans les noms
                // Pour cela on enregistre l'état de la checkbox dans un cookie
                if (isset($_COOKIE['COOKIE_ANONYME']) && $_COOKIE['COOKIE_ANONYME'] == 1){
                    // Case "Masquer les noms" reste cochée même après rechargement de la page
                    echo '<form method="post" id="anonyme" action="'.PAGE_ORGCHART.'">
                            <div class="display-option">
                                <input type="checkbox" name="anonyme" checked/>&nbsp Masquer les noms
                                <input type="submit" name="apply" value="Appliquer" onClick="check_the_checkbox(anonyme)" style="margin-left : 5px;"/>
                            </div>
                        </form>';
                }
                else{
                    // Checkbox "Masquer les noms" reste décochée même après rechargement de la page
                    echo '<form method="post" id="anonyme" action="'.PAGE_ORGCHART.'">
                            <div class="display-option">
                                <input type="checkbox" name="anonyme"/>&nbsp Masquer les noms
                                <input type="submit" name="apply" value="Appliquer" onClick="check_the_checkbox(anonyme)" style="margin-left : 5px;"/>
                            </div>
                        </form>';
                }
                
                //fin de la box
                echo '</div>';
                //fin de la bubble
                echo '</div>';
            }
            // Si l'utilisateur n'est pas connecté on affiche un message de bienvenue générique
            else{
                echo '<div class="tb3" id="welcome">Bienvenue</div>';
            }
        ?>

        <?php
            // Faux bouton avec un lien vers login.php pour que l'utilisateur puisse se déconnecter
            if(isset($_SESSION['connected'])){
                echo '<div class="login-logout">';
                    echo '<a href="login.php"><i class="fa fa-power-off" aria-hidden="true" style="color : black" title="Déconnexion de '.$_COOKIE['COOKIE_USER_NAME'].'"></i></a>';
                echo '</div>';
            }
            // Faux bouton avec un lien vers login.php pour que l'utilisateur puisse se connecter
            else{
                echo '<div class="login-logout">';
                    echo '<a href="login.php"><i class="fa icon fa-user" aria-hidden="true" style="color : black" title="Connexion"></i></a>';
                echo '</div>';
            }

            // Si la version anonyme est activée on n'affiche pas la barre de recherche
            if (!isset($_COOKIE['COOKIE_ANONYME']) || (isset($_COOKIE['COOKIE_ANONYME']) && $_COOKIE['COOKIE_ANONYME'] == 0)){
                echo '<div id="searchPanel" class="tb1" title="Rechercher un agent">
                    <form id="auto-suggest" action="#" method="post">
                        <input id="recherche" style="width : 240px;" type="text" name="search" placeholder="Rechercher..." onfocus="if(this.placeholder==\'Rechercher...\')this.value=\'\'" autocomplete="off"/>
                        <i class="fa fa-search" aria-hidden="true" id="ok" style="margin: 1px; font-size: 16px;"></i>
                    </form>
                </div>';
            }
        ?>
    </div>
    
    <!-- - - - - - - - - - - - --->
    <!--   FIN DE LA TOOLBAR    -->
    <!-- - - - - - - - - - - - --->
    
<!--   div de confirmation du lancement de l'appel téléphonique   -->
    <div id="confirm" class="background">
        <div id="msg" class="msg">
            <div id="text">
                <!--Dans cette div on affichera le message de confirmation de l'appel-->
            </div>
<!--        Boutons Oui/Non      -->
            <div id="call-buttons" class="call-buttons">
                <input type="button" onClick="annuler(); appel();" value="Oui" style="float : left"/>
<!--                Sinon on se contente d'effacer la div   -->
                <input type="button" onClick="annuler();" value="Non" style="float : right"/>
            </div>
        </div>
    </div>
    
    <!-- - - - - - - - - - -->
    <!--    ORGANIGRAMME   -->
    <!-- - - - - - - - - - -->
    <div id="contentpanel" style="padding-top: 40px; background-color: rgba(230, 230, 230, 1) !important"  onClick="hide_settings()">
        <div id="centerpanel" class="center-panel" style="z-index: -1 !important; background-color: rgba(230, 230, 230, 1)">
        </div>
    </div>
</body>

</html>
