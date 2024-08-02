# coding=UTF-8
#
#   File     :   confFile.py
#
#   Auteur      :   JHB
#
#   Description :   Définition des objets:
#                       - baseFile : fichier de "base" dont héritent les autres fichiers
#                       - parametersFlatFile pour la lecture de paramètres
#                       - configurationFile pour la gestion des fichiers de configuration (à tokeniser)
#                       - configurationFileEx  : // configurationFile mais à partir d'un fichier de paramètres externes
#                       - environmenFile : Un fichier XML de définition d'environnement
#                       - folderParser : Analyse d'un dossier contenant les fichiers d'environnement
#                       - proxyInfos : Encapsulation des paramètres proxy
#                       - historyFolder : Gestion de l'historique des fichiers
#
#   Remarque :  Lorsque lancé par network::ifup sous Raspberry PI l'UTF8 n'est pas accepté
#
#   Version     :   1.7.1
#
#   Date        :   19 octobre 2020
#

import os, tempfile, uuid
from shutil import copyfile

from xml.dom.minidom import parse
import xml.dom.minidom                  # Pour la lecture des fichiers au format XML

from colorizer import colorizer, backColor, textColor, textAttribute    # Pour la coloration des sorties terminal

#
# Constantes "privées"
#

# En mode DEBUG
DEBUG_MODE = False

# Le dossier courant
TOKEN_HOME_FOLDER = "HOME_FOLDER"

# Sous-dossier des environnements par défaut
ENV_FOLDER="env.d"

# Proxy
PROXY_DEF_PORT = "3128"
PROXY_DEF_HTTP_PROTOCOL  = "http"
PROXY_DEF_HTTPS_PROTOCOL = "https"

# sous-dossier des fichiers sources
SRC_FOLDER = "sources"

# Sous-dossier des scripts
SCRIPT_FOLDER = "scripts"

# Gestion de l'historique
HISTORY_FOLDER = ".history"
HISTORY_FILE = "history"                # Fichier d'inventaire du dossier
HISTORY_KEY_ENV = "last_environment"

#
#   baseFile
#
#   Un fichier plat "classique"
class baseFile:
    # Données membres
    #
    fileName_ = ""       # Nom du fichier
    
    # Construction
    def __init__(self, fileName = ""):
        self.fileName_ = fileName
    
    # Le fichier existe t'il ?
    def exists(self):
        # Le nom est-il renseigné ?
        if len(self.fileName_) == 0:
            return False

        # On va essayer d'ouvrir le fichier en lecture
        try:
            file = open(self.fileName_, 'r')

            # Le fichier existe, il est donc ouvert
            file.close()
            return True
        #except IOError as e: 
        except IOError: 
            # print("Le fichier ", self.fileName_, " n'existe pas")
            return False
        except:
            # print("Erreur lors de l'ouverture du fichier", self.fileName_)
            return False
        
        # oui
        return True

    # Fermeture
    def close(self):
        # le fichier n'est jamais ouvert
        pass

#
#   parametersFlatFile
#   
#   Un fichier de paramètres - plat
#
class parametersFlatFile(baseFile):

    # Données membres
    #
    separator_ = "="     # Séparateur : ligne = [key]{separateur}[value]
    keys_ = {}           # Dictionnaire des paramètres

    # Constructeur
    def __init__(self, fileName, separator = "=", appFolder = ""):
        baseFile.__init__(self,fileName)
        self.separator_ = separator
        self.keys_.clear()

    # Nettoyage d'une valeur alphanumérique (retrait des quotes)
    def _cleanString(self, input):
        return input[1:len(input)-1] if '"' == input[0] else input
    
    # Lecture du fichier et remplissage du dictionnaire
    #   Retour : {booléen} / chargement effectué ?
    def load(self, create = False):
        if 0 < len(self.separator_):
            # Le fichier doit exister ...
            if True == self.exists() :
                file = open(self.fileName_, 'r')
                content = file.read()
                file.close()
                lines = content.split("\n") # On découpe en lignes
                            
                # Création du dictionnaire
                for line in lines:
                    words=line.split(self.separator_)   # On sépare la ligne en "mots"
                    if 2 == len(words):
                        self.keys_[words[0]] = self._cleanString(words[1])                
                # Fini ...
                return True
            else:
                # Doit-on le créer ?
                if True == create:
                    try:
                        file = open(self.fileName_, 'w')
                        file.close()
                    except:
                        # Une erreur ...
                        return False
                    
                    # Crée avec succès
                    return True

        # Une erreur quelconque (ou rien à lire)
        return False

    # Recherche d'un paramètre
    #   retourne True si name existe dans la liste sinon False
    def find(self, name):
        return True if len(name) > 0 and name in self.keys_ else False
        
    # La clé avec la valeur existe t'elle ?
    def findValue(self, value):
        return True if len(value) > 0 and value in self.keys_.values() else False
        
    # Recherche d'un clé par sa valeur
    #   Retourne la valeur de la clé ou "" sinon
    def getValue(self, value):
        if False == self.findValue(value):
            return ""
        
        return list(self.keys_.keys())[list(self.keys_.values()).index(value)]

    # Lecture d'un paramètre
    def get(self, name):
        # Paramètre invalide ou introuvable
        if 0 == len(name) or not name in self.keys_: return ""
        
        # On retourne la valeur lue dans le fichier
        return self.keys_[name]

    # Mise à jour / ajout d'un paramètre
    def set(self, key, value):
        # Vérification des paramètres
        if 0 == len(key) or 0 == len(value):
            return False

        # Mise à jour
        self.keys_[key] = value
        return True

    # Suppression d'une clé
    def clear(self, key):
        if 0 < len(key) and key in self.keys_:
            self.keys_.pop(key)

    # Vidage du dictionnaire
    def empty(self):
        self.keys_.clear()

    # Enregistrement
    #   Retourne un booléen qui indique si l'opération s'est correctement déroulée
    def update(self):
        # Ouverture...
        try:
            file = open(self.fileName_, 'w')

            # ... puis écriture des clés
            for key, value in self.keys_.items():
                file.write(key + self.separator_ + value + "\n")
            
            # fermeture
            file.close()
        except:
            # Une erreur quelconque
            return False

        # Ok !
        return True

