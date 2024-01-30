/* -----------------------------------------------------------------------------------------------------
// --
// --	Fichier :   modal.js
// --
// --	Auteur :    JHB
// --
// --	Date :      26/02/2018
// --
// --	Version :   1.1.1
// --
// --   Description :  Fonctions pour l'affichage de notifications et messages popup
// --
// -----------------------------------------------------------------------------------------------------*/

/*
    NOTIFICATIONS & BOITES MODALES
*/

// Affichage d'une fenêtre de notification
//
function smhNotificationMessage(level, title, body, closeFunction/*, closeAfter*/){
    
    if (level.length == 0 || title.level==0 || body.length==0
        || level == null || title == null || body == null){
        // Erreur dans l'appel
        return;
    }
    
    var modalContent="";
    var modal = document.getElementById('__notification');
    var myFunction;

    // Recherche de la DIV
    if (modal == null){
        // La DIV n'existe pas, il faut donc la créer ...
        var messageDiv = document.createElement('div');
        messageDiv.id = '__notification';
        messageDiv.className = 'modalBackground';
        
        // le contenu du message
        var innerDiv = document.createElement('div');
        innerDiv.id = '__notificationContent';
        innerDiv.className = 'modalAlert-content';
        innerDiv.style="width=350px;";
        messageDiv.appendChild(innerDiv);

        // ... puis l'insérer dans la page
        document.getElementsByTagName('body')[0].appendChild(messageDiv);

        // ... et de récupérer son pointeur
        modal = document.getElementById('__notification');
    }

    var content = document.getElementById('__notificationContent');

    //
    // Génération du message
    //
                            
    // type de message (et fonction pour la fermeture)
    if (closeFunction=="" || closeFunction==null){
        myFunction = "smhCloseNotification()";
    }
    else{
        myFunction = closeFunction;
    }
    
    modalContent = "<div class=\"modalAlert-header "+level+"\">\n<span class=\"modalButton\" onClick=\"" + myFunction + ";\">&times;</span>\n";
                    
    // objet
    modalContent+="<span>"+title+"</span>\n</div>\n";
                
    // corps du message
    modalContent+="<div class=\"modalAlert-body\">\n";
    var lines = body.split(/\r\n|\r|\n/);
    for(index=0; index<lines.length; index++){
        modalContent+="<p>"+lines[index]+"</p>\n";
    }                
    modalContent+="</div>\n";
            
    // Affichage
    content.innerHTML = modalContent;
    modal.style.display = "block";

    // Fermeture ...
    /*
    if (closeAfter != undefined){
        setTimeout(function(){document.getElementById("__notification").style.display = "none" ;}, 1000*closeAfter);
    }
    */
}

// Fermeture de l'onglet courant
function smhCloseTab(){
    window.close();
    /*window.opener = self;
    self.close();*/
}

// Rien ...
function smhNothing(){
}

// Fin du message et affichage de la page
function smhCloseNotification(){
    var modal = document.getElementById('__notification');
    modal.style.display = "none";
}

// Affichage de la notification
function smhShowNotification(){
    var modal = document.getElementById('__notification');
    modal.style.display = "block";
}

/*
    POPUPS
*/

function smhPopupMessage(level, title, message, closeAfter){

    if (level.length==0 || message.length==0 || level==null || message==null){
        // Erreur dans l'appel
        return;
    }   

    var popup = document.getElementById('__ownPopup');
    
    // Recherche de la DIV
    if (popup == null){
        // La DIV n'existe pas, il faut donc la créer ...
        var messageDiv = document.createElement('div');
        messageDiv.id = '__ownPopup';
        messageDiv.className = '__ownPopup ' + level;

        // Fermeture sur click
        messageDiv.addEventListener("click", function(){var me = document.getElementById("__ownPopup"); me.style.animationName = "departProgressif"; me.style.animationDuration = "1s"; setTimeout(function(){document.getElementById("__ownPopup").style.display = "none" ;}, 1000);});
        
        // ... puis l'insérer dans la page
        document.getElementsByTagName('body')[0].appendChild(messageDiv);

        // ... et de récupérer son pointeur
        popup = document.getElementById('__ownPopup');
    }

    //
    // Génération du message
    //
                            
    var content="<p>";
    if (title != null && title.length > 0){
        content+="<strong>"+title+"</strong> ";
    }
                    
    // message
    content+=message;
    content+="</p>";
                
    popup.innerHTML = content;

    // par défaut la fenêtre se fermera au bout de 10s
    var defDelay = 10;
    if (closeAfter != null){
        defDelay = closeAfter;
    }
    
    // Affichage
    popup.style.display = "block";
    
    // Fermeture ...
    setTimeout(function(){var me = document.getElementById("__ownPopup"); me.style.animationName = "departProgressif"; me.style.animationDuration = "1s";}, 1000*(defDelay-1));
    setTimeout(function(){document.getElementById("__ownPopup").style.display = "none" ;}, 1000*defDelay);
}
