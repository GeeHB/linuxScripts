#!/bin/sh
#
#   newsquidguard_conf.sh
#
#   par Jérôme Henry-Barnaudière
#
#   Version 1.0.6
#
#   le 22/01/2020
#
#   Mise en place d'un nouveau fichier de configuration pour SquidGuard
#	Dès qu'un nouveau script est détecté, il est archivé (à la date du jour)
#	et mis en place dans le dossier de squidguard. Puis le service squid est redémarré
#
#	Doit être lancé par root vir acron ou incron
#

# Quelques constantes
#
THIS_SCRIPT="newsquidguard_conf.sh"
WEBADMIN_FOLDER="/var/www/html/squid/outputs.d"
SQUIDGUARD_FOLDER="/etc/squidguard"
CONF_FILE="squidGuard.conf"

LOG_FILE="/var/log/squidguard/update.conf"

# Le script ...
#
src="$WEBADMIN_FOLDER/$CONF_FILE"
if [ -f $src ]; then
	# Détection d'un nouveau fichier de configuration	
	time=$( date '+%Y/%m/%d-%H:%M:%S')
	echo "$time - $THIS_SCRIPT - Nouveau fichier de configuration détecté dans $WEBADMIN_FOLDER"
	
	# Arrêt du service
	service squid stop

	# Renommage de l'ancien script
	dest="$SQUIDGUARD_FOLDER/$CONF_FILE"
	if [ -f $dest ]; then
		cDate=$( date '+%Y%m%d-%H%M%S')
		arcName="$cDate-$CONF_FILE.old"
		mv $dest "$SQUIDGUARD_FOLDER/$arcName" -f
		time=$( date '+%Y/%m/%d-%H:%M:%S')
		echo "$time - $THIS_SCRIPT - Ancien fichier archivé en $arcName"
	fi
	
	# Mise en place et renommage du fichier
	mv $src $dest

	# C'est (re)parti ...
	service squid start

	time=$( date '+%Y/%m/%d-%H:%M:%S')
	echo "$time - $THIS_SCRIPT - squid redémarré"
fi
