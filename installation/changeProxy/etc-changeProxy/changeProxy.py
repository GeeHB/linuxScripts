#!/bin/python3

# coding=UTF-8
#
#   Fichier     :   changeProxy.py
#
#   Auteur      :   JHB
#
#   Description :   Changement automatisé de serveur de proxy
#
#   Remarque    :   Nécessite Python 3
#                   Lorsque lancé par network::ifup sous Raspberry PI, l'UTF8 n'est pas accepté
#
#   Version     :   1.7.1
#
#   Date        :   19 octobre 2020
#
#   TODO  
#       [ ] Gérer les profils sans IP particulières (ip = "none") => insérés dans la liste après 'default'
#

import os, pwd, socket
from cmdLineParser import cmdLineParser
from confFile import parametersFlatFile, configurationFile, folderParser, historyFolder, debugMode, ENV_FOLDER
from colorizer import colorizer, backColor, textColor, textAttribute    # Pour la coloration des sorties terminal

# Constantes de l'application
#

# Version du programme
CURRENT_VERSION = "1.7.1"

# Fichier de configuration
PARAM_FILE = "changeProxy.conf"

# Pas d'IP
NO_IP_ADDRESS = "127.0.0.1"         # en V4

# Environnement par défaut
DEFAULT_ENV_NAME="default"

# Options de la ligne de commandes
#

CMD_OPTION_CHAR = "-"            # Une option débute par ce caractère

CMD_OPTION_NOCOLOR = "nocolor"   # Pas de colorisation des sorties
CMD_OPTION_SHORT_NOCOLOR = "nc"

CMD_OPTION_LIST = "list"          # Liste des environnements installés en local
CMD_OPTION_SHORT_LIST = "l"

CMD_OPTION_NAME = "name"          # Mise en place d'un environnement nommé
CMD_OPTION_SHORT_NAME = "n"

CMD_OPTION_INFO = "info"          # Information(s) sur un environnement donné
CMD_OPTION_SHORT_INFO = "i"

CMD_OPTION_CURRENT = "current"    # Information(s) sur la configuration courante (ie. celle que serait appliquée)
CMD_OPTION_SHORT_CURRENT = "c"

CMD_OPTION_FORCE = "force"        # Forcer la mise à jour de la configuration
CMD_OPTION_SHORT_FORCE = "f"

CMD_OPTION_PREV = "previous"      # Dernier environement mis en place
CMD_OPTION_ALT_PREV = "last"

CMD_OPTION_SAVE = "save"          # Conserve les fichiers de paramètres (ceux concernés par les environnements)
CMD_OPTION_SHORT_SAVE = "s"

CMD_OPTION_RESTORE = "restore"    # Remise en place des fichiers d'origine  
CMD_OPTION_SHORT_RESTORE = "r"

CMD_OPTION_CLEAR = "clear"        # Suppression de tous les fichiers d'archive

# Fonctions de l'application
#

# Nom de l'utilisateur courant
def _currentUserName():
    return pwd.getpwuid(os.getuid())[0]

# Adresse IP du poste (unique)
def _currentIP():
    s = socket.socket(socket.AF_INET, socket.SOCK_DGRAM)
    try:
        # L'adresse importe peu ...
        s.connect(('10.255.255.255', 1))
        IP = s.getsockname()[0]
    except:
        # En cas d'erreur, localhost
        IP = NO_IP_ADDRESS
    finally:
        s.close()
    return IP

