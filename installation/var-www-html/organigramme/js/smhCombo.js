/* -----------------------------------------------------------------------------------------------------
// --
// --	Fichier :   smhCombo.js
// --
// --	Auteur :    JHB
// --
// --	Date :      08/01/2018
// --
// --	Version :   1.0.2
// --
// --   Description :  Fonctions pour la gestion de la combobox des services & directions
// --
// -----------------------------------------------------------------------------------------------------*/

 /* Affichage / masquage des sous éléments d'une div suite à un click */
 function smhComboOnCheck(arrow){
    var parent = arrow.parentElement;
    var childs;
    /* Ma case à cocher*/
    var checkBox = parent.getElementsByTagName("input")[0];
    checkBox.checked = !checkBox.checked;
    /* Mes noeuds enfants */
    childs=parent.parentElement.parentElement.parentElement.getElementsByClassName("smhDirContent")[0];
    if (childs){
        if (checkBox.checked){
            childs.style.display="block";
        }
        else{
            childs.style.display="none";
        }
    }

    return true;
}

/* Affichage / masquage des sous éléments d'une div à partir de l'ID du smhDirName*/
function smhComboShowDIV(element, show){
    /* Mes noeuds enfants */
    childs=element.parentElement.parentElement.parentElement.getElementsByClassName("smhDirContent")[0];
    if (childs){
        if (checkBox.checked){
            childs.style.display="block";
        }
        else{
            childs.style.display="none";
        }
    }

    return true;
}

/* Click sur une direction */
function smhComboSelect(dirID, update = true){
    //alert(directions[dirID-1].fichier);
    var $dirName = "dir-" + dirID;
    var $element = document.getElementById($dirName);
    if ($element){
        var $selectedName = $element.innerHTML;

        // Mise à jour du nom sélectionné
        smhComboChangeTitle($selectedName, update);

        // Fermeture de la popup
        smhComboShowList(false);

        if (update){
            // Mise à jour de la page
            //
            choixDirection(dirID);
        }
    }
}

/* Changement de nom */
function smhComboChangeTitle(name, update = true){
    if (name==null){
        return;
    }

    $titleElement = document.getElementsByClassName("smhDirTitleValue")[0];
    $currentName = $titleElement.innerHTML;

    if (name != $currentName){
        // Mise à jour du nom sélectionné
        $titleElement.innerHTML = name;

        // Changement de la page
        if (update){

        }
    }
}

function smhComboSetTitle(name){
    if (name==null || name.length == 0){
        smhComboSelect(1, false) ; /* Par défaut on prend la première valeur */
    }else{
        smhComboChangeTitle(name);
    }
}

/* Selection d'une direction par son nom de fichier */
function smhComboSetFileName(filename){
    if (filename==null || filename.length == 0){
        return; /* erreur */ 
    }

    /* recherche dans le tableau des directions */
    for ($index=0; $index<directions.length; $index++){
        if (directions[$index].fichier == filename){
            /* trouvé => j'affiche le nom "humain" dans la barre de titre */
            smhComboSelect($index+1, false);
        }
    }

    // Non trouvé => erreur
}

/* Affichage/Fermeture du contenu de la liste */
function smhComboShowList(visible){
    // Ma popup
    var $popup = document.getElementsByClassName("smhDirPopUp")[0];

    // Le fond
    smhShowBackGround(visible);

    if ($popup){
        if (visible == true){
            $popup.style.display = "block";
        }else{
            //alert("à cacher");
            $popup.style.display = "none";
            smhShowTitleArrow(false);
        }
    }
}

function smhComboFoldElements(){
    var $checkBoxes = document.getElementsByTagName("input");
    for($index=0; $index<$checkBoxes.length; $index++){
        if (!$checkBoxes[$index].checked)
        {
            smhComboOnCheck($checkBoxes[$index]);
        }
    }
}

/* Affichage/masquage de tous les éléments de l'arbre */
function smhComboShowElements(){
    smhComboShowSubList(false);
}
function smhComboHideElements(){
    smhComboShowSubList(true);
}
function smhComboShowSubList(show){
    var $checkBoxes = document.getElementsByTagName("input");
    for($index=0; $index<$checkBoxes.length; $index++){
        $checkBoxes[$index].checked = show;
        smhComboOnCheck($checkBoxes[$index]);
    }
}

/* Affichage de la flèche vers le bas */
function smhShowTitleArrow(/*container,*/ show) {
    var $arrow = document.getElementsByClassName('smhDirTitleArrow');
    if ($arrow && $arrow.length){
        if (show==true){
            $arrow[0].style.visibility="visible";
        }
        else{
            /* On cache la flèche si la popup n'est pas visible */
            var $popup = document.getElementsByClassName("smhDirPopUp")[0];
            if ($popup && $popup.style.display == "none"){
                $arrow[0].style.visibility="hidden";
            }
        }
    }else{
        //alert("non trouvé");
    }
}

// Affichage du fond transparent
//
function smhShowBackGround(show){
    
    var modalContent="";
    var bkGround = document.getElementById('smhComboBackGround');
    
    // Recherche de la DIV
    if (bkGround == null){
        // La DIV n'existe pas, il faut donc la créer ...
        var bkDiv = document.createElement('div');
        bkDiv.id = 'smhComboBackGround';
        bkDiv.className = 'smhComboBackGround';
        bkDiv.setAttribute('onClick', 'smhComboShowList(false);');
        
        // ... puis l'insérer dans la page
        document.getElementsByTagName('body')[0].appendChild(bkDiv);

        // ... et de récupérer son pointeur
        bkGround = document.getElementById('smhComboBackGround');
    }

    if (show){
        bkGround.style.display = "block";

        // La popup est fille du fond ...
        /*
        var $popup = document.getElementsByClassName("smhDirPopUp")[0];
        if ($popup){
            bkGround.appendChild($popup);
        }
        */

    }else{
        bkGround.style.display = "none";
    }
}
