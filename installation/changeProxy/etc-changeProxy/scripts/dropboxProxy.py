# coding=UTF-8
#
#   Fichier     :   dropboxProxy.py
#
#   Auteur      :   JHB
#
#   Description :   Gestion du proxy pour dropbox
#
#   Remarque    :   Nécessite Python 3
#
#   Version     :   1.6.5
#
#   Date        :   19 mai 2020

import subprocess,sys


# Paramètres d'appel
# 
CMD_SET = "-set"
CMD_UNSET = "-unset"

# Ligne de commandes dropbox
#
DROPBOX_COMMAND = "HOME_FOLDER/scripts/dropbox.py"

DROPBOX_START = "start\n"
DROPBOX_STOP = "stop"
DROPBOX_PROXY = "proxy"


# Execution d'une commande
#   Retourne le tuple (Executé ?, message)
#
def _executeCommand(command, timeOut = None):
    if not 0 == len(command):
        try:
            result = subprocess.check_output(command, shell=True, stderr=subprocess.STDOUT, timeout=timeOut)
            return True, result
        except subprocess.CalledProcessError as cpe:
            return False, repr(cpe.output)
        
        except subprocess.TimeoutExpired:
            return False, "Timeout expiré"
        
        except: 
            return False, "Errreur inconnue"

    # ko
    return False , "Paramètre invalide"

#
# Point d'entrée du programme
#

error = True
setProxy = False
if 2 == len(sys.argv):
    if CMD_SET == sys.argv[1]:
        setProxy = True
        error = False
    else:
        if CMD_UNSET == sys.argv[1]:
            setProxy = False
            error = False

if True == error :
    print("Erreur - Paramètres d'appels incorrects")
    exit(1)

# Arrêt de dropbox
res , message = _executeCommand(DROPBOX_COMMAND + " " + DROPBOX_STOP)
if True == res:

    print("\t\t- Dropbox arrêté")

    # Mise à jour des paramètres
    if True == setProxy:
        command = DROPBOX_COMMAND + " " + DROPBOX_PROXY +" \"manual\" \"http\" PROXY_HOST PROXY_PORT PROXY_USER PROXY_PWD"
    else:
        command = DROPBOX_COMMAND + " " + DROPBOX_PROXY +" \"none\""
     
     # Exécution ...
    res, message = _executeCommand(command)

    if True == res:
        if True == setProxy:
            print("\t\t- Proxy mis en place")
        else:
            print("\t\t- Proxy désactivé")

        # Lancement de dropbox
        res, message = _executeCommand(DROPBOX_COMMAND + " " + DROPBOX_START, timeOut = 15) 
        if True == res:
            print("\t\t- Dropbox paramétré avec succés")
        else:
            print("\t\t- Erreur lors du lancement de dropbox : " + message)
    else:
        print("\t\t- Erreur lors du paramétrage du proxy : " + message)
else:
    print("\t\t- Impossible d'arrêter dropbox : " + message)