# Usage de l'application
def _usage(color):
    print(color.colored("\nchangeProxy.py", formatAttr=[textAttribute.GRAS]), "- version", CURRENT_VERSION)
    print("\n\t", color.colored("{}", formatAttr=[textAttribute.FONCE]), " : Lance l'application en mode détection. L'environnement correspondant à l'adresse IP du poste est automatiquement sélectionnée.")
    print("\t", color.colored("-"+CMD_OPTION_SHORT_NOCOLOR + " / -"+CMD_OPTION_NOCOLOR, formatAttr=[textAttribute.FONCE]), ": Mode monochrome")
    print("\t", color.colored("-"+CMD_OPTION_SHORT_LIST + " / -"+CMD_OPTION_LIST, formatAttr=[textAttribute.FONCE]), ": Affiche la liste des environnements présents sur le poste")
    print("\t", color.colored("-"+CMD_OPTION_SHORT_NAME + " / -"+CMD_OPTION_NAME+" {confName}",formatAttr=[textAttribute.FONCE]),": Sélectionne la configuration {confName}")
    print("\t", color.colored("-"+CMD_OPTION_SHORT_INFO + " / -"+CMD_OPTION_INFO+ " {confName}", formatAttr=[textAttribute.FONCE]), ": Affiche les paramètres de {confName}")
    print("\t", color.colored("-"+CMD_OPTION_SHORT_CURRENT + " / -"+CMD_OPTION_CURRENT, formatAttr=[textAttribute.FONCE]), ": Affiche les informations sur la configuration courante")
    print("\t", color.colored("-"+CMD_OPTION_SHORT_FORCE + " / -"+CMD_OPTION_FORCE, formatAttr=[textAttribute.FONCE]), ": Mise en place de l'environnement même s'il n'y a aucun changement")
    print("\n\t", color.colored("-"+CMD_OPTION_ALT_PREV + " / -"+CMD_OPTION_PREV, formatAttr=[textAttribute.FONCE]), ": Affichage du nom du dernier environnement mis en place")
    print("\t", color.colored("-"+CMD_OPTION_SHORT_SAVE + " / -"+CMD_OPTION_SAVE, formatAttr=[textAttribute.FONCE]), ": Archivage des fichiers modifiés par les environnements")
    print("\t", color.colored("-"+CMD_OPTION_SHORT_RESTORE + " / -"+CMD_OPTION_RESTORE, formatAttr=[textAttribute.FONCE]), ": Remise en place des fichiers archivés")
    print("\t", color.colored("-"+CMD_OPTION_CLEAR, formatAttr=[textAttribute.FONCE]), ": Effacement des fichiers archivés")

# Archivage des fichiers actuels
#
def _archive(history, envList):
    print("Archivage des fichiers de configuration ...")
    print("\t" + str(envList.size()) + " environnement(s) :")
    
    # Obtention de la liste des destinations
    for index in range(envList.size()):
        env = envList[index]
        
        env.load(False, True)
        history.addFiles(env.destinations_)
        print("\t\t - " + env.name_ + " - " + str(len(env.destinations_)) + " fichier(s)")

    print("\t" + str(history.size()) + " fichier(s) différent(s) à archiver")
    print("\t" + str(history.archive()) + " fichier(s) archivé(s)")

# Restauration des fichiers archivés
#
def _restore(history, envList):
    print("Restauration des fichiers de configuration ...")
    count = history.restore()
    print("\t" + str(count[0]) + " fichier(s) remis en place")
    print("\t" + str(count[1]) + " fichier(s) dans le dossier d'historique")

# Effacement des fichiers d'archive
#
def _clear(history, envList):
    
    print("Tous les fichiers d'archive seront supprimés")
    
    cont = True

    while cont == True :
        print("Voulez-vous continuer ? [o]/[N]")
        
        try:
            a = input()
            if a == 'o':
                cont = False
            if  a == 'n':
                return
        except KeyboardInterrupt:
            return
    
    print("Effacement des fichiers de configuration ...")

    # On vide le dossier ...
    print("\t" + str(history.empty()) + " fichier(s) supprimé(s)")

#
# Point d'entrée
#

# Paramètres par défaut
showUsage = False       # Une erreur => affichage des paramètres
listEnv = False 
environmentName = ""
displayEnvDetails = False
searchCurrent = False   # Recherche de la configuration ?
force = False           # L'env. doit-il être appliquée coûte que coûte ?
showPrevEnv = False     # Affichage du nom de l'environnement précédent

archive = archiveAndCont = restore = clear = False   # Gestion de l'archivage

# Gestion des paramètres de la ligne de commandes
#
parameters = cmdLineParser(CMD_OPTION_CHAR)

# Le nom du programme ...
currentFolder , currentScript = os.path.split(parameters.at(0))

# Colorisé ?
useColors = (parameters.findAndRemoveOption(CMD_OPTION_NOCOLOR, CMD_OPTION_SHORT_NOCOLOR) == parameters.NO_INDEX)

# Forcé ?
force = not (parameters.findAndRemoveOption(CMD_OPTION_FORCE, CMD_OPTION_SHORT_FORCE) == parameters.NO_INDEX)