#
#   proxyInfos
#
#   Informations sur un serveur de proxy
#
class proxyInfos:
    # Données membres
    #
    host_ = ""              # IP / nom du serveur
    port_ = PROXY_DEF_PORT  # Port d'écoute
    http_protocol_ = PROXY_DEF_HTTP_PROTOCOL    # Protocle pour la gestion des flux http
    https_protocol_ = PROXY_DEF_HTTPS_PROTOCOL  # Protocle pour la gestion des flux https
    user_ = ""              # Nom si authentification
    pwd_  = ""              # Mot de passe

    # Construction
    def __init__(self, host, port):
        self.host_ = host
        self.port_ = port

    # On "cache" le mot de passe
    def _hiddenPassword(self):
        taille = len(self.pwd_) 
        if 0 ==  taille:
            # Pas de mot de passe
            return "******"

        if 1 == taille:
            return "*"

        return self.pwd_[0]+ "*" * (taille - 2) + self.pwd_[taille-1]

    # Affichage / représentation
    def __repr__(self):
        output = "Proxy :\n\t- Adresse : " + self.host_ + "\n\t- Port : " + self.port_
        if 0 < len(self.user_):
            output = output + "\n\t- Authentification : [" + self.user_ + ":" + self._hiddenPassword() + "]"
        if 0 < len(self.http_protocol_):
            output = output + "\n\t- Protocole http : " + self.http_protocol_
        if 0 < len(self.https_protocol_) :
            output = output + "\n\t- Protocole https : " + self.https_protocol_
        return output
#
#   configurationFile
#
#   Un fichier de configuration (pour un programme externe)
#   Ces fichiers contiennent des items à remplacer par les valeurs paramétrables
#
#   L'objet peut être utilisé pour la tokenisation de flux strings (méthode replaceInStr)
#
class configurationFile(baseFile):
    # Données membres
    #
    dstFile_ = ""   # Fichier destination
    tokens_ = {}    # Liste des éléments à remplacer

    # Constructeurs
    #

    # Par défaut ...
    def __init__(self, proxy, appFolder):
        baseFile.__init__(self)
        self.dstFile_ = ""
        
        # Passage des informations proxy
        #
        if not None == proxy:
            self.addToken("PROXY_HOST", proxy.host_)
            self.addToken("PROXY_PORT", proxy.port_)

            if 0 < len(proxy.http_protocol_):
                self.addToken("PROXY_PROTOCOL", proxy.http_protocol_)

            if 0 < len(proxy.https_protocol_):
                self.addToken("PROXY_HTTPS_PROTOCOL", proxy.https_protocol_)

            if 0 < len(proxy.user_):
                self.addToken("PROXY_USER", proxy.user_)
                self.addToken("PROXY_PWD", proxy.pwd_)

        # Dossier de l'application
        if not 0 == len(appFolder):
            self.addToken(TOKEN_HOME_FOLDER, os.path.abspath(appFolder))

    # Noms des fichiers
    def files(self, source, destination):
        # Le fichier source doit exister
        oldName = self.fileName_
        self.fileName_ = source
        if not self.exists():
            self.fileName_ = oldName
            return False
        
        # Ok => on conserve les valeurs
        self.fileName_ = source
        self.dstFile_ = destination
        return True

    def addToken(self, name, value):
        # Vérifications ...
        if 0 == len(name) or 0 == len(value):
            return False

        self.tokens_[name] = value

        # Ok
        return True
        
    # Remplacement dans un fichier
    def replace(self, newFile = True):
        # Vérification des paramètres internes
        if 0 == len(self.fileName_):
            return False

        #print("# =", str(len(self.tokens_)))
        if 0 == len(self.tokens_):
            # Rien à faire !
            return True
        
        # Ouverture du fichier source en lecture
        # à ce stade on est certain que le fichier existe
        file = open(self.fileName_,'r')
        
        # Lecture du fichier
        fileContent = file.read()
        file.close()

        # Tokenisation
        fileContent = self.replaceInStr(fileContent)

        # Ecriture du fichier destination (eventuellement identique à la source)
        try:
            file = open(self.dstFile_, 'w' if True == newFile else 'a')
            file.write(fileContent)
            file.close()
        except:
            # Une Erreur lors de l'écriture du fichier destination
            return False
        
        return True

    # Remplacement dans un buffer
    def replaceInStr(self, input):
        # Vérification des paramètres internes
        if 0 == len(input) or 0 == len(self.tokens_):
            return ""

        output = input
        
        # Tokenisation
        list = self.tokens_.items()
        for tuple in list:
            output = output.replace(tuple[0],tuple[1])
        
        # On retourne la châine après remplacement(s)
        return output

