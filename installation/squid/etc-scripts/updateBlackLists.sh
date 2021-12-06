#!/bin/sh

#
#   updateBlackLists.sh
#
#   par Jérôme Henry-Barnaudière - basé sur la version de chris (https://www.pihomeserver.fr)
#
#   Version 1.0.4
#
#   le 23/12/2019
#
#   Mise à jour des listes noires de SquidGuard
#
#   Attention : doit être lancé par root (via cron par exemple)
#

# Quelques constantes
#

# Dossier contenant les listes noires
SQUIDGUARDDB_FOLDER="/var/lib/squidguard/db"

# URL pour le téléchargement des listes noires
BL_URL="http://dsi.ut-capitole.fr/blacklists/download/blacklists.tar.gz"

# Le script ...
#
time=$( date '+%Y/%m/%d-%H:%M:%S')
echo $time' - Lancement de updateBlackLists.sh'

# Arrêt de squid
time=$( date '+%Y/%m/%d-%H:%M:%S')
echo "$time - Arrêt de squid"
service squid stop

# Suppression des listes en place
cd $SQUIDGUARDDB_FOLDER
rm -rf blacklists/

# Récupération des nouvelles listes sur le site de l'Université de Toulouse
time=$( date '+%Y/%m/%d-%H:%M:%S')
echo "$time - Téléchargement des listes noires"
wget $BL_URL
tar -zxf blacklists.tar.gz
rm blacklists.tar.gz

# Génération de la base de données
time=$( date '+%Y/%m/%d-%H:%M:%S')
echo "$time - Population de la base de données squidGuard"
squidGuard -C all
chown -R proxy:proxy /var/lib/squidguard/db/

# Redémarrage de squid
time=$( date '+%Y/%m/%d-%H:%M:%S')
echo "$time - Démarrage de squid"
service squid start
time=$( date '+%Y/%m/%d-%H:%M:%S')
echo "$time - Fin des traitements"