# Sauvegarde / archivage ?
archive = not (parameters.findAndRemoveOption(CMD_OPTION_SAVE, CMD_OPTION_SHORT_SAVE) == parameters.NO_INDEX)
if False == archive:
    restore = not (parameters.findAndRemoveOption(CMD_OPTION_RESTORE, CMD_OPTION_SHORT_RESTORE) == parameters.NO_INDEX)

    if False == restore:
        clear = not (parameters.findAndRemoveOption(CMD_OPTION_CLEAR) == parameters.NO_INDEX)

# Env. précédent ?
showPrevEnv = not (parameters.findAndRemoveOption(CMD_OPTION_PREV, CMD_OPTION_ALT_PREV) == parameters.NO_INDEX)

# Liste des environnements disponibles ?
if not parameters.findAndRemoveOption(CMD_OPTION_LIST, CMD_OPTION_SHORT_LIST) == parameters.NO_INDEX :
    listEnv = True
else:
    # On force une configuration ?
    index =  parameters.findAndRemoveOption(CMD_OPTION_NAME, CMD_OPTION_SHORT_NAME)
    if not parameters.NO_INDEX == index:
        # L'option doit être suivie d'une valeur ...
        try :
            rets = parameters.parameterOrValue(index + 1)
            if rets[1] == False : 
                environmentName = rets[0]
        except IndexError:
            # Pas de valeur !
            showUsage = True
    else:
        # Informations sur un environnement nommé
        index =  parameters.findAndRemoveOption(CMD_OPTION_INFO, CMD_OPTION_SHORT_INFO)
        if not parameters.NO_INDEX == index:
            # L'option doit être suivie d'une valeur ...
            try :
                rets = parameters.parameterOrValue(index + 1)
                if rets[1] == False : 
                    environmentName = rets[0]
                    displayEnvDetails = True
            except IndexError:
                # Pas de valeur !
                showUsage = True
        else:
            # Quel serait l'environnement choisi ?
            index =  parameters.findAndRemoveOption(CMD_OPTION_CURRENT, CMD_OPTION_SHORT_CURRENT)
            if not parameters.NO_INDEX == index:
                searchCurrent = True            

# C'est parti ...
color = colorizer(useColors)

# Il ne devrait plus y avoir d'options
if parameters.options() > 0 or True == showUsage:
    _usage(color)
    exit(0)

print(color.colored(os.path.basename(__file__),formatAttr=[textAttribute.GRAS]),"- Version", CURRENT_VERSION)
    
if True == debugMode():
    print("Mode DEBUG")

# Mon fichier de paramètres
currentConfFileName = os.path.join(currentFolder, PARAM_FILE)
params = parametersFlatFile(fileName = currentConfFileName, appFolder= currentFolder)
if False == params.load():
    print(color.checkBoxLine(False, "Erreur - Impossible de charger le fichier de paramètres " + currentConfFileName))
    exit(1)

envFolder=os.path.join(currentFolder, ENV_FOLDER)
print(color.checkBoxLine(True, "Dossier des environnements = " + envFolder))

# Historique
#
history = historyFolder(currentFolder, color)
if not history.exists():
    # On le crée
    if True == history.create():
        # On lance l'archivage
        archive = True
        archiveAndCont = True
else:
    if True == debugMode():
        print(color.checkBoxLine(True, "Le dossier 'history' existe"))

existsHistory, created =  history.openHistoryFile()

if False == existsHistory:
    print(color.checkBoxLine(False, "Impossible de créer le fichier d'historique", textColor.JAUNE))
else:
    if True == created:
        print(color.checkBoxLine(True, "Création du fichier d'historique"))

# Environnement précédent
previousEnvName = history.environment()
print(color.checkBoxLine(True, "Dernier environnement mis en place : "), color.colored(previousEnvName, formatAttr=[textAttribute.GRAS]))
if True == showPrevEnv:
    if 0 == len(previousEnvName):
        print("Pas de nom d'environnement dans \"l'historique\"")
    else:
        print("Dernier environnement mise en place :", color.colored(previousEnvName, formatAttr=[textAttribute.GRAS]))
    exit(0)


# pour l'instant pas d'environnement ...
envFile = None