#
#   configurationFile
#
#   Un fichier de configuration (pour un programme externe)
#   Ces fichiers contiennent des items à remplacer par les valeurs paramétrables
#
class configurationFileEx(configurationFile):
    # Données membres
    #
    params_ = None

    # Construction à partir d'un dictionnaire des paramètres lus
    def __init__(self, params):
        self.params_ = params
        configurationFile.__init__(self, None, "")

    # Ajout d'un élément à remplacer
    def addToken(self, token):
        # Vérifications ...
        if None == self.params_ or 0 == len(token):
            return False

        # Ajout ou remplacement de la valeur
        if self.params_.find(token):
            self.tokens_[token] = self.params_.get(token)
            
            # Ajouté avec succès
            return True
        
        # Rien n'a été ajouté
        return False

    # Ajout d'une liste de tokens
    def addTokens(self,tokens):
        for token in tokens:
            self.addToken(token)

#
#   environmenFile
#
#   Fichier d'environnement
#
class environmenFile(baseFile):

    # Données membres
    parent_ = ""            # Dossier parent
    name_ = ""              # Nom de l'environnement
    description_ = ""
    IP_ = ""                # "classe" d'adresse associée à l'environnement
    proxy_ = None           # Informations sur le serveur de proxy
    users_ = []             # [ [login, uid, homeDir, gid]]
    valid_ = False          # Valide ?
    xmlRoot_ = None         # Racine dans le fichier XML
    
    displayMode_ = False    # Affichage de ce qu'il faudrait faire ?
    
    onlyDests_ = False
    destinations_ = None    # Liste des fichiers destinations
    
    color_ = None           # Colorisation des sorties

    # Constructeur
    def __init__(self, fileName = "", name = "", parent = "", description= "", color = None):
        self.color_ = color
        self.displayMode_ = False
        self.onlyDests_ = False
        self.destinations_ = None
        
        if len(name) > 0 and len(fileName) > 0 and len(parent) > 0:
            baseFile.__init__(self, fileName)
            self.name_ = name
            self.parent_ = parent
            self.description_ = description
            self.valid_ = True
        else:
            self.valid_ = False

    # Valide ?
    def valid(self):
        return self.valid_

    # Lecture des paramètres du fichier
    def load(self, display = False, getDestinations = False):
        
        self.displayMode_ = display
        
        # Obtention de la liste de fichiers destination ?
        if True == getDestinations:
            self.onlyDests_ = True
            self.destinations_ = []
        else:
            self.onlyDests_ = False

        # Ouverture du fichier
        try:
            document = xml.dom.minidom.parse(self.fileName_)
        except:
            # Le fichier a déja été ouvert et validé ....
            print("Erreur - Impossible de lire le fichier")
            return False

        # Ouverture du noeud principal
        root = document.getElementsByTagName("environment")
        if 0 == len(root):
            # ???
            print("Erreur - Format de fichier inconnu")
            return False
        self.xmlRoot_ = root[0]

        if True == self.onlyDests_:
            # Récupération des informations sur les fichiers
            self._handleFiles()

            # Plus rien à faire ...
            return True
            
        # Lecture du proxy
        if False == self._proxyDatas():
            return False
        if True == self.displayMode_:
            print(self.proxy_)

        # Comptes
        if False == self._users():
            print("\t- Attention - Pas d'utilisateurs pour le lancement des commandes")
        else:
            if True == self.displayMode_:
                print("\t- Comptes : ", self.users_)

        # Gestion des fichiers
        errors = self._handleFiles()

        # Gestion des scripts
        if False == self._handleCommands():
            errors = False
        
        # Ok
        return False == errors

    # Lecture des informations sur le serveur de proxy
    def _proxyDatas(self):
        if not None == self.xmlRoot_:
            # Recherche de la "racine" proxy
            pElement = self.xmlRoot_.getElementsByTagName("proxy")
            if 0 == len(pElement):
                print("Erreur - Le fichier ne contient aucune information pour le serveur de proxy")
                return False

            # Le host et le port sont obligatoires (si host != 'none')
            host = pElement[0].getAttribute("host")
            port = pElement[0].getAttribute("port")
            if "none" == host:
                port = ""
            else:
                if 0 == len(host) or 0 == len(port):
                    print("Erreur - L'adresse et le port du serveur de proxy ne sont pas renseignes")
                    return False

            # On peut créer l'objet
            self.proxy_ = proxyInfos(host, port)

            # Protocoles
            sub = pElement[0].getElementsByTagName("http")
            if 0 < len(sub):
                val = sub[0].getAttribute("protocol")
                if 0 < len(val):
                    self.proxy_.http_protocol_ = val
            sub = pElement[0].getElementsByTagName("https")
            if 0 < len(sub):
                val = sub[0].getAttribute("protocol")
                if 0 < len(val):
                    self.proxy_.https_protocol_ = val

            # Authentification
            sub = pElement[0].getElementsByTagName("authentication")
            if 0 < len(sub):
                name = sub[0].getAttribute("name")
                pwd = sub[0].getAttribute("pwd")
                if 0 < len(name) and 0 < len(pwd):
                    self.proxy_.user_ = name
                    self.proxy_.pwd_ = pwd
            
            # Ok
            return True
        
        # Rien à lire
        return False

    # Utilisateurs / destinatiares (si non root)
    def _users(self):
        if not None == self.xmlRoot_:
            # Recherche des noms des comptes
            pElement = self.xmlRoot_.getElementsByTagName("account")
            if 0 == len(pElement):
                # Il en faut au moins 1 !
                print("Erreur - Pas de compte(s) precise")
                return False

            # Pour l'instant on ne prend que le premier ...
            user = pElement[0].firstChild.nodeValue

            # On utilise un fichier temporaire pour récupérer les valeurs
            tempFile =  tempfile.NamedTemporaryFile() # Le fichier sera supprimé dès sa fermeture
            name = tempFile.name    # On conserve que son nom ....
            tempFile.close()

            # Recherche de l'UID et du home directory de l'utilisateur
            os.system('su '+user+' -c "id  > '+ name + ';cd ~;pwd -P >> ' + name + '"')
            
            # La commende qui fonctionne en bash pour obtenir l'uid est :
            # id | sed -e 's/^uid=\(.*\)(\(.*\)) gid=.*/\1/'

            # ... puis on lit le fichier
            try:
                file = open(name, 'r')
                content = file.read()
                file.close()
                os.remove(name)
                lines = content.split("\n") # On découpe en lignes
            except:
                # Une erreur => pas de fichier
                return False

            # Parse de la ligne "id"
            id = lines[0]
            st = id.find("uid=")
            end = id.find("(",st)
            uid = id[st+4:end]

            st = id.find("gid=")
            end = id.find("(",st)
            gid = id[st+4:end]
            
            # Génération de la ligne du tableau
            infos = []
            infos.append(user)
            infos.append(uid)
            infos.append(lines[1])
            infos.append(gid)

            self.users_.append(infos)   # Un utilisateur de plus

            # Ok
            return True
        
        # Pas initialisé
        return False

    # Gestion (copie / déplacement / suppression) des fichiers de configuration
    def _handleFiles(self):
        if not None == self.xmlRoot_:
            error = False
            sourcesFolder= os.path.join(self.parent_, SRC_FOLDER)
            pFiles = self.xmlRoot_.getElementsByTagName("file")
            if 0 == len(pFiles):
                if False == self.onlyDests_:
                    print("Pas de fichier a gerer")
            else:
                currentFile = configurationFile(self.proxy_, self.parent_)

                if False == self.onlyDests_:
                    if 1 == len(pFiles):
                        print("1 fichier :")
                    else :
                        print(len(pFiles), "fichiers :")

                # On s'occupe des fichiers les uns après les autres
                index = 0
                for file in pFiles:
                    index+=1

                    # fichier géré par root ?
                    asRoot = True if "root" == file.getAttribute("runas") else False

                    # Fichier source
                    child = file.getElementsByTagName("source")
                    if 0 == len(child):
                        source = ""         # cas d'une suppression de fichier
                    else:
                        # Ajout du dossier des "sources"
                        source = os.path.join(sourcesFolder, child[0].firstChild.nodeValue)

                    # Fichier destination
                    child = file.getElementsByTagName("destination")
                    if 0 == len(child):
                        destination = ""    # Pourtant obligatoire !
                    else:
                        destination = child[0].firstChild.nodeValue

                    if 0 == len(destination):
                        if False == self.onlyDests_:
                            print("Erreur - Le nom du fichier destination ne peut etre vide")
                        error = True
                    else:
                        # Nom "réel" du fichier
                        realDestination = self._realName(0,destination) if False == asRoot else destination
                        if 0 < len(realDestination):
                            # On ne fait qu'obtenir le nom de la destination ?
                            if True == self.onlyDests_:
                                self.destinations_.append(realDestination)
                            else:
                                if 0 == len(source):
                                    # Suppression du fichier
                                    #
                                    curFile = baseFile(realDestination)
                                    
                                    # Juste l'affichage ?
                                    if True == self.displayMode_:
                                        print("\t" + str(index) + ") Suppression de", realDestination)
                                    else :
                                        if False == curFile.exists():
                                            # Si le fichier n'existe pas, pas besoin de le supprimer
                                            #print(self.color_.colored("\t- Le fichier " + realDestination + " n'existe pas",textColor.JAUNE))
                                            print("\t", self.color_.checkBoxLine(False, "Le fichier " + repr(realDestination) + " n'existe pas", textColor.JAUNE))
                                        else:
                                            # Suppression
                                            try:
                                                os.remove(realDestination)
                                                print(self.color_.colored("\t+ Suppression de " + realDestination, textColor.VERT))
                                            except:
                                                print(self.color_.colored("\t- Erreur - Impossible de supprimer " + realDestination, textColor.ROUGE))
                                                error = True
                                else:
                                    # Génération / remplacement du fichier
                                    if True == debugMode():
                                        realDestination = realDestination + ".dbg"
                                    currentFile.files(source,realDestination)
                                    
                                    # Juste l'affichage ?
                                    if False == self.displayMode_:
                                        if True == currentFile.replace():
                                            #print(self.color_.colored("\t+ Génération réussie de " + realDestination, textColor.VERT))
                                            print("\t", self.color_.checkBoxLine(True, "Génération réussie de " + repr(realDestination)))
                                            
                                            # Modification du propriétaire (si autre que root)
                                            if False == asRoot and len(self.users_) > 0:
                                                os.chown(realDestination, int(self.users_[0][1]), int(self.users_[0][3]))
                                        else:
                                            #print(self.color_.colored("\t- Impossible de générer " + realDestination, textColor.JAUNE))
                                            print("\t", self.color_.checkBoxLine(False, "Impossible de générer " + repr(realDestination), textColor.JAUNE))
                                    else:
                                        #print("\t" + str(index) + ") Modification de", realDestination)
                                        print("\t- Modification de " + repr(realDestination))
                        else:
                            if False == self.onlyDests_:
                                #print(self.color_.colored("\t- Erreur - Impossible de générer le fichier temporaire pour " +  destination, textColor.ROUGE))
                                print("\t", self.color_.checkBoxLine(False, "Erreur - Impossible de générer le fichier temporaire" + repr(destination)))
                            error = True
            # Terminé (avec au moins une erreur ?)
            return error
        
        # Pas initialisé
        return False

    # Gestion des commandes et des scripts bash
    def _handleCommands(self):
        error = False
        if not None == self.xmlRoot_:
            pCmds = self.xmlRoot_.getElementsByTagName("command")
            if 0 == len(pCmds):
                print("Pas de commande à éxecuter")
            else:
                tokenizer = configurationFile(self.proxy_, self.parent_)    # Utilisé pour "tokeniser"

                val = len(pCmds)
                if not 1 == val:
                    print(val, "commandes :")
                else:
                    print("1 commande :")

                # Parcours de la liste des commandes
                index = 0
                for cmd in pCmds:
                    
                    index+=1
                    
                    # La commande doit-elle être éxecutée par root ?
                    asRoot = True if "root" == cmd.getAttribute("runas") else False

                    # Doit-on inclure un fichier ?
                    include = True if "include" == cmd.getAttribute("action") else False

                    # Une description ?
                    desc = cmd.getAttribute("description")

                    # La commande (ou le nom du fichier)
                    command = cmd.firstChild.nodeValue

                    # Des paramètres pour la ligne de commandes
                    params = cmd.getAttribute("parametres")
                    
                    # Juste l'affichage ?
                    if True == self.displayMode_:
                        line = str(index) + ") "
                        if len(desc) > 0:
                            line+="[" + desc + "] "
                        line+=command
                        print("\t" + line)
                    else:
                        if len(desc) > 0:
                            #print("\t", self.color_.checkBoxLine(True, str(index) + ") " + desc))
                            print("\t", str(index) + ") " + desc)

                        if True == include:
                            # La commande correspond à un fichier de script complet
                            # On essaye de lire le fichier
                            try:
                                fullName = os.path.join(os.path.join(self.parent_, SCRIPT_FOLDER), command)
                                file = open(fullName, 'r')
                                commandContent = file.read()
                                file.close()
                            except:
                                # Une Erreur lors de la lecture du fichier
                                print("\t", self.color_.checkBoxLine(False, "Impossible de lire "+ command))
                                commandContent = ""
                                error = True
                        else:
                            # La commande "est" la commande
                            commandContent = command

                        if len(commandContent) > 0:
                            # Tokenisation
                            commandContent = tokenizer.replaceInStr(commandContent)

                            # Exécution
                            if True == include:
                                # Génération d'un fichier temporaire pour stocker le script
                                tempFile =  tempfile.NamedTemporaryFile() # Le fichier sera supprimé dès sa fermeture
                                name = tempFile.name    # On conserve que son nom ....
                                tempFile.close()

                                # et génération d'un second fichier qui va récupérer les logs (avant de les agréger)
                                tempLogFile =  tempfile.NamedTemporaryFile()
                                tempName = tempLogFile.name
                                tempLogFile.close()

                                try:
                                    # On copie le contenu du script dans le fichier
                                    file = open(name, 'w')
                                    file.write(commandContent)
                                    file.close()

                                    # le script doit-être exécutable
                                    os.chmod(name, 777)
                                    
                                    # On lance un shell pour interpreter le script en redirigeant stdout vers le fichier de log temporaire
                                    if True == asRoot:
                                        os.system('su ' + name + " " + tempName)
                                    else:
                                        os.chown(name, int(self.users_[0][1]), int(self.users_[0][3]))
                                                                                
                                        # ligne de commande
                                        cmdLine = name
                                        if 0 != len(params):
                                            cmdLine+=(" " + params)
                                        
                                        os.system("su -c 'python3 " + cmdLine + "' " + self.users_[0][0])
                                                                                
                                    # Je n'ai plus besoin du fichier de scripts ...
                                    os.remove(name)

                                    # Je peux maintenant agreger les logs
                                    if os.path.exists(tempName):
                                        tmpFile = open(tempName, 'r')
                                        content = tmpFile.read()
                                        file.close()
                                    else:
                                        content = ""

                                    lg = len(content)
                                    if  lg > 0:
                                        if "\n" == content[lg-1]:
                                            # Retrait du dernier saut de ligne
                                            content = content[:lg-1]
                                        print(content)
                                    
                                    # et supprimer le fichier temporaire
                                    if os.path.exists(tempName):
                                        os.remove(tempName)

                                except ValueError:
                                    error = True
                                    #print(self.color_.colored("\t- Impossible d'executer le script " + command, textColor.ROUGE))
                                    print("\t\t", self.color_.checkBoxLine(False, "Impossible d'exécuter le script "+ repr(command)))
                            else:
                                if True == asRoot:
                                    os.system(commandContent)
                                else:
                                    if len(self.users_) > 0:
                                        os.system('su ' + self.users_[0][0] + ' -c "'+commandContent+'"')
        # Terminé
        return error

    # Classement des éléments
    #   Le critère est l'adresse IP
    #

    # <
    def __lt__(self, other):
        return self.IP_ < other.IP_
        
    # >
    def __gt__(self, other):
        return self.IP_ > other.IP_

    # <=
    def __le__(self, other):
        return self.IP_ <= other.IP_

    # >=
    def __ge__(self, other):
        return self.IP_ >= other.IP_

    # ==
    def __eq__(self, other):
        return self.IP_ == other.IP_
    
    # !=
    def __ne__(self, other):
        return not self.IP_ == other.IP_
    
    # Résolution d'un alias
    def _realName(self, userIndex, source):
        pos = source.find("~")
        if True == debugMode() or userIndex >= len(self.users_) or -1 == pos:
            return source
             
        newSource = source.replace("~", self.users_[userIndex][2])
        return newSource
