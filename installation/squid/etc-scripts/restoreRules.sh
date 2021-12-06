#!/bin/sh
#
#   restoreRules.sh
#
#   par Jérôme Henry-Barnaudière
#
#   Version 1.0.1
#
#   le 10/01/2020
#
#   Restaoration des règles du firewall
#   Ce script doit être installé dans une cron table et éxecuté par root
#

# Quelques constantes
#
RULES_FOLDER="/etc/iptables"
RULES_FILE="iptables.rules"

# Le dossier de sauvegarde doit exister
if [ -f "$RULES_FOLDER/$RULES_FILES" ]; then
	iptables-restore < "$RULES_FOLDER/$RULES_FILE"
fi

# EOF
