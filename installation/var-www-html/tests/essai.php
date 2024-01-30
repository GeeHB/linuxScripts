<?php
// -----------------------------------------------------------------------------------------------------
// --
// --	organigramme.php
// --
// --	Auteur : JHB
// --
// --	Date : 07/03/2017
// --
// --	Version : 1.0.2
// --
// --   Description : Affichage de l'organigramme hiérarchique d'une direction/dga ou de la collectivité entière
// --
// --   Appel : {serveur}/organigramme.php?source=[fichier de données]
// --
// -----------------------------------------------------------------------------------------------------

require('sharedConsts.php');
require('ldapConnection.php');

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

    $searchRes=ldap_search($lServer->_connection, LDAP_DATA_BASE_DN, $filter, $attributes);
    $datas = ldap_get_entries($lServer->_connection, $searchRes);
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
if (isset($_POST['source']))
{
	$scriptFile=$_POST['source'];
}
else
{
    if (isset($_GET['source']))
    {
        $scriptFile=$_GET['source'];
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
    <script type="text/javascript"></script>
    <script type="text/javascript" src="ldap2dir/js/jquery/jquery-1.9.1.js"></script>
    <script type="text/javascript" src="ldap2dir/js/jquery/jquery-ui-1.10.2.custom.min.js"></script>
	<script src="https://use.fontawesome.com/da0ab7e768.js"></script>
    <link href="ldap2dir/js/jquery/ui-lightness/jquery-ui-1.10.2.custom.css" media="screen" rel="stylesheet" type="text/css" />
    <script type="text/javascript" src="ldap2dir/jquerylayout/jquery.layout-latest.min.js"></script>
    <link rel="stylesheet" type="text/css" href="ldap2dir/jquerylayout/layout-default-latest.css" />
    <link rel="stylesheet" type="text/css" href="smh.css" />
    <script type="text/javascript">
	
       jQuery(document).ready(function () {
            jQuery('body').layout(
			{
			    center__paneSelector: "#contentpanel"
			});
        });
    </script>
    <link href="ldap2dir/css/primitives.latest_test.css?2109" media="screen" rel="stylesheet" type="text/css" />
    <script  type="text/javascript" src="ldap2dir/js/primitives2.min.js?2109"></script>
	<script type="text/javascript" src="<?php echo $scriptFile;?>"></script>
    <script type="text/javascript">
        var annotationsHash = {};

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
            
        function UpdateAnnotations(cursorItem, highlightItem) {

			var jobAnnotations = [];
			var processed = {};

			// Affichage de tous les postes
			if (annotationsHash.hasOwnProperty(cursorItem)) {
				cursorAnnotations = annotationsHash[cursorItem];

				for (var index = 0, len = cursorAnnotations.length; index < len; index += 1) {
					var annotation = cursorAnnotations[index];
					annotation.selectItems = true;
					jobAnnotations.push(annotation);
					processed[annotation.id] = true;
				}
			}
                    
			// highlight
			if (annotationsHash.hasOwnProperty(highlightItem)) {
				highlightAnnotations = annotationsHash[highlightItem];

				for (var index = 0, len = highlightAnnotations.length; index < len; index += 1) {
					var annotation = highlightAnnotations[index];
					if (!processed.hasOwnProperty(annotation.id)) {
						annotation.selectItems = false;
						jobAnnotations.push(annotation);
					}
				}
			}
			

			orgDiagram.orgDiagram("option", { annotations: jobAnnotations });
		}
            
    </script>
    <script type="text/javascript">
        var orgDiagram = null;
        var treeItems = {};
		var isNotAlphaNum = new RegExp(/([^A-Za-z0-9\-])/);
		var notNum = new RegExp(/([^0-9\-])/);
        window.onload = function(){
			$("#recherche").focusin(function(){
				$("#searchPanel").css("height", "100%");
			});
			$("#recherche").focusout(function(){
				$("#searchPanel").css("height", "33px");
			});
			var attribut = [
				'title',
				'description',
				'poste',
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
				'<i class="fa fa-file-text-o" aria-hidden="true"></i>',
				'<i class="fa fa-graduation-cap" aria-hidden="true"></i>',
				'<i class="fa fa-plus-square-o" aria-hidden="true"></i>',
				'<i class="fa fa-plus" aria-hidden="true"></i>',
				'<i class="fa fa-phone" aria-hidden="true"></i>',
				'<i class="fa fa-mobile" aria-hidden="true"></i>',
				'<i class="fa fa-home" aria-hidden="true"></i>'
			];
			var indicesAgents = [];
			var message = "";
			var form = document.getElementById("auto-suggest");
			var input = form.search;
			var list = document.createElement("ul");
			list.className = "suggestions";
			list.style.display = "none";
			form.appendChild(list);
			input.onkeydown = function(event){
				if (event.keyCode == 13){
					alert("");
				}
			}
			input.onkeyup = function(){
				message = "";
				indicesAgents = [];
				var c=agents.length;
				var txt = this.value;
				if (!txt){
					list.style.display = "none";
					return;
				}

				if (isNotAlphaNum.test(txt[0])){
					list.style.display = "none";
					return;
				}
				if (txt.length < 3 && notNum.test(txt[0])){
					list.style.display = "none";
					return;
				}
				var suggestions = 0;
				var frag = document.createDocumentFragment();
				for (var i=0; i<c; i++){
					var agent = agents[i];
					for (var j=0, d=attribut.length; j<d; j++){
						if (new RegExp(txt, "i").test(agent[attribut[j]])){
							indicesAgents.push(i);
							var word = document.createElement("li");
							frag.appendChild(word);
							if (attribut[j] == 'title'){
								word.innerHTML = '<div>' + liIcons[j] + ' ' + agent.title.replace(new RegExp("("+txt+")", "i"), "<strong style=\"font-size: 15px; color: RoyalBlue\">$1</strong>");
								word.innerHTML += (agent.service!=null && agent.service!="" ? ' | ' + agent.service : "");
								word.innerHTML += (agent.description!=null && agent.description!="" ? ' | ' + agent.description : "");
								word.innerHTML += (agent.poste!=null && agent.poste!="" ? ' | ' + agent.poste : "");
								word.innerHTML += (agent.phone!=null && agent.phone!="" ? ' | ' + agent.phone : "");
								word.innerHTML += (agent.mobile!=null && agent.mobile!="" ? ' | ' + agent.mobile : "");
								word.innerHTML += (agent.site!=null && agent.site!="" ? ' | ' + agent.site : "");
								word.innerHTML += '</div>';
							}
							else{
								word.innerHTML = '<div>';
								word.innerHTML += liIcons[j] + ' ' + agent[attribut[j]].replace(new RegExp("("+txt+")","i"), "<strong style=\"font-size: 15px; color: RoyalBlue\">$1</strong>") + ' | ' + agent.title;
								word.innerHTML += '</div>';
							}
							word.mot = agent.title;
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
					this.value = "Rechercher...";
					list.style.display = "none";
				}
			};
			input = form.search;
			message = "";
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
				message += (phone!=null && phone!='' ? '<i class="fa fa-phone" aria-hidden="true"></i> &nbsp <a  href=\"#\" style=\"color: #4169e1\">' + phone + '<a/></br>' : "");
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
                
                var showAll = getCookie("<?php echo COOKIE_DRH_MEMBER;?>");
                if (showAll == "<?php echo COOKIE_YES;?>")
                {
                    if (matricule!=null)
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
			
			           
            /*
            function getOptions() {
			options = optionsRender.getValues();

			// User Event Handlers
			jQuery.extend(options, {
				onCursorChanging: onCursorChanging,
				onCursorChanged: onCursorChanged,
				onMouseClick: onMouseClick,
				onMouseDblClick: onMouseDblClick,
				onHighlightChanging: onHighlightChanging,
				onHighlightChanged: onHighlightChanged,
				onSelectionChanged: onSelectionChanged
			});*/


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
			
			// JHB
			// Mise à jour des liens entre les agents sur plusieurs postes
			for (var index = 0; index < multipostes.length; index += 1) {
                var link = multipostes[index];

                var jobAnnotation = new primitives.orgdiagram.ConnectorAnnotationConfig(link.fromItem, link.toItem);
                jobAnnotation.id = index;
                jobAnnotation.selectItems = true;
                jobAnnotation.lineType = link.lineType;
                jobAnnotation.color = link.color;
                jobAnnotation.lineWidth = 1;
                jobAnnotation.connectorPlacementType = 3;
                //jobAnnotation.label = "Agent sur plusieurs postes";
                                                                
                if (annotationsHash.hasOwnProperty(link.fromItem)) {
                    annotationsHash[link.fromItem].push(jobAnnotation);
                } else {
                    annotationsHash[link.fromItem] = [jobAnnotation];
                }

                if (annotationsHash.hasOwnProperty(link.toItem)) {
                    annotationsHash[link.toItem].push(jobAnnotation);
                } else {
                    annotationsHash[link.toItem] = [jobAnnotation];
                }                
            }
			
			// JHB -- La "racine" est selectionnee
			var index, len, firstItem;
			firstItem = agents[0].id;
            for (index = 0, len = agents.length; index < len; index++) {
				
				// JHB --
				// Génération des valeurs affichées
				agents[index].title = agents[index].prenom + " " + agents[index].nom;
				agents[index].label = agents[index].title;
				agents[index].ou = agents[index].direction;
				agents[index].department = agents[index].service;
				
				// JHB -- Sur plusieurs job => modification du template par défaut
				 if (annotationsHash.hasOwnProperty(agents[index].id)) {
                    agents[index].templateName = "defaultConnectedItemTemplate";
				  }
				
				// JHB -- Le poste n'est pas NULL
				if (agents[index].poste == null){
                        agents[index].poste = "";
                    }
				
				// JHB -- Si je n'ai pas de description, alors j'utilise le poste
				if (agents[index].description == ""){
                    agents[index].description = agents[index].poste;
                    }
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
            agents[0].templateName = "contactTemplate";
            
            // JHB
            //            
            // Gestion des remplacements
            //
            var annotations = [];
            if (remplacements!=null){
                for (index = 0, len = remplacements.length; index < len; index++) {
                    dependance = new primitives.orgdiagram.HighlightPathAnnotationConfig();
                    dependance.items = [remplacements[index].from,remplacements[index].to];
                    dependance.annotationType = primitives.common.AnnotationType.HighlightPath;
                    annotations.push(dependance);
                }
            }
        
            selector.orgDiagram("option", {
                items: agents,
                annotations: annotations,
                highlightLinesColor: primitives.common.Colors.Blue,
                highlightLinesWidth: 1.5,
                highlightLinesType: primitives.common.LineType.Dotted,
                cursorItem: firstItem,
                highlightItem: firstItem});
			
            selector.orgDiagram("update");
        }
        function Update(selector, updateMode) {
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
            //  ajout de 2 boutons à gauche de chaque fiche minimisée
            var buttons = [];
			buttons.push(new primitives.orgdiagram.ButtonConfig("properties", "ui-icon-gear", "Afficher la fiche complète"));
			buttons.push(new primitives.orgdiagram.ButtonConfig("call", "ui-icon-comment", "Appeler"));
            var templates = [
                getContactTemplate(),
                getDefaultTemplate(),
                getDefaultConnectedItemTemplate()
            ];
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
                normalLevelShift: normalLevelShift,
                dotLevelShift: dotLevelShift,
                lineLevelShift: lineLevelShift,
                normalItemsInterval: normalItemsInterval,
                dotItemsInterval: dotItemsInterval,
                lineItemsInterval: lineItemsInterval, 
                cousinsIntervalMultiplier: cousinsIntervalMultiplier
            };
        }
        function getDefaultTemplate() {
            var result = new primitives.orgdiagram.TemplateConfig();
            result.name = "defaultTemplate";
            var minimizedItemSize = 4;
            result.minimizedItemSize = new primitives.common.Size(minimizedItemSize, minimizedItemSize);
            result.minimizedItemShapeType = 0 // 0 => rectangle - 1 => cercle
            result.minimizedItemLineWidth = 1.0;
            result.minimizedItemLineType = 0;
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
			var minimizedItemSize = 6;
			result.minimizedItemSize = new primitives.common.Size(minimizedItemSize, minimizedItemSize);
            result.minimizedItemShapeType = 0; // 0 => rectangle - 1 => cercle
            result.minimizedItemLineWidth = 1.0;
            result.minimizedItemLineType = 0;
            result.minimizedItemBorderColor = null;
            result.minimizedItemFillColor = null;
            result.minimizedItemOpacity = 1.0;
            return result;
		}
        
           
        function getContactTemplate() {
            var result = new primitives.orgdiagram.TemplateConfig();
            result.name = "contactTemplate";
            result.itemSize = new primitives.common.Size(220, 120);            
            var itemTemplate = jQuery(
			  '<div class="bp-item bp-corner-all bt-item-frame">'
				+ '<div name="titleBackground" class="bp-item bp-corner-all bp-title-frame" style="top: 2px; left: 2px; width: 216px; height: 20px;">'
					+ '<div name="title" class="bp-item bp-title" style="top: 3px; left: 6px; width: 208px; height: 18px;">'
					+ '</div>'
				+ '</div>'
				+ '<div class="bp-item bp-photo-frame" style="top: 26px; left: 2px; width: 50px; height: 60px;">'
					+ '<img name="photo" style="height: 60px; width:50px;" />'
				+ '</div>'
				+ '<div name="phone" class="bp-item" style="top: 26px; left: 56px; width: 162px; height: 18px; font-size: 12px;"></div>'
				+ '<div class="bp-item" style="top: 44px; left: 56px; width: 162px; height: 18px; font-size: 12px;"><a name="email" title="Ecrire un mail à l\'agent" href="" target="_top"></a></div>'
				+ '<div name="description" class="bp-item" style="top: 62px; left: 56px; width: 162px; height: 36px; font-size: 10px;"></div>'
			+ '</div>'
			).css({
			    width: result.itemSize.width + "px",
			    height: result.itemSize.height + "px"
			}).addClass("bp-item bp-corner-all bt-item-frame");
            result.itemTemplate = itemTemplate.wrap('<div>').parent().html();
            return result;
        }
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
			if (data.templateName == "contactTemplate") {
                data.element.find("[name=photo]").attr({ "src": itemConfig.image });
                data.element.find("[name=titleBackground]").css({ "background": itemTitleColor });		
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
				var fields = ["title", "description", "phone"];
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
            
            var highlightItem = jQuery("#centerpanel").orgDiagram("option", "highlightItem");
            UpdateAnnotations(data.context.id, highlightItem);
        }
		function onButtonClick(e, data) {
			// Informations ?
			if (data.name == "call")
			{
                // Appel téléphonique
                var phone = data.context.phone;
                if (phone!=null & phone!="")
                {
                    alert("Appel ...");
                }                
            }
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
                var message = '<div style=\"text-align: left; font-size: 16px; padding-left: 10%; padding-right: 10%; padding-bottom: 0.5%; color: ' + data.context.itemTitleColor + ';\"><h4 style=\"text-align: center; font-size: 25px; margin-bottom: 3px;\"><b>' + nom + ' </b></h4>';
                    message += (image != null ? '</br><div><img class="image" src=\"' + image : "");
                        message += (image != null ? '\" alt=\"Image de ' + nom : "");
                        message += (image != null ? '\" title=\"' + nom : "");
                    message += '\" \"/>';
                    message += '<p style=\"text-align: left; float: right;\">';
                    message += (phone!=null && phone!='' ? '<i class="fa fa-phone" aria-hidden="true"></i> &nbsp<a  href=\"#\" style=\"color: #4169e1\">' + phone + '<a/></br>' : "");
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
                    
                    
                    var showAll = getCookie("<?php echo COOKIE_DRH_MEMBER;?>");
                    if (showAll == "<?php echo COOKIE_YES;?>")
                    {
                        if (matricule!=null)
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
                    if (replace!=null)
                    {
                        message += '<b>Remplace : </b>' + data.parentItem.title + '</br>';
                    }
                    else
                    {
                        message += (parent!=null && parent!='' ? '<b>Responsable : </b><a style=\"color: #b00;\" href=\"#\" title=\"Responsable\">' + data.parentItem.title + ' <i class="fa fa-external-link" aria-hidden="true"></i></a></br>' : "");
                    }
                    
                    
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
        //alert(fileName);
        var url = "<?php echo PAGE_ORGCHART;?>";
        post(url,fileName);
        }
    
    function post(path, value) {
        var form = $('<form></form>');

        form.attr("method", "post");
        form.attr("action", path);

        var field = $('<input></input>');
        field.attr("type", "hidden");
        field.attr("name", "source");
        field.attr("value", value);

        form.append(field);

        // The form needs to be a part of the document in
        // order for us to be able to submit it.
        $(document.body).append(form);
        form.submit();
    }
    </script>
</head>
<body style="font-size: 12px">
    <div id="toolBar" class="tbDroite">
		<select id="directions" onchange="choixDirection()" autocomplete="off" style="max-width:90%;">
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
			<i class="fa icon fa-user" aria-hidden="true" id="ok" style="margin: 1px;"></i>			 
	</div>
    <div id="contentpanel" style="padding: 0px;">
		<div id="searchPanel" class="tbGauche">
			<form id="auto-suggest" action="#" method="post">
				<input id="recherche" type="text" name="search" value="Rechercher..." onfocus="if(this.value=='Rechercher...')this.value=''" autocomplete="off" required/>
				<i class="fa fa-search" aria-hidden="true" id="ok" style="margin: 1px;"></i>
			</form>
		</div>
        <div id="centerpanel" class="center-panel" style="z-index: -1 !important"></div>
    </div>
</body>
</html>