#
#   folderParser
#
#   Analyse des fichiers d'environement d'un dossier
#
class folderParser:

    # Données membres
    #
    parent_ = ""        # Dossier de l'application
    path_ = ""          # Dossier à analyser
    fileInfo_ = []      # Liste des fichiers

    # Constructeur
    def __init__(self, path, parent, color = None):
        self.path_ = path
        self.parent_ = parent
        self.color_ = color # Colorisation

    # Affichage
    def __repr__(self):
        out = str(self.size()) +  " fichier(s) d'environnement :\n"
        #for env in self.fileInfo_:
        for env in reversed(self.fileInfo_):
            out+="\t. "+self.color_.colored(env.name_, formatAttr=[textAttribute.GRAS])
            if len(env.description_) > 0:
                out+=" - "+env.description_
            out+="\n"
        return out

    # Dossier d'analyse
    def rootFolder(self):
        return self.path_

    # Nettoyage
    def clear(self):
        self.fileInfo_.clear()

    # Nombre de fichiers gérés
    def size(self):
        return len(self.fileInfo_)
    
    # Analyse du dossier
    def walk(self,path = ""):
        # On evite de traiter les fichiers plusieurs fois
        self.clear()        
        
        # Le dossier est optionnel
        if len(path) > 0: 
            self.path_ = path

        # Analyse du dossier pour rechercher tous les fichiers de paramètres
        for (curPath, dirs, files) in os.walk(self.path_):
            if curPath == self.path_:
                dirs[:]=[] # On arrête de parser
            
            # On regarde les fichiers (et on conserve les valides)
            for sFile in files:
                self._checkXMLFile(os.path.join(self.path_, sFile))
        
        # La liste est ordonnée sur le critère IP "descendant"
        # => l'environnement par défaut est le dernier
        self.fileInfo_.sort(reverse=True)
        
        # Y a t'il des fichiers de configurations (ie y a t'il quelque chose à faire)?
        return self.size()>0
                
    # Recherche de l'environnement correspondant à la classe d'IP
    def findEnvironmentFromIP(self,IP):
        # La liste ne doit pas être vide !
        if 0 == len(self.fileInfo_) :
            raise ValueError("Pas de fichier d'environnement")

        if 0 == len(IP):
            # on retourne le fichier par défaut
            return self.fileInfo_[len(self.fileInfo_) - 1]
        
        for env in self.fileInfo_:
            if _equalStrings(IP, env.IP_):
                # C'est la bonne IP
                return env

        # pas trouvé => valeur par défaut
        return self.findEnvironmentFromIP("")

    # Recherche d'un environnement en fonction de son nom
    def findEnvironmentFromName(self,name):
        # La liste ne doit pas être vide !
        if 0 == len(self.fileInfo_) :
            raise ValueError("Pas de fichier d'environnement")

        for env in self.fileInfo_:
            if _equalStrings(name, env.name_):
                # Je l'ai trouvé
                return env

        # pas trouvé
        return environmenFile()

    # L'environnement est-il déja pris en compte ?
    def findEnvironment(self, name):
        if len(name) > 0:
            for env in self.fileInfo_:
                if env.name_ == name:
                    # Trouvé !
                    return True
        # Non
        return False

    # Accès par index
    def __getitem__(self, index):
        # Vérification de l'index
        #   <= on pourrait aussi vérifier le type ...
        if index < 0 or index >= len(self.fileInfo_):
            raise IndexError
        return self.fileInfo_[index]

    # Le fichier est-il au "bon" format
    def _checkXMLFile(self, fileName):

        # Vérification de l'extension
        if 0 == len(fileName):
            print("Paramètres invalides")
            return False

        if not fileName.lower().endswith(".xml"):
            #print("Le format de", fileName, "est invalide")
            return False

        # Ouverture du fichier
        try:
            document = xml.dom.minidom.parse(fileName)
        except:
            print("Le fichier", repr(fileName), "est soit inexistant soit mal formé")
            return False

        # Ouverture du noeud principal
        env = document.getElementsByTagName("environment")
        if len(env) > 0 :    # Un noeud "environnement"
            name = env[0].getAttribute("name")
            if len(name) > 0 :
                # Le nom est renseigné
                # On vérifie que l'environnement n'est pas déja présent en mémoire
                if self.findEnvironment(name):
                    print("Erreur - Fichier :", fileName, ". L'environnement", name, "existe deja")
                    return False

                description = env[0].getAttribute("description")
                fileInfo = environmenFile(fileName, name, self.parent_, description, self.color_)

                # et peut-etre l'@IP
                ip = env[0].getAttribute("ip")
                if len(ip) > 0:
                    fileInfo.IP_ = ip
                
                # On peut l'ajouter à la liste
                self.fileInfo_.append(fileInfo)
                return True

        # une erreur quelconque
        return False

