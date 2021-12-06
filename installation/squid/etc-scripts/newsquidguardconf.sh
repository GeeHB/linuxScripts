#!/bin/sh
#
#   newsquidguardconf.sh
#
#   par Jérôme Henry-Barnaudière
#
#   Version 1.0.6
#
#   le 24/01/2020
#
#   Appel de newsquidguard_conf.sh avec gestion des logs
#
/etc/scripts/newsquidguard_conf.sh >> /var/log/squidguard/update.log
