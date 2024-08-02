#!/bin/bash
#
#   dropbox-set.sh
#
#   JHB - sept. 2019 - 1.2.4
#   
#   Mise en place des paramètres proxy pour dropbox (uniquement pour l'utilisateur courant)
#

# $1 contient le nom du fichier de flux
# on s'assure qu'il est renseigné
oFile="$1"
if [ "${#oFile}" -gt "0" ];then
    # Commande pour la mise en place du proxy ...
    cmd="dropbox proxy \"manual\" \"http\" PROXY_HOST PROXY_PORT PROXY_USER PROXY_PWD >> $oFile"

    output="$($cmd)"
    if [ "$output" != "Dropbox is\'nt running!" ];then
        still=10
        # echo "Dropbox est lancé => on attend un peu ..." >> $oFile
        while [ "$output" != "set" ] && [ $still -ne 0 ];do
            # echo "on attend encore un peu ..."  >> $oFile
            ((still--))
            sleep 1s
            output="$($cmd)"
        done
        
        if [ $still -eq 0 ];then
            echo -e "\t- Impossible d'arrêter Dropbox" >> $oFile
        else
            dropbox start >> $oFile
            ${cmd}
            echo -e "\t + Dropbox est paramétré ..." >> $oFile
        fi
    fi
fi
#EOF