#
#   historyFolder
#

#   Dossier des "historiques"
#
class historyFolder:
    # Données membres
    #
    historyPath_ = ""   # Nom complet du dossier
    historyFile_ = ""   # Fichier d'historique
    envName_ = None     # Nom de l'environnement
    color_ = None       # Pour la colorisation des sorties

    files_ = None       # Fichiers historisés

    # Construction
    def __init__(self, baseFolder, color):
        # Génération du nom
        self.historyPath_= os.path.join(baseFolder, HISTORY_FOLDER)
        self.historyFile_ = None
        self.files_ = set()

        # Pour la colorisation...
        self.color_ = color

    # Nombre de fichiers
    def size(self):
        return len(self.files_)
    
    # Le dossier existe t'il ?
    def exists(self):
        return os.path.isdir(self.historyPath_,)

    # Création du dossier
    #   Retourne False en cas d'erreur et True dans tous les autres cas
    def create(self):
        if not self.exists():
            try:
                os.mkdir(self.historyPath_,)
                print(self.color_.checkBoxLine(True, "Création du dossier 'history'")) 
            except:
                print(self.color_.checkBoxLine(False, "Impossible de créer le dossier 'history'"))
                return False
        
        # Dossier crée (ou déja existant)
        return True

    # Ouverture / création (s'il n'existe pas) du fichier 'history'
    #   Retourne le tuple de booléens {fichier existe, fichier crée}
    def openHistoryFile(self):
        # Déja ouvert ?
        if not None == self.historyFile_:
            return True, False

        # Nom
        fileName = os.path.join(self.historyPath_, HISTORY_FILE)

        # Ouverture du fichier
        self.historyFile_ = parametersFlatFile(fileName)
        exists = self.historyFile_.exists()
        if False == self.historyFile_.load(True):
            return False, False

        return True, not exists

    # Vidage du dossier (tout sauf le fichier historique)
    #   Retourne le nombre de fichiers supprimés
    def empty(self):

        count = 0
        
        # Suppression de tous les fichiers
        #
        files = []
        for (dirpath, dirnames, fileNames) in os.walk(self.historyPath_):
            files.extend(fileNames)
            break

        for myFile in files:
            try:
                destFile = os.path.join(self.historyPath_, myFile)
                os.remove(destFile)
                count+=1
            except:
                pass

        # Conservation du nom d'environnement
        if not None == self.historyFile_:
            env = self.environment()
            self.historyFile_.empty()
            if not 0 == len(env):
                self.setEnvironment(env)
        
        return count

    # Lecture de l'environment (dans le fichier)
    #   retourne une chaine contenant le nom de l'env (= "" si aucun ou pas de fichier)
    def environment(self):
        return "" if None == self.historyFile_ else self.historyFile_.get(HISTORY_KEY_ENV)

    # Mise à jour du nom de l'environnement
    def setEnvironment(self, name):
        if not None == self.historyFile_ and len(name) > 0 and not name == self.envName_:
            self.historyFile_.set(HISTORY_KEY_ENV, name)

    # Ajout d'un fichier à archiver
    #   Cette méthode rempli la liste des fichiers. ils seront copiés par la méthode archive()
    def addFile(self, fileName):
        # Ajout à la liste
        self.files_.add(fileName)

    # Ajout d'une liste de fichiers
    def addFiles(self, files):
        for file in files:
            self.addFile(file)

    # Archivage de la liste des fichiers
    #   retourne le nombre de fichiers conservés
    def backup(self):
        return self.archive()

    def archive(self):
        if 0 == len(self.files_):
            # Rien à sauvegarder
            return 0

        count = 0 
        for srcName in self.files_:
            path = os.path.split(srcName)

            # Le fichier est-il déja archivé ?
            if self._exists(srcName):
                print("\t\t", self.color_.checkBoxLine(False, "Déja archivé : " + path[1], textColor.JAUNE))
            else:
                # Non => on le conserve
                #

                # Génération d'un nom unique
                destShort = str(uuid.uuid4())
                destName = os.path.join(self.historyPath_, destShort)
                added = False

                # Si la source existe on la copie
                if  True == os.path.exists(srcName):
                    try:
                        copyfile(srcName, destName)
                        print("\t\t", self.color_.checkBoxLine(True, "Copie de " + repr(path[1])))
                        added = True
                    except:
                        # Impossible de copier le fichier
                        print("\t\t", self.color_.checkBoxLine(False, "Impossible de copier le fichier " + repr(path[1])))
                else :
                    # Sinon on crée un fichier vide
                    try:
                        file = open(destName, "w")
                        file.close()
                        print("\t\t", self.color_.checkBoxLine(True, "Création de " + repr(path[1])))
                        added = True
                    except:
                        # Impossible de créer le fichier vide
                        print("\t\t", self.color_.checkBoxLine(False, "Impossible de créer le fichier " + repr(path[1])))
                
                # Un fichier de plus ?
                if True == added:
                    # Conservation de la source (nomcourt = nomCompletSource)
                    self.historyFile_.set(destShort, srcName)
                    count+=1
        # Fin
        return count

    # Remise en place des fichiers "historiques"
    #   Retourne le tuple (nombre de fichiers restorés, nombre de fichiers dans la base archive)
    def restore(self):
        count = total = 0

        # Contenu du dossier
        files = []
        for (dirpath, dirnames, filenames) in os.walk(self.historyPath_):
            files.extend(filenames)
            break

        print(self.historyPath_, " #", str(len(files)))

        if len(files) >= 2 :
            # Le dossier n'est pas vide
            for fileName in files:
                # On ne prend pas le fichier inventaire
                if not HISTORY_FILE == fileName:
                    total+=1
                
                    if True == self.historyFile_.find(fileName):
                        # Dans le fichier d'inventaire
                        destFile = self.historyFile_.get(fileName)

                        # Nom complet de la source
                        srcFile = os.path.join(self.historyPath_, fileName)

                        statinfo = os.stat(srcFile)
                        if 0 == statinfo.st_size:
                            # Si le fichier d'inventaire a une taille nulle => on doit supprimer la destination
                            try:
                                os.remove(destFile)
                                print("\t\t", self.color_.checkBoxLine(True, "Suppression de " + repr(destFile)))
                                count+=1
                            except:
                                print("\t\t", self.color_.checkBoxLine(False, "Impossible de supprimer " + repr(destFile), textColor.JAUNE))
                        else:
                            # Remplacement ou copie du fichier
                            try:
                                copyfile(srcFile, destFile)
                                print("\t\t", self.color_.checkBoxLine(True, "Copie de " + repr(destFile)))
                                count+=1
                            except:
                                print("\t\t", self.color_.checkBoxLine(False, "Impossible de regénérer " + repr(destFile), textColor.JAUNE))
                    else:
                        # Le fichier n'est pas inventorié ...
                        print("\t\t", self.color_.checkBoxLine(False, "Le fichier " + repr(fileName) + " n'est pas un fichier d'archive", textColor.JAUNE))

        # Suppression du nom de l'environnement dans le fichier
        if count > 0 :
            self.historyFile_.clear(HISTORY_KEY_ENV)

        # Dans un monde parfait les 2 chiffres sont toujours identiques !!!
        return (count, total)

    # Fermeture
    def close(self):
        if not self.historyFile_ == None:
            # Mise à jour ...
            self.historyFile_.update()

            # et fermeture
            self.historyFile_.close()

    #
    # Méthodes à usage interne
    #

    # Le fichier est-déja archivé (et existe t'il) ?
    #   Retourne un booléen (existe ?)
    def _exists(self, fileName):
        if not 0 == len(fileName):
            # Le fichier est dans la liste ?
            shortName = self.historyFile_.getValue(fileName)
            if not 0 == len(shortName):
                # => reste à savoir s'il existe vraiment
                return os.path.exists(os.path.join(self.historyPath_, shortName))
                
            return False

        # Erreur ou fichier inexistant
        return False

#
# Fonctions partagées
#

# Les 2 chaines sont-elles égales sur la plus petite longueur ?
#
def _equalStrings(left, right):
    lLeft = len(left)
    lRight = len(right)
    if lLeft * lRight > 0:
        if lLeft > lRight:
            left = left[:lRight]
        else:
            right = right[:lLeft]

        # Les deux chaînes ont la même longueur ...
        return left == right

    # Non
    return False

# En mode debug ?
#
def debugMode():
    return True if 'DEBUG_MODE' in globals() and DEBUG_MODE == True else False    

# EOF