# Analyse du dossier contenant les fichiers "environnement"
fParser = folderParser(envFolder, currentFolder, color)
try:
    if True == fParser.walk():

        # Liste des environnements
        if  True == listEnv:
            print(fParser)
            exit(1)
                
        # Pas de nom pour l'environnement
        if 0 == len(environmentName):
            
            # Une action sur tous les environnements ?
            if True == archive or True == restore or True == clear:
                
                # Seul"root" peut gérer les archives
                if "root" != _currentUserName():
                    print(color.checkBoxLine(False, "Seul 'root' peut gérer l'historique"))
                    exit(1)
                
                if True == archive:
                    _archive(history, fParser)
                else:
                    if True == restore:
                        _restore(history, fParser)
                    else:
                        _clear(history, fParser)

                if False == archiveAndCont:
                    # Mise à jour de l'historique
                    history.close()
                    
                    exit(0)

                # Sinon on continue (pas d'historique sur le poste) ...
            
            # On choisit en fonction de l'IP
            #

            # Adresse IP du poste
            localIP = _currentIP()
            if 0 == len(localIP) or localIP == NO_IP_ADDRESS:
                if 0 == len(localIP):
                    print(color.checkBoxLine(False, "Pas d'adresse IP"))
                else:
                    print(color.checkBoxLine(False, "IP = " + NO_IP_ADDRESS))
                
                print(" => Utilisation du profil :", color.colored(DEFAULT_ENV_NAME, formatAttr=[textAttribute.GRAS]))
                environmentName = DEFAULT_ENV_NAME

            else:
                print(color.checkBoxLine(True, "Adresse IP du poste : "), color.colored(localIP, formatAttr=[textAttribute.GRAS]))

                # Recherche de l'environnement associé
                envFile = fParser.findEnvironmentFromIP(localIP)

                # Juste afficher son nom ?
                if True == searchCurrent :
                    if not envFile is None and envFile.valid() == True :
                        print(color.checkBoxLine(True,"Environnement courant :"))
                        print("\t - Nom :", color.colored(envFile.name_, formatAttr=[textAttribute.GRAS]))
                        print("\t - Fichier :", color.colored(envFile.fileName_, formatAttr=[textAttribute.FONCE]))
                    else :
                        print(color.checkBoxLine(False, "Erreur - Impossible de trouver un environnement associé à l'IP"))
                    
                    exit(0)
                
                print(color.checkBoxLine(True,"Environnement pour l'IP du poste : "),  color.colored(envFile.name_, formatAttr=[textAttribute.GRAS]))
        
        # Un nom est fourni ou déduit
        if len(environmentName) > 0:
            # Recherche par nom
            envFile = fParser.findEnvironmentFromName(environmentName)
            if not envFile.valid():
                print(color.checkBoxLine(False, "Erreur - L'environnement \""+environmentName+"\" est inconnu"))
                if True == displayEnvDetails:
                    exit(1)
            
            print(color.checkBoxLine(True,"Environnement demandé :"), color.colored(environmentName, formatAttr=[textAttribute.GRAS]))

        # Un fichier d'environnement ?
        if not envFile is None and envFile.valid() == True :

            # C'est le même
            if False == displayEnvDetails and envFile.name_ == previousEnvName: 
                # On force ?
                if True == force:
                    print(color.checkBoxLine(True, "Mode '" + CMD_OPTION_FORCE + "' - Mise en place forcée de l'environnement '" + previousEnvName + "'", textColor.JAUNE))
                else:
                    print(color.checkBoxLine(False, "L'environnement '" + previousEnvName + "' est déja en place => arrêt des traitements", textColor.JAUNE))
                    exit(1)

            # Seuls les traitements sont éxecutés par root
            if "root" != _currentUserName():
                print(color.checkBoxLine(False, "Le script doit etre lancé par 'root'"))
                exit(1)
            else:
                print("Début des traitements")            
                print("Environnement :", color.colored(envFile.name_, formatAttr=[textAttribute.GRAS]), "\n\t- Fichier :", envFile.fileName_)
                # Lecture des paramètres
                if not envFile.load(displayEnvDetails):
                    print(color.checkBoxLine(False, "Une ou plusieurs erreurs lors de la lecture de l'environnement"))                    
                else:
                    if False == force:
                        # Mise à jour du nom de l'environnement
                        history.setEnvironment(envFile.name_)
                
                # Mise à jour de l'historique
                if False == displayEnvDetails:
                    history.close()
                
                print("Fin des traitements")
        else:
            # Toutes les informations de l'environnement ont été chargées
            if True == displayEnvDetails:
                # Juste l'affichage
                exit(0)
    else:
        print(color.checkBoxLine(False, "Erreur - Aucun fichier d'environnement valide dans le dossier " + fParser.rootFolder()))
except ValueError as e:
    print(color.checkBoxLine(False, "Erreur - " + e))
#except:
#  print("Erreur inconnue") 

# EOF