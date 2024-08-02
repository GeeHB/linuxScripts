#!/usr/bin/bash
#
#   changeProxy.sh
# 
#   Auteur : JHB
#
#   Version : 1.0.1
#
#   Date    : 16 janvier 2020
#
#   Description :   Mise en place ou retrait automatique du proxy en fonction du réseau
#                   Ce script est appelé par NetworkManager. 
#
#                   Il est à appeler par /etc/rc.local
#

# Constantes de l'application
##
PROXYSCRIPT="/etc/changeProxy/changeProxy.py"
LOGFILE="/var/log/changeProxy.log"

# Script ...
#
   
time=$( date '+%Y/%m/%d-%H:%M:%S')
echo "$time >>>> - changeProxy.sh" >> $LOGFILE

# On attend quelques secondes
sleep 10

# Appel du script en tant que root !!!!
python3 $PROXYSCRIPT >> $LOGFILE

# Fin - On ajoute une dernière ligne (avec la date et l'heure)
time=$( date '+%Y/%m/%d-%H:%M:%S')
echo "$time  <<<< - changeProxy.sh" >> $LOGFILE
